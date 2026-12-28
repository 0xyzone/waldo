<?php

namespace App\Filament\Resources\Designations\Pages;

use App\Filament\Resources\Designations\DesignationResource;
use App\Models\Designation;
use App\Support\TabCountCache;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDesignations extends ListRecords
{
    protected static string $resource = DesignationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('designations', function (): array {
            $agg = Designation::query()->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_cnt,
                SUM(CASE WHEN job_description IS NOT NULL AND job_description != '' THEN 1 ELSE 0 END) as has_desc_cnt
            ")->first();

            $total = (int) ($agg->total_cnt ?? 0);
            $hasDesc = (int) ($agg->has_desc_cnt ?? 0);

            return [
                'all' => $total,
                'active' => (int) ($agg->active_cnt ?? 0),
                'inactive' => (int) ($agg->inactive_cnt ?? 0),
                'has_desc' => $hasDesc,
                'no_desc' => $total - $hasDesc,
            ];
        });

        return [
            'all' => Tab::make('All')
                ->badge($counts['all']),
            'is_active' => Tab::make('Is Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge($counts['active'])
                ->badgeColor('success'),
            'is_inactive' => Tab::make('Is Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge($counts['inactive'])
                ->badgeColor('danger'),
            'has_description' => Tab::make('Has Description')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('job_description')->where('job_description', '!=', ''))
                ->badge($counts['has_desc'])
                ->badgeColor('info'),
            'doesnt_have_description' => Tab::make("Doesn't Have Description")
                ->modifyQueryUsing(fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('job_description')->orWhere('job_description', '')))
                ->badge($counts['no_desc'])
                ->badgeColor('gray'),
        ];
    }
}
