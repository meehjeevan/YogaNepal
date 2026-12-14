<?php

namespace App\Filament\Resources\Retreats\Schemas;

use App\Filament\Resources\Fields\ContentFields;
use App\Models\Media;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class RetreatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                ContentFields::slug(),
                TextInput::make('category'),
                ContentFields::mediaPicker('image'),
                ContentFields::image(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('short_description')
                    ->columnSpanFull(),
                TextInput::make('location'),
                TextInput::make('duration'),
                TextInput::make('price'),
                TextInput::make('currency'),
                TextInput::make('level'),
                Textarea::make('itinerary')
                    ->columnSpanFull(),
                Textarea::make('inclusions')
                    ->columnSpanFull(),
                Toggle::make('featured')
                    ->required(),
                TextInput::make('display_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                ContentFields::status(),
                Textarea::make('body')->label('Additional detail (HTML)')->rows(8)->columnSpanFull(),
                Section::make('Retreat Images')
                    ->description('Choose Media Library images for the “Retreat Images” gallery shown on this retreat page. Saving replaces the gallery images in the Additional detail (HTML) above, in order. Leave a slot empty to keep its current image.')
                    ->schema([
                        ContentFields::mediaSelect('gallery_image_1', 'Retreat image 1')
                            ->afterStateHydrated(self::galleryHydration(1)),
                        ContentFields::mediaSelect('gallery_image_2', 'Retreat image 2')
                            ->afterStateHydrated(self::galleryHydration(2)),
                        ContentFields::mediaSelect('gallery_image_3', 'Retreat image 3')
                            ->afterStateHydrated(self::galleryHydration(3)),
                        ContentFields::mediaSelect('gallery_image_4', 'Retreat image 4')
                            ->afterStateHydrated(self::galleryHydration(4)),
                    ])
                    ->columnSpanFull(),
                TextInput::make('image_alt')->maxLength(255),
                TextInput::make('seo_title')->maxLength(255),
                Textarea::make('seo_description')->columnSpanFull(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyGalleryImages(array $data): array
    {
        $body = is_string($data['body'] ?? null) ? $data['body'] : '';
        $index = 0;
        $replaced = preg_replace_callback(
            '/(<figure\b[^>]*>.*?<img[^>]+src=")[^"]*(")/is',
            function (array $matches) use (&$index, $data): string {
                $index++;
                $path = $data['gallery_image_'.$index] ?? null;

                return is_string($path) && $path !== '' ? $matches[1].'/storage/'.$path.$matches[2] : $matches[0];
            },
            $body,
        );

        if (is_string($replaced)) {
            $data['body'] = $replaced;
        }

        unset($data['gallery_image_1'], $data['gallery_image_2'], $data['gallery_image_3'], $data['gallery_image_4']);

        return $data;
    }

    private static function galleryHydration(int $position): Closure
    {
        return function (Get $get, Set $set) use ($position): void {
            $current = self::galleryImage(is_string($get('body')) ? $get('body') : '', $position);
            $set('gallery_image_'.$position, $current && Media::where('path', $current)->exists() ? $current : null);
        };
    }

    private static function galleryImage(string $body, int $position): ?string
    {
        if (! preg_match_all('/<figure\b[^>]*>.*?<img[^>]+src="([^"]+)"/is', $body, $matches)) {
            return null;
        }

        $src = $matches[1][$position - 1] ?? null;

        if (! is_string($src) || $src === '') {
            return null;
        }

        if (str_starts_with($src, '/storage/')) {
            $path = substr($src, strlen('/storage/'));

            return $path !== '' ? $path : null;
        }

        $path = ltrim($src, '/');

        return $path !== '' ? $path : null;
    }
}
