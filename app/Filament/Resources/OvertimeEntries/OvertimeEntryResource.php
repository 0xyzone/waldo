<?php

namespace App\Filament\Resources\OvertimeEntries;

use Agroezinger\FilamentShieldEnhanced\Traits\HasResourceShield;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\OvertimeEntries\Pages\ManageOvertimeEntries;
use App\Models\Employee;
use App\Models\OtBlock;
use App\Models\OvertimeEntry;
use App\Models\OvertimeReport;
use App\Models\User;
use App\Services\OvertimeReportService;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OvertimeEntryResource extends Resource
{
    use HasResourceShield;

    protected static ?string $model = OvertimeEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Overtime';

    protected static ?string $navigationLabel = 'OT Entries';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return static::hasEntryAccess();
    }

    public static function canViewAny(): bool
    {
        return static::hasEntryAccess();
    }

    private static function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private static function resolveEmployeeForJoiningCheck(?string $employeeCode): ?Employee
    {
        if (blank($employeeCode)) {
            return null;
        }

        return Employee::query()
            ->select(['employee_code', 'name', 'join_date_formatted'])
            ->where('employee_code', $employeeCode)
            ->first();
    }

    protected static function hasEntryAccess(): bool
    {
        $user = static::currentUser();

        if (! $user) {
            return false;
        }

        return $user->hasRole(config('filament-shield.super_admin.name', 'super_admin'))
            || $user->can('ViewAny:OvertimeEntry')
            || $user->can('View:OvertimeEntry')
            || $user->can('Update:OvertimeEntry');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->label('Employee')
                    ->relationship(
                        name: 'employee',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->visibleForOtUser(static::currentUser()),
                    )
                    ->getOptionLabelFromRecordUsing(fn ($record) => strtoupper($record->employee_code).' | '.$record->name)
                    ->searchable(['name', 'employee_code'])
                    ->preload()
                    ->live()
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        $user = static::currentUser();

                        if ($value && $user?->isEmployeeExcludedFromOt((string) $value)) {
                            $fail('You are not allowed to enter overtime for this employee.');

                            return;
                        }

                        if ($value && ! $user?->isSuperAdmin()) {
                            $employee = static::resolveEmployeeForJoiningCheck((string) $value);
                            if ($employee && ! $employee->getJoinDate()) {
                                $fail('No Joining Date is recorded for this employee. Set a Joining Date before recording OT.');
                            }
                        }
                    }),
                DatePicker::make('ot_date')
                    ->label('OT Date')
                    ->native(false)
                    ->default(now())
                    ->minDate(function (Get $get): ?string {
                        if (static::currentUser()?->isSuperAdmin()) {
                            return null;
                        }

                        $employee = static::resolveEmployeeForJoiningCheck($get('employee_id'));

                        return $employee?->getJoinDate()?->toDateString();
                    })
                    ->helperText(function (Get $get): ?string {
                        $employee = static::resolveEmployeeForJoiningCheck($get('employee_id'));
                        if (! $employee) {
                            return null;
                        }

                        $isSuperAdmin = static::currentUser()?->isSuperAdmin() ?? false;
                        $joinDate = $employee->getJoinDate();

                        if (! $joinDate) {
                            return $isSuperAdmin
                                ? 'No Joining Date recorded on employee (super_admin bypass enabled).'
                                : 'OT entry is blocked until a Joining Date is set on this employee.';
                        }

                        return 'Joined '.$joinDate->format('d M, Y').($isSuperAdmin
                            ? ' (super_admin bypass enabled for earlier dates).'
                            : ' — dates before Joining Date are disabled.');
                    })
                    ->required()
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (OvertimeReport::isPeriodLockedForDate($value)) {
                            $fail('OT entries for this month are locked because HR has already validated the OT report.');

                            return;
                        }

                        $employee = static::resolveEmployeeForJoiningCheck($get('employee_id'));
                        if ($employee) {
                            $error = $employee->getOtJoiningEligibilityError($value, static::currentUser());
                            if ($error !== null) {
                                $fail($error);
                            }
                        }
                    }),
                Select::make('ot_block_id')
                    ->label('Block')
                    ->options(fn (): array => OtBlock::accessibleOptionsFor(static::currentUser()))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! OtBlock::userCanAccess(static::currentUser(), filled($value) ? (int) $value : null)) {
                            $fail('You are not assigned to the selected OT Block.');
                        }
                    }),
                TextInput::make('hours')
                    ->label('OT Hours')
                    ->numeric()
                    ->step(0.5)
                    ->minValue(0.5)
                    ->maxValue(24)
                    ->required(),
                Textarea::make('remarks')
                    ->label('Remarks')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $user = static::currentUser();
                $scopedBlockIds = OvertimeReportService::resolveScopedBlockIds($user);

                $query->whereHas(
                    'employee',
                    fn (Builder $employeeQuery): Builder => $employeeQuery->visibleForOtUser($user),
                );

                if ($scopedBlockIds !== null) {
                    if ($scopedBlockIds === []) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('ot_block_id', $scopedBlockIds);
                    }
                }

                return $query;
            })
            ->defaultSort('ot_date', 'desc')
            ->columns([
                TextColumn::make('ot_date')
                    ->label('Date')
                    ->date('d M, Y')
                    ->sortable(),
                TextColumn::make('employee_id')
                    ->label('Emp. Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->sortable(),
                TextColumn::make('block.name')
                    ->label('Block')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('hours')
                    ->label('Hours')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                IconColumn::make('is_special_ot')
                    ->label('Special OT (×2)')
                    ->boolean()
                    ->trueIcon('heroicon-o-star')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('ot_block_id')
                    ->label('Block')
                    ->options(function (): array {
                        $user = static::currentUser();
                        if ($user && ! $user->canViewOtherOtBlocks()) {
                            return OtBlock::accessibleQueryFor($user, requireActive: false)
                                ->pluck('name', 'id')
                                ->all();
                        }

                        return OtBlock::query()
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();
                    }),
                TernaryFilter::make('is_special_ot')
                    ->label('OT Type')
                    ->placeholder('All Types')
                    ->trueLabel('Special OT (×2)')
                    ->falseLabel('Normal OT (×1.5)'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (OvertimeEntry $record): bool => (static::currentUser()?->can('update', $record) ?? false)
                        && OtBlock::userCanAccess(static::currentUser(), $record->ot_block_id)),
                DeleteAction::make()
                    ->visible(fn (OvertimeEntry $record): bool => static::currentUser()?->can('delete', $record) ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOvertimeEntries::route('/'),
        ];
    }
}
