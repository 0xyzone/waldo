<?php

namespace App\Filament\Resources\PotentialTransfers\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\PotentialTransfer;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class PotentialTransferForm
{
    /**
     * Fetch ordered active designation options, optionally scoped to a department.
     *
     * @return array<int, string>
     */
    public static function getDesignationOptions(?int $departmentId = null): array
    {
        $query = Designation::active()->ordered();

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        return $query->pluck('name', 'id')->toArray();
    }

    public static function configure(Schema $schema): Schema
    {
        $isLocked = fn (Get $get, ?Model $record): bool => blank($get('employee_id'))
            || ($record instanceof PotentialTransfer && $record->isTransferred());

        return $schema
            ->components([
                Hidden::make('from_department_id'),
                Hidden::make('from_designation_id'),
                Section::make('Employee')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('employee_id')
                            ->label('Employee')
                            ->autofocus()
                            ->options(fn (): array => Employee::with('department', 'designation')
                                ->get()
                                ->mapWithKeys(fn (Employee $e): array => [
                                    $e->employee_code => strtoupper($e->employee_code).' | '.$e->name
                                        .(($e->designation?->name || $e->department?->name)
                                            ? ' ('.implode(', ', array_filter([$e->designation?->name, $e->department?->name])).')'
                                            : ''),
                                ])
                                ->toArray())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->disabled(fn (?Model $record): bool => $record instanceof PotentialTransfer && $record->exists)
                            ->dehydrated()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (! $state) {
                                    $set('from_department_id', null);
                                    $set('from_designation_id', null);
                                    $set('to_department_id', null);
                                    $set('to_designation_id', null);

                                    return;
                                }

                                $employee = Employee::query()
                                    ->where('employee_code', $state)
                                    ->first();

                                if ($employee) {
                                    $set('from_department_id', $employee->department_id);
                                    $set('from_designation_id', $employee->designation_id);
                                    $set('to_department_id', $employee->department_id);
                                    $set('to_designation_id', $employee->designation_id);
                                }
                            }),
                    ]),
                Section::make('Potential Transfer & Training Details')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->schema([
                                Select::make('to_department_id')
                                    ->label('Target Department')
                                    ->options(fn (): array => Department::query()->pluck('name', 'id')->toArray())
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->disabled($isLocked)
                                    ->afterStateUpdated(fn (Set $set) => $set('to_designation_id', null)),
                                Select::make('to_designation_id')
                                    ->label('Target Designation')
                                    ->options(fn (Get $get): array => self::getDesignationOptions(
                                        filled($get('to_department_id')) ? (int) $get('to_department_id') : null
                                    ))
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->disabled($isLocked),
                                Select::make('status')
                                    ->label('Status')
                                    ->options(function (?Model $record): array {
                                        $options = PotentialTransfer::getStatusOptions();

                                        if (! ($record instanceof PotentialTransfer && $record->isTransferred())) {
                                            unset($options[PotentialTransfer::STATUS_TRANSFERRED]);
                                        }

                                        return $options;
                                    })
                                    ->default(PotentialTransfer::STATUS_IN_TRAINING)
                                    ->native(false)
                                    ->required()
                                    ->disabled($isLocked),
                                DatePicker::make('training_start_date')
                                    ->label('Training Start Date')
                                    ->native(false)
                                    ->nullable()
                                    ->disabled($isLocked),
                                DatePicker::make('expected_transfer_date')
                                    ->label('Expected Transfer Date')
                                    ->native(false)
                                    ->nullable()
                                    ->disabled($isLocked),
                            ]),
                        Textarea::make('remarks')
                            ->label('Training / Eligibility Remarks')
                            ->rows(3)
                            ->columnSpanFull()
                            ->disabled($isLocked),
                    ]),
                ActionLogSection::make(),
            ]);
    }
}
