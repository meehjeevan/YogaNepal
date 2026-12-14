<?php

namespace App\Filament\Resources\Fields;

use App\Models\Media;
use App\Support\SiteContent;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
            ->maxSize(config('filesystems.disks.public.driver') === 'supabase' ? 4096 : 5120)
            ->fetchFileInformation(false)->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => Media::where('path', $file)->exists())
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

    public static function mediaSelect(string $name, string $label): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn (): array => Media::query()->orderBy('filename')->get()
                ->mapWithKeys(fn (Media $media): array => [
                    $media->path => trim(($media->filename ?: $media->path).($media->collection ? ' — '.$media->collection : '')),
                ])->all())
            ->searchable()
            ->placeholder('Select a media file…');
    }

    public static function mediaPicker(string $target = 'image'): Select
    {
        return self::mediaSelect('media_path', 'Choose from Media Library')
            ->helperText('Selecting a media file fills the image below. You can also upload a new file instead.')
            ->default(function (mixed $record) use ($target): ?string {
                $image = is_object($record) ? ($record->{$target} ?? null) : null;

                return is_string($image) && $image !== '' && Media::where('path', $image)->exists() ? $image : null;
            })
            ->afterStateHydrated(function (Get $get, Set $set) use ($target): void {
                $image = $get($target);

                if (is_string($image) && $image !== '' && Media::where('path', $image)->exists()) {
                    $set('media_path', $image);
                }
            })
            ->live()
            ->afterStateUpdated(function (?string $state, Set $set) use ($target): void {
                if ($state) {
                    $set($target, $state);
                }
            })
            ->dehydrated(false);
    }
}
