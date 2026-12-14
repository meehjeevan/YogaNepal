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
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    $set('parent_id', null);
                    $set('footer_group', null);
                    $set('target_type', $state === 'header' ? 'anchor' : 'page');
                    $set('target_url', null);
                })
                ->disabled(fn (?NavigationItem $record): bool => $record?->children()->exists() ?? false),
            Select::make('footer_group')->options(['explore' => 'Explore', 'more' => 'More', 'legal' => 'Legal'])
                ->visible(fn (Get $get): bool => $get('location') === 'footer')
                ->required(fn (Get $get): bool => $get('location') === 'footer'),
            Select::make('parent_id')->label('Parent dropdown')
                ->options(fn (?NavigationItem $record): array => self::parents($record))
                ->helperText('Leave blank for a top-level menu item. Nested items show their full menu path.')
                ->searchable()->visible(fn (Get $get): bool => $get('location') === 'header')
                ->rule(fn (?NavigationItem $record, Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record, $get): void {
                    if (! $value) {
                        return;
                    }

                    if (! array_key_exists($value, self::parents($record))) {
                        $fail('Choose a header item that is outside this item’s own branch.');
                    } elseif (self::willShow($get) && ! array_key_exists($value, self::parents($record, publishedOnly: true))) {
                        $fail('Publish the parent menu and turn on Visible for every item in its path first.');
                    }
                }),
            Select::make('target_type')
                ->options(fn (Get $get): array => $get('location') === 'header'
                    ? ['anchor' => 'Homepage section', 'group' => 'Dropdown heading']
                    : ['page' => 'Website page', 'anchor' => 'Homepage section', 'url' => 'External link', 'group' => 'Dropdown heading'])
                ->default('anchor')->required()->live(),
            TextInput::make('target_url')->label('Destination')
                ->placeholder(fn (Get $get): string => $get('target_type') === 'anchor' ? '#about' : 'about.html or https://example.com')
                ->helperText(fn (Get $get): ?string => match ($get('target_type')) {
                    'anchor' => 'Choose a published homepage section or card. Type # to see suggestions.',
                    'page' => 'Choose a published page or enter its path, such as programs/sound-healing.html.',
                    default => null,
                })
                ->datalist(fn (Get $get): ?array => match ($get('target_type')) {
                    'page' => array_keys(app(SiteContent::class)->publishedTargets()),
                    'anchor' => array_keys(app(SiteContent::class)->homepageAnchors()),
                    default => null,
                })
                ->visible(fn (Get $get): bool => $get('target_type') !== 'group')
                ->required(fn (Get $get): bool => $get('target_type') !== 'group')
                ->trim()->maxLength(255)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $type = $get('target_type');
                    $link = is_string($value) ? SiteContent::link($value) : null;
                    $valid = match ($type) {
                        'page' => $link && ! preg_match('~^(#|https?://)~i', $value),
                        'anchor' => $link && str_starts_with($link, '#'),
                        'url' => $link && preg_match('~^https?://~i', $value),
                        default => false,
                    };
                    if (! $valid) {
                        $fail('Enter a destination that matches the selected link type.');

                        return;
                    }

                    if (self::willShow($get)) {
                        $site = app(SiteContent::class);
                        if ($type === 'page' && ! isset($site->publishedTargets()[SiteContent::pagePath($value)])) {
                            $fail('This page is missing or unpublished. Publish the destination first or choose a published page.');
                        } elseif ($type === 'anchor' && ! isset($site->homepageAnchors()[$value])) {
                            $fail('Choose a section that appears on the published homepage.');
                        }
                    }
                }),
            TextInput::make('home_target')->label('Homepage section (optional)')
                ->visible(fn (Get $get): bool => $get('location') === 'footer')
                ->helperText('Leave blank if this link should open the destination from the homepage too.')
                ->datalist(fn (): array => array_keys(app(SiteContent::class)->homepageAnchors()))
                ->placeholder('#about')->trim()->regex('/^#[a-z0-9_-]+$/iD')->maxLength(255)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if (self::willShow($get) && is_string($value) && ! isset(app(SiteContent::class)->homepageAnchors()[$value])) {
                        $fail('Choose a published homepage section or leave this field blank.');
                    }
                }),
            TextInput::make('display_order')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('visible')->default(true),
            ContentFields::status(),
        ]);
    }

    private static function willShow(Get $get): bool
    {
        return $get('status') === 'published' && (bool) $get('visible');
    }

    private static function parents(?NavigationItem $record, bool $publishedOnly = false): array
    {
        $items = NavigationItem::where('location', 'header')->get(['id', 'title', 'parent_id', 'status', 'visible'])->keyBy('id');
        $options = [];

        foreach ($items as $id => $item) {
            $branch = [];
            while ($item) {
                if ($item->id === $record?->id || isset($branch[$item->id])
                    || ($publishedOnly && ($item->status !== 'published' || ! $item->visible))) {
                    continue 2;
                }
                $branch[$item->id] = $item->title;
                $item = $items->get($item->parent_id);
            }

            $options[$id] = implode(' / ', array_reverse($branch));
        }

        return $options;
    }
}
