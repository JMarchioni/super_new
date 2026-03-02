<?php
namespace App\Filament\Resources\SamplingProcessResource\Pages;
use App\Filament\Resources\SamplingProcessResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSamplingProcess extends CreateRecord
{
    protected static string $resource = SamplingProcessResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        return $data;
    }
}
