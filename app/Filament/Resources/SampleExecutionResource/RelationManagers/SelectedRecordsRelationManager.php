<?php

namespace App\Filament\Resources\SampleExecutionResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SelectedRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'records';
    protected static ?string $title = 'Registros de la Muestra';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rubro.name')
                    ->label('Rubro')
                    ->badge()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_selected')
                    ->label('Seleccionado')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),    

                Tables\Columns\TextColumn::make('selection_criteria')
                    ->label('Criterio')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'random'  => 'info',
                        'extreme' => 'warning',
                        'both'    => 'success',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'random'  => 'C1 Aleatorio',
                        'extreme' => 'C2 Extremo',
                        'both'    => 'C1+C2 Ambos',
                        default   => '-',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('random_order')
                    ->label('Orden Aleatorio')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('expenseRecord.correlative')
                    ->label('Correlativo')
                    ->sortable(),

                Tables\Columns\TextColumn::make('expenseRecord.cod_sdep')
                    ->label('Cod. SdEP')
                    ->limit(30),

                Tables\Columns\TextColumn::make('expenseRecord.egreso_ingreso')
                    ->label('N° Comprobante'),

                Tables\Columns\TextColumn::make('expenseRecord.monto')
                    ->label('Monto')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: '.', decimalSeparator: ',')
                    ->prefix('$'),

                Tables\Columns\TextColumn::make('expenseRecord.detalle')
                    ->label('Detalle')
                    ->limit(35),

                Tables\Columns\TextColumn::make('expenseRecord.nombre_proveedor')
                    ->label('Proveedor')
                    ->limit(20),
            ])
            ->defaultSort('rubro_id')
            ->filters([
                Tables\Filters\SelectFilter::make('rubro_id')
                    ->label('Rubro')
                    ->relationship('rubro', 'name'),

                Tables\Filters\TernaryFilter::make('is_selected')
                    ->label('Seleccionado')
                    ->placeholder('Todos')
                    ->trueLabel('Solo seleccionados')
                    ->falseLabel('Solo no seleccionados'),

                Tables\Filters\SelectFilter::make('selection_criteria')
                    ->label('Criterio')
                    ->options([
                        'random'  => 'C1 Aleatorio',
                        'extreme' => 'C2 Extremo',
                        'both'    => 'C1+C2 Ambos',
                    ]),
            ])
            ->paginated([25, 50, 100]);
    }
}
