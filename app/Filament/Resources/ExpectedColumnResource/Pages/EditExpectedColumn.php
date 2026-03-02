<?php
namespace App\Filament\Resources\ExpectedColumnResource\Pages;
use App\Filament\Resources\ExpectedColumnResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditExpectedColumn extends EditRecord
{
    protected static string $resource = ExpectedColumnResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
