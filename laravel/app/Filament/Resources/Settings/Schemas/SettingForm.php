<?php

namespace App\Filament\Resources\Settings\Schemas;

use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')->required()->unique(ignoreRecord: true)->maxLength(255)
                ->disabledOn('edit')->live(),
            Textarea::make('value')->columnSpanFull()
                ->helperText(fn (Get $get): ?string => match ($get('key')) {
                    'whatsapp' => 'Use the full international number, including the country code.',
                    'social' => 'Use JSON with an HTTPS link for each of instagram, facebook and youtube.',
                    default => null,
                })
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $valid = match ($get('key')) {
                        'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                        'whatsapp' => preg_match('/^\+?[1-9][0-9 ()-]{5,24}$/D', $value)
                            && preg_match('/^[1-9][0-9]{6,14}$/D', preg_replace('/\D+/', '', $value)),
                        'social' => is_array(json_decode($value, true)),
                        default => true,
                    };
                    if (! $valid) {
                        $fail('Enter a valid value for this setting.');
                    }
                }),
        ]);
    }
}
