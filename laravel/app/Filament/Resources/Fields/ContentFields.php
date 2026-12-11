<?php

namespace App\Filament\Resources\Fields;

use App\Support\SiteContent;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Storage;

class ContentFields
{
    public static function status(): Select
    {
        return Select::make('status')->options([
            'draft' => 'Draft',
            'published' => 'Published',
        ])->default('draft')->required();
    }

    public static function slug(): TextInput
    {
        return TextInput::make('slug')->required()->maxLength(190)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->unique(ignoreRecord: true)->disabledOn('edit');
    }

    public static function image(string $name = 'image'): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')->directory('media')->visibility('public')
            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'])
            ->maxSize(5120)
            ->fetchFileInformation(false)->preventFilePathTampering()
            ->getUploadedFileUsing(function (string $file, string|array|null $storedFileNames): ?array {
                $url = SiteContent::image($file);
                if (! $url) {
                    return null;
                }

                $uploaded = str_starts_with($file, 'media/');
                $disk = Storage::disk('public');
                if ($uploaded && ! $disk->exists($file)) {
                    return null;
                }

                return [
                    'name' => is_string($storedFileNames) ? $storedFileNames : basename($file),
                    'url' => $url,
                    'size' => $uploaded ? $disk->size($file) : 0,
                    'type' => $uploaded ? $disk->mimeType($file) : null,
                ];
            });
    }
}
