<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use App\Models\GalleryItem;
use App\Models\Media;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('media_path')
                    ->label('Choose from Media Library')
                    ->options(fn (): array => Media::query()->orderBy('filename')->get()
                        ->mapWithKeys(fn (Media $media): array => [
                            $media->path => trim(($media->filename ?: $media->path).($media->collection ? ' — '.$media->collection : '')),
                        ])->all())
                    ->searchable()
                    ->placeholder('Select a media file…')
                    ->helperText('Selecting a media file fills the image below. You can also upload a new file instead.')
                    ->default(fn (?GalleryItem $record): ?string => $record && $record->image && Media::where('path', $record->image)->exists() ? $record->image : null)
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if ($state) {
                            $set('image', $state);
                        }
                    })
                    ->dehydrated(false),
                ContentFields::image()
                    ->required()
                    ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => Media::where('path', $file)->exists()),
                TextInput::make('alt'),
                TextInput::make('caption'),
                TextInput::make('category'),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                ContentFields::status(),
            ]);
    }
}
