<?php

namespace App\Filament\Resources\IdCardPrintReports\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Components\IdCardValidityFields;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Employee;
use App\Models\IdCardPrintReport;
use App\Models\IdCardReprintQueueItem;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                            ...IdCardValidityFields::schema(
                                issuedKey: 'issued_date',
                                tenureKey: 'tenure',
                                expiryKey: 'expiry_date',
                                issuedLabel: 'ID Card Issued Date',
                                tenureLabel: 'Card Tenure',
                                expiryLabel: 'Custom Expiry Date',
                                required: true,
                                defaultIssued: now()->toDateString(),
                                defaultExpiry: IdCardPrintReport::computeExpiryDate(now())?->toDateString(),
                                issuedHelper: 'Default Issued Date applied to all employees in this batch.',
                            ),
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
                Section::make('Next Batch Reprint Queue')
                    ->visible(fn (?IdCardPrintReport $record): bool => $record === null && IdCardReprintQueueItem::query()->queued()->exists())
                    ->schema([
                        Toggle::make('include_reprint_queue')
                            ->label(function (): string {
                                $count = IdCardReprintQueueItem::query()->queued()->count();

                                return "Include {$count} held reprint card(s) from previous batches (Damaged / Promoted)";
                            })
                            ->helperText('Automatically adds all employees held in the Next Batch Reprint Queue using their latest Name, Department, and Designation from the Employee Directory.')
                            ->default(true)
                            ->inline(false),
                    ]),
                ActionLogSection::make(),
            ]);
    }
}
