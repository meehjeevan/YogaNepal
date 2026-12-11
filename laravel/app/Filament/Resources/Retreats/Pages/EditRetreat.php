<?php

namespace App\Filament\Resources\Retreats\Pages;

use App\Filament\Resources\Retreats\RetreatResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRetreat extends EditRecord
{
    protected static string $resource = RetreatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
