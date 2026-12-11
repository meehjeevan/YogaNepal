<?php

namespace App\Filament\Resources\NavigationItems\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use App\Models\NavigationItem;
use App\Support\SiteContent;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class NavigationItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            Select::make('location')->options(['header' => 'Header', 'footer' => 'Footer'])
                ->default('header')->required()->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('parent_id', null);
                    $set('footer_group', null);
                })
                ->disabled(fn (?NavigationItem $record): bool => $record?->children()->exists() ?? false),
            Select::make('footer_group')->options(['explore' => 'Explore', 'more' => 'More', 'legal' => 'Legal'])
                ->visible(fn (Get $get): bool => $get('location') === 'footer')
                ->required(fn (Get $get): bool => $get('location') === 'footer'),
            Select::make('parent_id')->label('Parent dropdown')
                ->options(fn (?NavigationItem $record): array => self::parents($record))
                ->searchable()->visible(fn (Get $get): bool => $get('location') === 'header')
                ->rule(fn (?NavigationItem $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($value && ! array_key_exists($value, self::parents($record))) {
                        $fail('Choose a header item that is outside this item’s own branch.');
                    }
                }),
            Select::make('target_type')->options([
                'page' => 'Website page', 'anchor' => 'Homepage section', 'url' => 'External link', 'group' => 'Dropdown heading',
            ])->default('page')->required()->live(),
            TextInput::make('target_url')->label('Destination')
                ->placeholder('about.html, #about, or https://example.com')
                ->visible(fn (Get $get): bool => $get('target_type') !== 'group')
                ->required(fn (Get $get): bool => $get('target_type') !== 'group')
                ->maxLength(255)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $link = is_string($value) ? SiteContent::link($value) : null;
                    $valid = match ($get('target_type')) {
                        'page' => $link && ! preg_match('~^(#|https?://)~i', $value),
                        'anchor' => $link && str_starts_with($link, '#'),
                        'url' => $link && preg_match('~^https?://~i', $value),
                        default => false,
                    };
                    if (! $valid) {
                        $fail('Enter a destination that matches the selected link type.');
                    }
                }),
            TextInput::make('home_target')->label('Homepage section (optional)')
                ->helperText('Use this section when visitors are already on the homepage.')
                ->placeholder('#about')->regex('/^#[a-z0-9_-]+$/iD')->maxLength(255),
            TextInput::make('display_order')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('visible')->default(true),
            ContentFields::status(),
        ]);
    }

    private static function parents(?NavigationItem $record): array
    {
        $items = NavigationItem::where('location', 'header')->get(['id', 'title', 'parent_id'])->keyBy('id');

        return $items->filter(function (NavigationItem $item) use ($items, $record): bool {
            $visited = [];
            while ($item) {
                if ($item->id === $record?->id || isset($visited[$item->id])) {
                    return false;
                }
                $visited[$item->id] = true;
                $item = $items->get($item->parent_id);
            }

            return true;
        })->pluck('title', 'id')->all();
    }
}
