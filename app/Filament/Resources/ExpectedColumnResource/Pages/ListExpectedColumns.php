<?php
namespace App\Filament\Resources\ExpectedColumnResource\Pages;
use App\Filament\Resources\ExpectedColumnResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListExpectedColumns extends ListRecords
{
    protected static string $resource = ExpectedColumnResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
