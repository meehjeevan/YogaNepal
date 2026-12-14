<?php

namespace App\Filament\Resources\Media\Tables;

use App\Models\Media;
use App\Support\SiteContent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->getStateUsing(fn (Media $record): ?string => str_starts_with($record->path, 'media/') ? $record->path : SiteContent::image($record->path))
                    ->square()
                    ->imageSize(96)
                    ->alt(fn (Media $record): string => $record->alt ?: $record->filename),
                TextColumn::make('filename')
                    ->searchable()
                    ->width('250px')
                    ->lineClamp(1)
                    ->tooltip(fn (Media $record): string => $record->filename)
                    ->extraCellAttributes(['style' => 'max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;']),
                TextColumn::make('path')
                    ->label('Image URL')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => SiteContent::image($state) ?? $state)
                    ->copyable(),
                TextColumn::make('mime_type')
                    ->searchable(),
                TextColumn::make('size')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('alt')
                    ->searchable(),
                TextColumn::make('collection')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
