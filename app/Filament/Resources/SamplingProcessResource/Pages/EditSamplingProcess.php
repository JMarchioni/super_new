<?php
namespace App\Filament\Resources\SamplingProcessResource\Pages;
use App\Filament\Resources\SamplingProcessResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditSamplingProcess extends EditRecord
{
    protected static string $resource = SamplingProcessResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
