<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SamplingProcessResource\Pages;
use App\Filament\Resources\SamplingProcessResource\RelationManagers;
use App\Models\Formula;
use App\Models\SamplingProcess;
use App\Services\ExcelImportService;
use App\Services\SamplingService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Tables;
use Filament\Tables\Table;
use BackedEnum;
use UnitEnum;

class SamplingProcessResource extends Resource
{
    protected static ?string $model = SamplingProcess::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static UnitEnum|string|null $navigationGroup = 'Muestreo';
    protected static ?string $modelLabel = 'Proceso de Muestreo';
    protected static ?string $pluralModelLabel = 'Procesos de Muestreo';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('month')
                ->label('Mes')
                ->required()
                ->options([
                    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
                    4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
                    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
                    10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
                ]),

            TextInput::make('year')
                ->label('Año')
                ->required()
                ->numeric()
                ->default(now()->year)
                ->minValue(2020)
                ->maxValue(2100),

            Textarea::make('description')
                ->label('Descripción')
                ->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('period_label')
                    ->label('Período')
                    ->sortable(['year', 'month']),

                Tables\Columns\TextColumn::make('original_filename')
                    ->label('Archivo')
                    ->placeholder('Sin archivo')
                    ->limit(40),

                Tables\Columns\TextColumn::make('total_records')
                    ->label('Registros')
                    ->numeric()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('sample_executions_count')
                    ->label('Ejecuciones')
                    ->counts('sampleExecutions')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending'    => 'warning',
                        'loaded'     => 'info',
                        'calculated' => 'success',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'pending'    => 'Pendiente',
                        'loaded'     => 'Cargado',
                        'calculated' => 'Calculado',
                        default      => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('year', 'desc')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),

                // ── Acción: Cargar Excel ────────────────────
                Action::make('upload_excel')
                    ->label('Cargar Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->visible(fn (SamplingProcess $record) => in_array($record->status, ['pending', 'loaded']))
                    ->schema([
                        FileUpload::make('excel_file')
                            ->label('Archivo Excel')
                            ->required()
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                            ])
                            ->maxSize(51200)
                            ->disk('local')
                            ->directory('temp-uploads'),

                        TextInput::make('sheet_name')
                            ->label('Nombre de la hoja')
                            ->required()
                            ->default('Gtos Efectivos Noviembre 2025')
                            ->helperText('Nombre exacto de la hoja del Excel que contiene los datos'),

                        TextInput::make('header_row')
                            ->label('Fila de encabezados')
                            ->numeric()
                            ->required()
                            ->default(10)
                            ->helperText('Fila donde están los nombres de las columnas de datos'),

                        TextInput::make('data_start_row')
                            ->label('Fila inicio de datos')
                            ->numeric()
                            ->required()
                            ->default(11)
                            ->helperText('Fila donde comienzan los registros'),
                    ])
                    ->action(function (SamplingProcess $record, array $data) {
                        $filePath = \Illuminate\Support\Facades\Storage::disk('local')->path($data['excel_file']);

                        if (!file_exists($filePath)) {
                            Notification::make()->title('Archivo no encontrado: ' . $filePath)->danger()->send();
                            return;
                        }

                        $uploadedFile = new \Illuminate\Http\UploadedFile(
                            $filePath,
                            basename($filePath),
                            null,
                            null,
                            true
                        );

                        $service = app(ExcelImportService::class);
                        $result = $service->import(
                            $record,
                            $uploadedFile,
                            $data['sheet_name'],
                            (int) $data['header_row'],
                            (int) $data['data_start_row']
                        );

                        if ($result['success']) {
                            Notification::make()
                                ->title('Importación exitosa')
                                ->body($result['message'])
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Error en importación')
                                ->body($result['message'])
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),

                // ── Acción: Calcular Muestra ────────────────
                Action::make('calculate_sample')
                    ->label('Calcular Muestra')
                    ->icon('heroicon-o-calculator')
                    ->color('success')
                    ->visible(fn (SamplingProcess $record) => in_array($record->status, ['loaded', 'calculated']))
                    ->schema(function () {
                        $formulas = Formula::active()->get();
                        $fields = [
                            Select::make('formula_id')
                                ->label('Fórmula')
                                ->required()
                                ->options($formulas->pluck('name', 'id'))
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    if (!$state) return;
                                    $formula = Formula::with('variables')->find($state);
                                    if (!$formula) return;

                                    foreach ($formula->variables as $var) {
                                        if (!$var->is_population_size && $var->default_value !== null) {
                                            $set("var_{$var->symbol}", $var->default_value);
                                        }
                                    }
                                }),

                            TextInput::make('seed')
                                ->label('Semilla (seed)')
                                ->numeric()
                                ->nullable()
                                ->helperText('Dejar vacío para generar automáticamente. Usar mismo valor para reproducir resultados.'),

                            TextInput::make('extreme_threshold')
                                ->label('Umbral Extremos (±)')
                                ->numeric()
                                ->required()
                                ->default(50000000)
                                ->helperText('Registros con monto >= este valor o <= -este valor serán seleccionados por Criterio 2 (Extremos).'),        
                        ];

                        // Agregar campos de variables para cada fórmula activa
                        foreach ($formulas as $formula) {
                            foreach ($formula->variables()->where('is_population_size', false)->get() as $var) {
                                $fields[] = TextInput::make("var_{$var->symbol}")
                                    ->label("{$var->name} ({$var->symbol})")
                                    ->numeric()
                                    ->required()
                                    ->default($var->default_value)
                                    ->visible(fn (Get $get) => (int) $get('formula_id') === $formula->id);
                            }
                        }

                        return $fields;
                    })
                    ->action(function (SamplingProcess $record, array $data) {
                        $formula = Formula::with('variables')->findOrFail($data['formula_id']);

                        // Construir array de variables
                        $variableValues = [];
                        foreach ($formula->variables()->where('is_population_size', false)->get() as $var) {
                            $key = "var_{$var->symbol}";
                            $variableValues[$var->symbol] = (float) ($data[$key] ?? $var->default_value);
                        }

                        $seed = !empty($data['seed']) ? (int) $data['seed'] : null;
                        $extremeThreshold = (float) ($data['extreme_threshold'] ?? 50000000);

                        try {
                            $service = app(SamplingService::class);
                            $execution = $service->execute(
                                $record,             // 1. proceso
                                $formula,            // 2. fórmula
                                $variableValues,     // 3. variables
                                $extremeThreshold,   // 4. umbral extremos
                                $seed,               // 5. seed
                                auth()->id()         // 6. usuario
                            );

                            $totalSelected = $execution->records()->where('is_selected', true)->count();

                            Notification::make()
                                ->title("Ejecución #{$execution->execution_number} completada")
                                ->body("Seed: {$execution->seed} | Total seleccionados: {$totalSelected}")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al calcular muestra')
                                ->body($e->getMessage())
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ExpenseRecordsRelationManager::class,
            RelationManagers\SampleExecutionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSamplingProcesses::route('/'),
            'create' => Pages\CreateSamplingProcess::route('/create'),
            'edit'   => Pages\EditSamplingProcess::route('/{record}/edit'),
            'view'   => Pages\ViewSamplingProcess::route('/{record}'),
        ];
    }
}
