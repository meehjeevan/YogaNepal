<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $disk = Storage::disk('public');
        $data['filename'] ??= basename($data['path']);
        $data['mime_type'] = $disk->mimeType($data['path']);
        $data['size'] = $disk->size($data['path']);

        return $data;
    }
}
