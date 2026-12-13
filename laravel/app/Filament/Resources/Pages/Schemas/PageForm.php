<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use App\Support\SiteContent;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug()
                    ->validatedWhenNotDehydrated(false)
                    ->helperText('Enter a standalone page slug such as yoga-wellness. The website adds .html.')
                    ->mutateStateForValidationUsing(self::normalizeSlug(...))
                    ->dehydrateStateUsing(self::normalizeSlug(...))
                    ->rule(Rule::notIn([...SiteContent::LISTINGS, '404', 'admin-login', 'home', 'index']))
                    ->doesntStartWith(['home-', 'listing-'])
                    ->validationMessages([
                        'regex' => self::slugFormatMessage(...),
                        'not_in' => 'This URL is reserved for a built-in page.',
                        'doesnt_start_with' => 'This slug prefix is reserved for built-in content.',
                    ]),
                Textarea::make('body')->label('Body (HTML)')->rows(8)
                    ->columnSpanFull(),
                TextInput::make('seo_title'),
                Textarea::make('seo_description')
                    ->columnSpanFull(),
                ContentFields::status(),
            ]);
    }

    private static function normalizeSlug(mixed $state): mixed
    {
        return is_string($state) ? Str::chopEnd(Str::chopStart($state, '/'), '.html') : $state;
    }

    private static function slugFormatMessage(mixed $state): string
    {
        return match (is_string($state) ? Str::before(ltrim($state, '/'), '/') : '') {
            'programs' => 'URLs under /programs/ are managed in Programs. Open the program there to edit its page.',
            'retreats' => 'URLs under /retreats/ are managed in Retreats.',
            'training' => 'URLs under /training/ are managed in Training Programs.',
            'blog' => 'URLs under /blog/ are managed in Posts.',
            default => 'Enter a standalone page slug with lowercase letters, numbers, and hyphens, such as yoga-wellness.',
        };
    }
}
