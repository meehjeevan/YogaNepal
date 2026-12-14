<?php

namespace App\Filament\Resources\NavigationItems\Pages;

use App\Filament\Resources\NavigationItems\NavigationItemResource;
use App\Support\SiteContent;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNavigationItem extends EditRecord
{
    protected static string $resource = NavigationItemResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($data['location'] === 'header' && $data['target_type'] !== 'group') {
            $data['target_url'] = $data['target_type'] === 'anchor'
                ? $data['target_url']
                : app(SiteContent::class)->headerAnchor($this->getRecord());
            $data['target_type'] = 'anchor';
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
