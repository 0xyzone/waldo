<?php

namespace App\Filament\Resources\IdCardTemplates\Tables;

use App\Filament\Pages\GenerateIdCards;
use App\Filament\Resources\IdCardTemplates\IdCardTemplateResource;
use App\Models\IdCardTemplate;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IdCardTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('is_default', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Template Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (IdCardTemplate $record): ?string => $record->description),

                TextColumn::make('dimensions')
                    ->label('Card Size & Print Spec')
                    ->state(function (IdCardTemplate $record): string {
                        $w = rtrim(rtrim((string) $record->width_mm, '0'), '.');
                        $h = rtrim(rtrim((string) $record->height_mm, '0'), '.');
                        $orient = ucfirst((string) $record->orientation);
                        $trimW = $record->getTrimWidthPx();
                        $trimH = $record->getTrimHeightPx();

                        return "{$w} × {$h} mm • {$orient} ({$trimW}×{$trimH}px @ {$record->dpi} DPI)";
                    })
                    ->badge()
                    ->color('info'),

                TextColumn::make('background_type')
                    ->label('Background')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'image' => 'Uploaded Artwork',
                        'gradient' => 'Gradient',
                        default => 'Solid Color',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'image' => 'success',
                        'gradient' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('layers_count')
                    ->label('Layers')
                    ->state(fn (IdCardTemplate $record): int => is_array($record->layers) ? count($record->layers) : 0)
                    ->badge()
                    ->color('gray'),

                IconColumn::make('is_default')
                    ->label('Default')
                    ->boolean()
                    ->trueIcon(Heroicon::SolidStar)
                    ->falseIcon(Heroicon::OutlinedStar)
                    ->trueColor('warning')
                    ->falseColor('gray'),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->label('Last Edited')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('orientation')
                    ->options([
                        'portrait' => 'Portrait',
                        'landscape' => 'Landscape',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Active Status')
                    ->placeholder('All Templates')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Design in Studio')
                    ->icon(Heroicon::OutlinedPaintBrush),

                Action::make('generate')
                    ->label('Generate Cards')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (IdCardTemplate $record): bool => (bool) $record->is_active && GenerateIdCards::canAccess())
                    ->url(fn (IdCardTemplate $record): string => GenerateIdCards::getUrl(['template_id' => $record->id])),

                Action::make('setDefault')
                    ->label('Set Default')
                    ->icon(Heroicon::OutlinedStar)
                    ->color('warning')
                    ->visible(fn (IdCardTemplate $record): bool => ! $record->is_default && IdCardTemplateResource::canEdit($record))
                    ->action(function (IdCardTemplate $record): void {
                        $record->update(['is_default' => true]);

                        Notification::make()
                            ->title('Default Template Updated')
                            ->body("'{$record->name}' is now the default ID card template.")
                            ->success()
                            ->send();
                    }),

                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->visible(fn (): bool => IdCardTemplateResource::canCreate())
                    ->action(function (IdCardTemplate $record): void {
                        $copyBgPath = null;
                        $origBg = is_string($record->background_image_path) ? ltrim(trim($record->background_image_path), '/') : '';
                        if ($origBg !== '' && Storage::disk(IdCardTemplate::ARTWORK_DISK)->exists($origBg)) {
                            $ext = pathinfo($origBg, PATHINFO_EXTENSION) ?: 'png';
                            $copyBgPath = IdCardTemplate::ARTWORK_DIRECTORY.'/backgrounds/'.Str::uuid().'.'.$ext;
                            Storage::disk(IdCardTemplate::ARTWORK_DISK)->copy($origBg, $copyBgPath);
                        }

                        $copy = $record->replicate(['created_by', 'updated_by', 'created_at', 'updated_at']);
                        $copy->name = $record->name.' (Copy)';
                        $copy->is_default = false;
                        $copy->background_image_path = $copyBgPath;
                        $copy->save();

                        Notification::make()
                            ->title('Template Duplicated')
                            ->body("Created '{$copy->name}'.")
                            ->success()
                            ->send();
                    }),

                DeleteAction::make()
                    ->slideOver(false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
