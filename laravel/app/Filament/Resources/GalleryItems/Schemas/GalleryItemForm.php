<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Image')
                    ->description('Upload a new image, or choose an existing file from the Media Library.')
                    ->schema([
                        ContentFields::mediaPicker('image'),
                        ContentFields::image()
                            ->required(),
                    ])
                    ->columnSpanFull(),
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
