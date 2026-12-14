<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $disk = Storage::disk('public');
        $data['filename'] ??= basename($data['path']);
        $data['mime_type'] = $disk->mimeType($data['path']);
        $data['size'] = $disk->size($data['path']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
