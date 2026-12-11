<?php

namespace App\Filament\Resources\Retreats;

use App\Filament\Resources\Retreats\Pages\CreateRetreat;
use App\Filament\Resources\Retreats\Pages\EditRetreat;
use App\Filament\Resources\Retreats\Pages\ListRetreats;
use App\Filament\Resources\Retreats\Schemas\RetreatForm;
use App\Filament\Resources\Retreats\Tables\RetreatsTable;
use App\Models\Retreat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RetreatResource extends Resource
{
    protected static ?string $model = Retreat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RetreatForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RetreatsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRetreats::route('/'),
            'create' => CreateRetreat::route('/create'),
            'edit' => EditRetreat::route('/{record}/edit'),
        ];
    }
}
