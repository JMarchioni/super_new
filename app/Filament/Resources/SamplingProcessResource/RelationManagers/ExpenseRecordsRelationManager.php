<?php

namespace App\Filament\Resources\SamplingProcessResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ExpenseRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'expenseRecords';
    protected static ?string $title = 'Registros de Gasto';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('correlative')
                    ->label('Correlativo')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cod_sdep')
                    ->label('Cod. SdEP')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('rubro.name')
                    ->label('Rubro')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('egreso_ingreso')
                    ->label('N° Comprobante')
                    ->searchable(),

                Tables\Columns\TextColumn::make('monto')
                    ->label('Monto')
                    ->numeric(decimalPlaces: 0, thousandsSeparator: '.', decimalSeparator: ',')
                    ->sortable()
                    ->prefix('$'),

                Tables\Columns\TextColumn::make('detalle')
                    ->label('Detalle')
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->detalle),

                Tables\Columns\TextColumn::make('nombre_proveedor')
                    ->label('Proveedor')
                    ->limit(25)
                    ->searchable(),

                Tables\Columns\TextColumn::make('fecha_comp')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('correlative')
            ->filters([
                Tables\Filters\SelectFilter::make('rubro_id')
                    ->label('Rubro')
                    ->relationship('rubro', 'name'),
            ])
            ->paginated([25, 50, 100]);
    }
}
