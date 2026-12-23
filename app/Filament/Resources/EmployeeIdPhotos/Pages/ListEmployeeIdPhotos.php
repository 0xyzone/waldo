<?php

namespace App\Filament\Resources\EmployeeIdPhotos\Pages;

use App\Filament\Resources\EmployeeIdPhotos\EmployeeIdPhotoResource;
use App\Models\EmployeeIdPhoto;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListEmployeeIdPhotos extends ListRecords
{
    protected static string $resource = EmployeeIdPhotoResource::class;

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Active Employees')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active')))
                ->badge(EmployeeIdPhoto::query()->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active'))->count()),
            'missing' => Tab::make('Missing Photo')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active'))
                    ->where(function (Builder $inner): void {
                        $inner->whereNull('photo_path')->orWhere('photo_path', '');
                    }))
                ->badge(EmployeeIdPhoto::query()
                    ->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active'))
                    ->where(function (Builder $inner): void {
                        $inner->whereNull('photo_path')->orWhere('photo_path', '');
                    })
                    ->count())
                ->badgeColor('warning'),
            'uploaded' => Tab::make('Uploaded')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNotNull('photo_path')
                    ->where('photo_path', '!=', ''))
                ->badge(EmployeeIdPhoto::query()
                    ->whereNotNull('photo_path')
                    ->where('photo_path', '!=', '')
                    ->count())
                ->badgeColor('success'),
            'all' => Tab::make('All Employees')
                ->badge(EmployeeIdPhoto::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('batchUploadPhotos')
                ->label('Batch Upload Photos')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('primary')
                ->visible(fn (): bool => EmployeeIdPhotoResource::canBatchUpload())
                ->url(fn (): string => EmployeeIdPhotoResource::getUrl('batch-upload')),
        ];
    }
}
