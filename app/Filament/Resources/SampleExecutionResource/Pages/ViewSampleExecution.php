<?php

namespace App\Filament\Resources\SampleExecutionResource\Pages;

use App\Filament\Resources\SampleExecutionResource;
use App\Services\SampleExportService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSampleExecution extends ViewRecord
{
    protected static string $resource = SampleExecutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_excel')
                ->label('Exportar Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    try {
                        $service = app(SampleExportService::class);
                        $path = $service->export($this->record);

                        return response()->download($path)->deleteFileAfterSend(true);
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al exportar')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public static function getRelations(): array
    {
        return SampleExecutionResource::getRelations();
    }
}
