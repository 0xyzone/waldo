<?php

namespace App\Filament\Resources\PotentialTransfers\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\PotentialTransfers\PotentialTransferResource;
use App\Filament\Resources\PotentialTransfers\Schemas\PotentialTransferForm;
use App\Models\Department;
use App\Models\Designation;
use App\Models\PotentialTransfer;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

class PotentialTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_id')
                    ->label('Employee Code')
                    ->copyable()
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Name')
                    ->copyable()
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('changes')
                    ->label('Proposed Change')
                    ->getStateUsing(function (PotentialTransfer $record): string {
                        $fromDept = e($record->fromDepartment?->name ?? '—');
                        $toDept = e($record->toDepartment?->name ?? '—');
                        $fromDesig = e($record->fromDesignation?->name ?? '—');
                        $toDesig = e($record->toDesignation?->name ?? '—');

                        $parts = [
                            "<span>{$fromDept}</span> <span class=\"text-gray-500\">-&gt;</span> <span class=\"font-medium text-primary-500\">{$toDept}</span>",
                        ];

                        if ($record->from_designation_id !== $record->to_designation_id || $record->to_designation_id !== null) {
                            $parts[] = "<span>{$fromDesig}</span> <span class=\"text-gray-500\">-&gt;</span> <span class=\"font-medium text-primary-500\">{$toDesig}</span>";
                        }

                        return implode(' | ', $parts);
                    })
                    ->html(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => PotentialTransfer::getStatusOptions()[$state ?? ''] ?? (string) $state)
                    ->color(fn (?string $state): string => PotentialTransfer::getStatusColors()[$state ?? ''] ?? 'gray')
                    ->sortable(),
                TextColumn::make('training_start_date')
                    ->label('Training Start')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('expected_transfer_date')
                    ->label('Expected Transfer')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('employeeTransfer.transfer_date')
                    ->label('Actual Transfer')
                    ->date()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('creator.name')
                    ->label('Recorded By')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remarks')
                    ->limit(35)
                    ->placeholder('—')
                    ->tooltip(fn (PotentialTransfer $record): ?string => $record->remarks)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(PotentialTransfer::getStatusOptions())
                    ->native(false),
                Filter::make('department_designation')
                    ->schema([
                        Select::make('to_department_id')
                            ->label('Target Department')
                            ->placeholder('All Departments')
                            ->options(fn (): array => Department::query()->pluck('name', 'id')->toArray())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('to_designation_ids', [])),
                        Select::make('to_designation_ids')
                            ->label('Target Designation')
                            ->placeholder('All Related Designations')
                            ->multiple()
                            ->searchable()
                            ->native(false)
                            ->hidden(fn (Get $get): bool => blank($get('to_department_id')))
                            ->disabled(fn (Get $get): bool => blank($get('to_department_id')))
                            ->options(function (Get $get): array {
                                $deptId = $get('to_department_id');

                                return blank($deptId)
                                    ? []
                                    : PotentialTransferForm::getDesignationOptions((int) $deptId);
                            }),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['to_department_id'] ?? null,
                                fn (Builder $query, $deptId): Builder => $query->where('to_department_id', $deptId)
                            )
                            ->when(
                                ! empty($data['to_designation_ids']),
                                fn (Builder $query): Builder => $query->whereIn('to_designation_id', (array) $data['to_designation_ids'])
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (! empty($data['to_department_id'])) {
                            $dept = Department::find($data['to_department_id']);
                            if ($dept) {
                                $indicators[] = Indicator::make("Target Department: {$dept->name}")
                                    ->removeField('to_department_id');
                            }
                        }

                        if (! empty($data['to_designation_ids'])) {
                            $desigNames = Designation::whereIn('id', (array) $data['to_designation_ids'])
                                ->pluck('name')
                                ->join(', ');

                            if ($desigNames) {
                                $indicators[] = Indicator::make("Target Designations: {$desigNames}")
                                    ->removeField('to_designation_ids');
                            }
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                Action::make('markEligible')
                    ->label('Mark Eligible')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('info')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Mark Employee Eligible')
                    ->modalDescription(fn (PotentialTransfer $record): string => "Confirm {$record->employee?->name} ({$record->employee_id}) completed training and is eligible for transfer to {$record->toDepartment?->name}.")
                    ->visible(fn (PotentialTransfer $record): bool => ! $record->isTransferred()
                        && $record->status !== PotentialTransfer::STATUS_ELIGIBLE
                        && PotentialTransferResource::canShield('MarkEligibility'))
                    ->action(function (PotentialTransfer $record): void {
                        $record->update([
                            'status' => PotentialTransfer::STATUS_ELIGIBLE,
                        ]);

                        Notification::make()
                            ->title('Marked as Eligible')
                            ->body("{$record->employee?->name} ({$record->employee_id}) is now eligible to convert into a transfer.")
                            ->success()
                            ->send();
                    }),
                Action::make('markNotEligible')
                    ->label('Not Eligible')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->button()
                    ->modalHeading('Mark as Not Eligible')
                    ->modalDescription(fn (PotentialTransfer $record): string => "Record {$record->employee?->name} ({$record->employee_id}) as not eligible for the scheduled transfer.")
                    ->schema([
                        Textarea::make('remarks')
                            ->label('Remarks / Reason')
                            ->rows(3)
                            ->default(fn (PotentialTransfer $record): ?string => $record->remarks),
                    ])
                    ->visible(fn (PotentialTransfer $record): bool => ! $record->isTransferred()
                        && $record->status !== PotentialTransfer::STATUS_NOT_ELIGIBLE
                        && PotentialTransferResource::canShield('MarkEligibility'))
                    ->action(function (PotentialTransfer $record, array $data): void {
                        $record->update([
                            'status' => PotentialTransfer::STATUS_NOT_ELIGIBLE,
                            'remarks' => $data['remarks'] ?? $record->remarks,
                        ]);

                        Notification::make()
                            ->title('Marked as Not Eligible')
                            ->body("{$record->employee?->name} ({$record->employee_id}) has been marked as not eligible.")
                            ->warning()
                            ->send();
                    }),
                Action::make('convertToTransfer')
                    ->label('Convert to Transfer')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('success')
                    ->button()
                    ->modalHeading('Convert to Employee Transfer')
                    ->modalDescription(fn (PotentialTransfer $record): string => "Create a formal transfer record for {$record->employee?->name} ({$record->employee_id}).")
                    ->modalWidth('2xl')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                DatePicker::make('transfer_date')
                                    ->label('Effective Transfer Date')
                                    ->native(false)
                                    ->required()
                                    ->default(fn (PotentialTransfer $record): string => $record->expected_transfer_date?->toDateString() ?? now()->toDateString()),
                                Select::make('to_department_id')
                                    ->label('New Department')
                                    ->options(fn (): array => Department::query()->pluck('name', 'id')->toArray())
                                    ->default(fn (PotentialTransfer $record): ?int => $record->to_department_id)
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('to_designation_id', null)),
                                Select::make('to_designation_id')
                                    ->label('New Designation')
                                    ->options(fn (Get $get): array => PotentialTransferForm::getDesignationOptions(
                                        filled($get('to_department_id')) ? (int) $get('to_department_id') : null
                                    ))
                                    ->default(fn (PotentialTransfer $record): ?int => $record->to_designation_id)
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                            ]),
                        Textarea::make('remarks')
                            ->label('Transfer Remarks')
                            ->rows(3)
                            ->default(fn (PotentialTransfer $record): ?string => $record->remarks),
                    ])
                    ->visible(fn (PotentialTransfer $record): bool => $record->status === PotentialTransfer::STATUS_ELIGIBLE
                        && ! $record->isTransferred()
                        && PotentialTransferResource::canShield('ConvertToTransfer'))
                    ->action(function (PotentialTransfer $record, array $data): void {
                        try {
                            $transfer = $record->convertToTransfer($data);

                            Notification::make()
                                ->title('Converted to Transfer')
                                ->body("Transfer #{$transfer->id} created for {$record->employee?->name} ({$record->employee_id}).")
                                ->success()
                                ->send();
                        } catch (LogicException $e) {
                            Notification::make()
                                ->title('Already Transferred')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                ViewAction::make()
                    ->modalWidth('4xl')
                    ->visible(fn (PotentialTransfer $record): bool => $record->isTransferred()),
                EditAction::make()
                    ->modalWidth('4xl')
                    ->visible(fn (PotentialTransfer $record): bool => ! $record->isTransferred()),
                DeleteAction::make()
                    ->visible(fn (PotentialTransfer $record): bool => ! $record->isTransferred()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (Collection $records): void {
                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if ($record instanceof PotentialTransfer && $record->isTransferred()) {
                                    $skipped++;

                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            Notification::make()
                                ->title($deleted > 0 ? 'Selected Records Deleted' : 'No Records Deleted')
                                ->body($skipped > 0
                                    ? "Deleted {$deleted} record(s); skipped {$skipped} already-transferred record(s)."
                                    : "Deleted {$deleted} record(s).")
                                ->color($skipped > 0 ? 'warning' : 'success')
                                ->send();
                        }),
                ]),
            ]);
    }
}
