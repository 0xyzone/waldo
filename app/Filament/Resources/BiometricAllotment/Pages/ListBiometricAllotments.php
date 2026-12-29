<?php

namespace App\Filament\Resources\BiometricAllotment\Pages;

use App\Filament\Resources\BiometricAllotment\BiometricAllotmentResource;
use App\Models\BiometricAllotment;
use App\Services\BiometricSheetsService;
use App\Support\TabCountCache;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListBiometricAllotments extends ListRecords
{
    protected static string $resource = BiometricAllotmentResource::class;

    public function getTabs(): array
    {
        $counts = TabCountCache::remember('biometric_allotments', function (): array {
            $byStatus = BiometricAllotment::query()
                ->selectRaw('status, COUNT(*) as cnt')
                ->groupBy('status')
                ->pluck('cnt', 'status')
                ->all();

            return [
                'all' => array_sum($byStatus),
                'by_status' => $byStatus,
            ];
        });

        $s = $counts['by_status'];

        return [
            'all' => Tab::make('All')
                ->badge((int) $counts['all']),
            'not_done_yet' => Tab::make('Not Done Yet')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Not Done Yet'))
                ->badge((int) ($s['Not Done Yet'] ?? 0)),
            'done' => Tab::make('Done')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Done'))
                ->badge((int) ($s['Done'] ?? 0)),
            'left_job' => Tab::make('Left Job')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Left Job'))
                ->badge((int) ($s['Left Job'] ?? 0)),
            'bio_not_required' => Tab::make('Bio Not Required')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Bio Not Required'))
                ->badge((int) ($s['Bio Not Required'] ?? 0)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin', 'IT']))
                ->label('Sync Biometrics')
                ->color('success')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('Sync Biometrics with Google Sheet')
                ->modalDescription('This will sync data bidirectionally between the app and Google Sheet. Data will be pulled from Sheet to App and new app records will be pushed to Sheet.')
                ->action(function (BiometricSheetsService $syncService): void {
                    try {
                        $res = $syncService->sync();
                        $pulled = $res['pulled'] ?? 0;
                        $pushed = $res['pushed'] ?? 0;

                        Notification::make()
                            ->title('Sync Completed')
                            ->body("Successfully synced! Pulled {$pulled} record(s) from Google Sheet and pushed {$pushed} record(s) to Google Sheet.")
                            ->success()
                            ->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Sync Failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            CreateAction::make()
                ->preserveFormDataWhenCreatingAnother([
                    'department_id',
                    'shift',
                    'join_date',
                ])
                ->after(function ($record) {
                    $record->status = 'Not Done Yet';
                    $record->save();
                }),
            Action::make('Visit Sheet')
                ->visible(fn () => Auth::user()->hasRole(['super_admin', 'HR', 'HR Admin', 'IT']))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url('https://docs.google.com/spreadsheets/d/15yIpkm8tXifnXvhPC1kw8GCxO2aWzl12NNKswqJ_fts/edit?gid=1421637106#gid=1421637106', true)
                ->openUrlInNewTab(),
        ];
    }
}
