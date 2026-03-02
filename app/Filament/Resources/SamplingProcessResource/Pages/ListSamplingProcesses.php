<?php
namespace App\Filament\Resources\SamplingProcessResource\Pages;
use App\Filament\Resources\SamplingProcessResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListSamplingProcesses extends ListRecords
{
    protected static string $resource = SamplingProcessResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
