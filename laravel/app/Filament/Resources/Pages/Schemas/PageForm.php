<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\SiteContent;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                Select::make('journal_posts')
                    ->label('Journal articles shown on homepage')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Post::where('status', 'published')
                        ->orderByDesc('published_at')->orderBy('id')
                        ->pluck('title', 'id')->all())
                    ->default(fn (): array => self::journalPostIds())
                    ->afterStateHydrated(fn (Set $set): mixed => $set('journal_posts', self::journalPostIds()))
                    ->visible(fn (?Page $record): bool => $record?->slug === 'home-journal')
                    ->maxItems(3)
                    ->helperText('Choose up to 3 published articles to feature in the homepage Journal section, in the order shown. Leave empty to show the latest 3 published articles.')
                    ->columnSpanFull(),
                Select::make('immersive_background')
                    ->label('Background image from Media Library')
                    ->options(fn (): array => Media::query()->orderBy('filename')->get()
                        ->mapWithKeys(fn (Media $media): array => [
                            $media->path => trim(($media->filename ?: $media->path).($media->collection ? ' — '.$media->collection : '')),
                        ])->all())
                    ->searchable()
                    ->placeholder('Select a media file…')
                    ->afterStateHydrated(function (Get $get, Set $set): void {
                        $current = self::backgroundFromBody(is_string($get('body')) ? $get('body') : '');
                        $set('immersive_background', $current && Media::where('path', $current)->exists() ? $current : null);
                    })
                    ->visible(fn (?Page $record): bool => $record?->slug === 'home-immersive')
                    ->helperText('Choose a Media Library image to replace the background image of the “More Than Yoga. A Journey Within.” section. Leave empty to keep the current background, which you can also change in the Body (HTML) above.')
                    ->columnSpanFull(),
                TextInput::make('seo_title'),
                Textarea::make('seo_description')
                    ->columnSpanFull(),
                ContentFields::status(),
            ]);
    }

    /**
     * @return array<int, int>
     */
    private static function journalPostIds(): array
    {
        $setting = Setting::where('key', 'home_journal_post_ids')->first();
        $ids = $setting ? json_decode($setting->value ?? '', true) : null;

        if (! is_array($ids)) {
            return [];
        }

        $ids = collect($ids)->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)->unique()->all();
        $published = Post::where('status', 'published')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->filter(fn (int $id): bool => $published->has($id))->values()->all();
    }

    private static function backgroundFromBody(string $body): ?string
    {
        if (! preg_match('/<img[^>]+src="([^"]+)"/i', $body, $matches)) {
            return null;
        }

        $src = $matches[1];

        if (str_starts_with($src, '/storage/')) {
            return substr($src, strlen('/storage/')) ?: null;
        }

        return ltrim($src, '/') ?: null;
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
