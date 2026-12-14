<?php

namespace App\Filament\Resources\TipsReports\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Employee;
use App\Models\TipsDepartmentMapping;
use App\Services\TipsCalculationService;
use Carbon\Carbon;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

class TipsReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Setup & Attendance File')
                        ->icon('heroicon-m-document-text')
                        ->description('Report title, cutoff date & HRMS summary')
                        ->schema([
                            Grid::make(3)->schema([
                                TextInput::make('title')
                                    ->label('Report Title')
                                    ->placeholder('e.g., September 2026 TIPS')
                                    ->default(now()->format('F Y').' TIPS')
                                    ->required(),
                                Select::make('month')
                                    ->label('Billing Month')
                                    ->options([
                                        'january' => 'January',
                                        'february' => 'February',
                                        'march' => 'March',
                                        'april' => 'April',
                                        'may' => 'May',
                                        'june' => 'June',
                                        'july' => 'July',
                                        'august' => 'August',
                                        'september' => 'September',
                                        'october' => 'October',
                                        'november' => 'November',
                                        'december' => 'December',
                                    ])
                                    ->default(strtolower(now()->format('F')))
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                        $month = $state ?: strtolower(now()->format('F'));
                                        $year = $get('year') ?: now()->format('Y');
                                        try {
                                            $cutoff = Carbon::parse("1 {$month} {$year}")->subDay()->toDateString();
                                            $set('cutoff_date', $cutoff);
                                            $set('title', ucfirst($month).' '.$year.' TIPS');
                                        } catch (\Throwable) {
                                        }
                                    })
                                    ->required(),
                                TextInput::make('year')
                                    ->label('Billing Year')
                                    ->default(now()->format('Y'))
                                    ->numeric()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                        $month = $get('month') ?: strtolower(now()->format('F'));
                                        $year = $state ?: now()->format('Y');
                                        if ($month && $year) {
                                            try {
                                                $cutoff = Carbon::parse("1 {$month} {$year}")->subDay()->toDateString();
                                                $set('cutoff_date', $cutoff);
                                                $set('title', ucfirst($month).' '.$year.' TIPS');
                                            } catch (\Throwable) {
                                            }
                                        }
                                    })
                                    ->required(),
                            ]),
                            Grid::make(2)->schema([
                                DatePicker::make('cutoff_date')
                                    ->label('Cutoff Date (for Tenure Calculation)')
                                    ->default(function (Get $get) {
                                        $month = $get('month') ?: strtolower(now()->format('F'));
                                        $year = $get('year') ?: now()->format('Y');
                                        try {
                                            return Carbon::parse("1 {$month} {$year}")->subDay()->toDateString();
                                        } catch (\Throwable) {
                                            return now()->startOfMonth()->subDay()->toDateString();
                                        }
                                    })
                                    ->helperText('Defaulted to the last day of the previous month from the billing month. You can also select another date if needed.')
                                    ->native(false)
                                    ->required(),
                                FileUpload::make('excel_file_path')
                                    ->label('HRMS Attendance Summary File (.xlsx / .csv)')
                                    ->disk('public')
                                    ->directory('hrms-tips')
                                    ->downloadable()
                                    ->acceptedFileTypes([
                                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                        'application/vnd.ms-excel',
                                        'text/csv',
                                    ])
                                    ->maxSize(15360)
                                    ->required(),
                                FileUpload::make('cage_tips_report_image_path')
                                    ->label('Cage Tips Collection Report Image')
                                    ->helperText('Upload monthly tips collection report screenshot or document provided by the Cage Department.')
                                    ->disk('public')
                                    ->directory('cage-tips-reports')
                                    ->image()
                                    ->imageEditor()
                                    ->openable()
                                    ->downloadable()
                                    ->maxSize(10240),
                                FileUpload::make('department_error_image_path')
                                    ->label('Department Error Report Images')
                                    ->helperText('Upload one or more error report screenshots or scanned documents provided by the department.')
                                    ->disk('public')
                                    ->directory('tips-error-reports')
                                    ->multiple()
                                    ->reorderable()
                                    ->appendFiles()
                                    ->panelLayout('grid')
                                    ->image()
                                    ->imageEditor()
                                    ->openable()
                                    ->downloadable()
                                    ->maxSize(10240),
                                FileUpload::make('additional_attachments')
                                    ->label('Additional Attachments')
                                    ->helperText('Upload additional supporting documents (e.g., adjustment requests, approvals, memos).')
                                    ->disk('public')
                                    ->directory('tips-additional-attachments')
                                    ->multiple()
                                    ->reorderable()
                                    ->appendFiles()
                                    ->panelLayout('grid')
                                    ->image()
                                    ->imageEditor()
                                    ->openable()
                                    ->downloadable()
                                    ->maxSize(10240),
                            ]),
                        ]),
                    Step::make('Collections (Chips & Cash)')
                        ->icon('heroicon-m-banknotes')
                        ->description('Department initial collections')
                        ->schema([
                            Repeater::make('collection_summary')
                                ->label('Department Collections')
                                ->default([
                                    ['department' => 'Block A', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    ['department' => 'Block B', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    ['department' => 'Block C', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    ['department' => 'Coco Counter', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'PIT', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'SLOT', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'F&B', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'Reception / GR', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'Bouncer', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'Housekeeping', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'Security', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                    // ['department' => 'Back Office', 'chips_amount' => 0, 'cash_amount' => 0, 'total_amount' => 0],
                                ])
                                ->schema([
                                    TextInput::make('department')
                                        ->label('Department')
                                        ->required()
                                        ->extraInputAttributes(['tabindex' => '-1'])
                                        ->columnSpan(1),
                                    TextInput::make('chips_amount')
                                        ->label('Chips Amount')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set) {
                                            $chips = (float) ($get('chips_amount') ?? 0);
                                            $cash = (float) ($get('cash_amount') ?? 0);
                                            $set('total_amount', $chips + $cash);
                                        })
                                        ->extraInputAttributes([
                                            'class' => 'collection-chips-input',
                                            'data-collection-field' => 'chips',
                                        ])
                                        ->columnSpan(1),
                                    TextInput::make('cash_amount')
                                        ->label('Cash Amount')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set) {
                                            $chips = (float) ($get('chips_amount') ?? 0);
                                            $cash = (float) ($get('cash_amount') ?? 0);
                                            $set('total_amount', $chips + $cash);
                                        })
                                        ->extraInputAttributes([
                                            'class' => 'collection-cash-input',
                                            'data-collection-field' => 'cash',
                                        ])
                                        ->columnSpan(1),
                                    TextInput::make('total_amount')
                                        ->label('Total Amount')
                                        ->numeric()
                                        ->readOnly()
                                        ->default(0)
                                        ->extraInputAttributes(['tabindex' => '-1'])
                                        ->columnSpan(1),
                                ])
                                ->columns(4)
                                ->collapsible(false)
                                ->reorderable(false),
                        ]),
                    Step::make('Company Error Report')
                        ->icon('heroicon-m-exclamation-triangle')
                        ->description('Penalty percentage deductions per employee')
                        ->schema([
                            Repeater::make('company_errors')
                                ->label('Deduction Adjustments')
                                ->schema([
                                    Select::make('employee_code')
                                        ->label('Employee')
                                        ->options(fn () => Employee::query()
                                            ->whereIn('employee_status', ['Active', 'Resigning This Month'])
                                            ->orderBy('employee_code')
                                            ->get()
                                            ->mapWithKeys(fn ($e) => [
                                                $e->employee_code => strtoupper($e->employee_code).' — '.$e->name.' ('.($e->department?->name ?? 'No Dept').')',
                                            ])
                                            ->toArray())
                                        ->searchable()
                                        ->required()
                                        ->columnSpan(2),
                                    TextInput::make('percentage_to_deduct')
                                        ->label('Deduct %')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->suffix('%')
                                        ->default(10)
                                        ->required()
                                        ->columnSpan(1),
                                    TextInput::make('reason')
                                        ->label('Reason / Notes')
                                        ->placeholder('e.g., Short cash, Procedure breach')
                                        ->columnSpan(2),
                                ])
                                ->columns(5)
                                ->collapsible()
                                ->addActionLabel('Add Employee Error Penalty'),
                        ]),
                    Step::make('Left Outs')
                        ->icon('heroicon-m-user-plus')
                        ->description('Manual overrides for previously missed staff')
                        ->schema([
                            Repeater::make('left_outs')
                                ->label('Left Out Staff Overrides')
                                ->schema([
                                    Select::make('employee_id')
                                        ->label('Employee')
                                        ->options(fn () => Employee::query()
                                            ->with(['department', 'designation'])
                                            ->orderBy('employee_code')
                                            ->get()
                                            ->mapWithKeys(fn ($e) => [
                                                $e->employee_code => strtoupper($e->employee_code).' — '.$e->name.' ('.($e->designation?->name ?? 'No Designation').')',
                                            ])
                                            ->toArray())
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            if (! $state) {
                                                return;
                                            }
                                            $emp = Employee::with(['department', 'designation'])->where('employee_code', $state)->first();
                                            if ($emp) {
                                                $set('designation', $emp->designation?->name ?? '');
                                                $base = (float) ($emp->tips_amount ?? 0);
                                                $set('base_tips_amount', $base);

                                                $isHold = strtoupper(trim((string) ($emp->tips_status ?? ''))) === 'HOLD';
                                                if ($isHold) {
                                                    $set('final_distribution_amount', 0);
                                                } else {
                                                    $set('final_distribution_amount', TipsCalculationService::roundUpToNearest100($base));
                                                }

                                                $pageName = TipsDepartmentMapping::resolvePageName($emp->department_id, $emp->department?->name);
                                                if ($pageName) {
                                                    $set('department', $pageName);
                                                }
                                            }
                                        })
                                        ->required()
                                        ->columnSpan(2),
                                    TextInput::make('designation')
                                        ->label('Designation')
                                        ->placeholder('Auto-fetched from DB')
                                        ->columnSpan(2),
                                    Select::make('department')
                                        ->label('Department Page')
                                        ->options(function () {
                                            $masterPages = TipsDepartmentMapping::where('is_active', true)
                                                ->orderBy('sort_order')
                                                ->pluck('page_name', 'page_name')
                                                ->toArray();

                                            return array_merge($masterPages, [
                                                'Left Outs' => 'Left Outs',
                                            ]);
                                        })
                                        ->default('Left Outs')
                                        ->required()
                                        ->columnSpan(1),
                                    TextInput::make('base_tips_amount')
                                        ->label('Base Tips')
                                        ->numeric()
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set) {
                                            $empCode = $get('employee_id');
                                            $emp = $empCode ? Employee::where('employee_code', $empCode)->first() : null;
                                            $isHold = $emp && strtoupper(trim((string) ($emp->tips_status ?? ''))) === 'HOLD';
                                            if ($isHold) {
                                                $set('final_distribution_amount', 0);

                                                return;
                                            }

                                            $base = (float) ($get('base_tips_amount') ?? 0);
                                            $pct = (float) ($get('tips_percentage') ?? 100);
                                            $raw = ($base * $pct) / 100;
                                            $set('final_distribution_amount', TipsCalculationService::roundUpToNearest100($raw));
                                        })
                                        ->columnSpan(1),
                                    TextInput::make('tips_percentage')
                                        ->label('Tips %')
                                        ->numeric()
                                        ->default(100)
                                        ->suffix('%')
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set) {
                                            $empCode = $get('employee_id');
                                            $emp = $empCode ? Employee::where('employee_code', $empCode)->first() : null;
                                            $isHold = $emp && strtoupper(trim((string) ($emp->tips_status ?? ''))) === 'HOLD';
                                            if ($isHold) {
                                                $set('final_distribution_amount', 0);

                                                return;
                                            }

                                            $base = (float) ($get('base_tips_amount') ?? 0);
                                            $pct = (float) ($get('tips_percentage') ?? 100);
                                            $raw = ($base * $pct) / 100;
                                            $set('final_distribution_amount', TipsCalculationService::roundUpToNearest100($raw));
                                        })
                                        ->columnSpan(1),
                                    TextInput::make('final_distribution_amount')
                                        ->label('Final Amount')
                                        ->numeric()
                                        ->columnSpan(1),
                                    TextInput::make('notes')
                                        ->label('Notes')
                                        ->columnSpan(2),
                                ])
                                ->columns(10)
                                ->collapsible()
                                ->addActionLabel('Add Left Out Employee'),
                        ]),
                ])
                    ->columnSpanFull(),
                ActionLogSection::make(),
            ]);
    }
}
