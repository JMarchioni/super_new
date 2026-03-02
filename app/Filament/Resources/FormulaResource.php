<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FormulaResource\Pages;
use App\Models\Formula;
use App\Services\FormulaEvaluator;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables;
use Filament\Tables\Table;
use BackedEnum;
use UnitEnum;

class FormulaResource extends Resource
{
    protected static ?string $model = Formula::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-calculator';
    protected static UnitEnum|string|null $navigationGroup = 'Configuración';
    protected static ?string $modelLabel = 'Fórmula';
    protected static ?string $pluralModelLabel = 'Fórmulas';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Definición de la Fórmula')
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Ej: Distribución Normal CGR'),

                    Textarea::make('expression')
                        ->label('Expresión')
                        ->required()
                        ->rows(3)
                        ->helperText('Usa los símbolos de las variables. Operadores: +, -, *, /, ** (potencia). Funciones: floor(), ceil(), round(). Ej: floor((N * Z**2 * p * q) / (e**2 * (N - 1) + Z**2 * p * q))')
                        ->placeholder('floor((N * Z**2 * p * q) / (e**2 * (N - 1) + Z**2 * p * q))'),

                    Textarea::make('description')
                        ->label('Descripción')
                        ->rows(2),

                    Toggle::make('is_active')
                        ->label('Activa')
                        ->default(true),
                ]),

            Section::make('Variables')
                ->schema([
                    Repeater::make('variables')
                        ->relationship()
                        ->label('')
                        ->schema([
                            TextInput::make('symbol')
                                ->label('Símbolo')
                                ->required()
                                ->maxLength(10)
                                ->placeholder('N, Z, p, q, e'),

                            TextInput::make('name')
                                ->label('Nombre')
                                ->required()
                                ->maxLength(255)
                                ->placeholder('Tamaño de la Población'),

                            Textarea::make('description')
                                ->label('Descripción')
                                ->rows(1),

                            TextInput::make('default_value')
                                ->label('Valor por defecto')
                                ->numeric()
                                ->nullable()
                                ->placeholder('1.282'),

                            Toggle::make('is_population_size')
                                ->label('¿Es N (tamaño población)?')
                                ->helperText('Si es sí, se calcula automáticamente por rubro')
                                ->default(false),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->addActionLabel('Agregar variable')
                        ->reorderable(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),

                Tables\Columns\TextColumn::make('expression')
                    ->label('Expresión')
                    ->limit(60)
                    ->tooltip(fn ($record) => $record->expression),

                Tables\Columns\TextColumn::make('variables_count')
                    ->label('Variables')
                    ->counts('variables'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('test')
                    ->label('Probar')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->schema(function (Formula $record) {
                        $fields = [];
                        foreach ($record->variables as $var) {
                            $fields[] = TextInput::make($var->symbol)
                                ->label("{$var->name} ({$var->symbol})")
                                ->numeric()
                                ->required()
                                ->default($var->default_value);
                        }
                        return $fields;
                    })
                    ->action(function (Formula $record, array $data) {
                        try {
                            $evaluator = app(FormulaEvaluator::class);
                            $result = $evaluator->evaluate($record, $data);

                            Notification::make()
                                ->title("Resultado: n = {$result}")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al evaluar')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListFormulas::route('/'),
            'create' => Pages\CreateFormula::route('/create'),
            'edit'   => Pages\EditFormula::route('/{record}/edit'),
        ];
    }
}
