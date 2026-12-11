<?php

namespace App\Filament\Resources\Retreats\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RetreatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug(),
                TextInput::make('category'),
                ContentFields::image(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('short_description')
                    ->columnSpanFull(),
                TextInput::make('location'),
                TextInput::make('duration'),
                TextInput::make('price'),
                TextInput::make('currency'),
                TextInput::make('level'),
                Textarea::make('itinerary')
                    ->columnSpanFull(),
                Textarea::make('inclusions')
                    ->columnSpanFull(),
                Toggle::make('featured')
                    ->required(),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                ContentFields::status(),
                Textarea::make('body')->label('Additional detail (HTML)')->rows(8)->columnSpanFull(),
                TextInput::make('image_alt')->maxLength(255),
                TextInput::make('seo_title')->maxLength(255),
                Textarea::make('seo_description')->columnSpanFull(),
            ]);
    }
}
