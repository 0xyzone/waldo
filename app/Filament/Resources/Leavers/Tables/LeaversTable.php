<?php

namespace App\Filament\Resources\Leavers\Tables;

use App\Filament\Actions\CreateRecordLetterAction;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leaver;
use App\Models\User;
use App\Services\LeaverExportService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LeaversTable
{
    private static function isHrOrSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(['super_admin', 'HR']);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'employee.department',
                'employee.designation',
            ]))
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('employee_id')
                            ->label('Employee Code')
                            ->fontFamily('mono')
                            ->copyable()
                            ->searchable()
                            ->sortable()
                            ->color('primary')
                            ->badge()
                            ->grow(false),
                        TextColumn::make('offboarded')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => $state ? 'Offboarded' : 'Pending Offboard')
                            ->color(fn ($state): string => $state ? 'success' : 'warning')
                            ->alignEnd()
                            ->grow(false),
                    ])->extraAttributes(['class' => 'flex items-center justify-between gap-2']),
                    Stack::make([
                        TextColumn::make('employee.name')
                            ->weight('bold')
                            ->size('lg')
                            ->wrap()
                            ->searchable()
                            ->sortable()
                            ->copyable(),
                        Split::make([
                            TextColumn::make('employee.department.name')
                                ->icon('heroicon-m-building-office-2')
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm')
                                ->wrap()
                                ->sortable(),
                            TextColumn::make('employee.designation.name')
                                ->icon('heroicon-m-briefcase')
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm')
                                ->wrap()
                                ->sortable(),
                        ])->extraAttributes(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-1']),
                        Split::make([
                            TextColumn::make('leaving_date')
                                ->icon('heroicon-m-calendar')
                                ->iconColor('primary')
                                ->color('gray')
                                ->size('sm')
                                ->date()
                                ->formatStateUsing(fn ($state): string => $state ? 'Leaving: '.Carbon::parse($state)->format('M j, Y') : 'Leaving: —')
                                ->sortable(),
                            SelectColumn::make('status')
                                ->options([
                                    'pending' => 'Pending',
                                    'cleared' => 'Cleared',
                                    'cancelled' => 'Cancelled',
                                ])
                                ->disabled(fn (Leaver $record) => Gate::denies('update', $record))
                                ->extraAttributes(['class' => 'w-32 max-w-full'])
                                ->grow(false),
                        ])->extraAttributes(['class' => 'flex flex-wrap items-center justify-between gap-2 pt-1']),
                    ])->extraAttributes(['class' => 'my-3 space-y-1.5']),
                    Split::make([
                        TextColumn::make('hold_salary')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => $state ? 'Salary: Hold' : 'Salary: Release')
                            ->color(fn ($state): string => $state ? 'danger' : 'success')
                            ->grow(false),
                        TextColumn::make('hold_tips')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => $state ? 'Tips: Hold' : 'Tips: Release')
                            ->color(fn ($state): string => $state ? 'danger' : 'success')
                            ->visible(fn (): bool => self::isHrOrSuperAdmin())
                            ->grow(false),
                        TextColumn::make('publish_cl')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => $state ? 'CL: Publish' : 'CL: Hold')
                            ->color(fn ($state): string => $state ? 'success' : 'danger')
                            ->grow(false),
                    ])->extraAttributes(['class' => 'flex flex-wrap gap-1.5']),
                    TextColumn::make('remarks')
                        ->icon('heroicon-m-chat-bubble-left-ellipsis')
                        ->iconColor('gray')
                        ->color('gray')
                        ->size('sm')
                        ->limit(70)
                        ->wrap()
                        ->tooltip(fn ($state) => $state)
                        ->placeholder('No remarks')
                        ->sortable()
                        ->extraAttributes(['class' => 'mt-2.5 pt-2.5 border-t border-gray-200/70 dark:border-white/[0.08]']),
                ])->extraAttributes(['class' => 'min-w-0 overflow-hidden']),
            ])
            ->contentGrid([
                'default' => 1,
                'sm' => 2,
                'xl' => 3,
            ])
            ->paginationPageOptions([6, 12, 24, 30, 60])
            ->defaultSort('id', 'desc')
            ->recordClasses(fn (Leaver $record) => match (strtolower((string) $record->status)) {
                'cleared' => 'bg-emerald-50/90 dark:bg-emerald-950/60 border-emerald-300 dark:border-emerald-800',
                'cancelled' => 'bg-slate-100/90 dark:bg-slate-800/60 border-slate-300 dark:border-slate-700',
                default => null,
            })
            ->filters([
                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn () => Department::pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $query, $deptId) => $query->whereHas('employee', fn (Builder $q) => $q->where('department_id', $deptId))
                        );
                    })
                    ->searchable()
                    ->preload(),
                SelectFilter::make('designation_id')
                    ->label('Designation')
                    ->options(fn () => Designation::pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $query, $desigId) => $query->whereHas('employee', fn (Builder $q) => $q->where('designation_id', $desigId))
                        );
                    })
                    ->searchable()
                    ->preload(),
                Filter::make('leaving_date')
                    ->form([
                        DatePicker::make('leaving_date_from')
                            ->label('Leaving From')
                            ->native(false),
                        DatePicker::make('leaving_date_to')
                            ->label('Leaving To')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['leaving_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('leaving_date', '>=', $date)
                            )
                            ->when(
                                $data['leaving_date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('leaving_date', '<=', $date)
                            );
                    }),
                Filter::make('leaving_month_year')
                    ->label('Leaving Month & Year')
                    ->form([
                        Select::make('month')
                            ->label('Month')
                            ->options([
                                1 => 'January',
                                2 => 'February',
                                3 => 'March',
                                4 => 'April',
                                5 => 'May',
                                6 => 'June',
                                7 => 'July',
                                8 => 'August',
                                9 => 'September',
                                10 => 'October',
                                11 => 'November',
                                12 => 'December',
                            ])
                            ->native(false),
                        Select::make('year')
                            ->label('Year')
                            ->options(array_combine(range(now()->year + 1, 2020), range(now()->year + 1, 2020)))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['month'] ?? null, fn (Builder $q, $m) => $q->whereMonth('leaving_date', $m))
                            ->when($data['year'] ?? null, fn (Builder $q, $y) => $q->whereYear('leaving_date', $y));
                    }),
                TernaryFilter::make('hold_salary')
                    ->label('Hold Salary')
                    ->placeholder('All Records')
                    ->trueLabel('Salary On Hold')
                    ->falseLabel('Salary Released'),
                TernaryFilter::make('hold_tips')
                    ->label('Hold Tips')
                    ->placeholder('All Records')
                    ->trueLabel('Tips On Hold')
                    ->falseLabel('Tips Released'),
            ])
            ->recordActions([
                CreateRecordLetterAction::make('leaver')
                    ->visible(fn (): bool => self::isHrOrSuperAdmin()),
                Action::make('Offboard')
                    ->button()
                    ->color(fn ($record) => $record->offboarded == true ? 'gray' : 'danger')
                    ->label(fn ($record) => $record->offboarded == true ? 'Offboarded!' : 'Offboard')
                    ->requiresConfirmation()
                    ->disabled(fn ($record) => $record->offboarded)
                    ->visible(fn (): bool => self::isHrOrSuperAdmin())
                    ->action(function ($record) {
                        $record->offboarded = true;
                        $record->save();

                        $employee = Employee::where('employee_code', $record->employee_id)->first();
                        if ($employee) {
                            $employee->employee_status = 'Resigned';
                            $employee->save();
                        }

                        Notification::make()
                            ->title('Leaver Offboarded')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                Action::make('export')
                    ->label('Export Data')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalHeading('Export Filtered Leavers')
                    ->modalDescription('Choose file format and select header columns to include in your report.')
                    ->modalSubmitActionLabel('Download Report')
                    ->form([
                        Radio::make('format')
                            ->label('Export Format')
                            ->options([
                                'xlsx' => 'Excel Spreadsheet (.xlsx) — formatted with row highlight',
                                'csv' => 'CSV File (.csv) — plain text data',
                            ])
                            ->default('xlsx')
                            ->required(),
                        Select::make('filter_month')
                            ->label('Filter Month (Leaving Date)')
                            ->options([
                                '' => 'All Months',
                                1 => 'January',
                                2 => 'February',
                                3 => 'March',
                                4 => 'April',
                                5 => 'May',
                                6 => 'June',
                                7 => 'July',
                                8 => 'August',
                                9 => 'September',
                                10 => 'October',
                                11 => 'November',
                                12 => 'December',
                            ])
                            ->native(false),
                        Select::make('filter_year')
                            ->label('Filter Year (Leaving Date)')
                            ->options(['' => 'All Years'] + array_combine(range(now()->year + 1, 2020), range(now()->year + 1, 2020)))
                            ->native(false),
                        CheckboxList::make('filter_statuses')
                            ->label('Filter by Status (leave all unchecked to include all)')
                            ->options([
                                'pending' => 'Pending',
                                'cleared' => 'Cleared',
                                'cancelled' => 'Cancelled',
                            ])
                            ->columns(3),
                        Toggle::make('apply_styling')
                            ->label('Apply Status Highlight & Formatting (Excel only)')
                            ->default(true),
                        CheckboxList::make('columns')
                            ->label('Select Headers to Include')
                            ->options(LeaverExportService::getAvailableColumns())
                            ->default(array_keys(LeaverExportService::getAvailableColumns()))
                            ->columns(3)
                            ->required()
                            ->bulkToggleable(),
                    ])
                    ->action(function (array $data, HasTable $livewire, LeaverExportService $service) {
                        $query = $livewire
                            ->getFilteredTableQuery()
                            ->with(['employee.department', 'employee.designation']);

                        if (! empty($data['filter_month'])) {
                            $query->whereMonth('leaving_date', $data['filter_month']);
                        }

                        if (! empty($data['filter_year'])) {
                            $query->whereYear('leaving_date', $data['filter_year']);
                        }

                        if (! empty($data['filter_statuses'])) {
                            $query->whereIn('status', $data['filter_statuses']);
                        }

                        $leavers = $query->get();

                        return $service->export(
                            $leavers,
                            $data['columns'] ?? array_keys(LeaverExportService::getAvailableColumns()),
                            $data['format'] ?? 'xlsx',
                            (bool) ($data['apply_styling'] ?? true)
                        );
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
