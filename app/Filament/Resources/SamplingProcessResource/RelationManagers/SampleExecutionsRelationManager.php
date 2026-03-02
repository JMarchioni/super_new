<?php

namespace App\Filament\Resources\SamplingProcessResource\RelationManagers;

use App\Filament\Resources\SampleExecutionResource;
use App\Models\SampleExecution;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;

class SampleExecutionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sampleExecutions';
    protected static ?string $title = 'Ejecuciones de Muestreo';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('execution_number')
                    ->label('N° Ejecución')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('seed')
                    ->label('Seed')
                    ->copyable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('formula.name')
                    ->label('Fórmula'),

                Tables\Columns\TextColumn::make('variables_summary')
                    ->label('Variables')
                    ->getStateUsing(function (SampleExecution $record) {
                        return $record->variables
                            ->map(fn ($v) => "{$v->symbol}={$v->value}")
                            ->implode(', ');
                    })
                    ->limit(40),

                Tables\Columns\TextColumn::make('rubros_summary')
                    ->label('n por Rubro')
                    ->getStateUsing(function (SampleExecution $record) {
                        return $record->rubros()
                            ->with('rubro')
                            ->get()
                            ->map(fn ($r) => "{$r->rubro->name}: {$r->sample_size}/{$r->population_size}")
                            ->implode(' | ');
                    })
                    ->wrap(),

                Tables\Columns\TextColumn::make('total_selected')
                    ->label('Total Seleccionados')
                    ->getStateUsing(fn (SampleExecution $record) => $record->records()->where('is_selected', true)->count())
                    ->alignCenter()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'discarded' => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'completed' => 'Completada',
                        'discarded' => 'Descartada',
                        default     => $state,
                    }),

                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Ejecutada')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('execution_number', 'desc')
            ->recordActions([
                // Ver detalle de la muestra seleccionada
                Action::make('view_sample')
                    ->label('Ver Muestra')
                    ->icon('heroicon-o-eye')
                    ->url(fn (SampleExecution $record) => SampleExecutionResource::getUrl('view', ['record' => $record]))
                    ->openUrlInNewTab(),

                // Descartar ejecución
                Action::make('discard')
                    ->label('Descartar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (SampleExecution $record) => $record->status === 'completed')
                    ->requiresConfirmation()
                    ->modalHeading('¿Descartar esta ejecución?')
                    ->modalDescription('La ejecución quedará marcada como descartada. Los datos no se eliminan.')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Motivo del descarte')
                            ->required(),
                    ])
                    ->action(function (SampleExecution $record, array $data) {
                        $record->update([
                            'status' => SampleExecution::STATUS_DISCARDED,
                            'notes'  => $data['notes'],
                        ]);

                        Notification::make()
                            ->title('Ejecución descartada')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
