<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Setting;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('journal_posts', $data) && $this->getRecord()->getAttribute('slug') === 'home-journal') {
            $ids = collect($data['journal_posts'] ?? [])
                ->map(fn (mixed $id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->take(3)
                ->values()
                ->all();

            Setting::updateOrCreate(
                ['key' => 'home_journal_post_ids'],
                ['value' => json_encode($ids)],
            );
        }

        if (array_key_exists('immersive_background', $data) && $this->getRecord()->getAttribute('slug') === 'home-immersive' && is_string($data['immersive_background']) && $data['immersive_background'] !== '') {
            $data['body'] = preg_replace(
                '/(<img[^>]+src=")[^"]*(")/i',
                '$1/storage/'.$data['immersive_background'].'$2',
                is_string($data['body'] ?? null) ? $data['body'] : '',
                1,
            );
        }

        unset($data['journal_posts'], $data['immersive_background']);

        return $data;
    }
}
