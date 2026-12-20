<?php

namespace App\Filament\Resources\PanelNotices\Tables;

use App\Models\PanelNotice;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PanelNoticesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('badge_label')
                    ->label('Badge')
                    ->badge()
                    ->color(fn (PanelNotice $record): string => match ($record->style) {
                        PanelNotice::STYLE_SUCCESS => 'success',
                        PanelNotice::STYLE_WARNING => 'warning',
                        PanelNotice::STYLE_DANGER => 'danger',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Notice')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PanelNotice $record): string => (string) str($record->message)->limit(80))
                    ->wrap(),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->sortable(),
                IconColumn::make('is_dismissible')
                    ->label('Dismissible')
                    ->boolean(),
                TextColumn::make('target_roles')
                    ->label('Audience')
                    ->badge()
                    ->state(fn (PanelNotice $record): array|string => ! empty($record->target_roles) ? $record->target_roles : 'All Users')
                    ->color(fn (PanelNotice $record): string => ! empty($record->target_roles) ? 'primary' : 'gray'),
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('Immediate')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Ends')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('No expiry')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
                SelectFilter::make('style')
                    ->label('Style')
                    ->options(PanelNotice::styleOptions())
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
