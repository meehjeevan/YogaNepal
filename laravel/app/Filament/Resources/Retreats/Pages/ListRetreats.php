<?php

namespace App\Filament\Resources\Retreats\Pages;

use App\Filament\Resources\Retreats\RetreatResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRetreats extends ListRecords
{
    protected static string $resource = RetreatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
