<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ContentFields::image('path')->label('Image')->storeFileNamesIn('filename')->required(),
            TextInput::make('alt')->maxLength(255),
            TextInput::make('collection')->maxLength(255),
        ]);
    }
}
