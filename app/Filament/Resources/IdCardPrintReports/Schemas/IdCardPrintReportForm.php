<?php

namespace App\Filament\Resources\IdCardPrintReports\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Employee;
use App\Models\IdCardPrintReport;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class IdCardPrintReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Batch Details')
                    ->description('Specify batch title, print date, card issued/expiry range, and optional remarks.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Batch Title')
                            ->placeholder('e.g. ID Card Print Batch - 27 Sep 2026')
                            ->default('ID Card Print Batch - '.now()->format('jS F Y'))
                            ->required(),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            DatePicker::make('batch_date')
                                ->label('Print / Batch Date')
                                ->default(now()->toDateString())
                                ->autoFocus()
                                ->native(false)
                                ->live(onBlur: true)
                                ->closeOnDateSelection()
                                ->afterStateUpdated(function (Set $set, mixed $state): void {
                                    $parsed = Employee::parseDateValue($state);
                                    if (! $parsed) {
                                        return;
                                    }

                                    $set('title', 'ID Card Print Batch - '.$parsed->format('jS F Y'));
                                })
                                ->required(),
                            Select::make('status')
                                ->label('Status')
                                ->options([
                                    'active' => 'Active',
                                    'completed' => 'Completed',
                                    'archived' => 'Archived',
                                ])
                                ->default('active')
                                ->required(),
                            DatePicker::make('issued_date')
                                ->label('ID Card Issued Date')
                                ->default(now()->toDateString())
                                ->live()
                                ->afterStateUpdated(function (Set $set, mixed $state): void {
                                    $set('expiry_date', IdCardPrintReport::computeExpiryDate($state)?->toDateString());
                                })
                                ->helperText('Default Issued Date applied to all employees in this batch.')
                                ->required(),
                            DatePicker::make('expiry_date')
                                ->label('ID Card Expiry Date')
                                ->default(now()->addYear()->subDay()->toDateString())
                                ->helperText('Auto-populated as Issued Date + 1 year minus 1 day (e.g. 01 Jan 2027 → 31 Dec 2027).')
                                ->required(),
                        ]),
                        Textarea::make('notes')
                            ->label('Batch Notes / Instructions')
                            ->placeholder('Optional notes regarding this printing batch...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Upload Employee CSV / Excel File (Optional)')
                    ->description('Upload file containing employee codes (e.g. code, name, depart). Employees will be matched by code.')
                    ->schema([
                        FileUpload::make('csv_file_path')
                            ->label('Employee CSV File (.csv / .xlsx)')
                            ->disk('public')
                            ->directory('id-card-batches')
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'application/csv',
                            ])
                            ->maxSize(15360)
                            ->helperText('Optional. If uploaded, code column will be matched with master employee records. You can skip this and add employees directly in the batch.')
                            ->nullable()
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
                ActionLogSection::make(),
            ]);
    }
}
