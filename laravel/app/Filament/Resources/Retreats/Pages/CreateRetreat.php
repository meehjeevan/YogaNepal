<?php

namespace App\Filament\Resources\Retreats\Pages;

use App\Filament\Resources\Retreats\RetreatResource;
use App\Filament\Resources\Retreats\Schemas\RetreatForm;
use Filament\Resources\Pages\CreateRecord;

class CreateRetreat extends CreateRecord
{
    protected static string $resource = RetreatResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return RetreatForm::applyGalleryImages($data);
    }
}
