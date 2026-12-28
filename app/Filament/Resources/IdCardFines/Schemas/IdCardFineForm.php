<?php

namespace App\Filament\Resources\IdCardFines\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Models\Employee;
use App\Models\IdCardFine;
use App\Models\IdCardRequest;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class IdCardFineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Selected Employee Profile')
                    ->description('Employee snapshot retrieved from database.')
                    ->icon('heroicon-o-user-circle')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])
                            ->schema([
                                TextEntry::make('info_code')
                                    ->label('Employee Code')
                                    ->badge()
                                    ->color('primary')
                                    ->fontFamily('mono')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => Employee::find($get('employee_id'))?->employee_code),

                                TextEntry::make('info_name')
                                    ->label('Full Name')
                                    ->weight('bold')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => Employee::find($get('employee_id'))?->name),

                                TextEntry::make('info_department')
                                    ->label('Department')
                                    ->badge()
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => Employee::find($get('employee_id'))?->department?->name),

                                TextEntry::make('info_designation')
                                    ->label('Designation')
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('—')
                                    ->state(fn (Get $get): ?string => Employee::find($get('employee_id'))?->designation?->name),
                            ]),
                    ])
                    ->visible(fn (Get $get): bool => filled($get('employee_id'))),

                Section::make('Fine Assessment Details')
                    ->description('Select the employee, reason for re-issue, optional linked request, and target pay cycle month.')
                    ->icon('heroicon-o-banknotes')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Select::make('employee_id')
                                    ->label('Employee')
                                    ->relationship('employee', 'name')
                                    ->getOptionLabelFromRecordUsing(function (Employee $record): string {
                                        $dept = $record->department?->name ? " [{$record->department->name}]" : '';

                                        return strtoupper($record->employee_code).' | '.$record->name.$dept;
                                    })
                                    ->searchable(['name', 'employee_code'])
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                        $reqId = $get('id_card_request_id');
                                        if ($reqId && $state) {
                                            $req = IdCardRequest::find($reqId);
                                            if ($req && $req->employee_code && strtoupper($req->employee_code) !== strtoupper($state)) {
                                                $set('id_card_request_id', null);
                                            }
                                        }
                                    })
                                    ->autofocus(),

                                Select::make('reason')
                                    ->label('Fine Reason')
                                    ->options(IdCardFine::reasonOptions())
                                    ->default('Lost')
                                    ->required()
                                    ->native(false),
                            ]),

                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Select::make('id_card_request_id')
                                    ->label('Linked ID Card Request (Optional)')
                                    ->options(function (Get $get): array {
                                        $employeeCode = $get('employee_id');

                                        return IdCardRequest::query()
                                            ->when(
                                                filled($employeeCode),
                                                fn ($query) => $query->where('employee_code', $employeeCode),
                                                fn ($query) => $query->whereNotNull('employee_code')
                                            )
                                            ->orderByDesc('created_at')
                                            ->limit(50)
                                            ->get()
                                            ->mapWithKeys(function (IdCardRequest $request): array {
                                                $code = $request->employee_code ?: 'Custom';
                                                $status = ucfirst((string) $request->status);
                                                $date = $request->created_at?->format('M d, Y') ?? '';

                                                return [
                                                    $request->id => "#{$request->id} • {$code} ({$request->employee_name}) — {$status} [{$date}]",
                                                ];
                                            })
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(function (?int $state, Get $get, Set $set): void {
                                        if (! $state || filled($get('employee_id'))) {
                                            return;
                                        }

                                        $request = IdCardRequest::find($state);
                                        if ($request && filled($request->employee_code) && Employee::where('employee_code', $request->employee_code)->exists()) {
                                            $set('employee_id', $request->employee_code);
                                        }
                                    })
                                    ->placeholder('Select an ID card request if applicable'),

                                TextEntry::make('fixed_amount_display')
                                    ->label('Fine Amount')
                                    ->badge()
                                    ->color('danger')
                                    ->state('NPR '.number_format(IdCardFine::FIXED_AMOUNT, 2).' (Fixed)'),
                            ]),

                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Select::make('for_month')
                                    ->label('For Month')
                                    ->options(IdCardFine::monthOptions())
                                    ->default(strtolower(now()->format('F')))
                                    ->required()
                                    ->native(false),

                                Select::make('for_year')
                                    ->label('For Year')
                                    ->options(array_combine(range(now()->year + 1, 2024), range(now()->year + 1, 2024)))
                                    ->default(now()->year)
                                    ->required()
                                    ->native(false),
                            ]),

                        Textarea::make('remarks')
                            ->label('Remarks / Circumstances')
                            ->placeholder('Provide additional context on how or when the ID card was lost or damaged...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                ActionLogSection::make(),
            ]);
    }
}
