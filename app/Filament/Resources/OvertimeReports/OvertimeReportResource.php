<?php

namespace App\Filament\Resources\OvertimeReports;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Forms\Components\CleanTimePicker;
use App\Filament\Resources\OvertimeReports\Pages\CreateOvertimeReport;
use App\Filament\Resources\OvertimeReports\Pages\EditOvertimeReport;
use App\Filament\Resources\OvertimeReports\Pages\ListOvertimeReports;
use App\Filament\Resources\OvertimeReports\Pages\ViewOvertimeReport;
use App\Models\OtBlock;
use App\Models\OvertimeReport;
use App\Models\User;
use App\Services\OvertimeReportService;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class OvertimeReportResource extends Resource
{
    use HasResourceShield;

    public static function getShieldResourcePermissions(): array
    {
        return [
            'EnterOtValues' => 'Enter OT Values in OT Sheet',
            'ViewAllBlocks' => 'View All OT Blocks (Override Block Restriction)',
            'DownloadExcel' => 'Download OT Report Excel',
            'PrintBlockwise' => 'Print Block-wise OT Report',
            'ManageLockdown' => 'Manage OT Lockdown Timer',
            'ValidateHr' => 'Validate OT Report (HR)',
            'RevertHr' => 'Revert HR Validation on OT Report',
            'ValidateFinance' => 'Validate OT Report (Finance)',
            'RevertFinance' => 'Revert Finance Validation on OT Report',
        ];
    }

    protected static ?string $model = OvertimeReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Overtime';

    protected static ?string $navigationLabel = 'OT Monthly Reports';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('month')
                    ->label('Month')
                    ->options(collect(range(1, 12))->mapWithKeys(fn (int $m) => [$m => Carbon::create()->month($m)->format('F')]))
                    ->default(now()->month)
                    ->live()
                    ->required(),
                Select::make('year')
                    ->label('Year')
                    ->options(collect(range(now()->year - 2, now()->year + 1))->mapWithKeys(fn (int $y) => [$y => (string) $y]))
                    ->default(now()->year)
                    ->live()
                    ->required(),
                CleanDatePicker::make('cutoff_date')
                    ->label('Cutoff Date (Optional)')
                    ->helperText('Leave empty for the full calendar month. If set, entries up to this date stay in this report and remaining days carry over to the next month.')
                    ->clearable()
                    ->disabled(fn (?OvertimeReport $record): bool => $record?->isHrValidated() ?? false)
                    ->minDate(fn (Get $get): ?string => filled($get('month')) && filled($get('year'))
                        ? Carbon::create((int) $get('year'), (int) $get('month'), 1)->startOfMonth()->toDateString()
                        : null)
                    ->maxDate(fn (Get $get): ?string => filled($get('month')) && filled($get('year'))
                        ? Carbon::create((int) $get('year'), (int) $get('month'), 1)->endOfMonth()->toDateString()
                        : null)
                    ->rules([
                        fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (blank($value) || blank($get('month')) || blank($get('year'))) {
                                return;
                            }

                            $month = (int) $get('month');
                            $year = (int) $get('year');
                            $parsed = Carbon::parse((string) $value);

                            if ($parsed->month !== $month || $parsed->year !== $year) {
                                $fail('Cutoff date must fall within the selected month and year.');
                            }
                        },
                    ]),
                Textarea::make('notes')
                    ->label('Notes')
                    ->rows(2)
                    ->columnSpanFull(),
                Section::make('Submission Lockdown Timer')
                    ->description('Schedule an automatic deadline after which OT entries and adjustments lock for all users except Super Admin.')
                    ->icon('heroicon-o-clock')
                    ->visible(function (): bool {
                        $user = Auth::user();

                        return $user instanceof User && OvertimeReport::canUserManageLockdown($user);
                    })
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                CleanDatePicker::make('lockdown_date')
                                    ->label('Lockdown Date (Optional)')
                                    ->helperText('Leave empty for no scheduled deadline.')
                                    ->clearable()
                                    ->dehydrated(false)
                                    ->disabled(fn (?OvertimeReport $record): bool => $record?->isHrValidated() ?? false)
                                    ->afterStateHydrated(function (CleanDatePicker $component, ?OvertimeReport $record): void {
                                        $component->state($record?->lockdown_at?->toDateString());
                                    })
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        if (blank($state)) {
                                            $set('lockdown_at', null);
                                            $set('lockdown_set_by', null);
                                            $set('lockdown_time', null);

                                            return;
                                        }

                                        $time = filled($get('lockdown_time')) ? (string) $get('lockdown_time') : '23:59';
                                        $set('lockdown_time', $time);
                                        $set('lockdown_at', Carbon::parse("{$state} {$time}")->format('Y-m-d H:i:s'));
                                        $set('lockdown_set_by', Auth::id());
                                    }),
                                CleanTimePicker::make('lockdown_time')
                                    ->label('Lockdown Time')
                                    ->helperText('Defaults to 23:59 if date is set without a time.')
                                    ->clearable()
                                    ->dehydrated(false)
                                    ->disabled(fn (?OvertimeReport $record): bool => $record?->isHrValidated() ?? false)
                                    ->afterStateHydrated(function (CleanTimePicker $component, ?OvertimeReport $record): void {
                                        $component->state($record?->lockdown_at?->format('H:i'));
                                    })
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $date = $get('lockdown_date');
                                        if (blank($date)) {
                                            $set('lockdown_at', null);
                                            $set('lockdown_set_by', null);

                                            return;
                                        }

                                        $time = filled($state) ? $state : '23:59';
                                        $set('lockdown_at', Carbon::parse("{$date} {$time}")->format('Y-m-d H:i:s'));
                                        $set('lockdown_set_by', Auth::id());
                                    }),
                            ]),
                        Hidden::make('lockdown_at'),
                        Hidden::make('lockdown_set_by'),
                    ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }

    /**
     * @var array<string, array{normal: float, special: float, total: float, employees_count: int}>
     */
    protected static array $periodStatsCache = [];

    /**
     * Compute accurate OT stats (entries + adjustments, respecting user exclusions and block visibility).
     *
     * @return array{normal: float, special: float, total: float, employees_count: int}
     */
    public static function getPeriodStats(OvertimeReport $record): array
    {
        $authUser = Auth::user();
        $user = $authUser instanceof User ? $authUser : null;
        $cacheKey = $record->id.':'.($user?->getKey() ?? 0);

        if (isset(static::$periodStatsCache[$cacheKey])) {
            return static::$periodStatsCache[$cacheKey];
        }

        $excludedEmployeeCodes = $user ? $user->getEffectiveOtExcludedEmployeeCodes() : [];
        $visibleBlockIds = ($user && ! $user->canViewOtherOtBlocks())
            ? OtBlock::accessibleIdsFor($user, requireActive: false)
            : null;
        $unblockedCreatorId = OvertimeReportService::resolveUnblockedCreatorUserId($user, $visibleBlockIds);

        [$periodStart, $periodEnd] = $record->getPeriodRange();
        $monthStart = $periodStart->toDateString();
        $monthEnd = $periodEnd->toDateString();

        $entryQuery = DB::table('overtime_entries')
            ->whereBetween('ot_date', [$monthStart, $monthEnd]);

        $adjQuery = DB::table('overtime_adjustments')
            ->where('overtime_report_id', $record->id);

        if (! empty($excludedEmployeeCodes)) {
            $entryQuery->whereNotIn('employee_id', $excludedEmployeeCodes);
            $adjQuery->whereNotIn('employee_id', $excludedEmployeeCodes);
        }

        if ($visibleBlockIds !== null) {
            if ($visibleBlockIds === []) {
                $entryQuery->whereRaw('1 = 0');
            } else {
                $entryQuery->whereIn('ot_block_id', $visibleBlockIds);
            }

            OvertimeReportService::applyAdjustmentVisibilityScope(
                query: $adjQuery,
                scopedBlockIds: $visibleBlockIds,
                unblockedCreatorUserId: $unblockedCreatorId,
            );
        }

        $entryTotals = (clone $entryQuery)
            ->selectRaw('COALESCE(SUM(CASE WHEN is_special_ot = 0 THEN hours ELSE 0 END), 0) as normal_hours')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_special_ot = 1 THEN hours ELSE 0 END), 0) as special_hours')
            ->first();

        $adjTotals = (clone $adjQuery)
            ->selectRaw("COALESCE(SUM(CASE WHEN ot_type != 'special' THEN hours ELSE 0 END), 0) as normal_hours")
            ->selectRaw("COALESCE(SUM(CASE WHEN ot_type = 'special' THEN hours ELSE 0 END), 0) as special_hours")
            ->first();

        $entryEmpIds = (clone $entryQuery)->distinct()->pluck('employee_id')->all();
        $adjEmpIds = (clone $adjQuery)->distinct()->pluck('employee_id')->all();

        $normal = (float) ($entryTotals->normal_hours ?? 0) + (float) ($adjTotals->normal_hours ?? 0);
        $special = (float) ($entryTotals->special_hours ?? 0) + (float) ($adjTotals->special_hours ?? 0);

        return static::$periodStatsCache[$cacheKey] = [
            'normal' => $normal,
            'special' => $special,
            'total' => $normal + $special,
            'employees_count' => count(array_unique(array_merge($entryEmpIds, $adjEmpIds))),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'hrValidator:id,name',
                'financeValidator:id,name',
                'lockdownSetter:id,name',
            ])->orderByDesc('year')->orderByDesc('month'))
            ->contentGrid([
                'default' => 1,
                'md' => 2,
                'xl' => 3,
            ])
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('period_label')
                            ->label('Period')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->iconColor('primary')
                            ->state(fn (OvertimeReport $record): string => Carbon::create($record->year, $record->month, 1)->format('F Y'))
                            ->description(function (OvertimeReport $record): string {
                                $range = $record->period_range_label;

                                return filled($record->notes)
                                    ? $range.' • '.str($record->notes)->limit(45)->toString()
                                    : $range;
                            })
                            ->sortable(['year', 'month'])
                            ->weight('bold')
                            ->size('lg'),
                        Stack::make([
                            TextColumn::make('cutoff_date')
                                ->label('Cutoff')
                                ->badge()
                                ->state(fn (OvertimeReport $record): string => $record->cutoff_date?->format('d M, Y') ?? 'Full Month')
                                ->color(fn (OvertimeReport $record): string => $record->cutoff_date ? 'warning' : 'gray')
                                ->alignEnd(),
                            TextColumn::make('lockdown_at')
                                ->label('Lockdown Timer')
                                ->badge()
                                ->state(function (OvertimeReport $record): string {
                                    if (! $record->lockdown_at) {
                                        return 'No Timer';
                                    }

                                    return $record->isLockdownActive()
                                        ? 'Locked'
                                        : 'Ends '.$record->lockdown_at->format('d M, h:i A');
                                })
                                ->color(function (OvertimeReport $record): string {
                                    if (! $record->lockdown_at) {
                                        return 'gray';
                                    }

                                    return $record->isLockdownActive() ? 'danger' : 'warning';
                                })
                                ->alignEnd(),
                        ])->space(1)->grow(false),
                    ])->extraAttributes(['class' => 'items-start justify-between gap-2']),

                    Split::make([
                        TextColumn::make('employees_count')
                            ->label('Staff')
                            ->badge()
                            ->color('gray')
                            ->state(fn (OvertimeReport $record): string => number_format(static::getPeriodStats($record)['employees_count']).' staff')
                            ->grow(false),
                        TextColumn::make('normal_hours')
                            ->label('Normal (×1.5)')
                            ->badge()
                            ->color('info')
                            ->state(fn (OvertimeReport $record): string => '×1.5: '.number_format(static::getPeriodStats($record)['normal'], 2).'h')
                            ->grow(false),
                        TextColumn::make('special_hours')
                            ->label('Special (×2)')
                            ->badge()
                            ->color('warning')
                            ->state(fn (OvertimeReport $record): string => '×2: '.number_format(static::getPeriodStats($record)['special'], 2).'h')
                            ->grow(false),
                        TextColumn::make('total_hours')
                            ->label('Total OT')
                            ->badge()
                            ->color('success')
                            ->weight('bold')
                            ->state(fn (OvertimeReport $record): string => 'Total: '.number_format(static::getPeriodStats($record)['total'], 2).'h')
                            ->grow(false),
                    ])->extraAttributes(['class' => 'flex-wrap gap-1.5 pt-2 border-t border-gray-100 dark:border-white/5']),

                    Split::make([
                        TextColumn::make('hr_validation_status')
                            ->label('HR Validation')
                            ->badge()
                            ->state(fn (OvertimeReport $record): string => 'HR: '.($record->isHrValidated() ? 'Validated' : 'Pending'))
                            ->color(fn (OvertimeReport $record): string => $record->isHrValidated() ? 'success' : 'gray')
                            ->description(fn (OvertimeReport $record): ?string => $record->isHrValidated()
                                ? ($record->hrValidator?->name ?? 'System').' • '.$record->hr_validated_at?->format('d M, h:i A')
                                : null),
                        TextColumn::make('finance_validation_status')
                            ->label('Finance Validation')
                            ->badge()
                            ->state(function (OvertimeReport $record): string {
                                if ($record->isFinanceValidated()) {
                                    return 'Finance: Validated';
                                }

                                return 'Finance: '.($record->isHrValidated() ? 'Pending' : 'Awaiting HR');
                            })
                            ->color(function (OvertimeReport $record): string {
                                if ($record->isFinanceValidated()) {
                                    return 'info';
                                }

                                return $record->isHrValidated() ? 'warning' : 'gray';
                            })
                            ->description(fn (OvertimeReport $record): ?string => $record->isFinanceValidated()
                                ? ($record->financeValidator?->name ?? 'System').' • '.$record->finance_validated_at?->format('d M, h:i A')
                                : null)
                            ->alignEnd(),
                    ])->extraAttributes(['class' => 'items-start justify-between gap-2 pt-2 border-t border-gray-100 dark:border-white/5']),
                ])->space(2.5),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label('Year')
                    ->options(fn (): array => OvertimeReport::query()
                        ->select('year')
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                        ->mapWithKeys(fn ($y): array => [(int) $y => (string) $y])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Open Sheet')
                    ->button()
                    ->size('xs')
                    ->color('primary'),
                EditAction::make()
                    ->iconButton(),
                DeleteAction::make()
                    ->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOvertimeReports::route('/'),
            'create' => CreateOvertimeReport::route('/create'),
            'view' => ViewOvertimeReport::route('/{record}'),
            'edit' => EditOvertimeReport::route('/{record}/edit'),
        ];
    }
}
