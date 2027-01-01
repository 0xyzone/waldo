<?php

namespace App\Filament\Resources\IdCardPrintReports\Pages;

use App\Filament\Resources\IdCardPrintReports\IdCardPrintReportResource;
use App\Models\IdCardPrintReport;
use App\Models\IdCardReprintQueueItem;
use App\Services\IdCardBatchExceptionService;
use App\Services\IdCardPrintProcessingService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class ListIdCardPrintReports extends ListRecords
{
    protected static string $resource = IdCardPrintReportResource::class;

    protected string $view = 'filament.resources.id-card-print-reports.pages.list-id-card-print-reports';

    private bool $shouldPullReprintsOnCreate = false;

    public function getQueuedReprintCountProperty(): int
    {
        return IdCardReprintQueueItem::query()->queued()->count();
    }

    public function getQueuedDamagedCountProperty(): int
    {
        return IdCardReprintQueueItem::query()
            ->queued()
            ->where('reason_type', IdCardReprintQueueItem::REASON_DAMAGED)
            ->count();
    }

    public function getQueuedInfoUpdatedCountProperty(): int
    {
        return IdCardReprintQueueItem::query()
            ->queued()
            ->where('reason_type', '!=', IdCardReprintQueueItem::REASON_DAMAGED)
            ->count();
    }

    public function inspectReprintQueueAction(): Action
    {
        return Action::make('inspectReprintQueue')
            ->label('Next Batch Queue')
            ->modalHeading('Employees Held for Next ID Card Print Batch')
            ->modalDescription('Employees listed here were marked Damaged or Reprint Queued (Promoted / Info Updated) in earlier batches. Start a new batch or open an active batch to pull them in with fresh Directory details.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalWidth('4xl')
            ->modalContent(fn (): View => view('filament.components.id-card-reprint-queue-modal', [
                'items' => IdCardReprintQueueItem::query()
                    ->queued()
                    ->with(['employee.department', 'employee.designation', 'sourceReport:id,title'])
                    ->orderByDesc('queued_at')
                    ->orderByDesc('id')
                    ->get(),
            ]));
    }

    public function removeQueuedReprint(int $queueItemId): void
    {
        $item = IdCardReprintQueueItem::query()->queued()->find($queueItemId);
        if (! $item instanceof IdCardReprintQueueItem) {
            return;
        }

        $item->update([
            'status' => IdCardReprintQueueItem::STATUS_CANCELLED,
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        Notification::make()
            ->title('Removed from Reprint Queue')
            ->body("Dismissed {$item->employee_name} ({$item->employee_code}) from Next Batch Queue.")
            ->info()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewReprintQueue')
                ->label('Reprint Queue')
                ->icon('heroicon-m-queue-list')
                ->color('warning')
                ->badge(fn (): ?string => ($c = $this->queuedReprintCount) > 0 ? (string) $c : null)
                ->badgeColor('danger')
                ->visible(fn (): bool => $this->queuedReprintCount > 0)
                ->action(fn () => $this->mountAction('inspectReprintQueue')),

            CreateAction::make()
                ->modalWidth('6xl')
                ->slideOver()
                ->label('New ID Card Batch')
                ->icon('heroicon-m-plus')
                ->mutateFormDataUsing(function (array $data): array {
                    $this->shouldPullReprintsOnCreate = (bool) ($data['include_reprint_queue'] ?? false);
                    unset($data['include_reprint_queue']);
                    $data['created_by'] = Auth::id();

                    return $data;
                })
                ->after(function (IdCardPrintReport $record) {
                    $messages = [];

                    if ($record->csv_file_path) {
                        try {
                            $count = app(IdCardPrintProcessingService::class)->processUploadedFile($record);
                            $messages[] = "Matched {$count} employee(s) from CSV.";
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('CSV Processing Notice')
                                ->body('Batch created, but error processing CSV: '.$e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }

                    if ($this->shouldPullReprintsOnCreate) {
                        $pull = app(IdCardBatchExceptionService::class)->pullQueuedReprintsIntoBatch(
                            targetReport: $record,
                            actorId: Auth::id(),
                        );

                        if ($pull['added'] > 0) {
                            $messages[] = "Added {$pull['added']} queued reprint(s) with fresh Directory info.";
                        }
                        if ($pull['skipped_separated'] > 0) {
                            $messages[] = "Auto-cancelled {$pull['skipped_separated']} left/terminated employee(s).";
                        }
                    }

                    if ($messages !== []) {
                        Notification::make()
                            ->title('ID Card Batch Ready')
                            ->body(implode(' ', $messages))
                            ->success()
                            ->send();
                    }
                }),
        ];
    }
}
