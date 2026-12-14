<?php

namespace App\Filament\Resources\HeroSlides\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HeroSlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('title')->rows(2)->maxLength(255),
                TextInput::make('subtitle'),
                ContentFields::image()
                    ->required(),
                TextInput::make('cta_text'),
                TextInput::make('cta_url')
                    ->maxLength(255),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('active')
                    ->required(),
                TextInput::make('image_alt')->maxLength(255),
                TextInput::make('eyebrow')->maxLength(255),
                TextInput::make('secondary_text')->maxLength(255),
                TextInput::make('secondary_url')->maxLength(255),
            ]);
    }
}
