<?php

namespace App\Filament\Resources\TrainingPrograms\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainingProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug(),
                TextInput::make('duration'),
                TextInput::make('price'),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('curriculum')
                    ->columnSpanFull(),
                Textarea::make('eligibility')
                    ->columnSpanFull(),
                Textarea::make('schedule')
                    ->columnSpanFull(),
                Toggle::make('featured')
                    ->required(),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                ContentFields::status(),
                ContentFields::image(),
                Textarea::make('body')->label('Additional detail (HTML)')->rows(8)->columnSpanFull(),
                TextInput::make('image_alt')->maxLength(255),
                TextInput::make('seo_title')->maxLength(255),
                Textarea::make('seo_description')->columnSpanFull(),
            ]);
    }
}
