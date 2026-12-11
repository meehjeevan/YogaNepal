<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug(),
                Textarea::make('body')->label('Body (HTML)')->rows(8)
                    ->columnSpanFull(),
                TextInput::make('seo_title'),
                Textarea::make('seo_description')
                    ->columnSpanFull(),
                ContentFields::status(),
            ]);
    }
}
