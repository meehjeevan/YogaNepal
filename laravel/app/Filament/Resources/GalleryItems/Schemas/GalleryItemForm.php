<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ContentFields::image()
                    ->required(),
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
