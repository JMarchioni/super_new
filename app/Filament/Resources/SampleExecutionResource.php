<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SampleExecutionResource\Pages;
use App\Filament\Resources\SampleExecutionResource\RelationManagers;
use App\Models\SampleExecution;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use BackedEnum;
use UnitEnum;

class SampleExecutionResource extends Resource
{
    protected static ?string $model = SampleExecution::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static UnitEnum|string|null $navigationGroup = 'Muestreo';
    protected static ?string $modelLabel = 'Ejecución de Muestra';
    protected static ?string $pluralModelLabel = 'Ejecuciones de Muestra';
    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('samplingProcess.period_label')
                    ->label('Período'),

                Tables\Columns\TextColumn::make('execution_number')
                    ->label('N° Ejecución')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('seed')
                    ->label('Seed')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('formula.name')
                    ->label('Fórmula'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'discarded' => 'danger',
                        default     => 'gray',
                    }),

                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Ejecutada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('executed_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información General')
                ->schema([
                    TextEntry::make('samplingProcess.period_label')
                        ->label('Período'),
                    TextEntry::make('execution_number')
                        ->label('N° Ejecución'),
                    TextEntry::make('seed')
                        ->label('Seed')
                        ->badge(),
                    TextEntry::make('formula.name')
                        ->label('Fórmula'),
                    TextEntry::make('formula.expression')
                        ->label('Expresión'),
                    TextEntry::make('extreme_threshold')
                        ->label('Umbral Extremos (±)')
                        ->numeric(decimalPlaces: 0, thousandsSeparator: '.', decimalSeparator: ',')
                        ->prefix('$'),
                    TextEntry::make('status')
                        ->label('Estado')
                        ->badge(),
                    TextEntry::make('notes')
                        ->label('Notas'),
                    TextEntry::make('executed_at')
                        ->label('Fecha ejecución')
                        ->dateTime('d/m/Y H:i:s'),
                    TextEntry::make('executor.name')
                        ->label('Ejecutado por'),
                ])->columns(3),

            Section::make('Variables Utilizadas')
                ->schema([
                    ViewEntry::make('variables_table')
                        ->view('filament.infolists.variables-table'),
                ]),

            Section::make('Resultado por Rubro')
                ->schema([
                    ViewEntry::make('rubros_table')
                        ->view('filament.infolists.rubros-results-table'),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SelectedRecordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSampleExecutions::route('/'),
            'view'  => Pages\ViewSampleExecution::route('/{record}'),
        ];
    }
}