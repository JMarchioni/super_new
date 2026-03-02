<?php
namespace App\Filament\Resources\SamplingProcessResource\Pages;
use App\Filament\Resources\SamplingProcessResource;
use Filament\Resources\Pages\ViewRecord;
class ViewSamplingProcess extends ViewRecord
{
    protected static string $resource = SamplingProcessResource::class;
    public static function getRelations(): array
    {
        return SamplingProcessResource::getRelations();
    }
}
