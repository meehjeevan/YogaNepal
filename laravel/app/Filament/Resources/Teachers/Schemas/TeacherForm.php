<?php

namespace App\Filament\Resources\Teachers\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TeacherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                ContentFields::slug(),
                ContentFields::image(),
                TextInput::make('focus'),
                Textarea::make('bio')
                    ->columnSpanFull(),
                Toggle::make('featured')
                    ->required(),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                ContentFields::status(),
            ]);
    }
}
