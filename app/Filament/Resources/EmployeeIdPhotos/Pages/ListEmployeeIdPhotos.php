<?php

namespace App\Filament\Resources\EmployeeIdPhotos\Pages;

use App\Filament\Resources\EmployeeIdPhotos\EmployeeIdPhotoResource;
use App\Models\EmployeeIdPhoto;
use App\Support\TabCountCache;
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
        $counts = TabCountCache::remember('employee_id_photos', function (): array {
            $agg = EmployeeIdPhoto::query()
                ->leftJoin('employees', 'employee_id_photos.employee_code', '=', 'employees.employee_code')
                ->selectRaw("
                    COUNT(*) as total_cnt,
                    SUM(CASE WHEN employees.employee_status = 'Active' THEN 1 ELSE 0 END) as active_cnt,
                    SUM(CASE WHEN employees.employee_status = 'Active' AND (employee_id_photos.photo_path IS NULL OR employee_id_photos.photo_path = '') THEN 1 ELSE 0 END) as missing_cnt,
                    SUM(CASE WHEN employee_id_photos.photo_path IS NOT NULL AND employee_id_photos.photo_path != '' THEN 1 ELSE 0 END) as uploaded_cnt
                ")
                ->first();

            return [
                'active' => (int) ($agg->active_cnt ?? 0),
                'missing' => (int) ($agg->missing_cnt ?? 0),
                'uploaded' => (int) ($agg->uploaded_cnt ?? 0),
                'all' => (int) ($agg->total_cnt ?? 0),
            ];
        });

        return [
            'active' => Tab::make('Active Employees')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active')))
                ->badge($counts['active']),
            'missing' => Tab::make('Missing Photo')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', 'Active'))
                    ->where(function (Builder $inner): void {
                        $inner->whereNull('photo_path')->orWhere('photo_path', '');
                    }))
                ->badge($counts['missing'])
                ->badgeColor('warning'),
            'uploaded' => Tab::make('Uploaded')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereNotNull('photo_path')
                    ->where('photo_path', '!=', ''))
                ->badge($counts['uploaded'])
                ->badgeColor('success'),
            'all' => Tab::make('All Employees')
                ->badge($counts['all']),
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
