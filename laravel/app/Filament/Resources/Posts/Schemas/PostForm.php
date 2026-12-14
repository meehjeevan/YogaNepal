<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug(),
                Textarea::make('excerpt')
                    ->columnSpanFull(),
                Textarea::make('body')->label('Body (HTML)')->rows(8)
                    ->columnSpanFull(),
                Section::make('Image')
                    ->description('Upload a new image, or choose an existing file from the Media Library.')
                    ->schema([
                        ContentFields::mediaPicker('image'),
                        ContentFields::image(),
                    ])
                    ->columnSpanFull(),
                DateTimePicker::make('published_at'),
                ContentFields::status(),
                TextInput::make('image_alt')->maxLength(255),
                TextInput::make('seo_title')->maxLength(255),
                Textarea::make('seo_description')->columnSpanFull(),
            ]);
    }
}
