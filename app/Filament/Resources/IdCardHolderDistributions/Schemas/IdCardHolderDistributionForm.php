<?php

namespace App\Filament\Resources\IdCardHolderDistributions\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker;
use App\Filament\Forms\Components\CleanTimePicker;
use App\Models\Employee;
use App\Models\IdCardHolderDistribution;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class IdCardHolderDistributionForm
{
    /**
     * @var array<string, Employee|null>
     */
    protected static array $employeePreviewCache = [];

    protected static function resolvePreviewEmployee(?string $employeeCode): ?Employee
    {
        if (blank($employeeCode)) {
            return null;
        }

        if (! array_key_exists($employeeCode, self::$employeePreviewCache)) {
            self::$employeePreviewCache[$employeeCode] = Employee::query()
                ->with(['department:id,name', 'designation:id,name'])
                ->find($employeeCode);
        }

        return self::$employeePreviewCache[$employeeCode];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Recipient Employee Information')
                    ->description('Details retrieved directly from the employee database.')
                    ->icon('heroicon-o-user-circle')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 5])
                            ->schema([
                                TextEntry::make('info_code')
                                    ->label('Employee Code')
                                    ->badge()
                                    ->color('primary')
                                    ->fontFamily('mono')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->employee_code),

                                TextEntry::make('info_name')
                                    ->label('Full Name')
                                    ->weight('bold')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->name),

                                TextEntry::make('info_role_level')
                                    ->label('Role Level')
                                    ->badge()
                                    ->color(fn (Get $get): string => (self::resolvePreviewEmployee($get('employee_id'))?->is_manager ?? false) ? 'warning' : 'gray')
                                    ->state(fn (Get $get): string => (self::resolvePreviewEmployee($get('employee_id'))?->is_manager ?? false) ? 'Manager' : 'Employee'),

                                TextEntry::make('info_department')
                                    ->label('Department')
                                    ->badge()
                                    ->color('info')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->department?->name),

                                TextEntry::make('info_designation')
                                    ->label('Designation')
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => self::resolvePreviewEmployee($get('employee_id'))?->designation?->name),
                            ]),
                    ])
                    ->visible(fn (Get $get): bool => filled($get('employee_id'))),

                Section::make('ID Card Holder Distribution Details')
                    ->description('Select recipient, specify distributed quantity, and choose separate date and time.')
                    ->icon('heroicon-o-identification')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 12])
                            ->schema([
                                Select::make('employee_id')
                                    ->label('Manager / Employee')
                                    ->relationship(
                                        name: 'employee',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: function (Builder $query, ?IdCardHolderDistribution $record): Builder {
                                            return $query
                                                ->with(['department:id,name', 'designation:id,name'])
                                                ->where(function (Builder $q) use ($record): void {
                                                    $q->where('employee_status', 'Active');

                                                    if ($record?->employee_id) {
                                                        $q->orWhere('employee_code', $record->employee_id);
                                                    }
                                                })
                                                ->orderByDesc('is_manager')
                                                ->orderBy('name');
                                        },
                                    )
                                    ->getOptionLabelFromRecordUsing(function (Employee $record): string {
                                        $managerTag = $record->is_manager ? ' [Manager]' : '';
                                        $dept = $record->department?->name ? " [{$record->department->name}]" : '';

                                        return strtoupper($record->employee_code).' | '.$record->name.$managerTag.$dept;
                                    })
                                    ->searchable(['name', 'employee_code'])
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->autofocus()
                                    ->columnSpan(['default' => 'full', 'lg' => 6]),

                                TextInput::make('quantity')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(10000)
                                    ->default(1)
                                    ->suffix('pcs')
                                    ->required()
                                    ->columnSpan(['default' => 'full', 'sm' => 1, 'lg' => 3]),

                                Select::make('status')
                                    ->label('Status')
                                    ->options(IdCardHolderDistribution::statusOptions())
                                    ->default(IdCardHolderDistribution::STATUS_ISSUED)
                                    ->required()
                                    ->native(false)
                                    ->columnSpan(['default' => 'full', 'sm' => 1, 'lg' => 3]),

                                CleanDatePicker::make('distribution_date')
                                    ->label('Distribution Date')
                                    ->default(fn (): string => now()->toDateString())
                                    ->required()
                                    ->columnSpan(['default' => 'full', 'sm' => 1, 'lg' => 6]),

                                CleanTimePicker::make('distribution_time')
                                    ->label('Distribution Time')
                                    ->default(fn (): string => now()->format('H:i'))
                                    ->required()
                                    ->columnSpan(['default' => 'full', 'sm' => 1, 'lg' => 6]),
                            ]),

                        Textarea::make('remarks')
                            ->label('Remarks / Notes')
                            ->placeholder('Add optional notes (e.g., distributed to floor manager for department batch, replacement holders, etc.)...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                ActionLogSection::make(),
            ]);
    }
}
