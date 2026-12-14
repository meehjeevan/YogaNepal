<?php

namespace App\Filament\Resources\Retreats\Pages;

use App\Filament\Resources\Retreats\RetreatResource;
use App\Filament\Resources\Retreats\Schemas\RetreatForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRetreat extends EditRecord
{
    protected static string $resource = RetreatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return RetreatForm::applyGalleryImages($data);
    }
}
