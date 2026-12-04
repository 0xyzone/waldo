<?php

namespace App\Filament\Resources\OvertimeReports;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Resources\OvertimeReports\Pages\CreateOvertimeReport;
use App\Filament\Resources\OvertimeReports\Pages\EditOvertimeReport;
use App\Filament\Resources\OvertimeReports\Pages\ListOvertimeReports;
use App\Filament\Resources\OvertimeReports\Pages\ViewOvertimeReport;
use App\Models\OtBlock;
use App\Models\OvertimeReport;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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
                    ->required(),
                Select::make('year')
                    ->label('Year')
                    ->options(collect(range(now()->year - 2, now()->year + 1))->mapWithKeys(fn (int $y) => [$y => (string) $y]))
                    ->default(now()->year)
                    ->required(),
                Textarea::make('notes')
                    ->label('Notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @var array<int, array{normal: float, special: float, total: float, employees_count: int}>
     */
    protected static array $periodStatsCache = [];

    /**
     * Compute accurate OT stats (entries + adjustments, respecting user exclusions and block visibility).
     *
     * @return array{normal: float, special: float, total: float, employees_count: int}
     */
    public static function getPeriodStats(OvertimeReport $record): array
    {
        if (isset(static::$periodStatsCache[$record->id])) {
            return static::$periodStatsCache[$record->id];
        }

        $authUser = Auth::user();
        $user = $authUser instanceof User ? $authUser : null;

        $excludedEmployeeCodes = $user ? $user->getEffectiveOtExcludedEmployeeCodes() : [];
        $visibleBlockIds = ($user && ! $user->canViewOtherOtBlocks())
            ? OtBlock::accessibleIdsFor($user, requireActive: false)
            : null;

        $start = Carbon::create($record->year, $record->month, 1)->startOfMonth();
        $monthStart = $start->toDateString();
        $monthEnd = $start->endOfMonth()->toDateString();

        $entryQuery = DB::table('overtime_entries')
            ->whereBetween('ot_date', [$monthStart, $monthEnd]);

        $adjQuery = DB::table('overtime_adjustments')
            ->where('overtime_report_id', $record->id);

        if (! empty($excludedEmployeeCodes)) {
            $entryQuery->whereNotIn('employee_id', $excludedEmployeeCodes);
            $adjQuery->whereNotIn('employee_id', $excludedEmployeeCodes);
        }

        if ($visibleBlockIds !== null) {
            $entryQuery->whereIn('ot_block_id', $visibleBlockIds);
            $adjQuery->whereIn('ot_block_id', $visibleBlockIds);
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

        return static::$periodStatsCache[$record->id] = [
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
            ])->orderByDesc('year')->orderByDesc('month'))
            ->striped()
            ->columns([
                TextColumn::make('period_label')
                    ->label('Period')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->iconColor('primary')
                    ->state(fn (OvertimeReport $record): string => Carbon::create($record->year, $record->month, 1)->format('F Y'))
                    ->description(fn (OvertimeReport $record): ?string => filled($record->notes) ? str($record->notes)->limit(55)->toString() : null)
                    ->sortable(['year', 'month'])
                    ->weight('bold'),
                TextColumn::make('employees_count')
                    ->label('Staff')
                    ->badge()
                    ->color('gray')
                    ->state(fn (OvertimeReport $record): string => number_format(static::getPeriodStats($record)['employees_count']).' staff')
                    ->alignCenter(),
                TextColumn::make('normal_hours')
                    ->label('Normal (×1.5)')
                    ->badge()
                    ->color('info')
                    ->state(fn (OvertimeReport $record): string => number_format(static::getPeriodStats($record)['normal'], 2).' hrs')
                    ->alignEnd(),
                TextColumn::make('special_hours')
                    ->label('Special (×2)')
                    ->badge()
                    ->color('warning')
                    ->state(fn (OvertimeReport $record): string => number_format(static::getPeriodStats($record)['special'], 2).' hrs')
                    ->alignEnd(),
                TextColumn::make('total_hours')
                    ->label('Total OT Hours')
                    ->badge()
                    ->color('success')
                    ->weight('bold')
                    ->state(fn (OvertimeReport $record): string => number_format(static::getPeriodStats($record)['total'], 2).' hrs')
                    ->alignEnd(),
                TextColumn::make('hr_validation_status')
                    ->label('HR Validation')
                    ->badge()
                    ->state(fn (OvertimeReport $record): string => $record->isHrValidated() ? 'Validated' : 'Pending')
                    ->color(fn (OvertimeReport $record): string => $record->isHrValidated() ? 'success' : 'gray')
                    ->description(fn (OvertimeReport $record): ?string => $record->isHrValidated()
                        ? ($record->hrValidator?->name ?? 'System').' • '.$record->hr_validated_at?->format('d M, Y h:i A')
                        : null),
                TextColumn::make('finance_validation_status')
                    ->label('Finance Validation')
                    ->badge()
                    ->state(function (OvertimeReport $record): string {
                        if ($record->isFinanceValidated()) {
                            return 'Validated';
                        }

                        return $record->isHrValidated() ? 'Pending' : 'Awaiting HR';
                    })
                    ->color(function (OvertimeReport $record): string {
                        if ($record->isFinanceValidated()) {
                            return 'info';
                        }

                        return $record->isHrValidated() ? 'warning' : 'gray';
                    })
                    ->description(fn (OvertimeReport $record): ?string => $record->isFinanceValidated()
                        ? ($record->financeValidator?->name ?? 'System').' • '.$record->finance_validated_at?->format('d M, Y h:i A')
                        : null),
                TextColumn::make('notes')
                    ->label('Notes')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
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
