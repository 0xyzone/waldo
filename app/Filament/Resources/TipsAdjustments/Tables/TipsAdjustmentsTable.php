<?php

namespace App\Filament\Resources\TipsAdjustments\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Models\Department;
use App\Models\Designation;
use App\Models\TipsAdjustment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TipsAdjustmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('#')
                    ->rowIndex(),
                SelectColumn::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'applied' => 'Applied',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),
                TextColumn::make('employee.employee_code')
                    ->label('Employee Code')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Name')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->sortable(),
                TextColumn::make('employee.designation.name')
                    ->label('Designation')
                    ->sortable(),
                TextColumn::make('for_month')
                    ->label('For Month')
                    ->formatStateUsing(fn ($state) => ucfirst((string) $state).' Release')
                    ->sortable(),
                TextColumn::make('year')
                    ->label('Year')
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->numeric()
                    ->copyable()
                    ->copyableState(fn ($record) => (string) ($record->amount + 0))
                    ->copyMessage(fn ($record) => ($record->amount + 0).' copied!')
                    ->formatStateUsing(function ($record) {
                        $cleanAmount = $record->amount + 0;

                        return $record->type === 'add'
                            ? '+ '.$cleanAmount
                            : '- '.$cleanAmount;
                    })
                    ->color(fn ($record) => $record->type === 'add' ? 'success' : 'danger')
                    ->badge()
                    ->sortable(),
                TextColumn::make('remarks')
                    ->limit(20)
                    ->tooltip(fn (TipsAdjustment $record) => $record->remarks),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->recordClasses(fn (TipsAdjustment $record) => match (strtolower((string) $record->status)) {
                'applied' => 'bg-sky-50/90 dark:bg-sky-950/60 border-l-4 border-sky-500 dark:border-sky-700',
                'completed' => 'bg-emerald-50/90 dark:bg-emerald-950/60 border-l-4 border-emerald-500 dark:border-emerald-700',
                'cancelled' => 'bg-slate-100/90 dark:bg-slate-800/60 border-l-4 border-slate-400 dark:border-slate-600',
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
                SelectFilter::make('for_month')
                    ->label('For Month')
                    ->options([
                        'january' => 'January Release',
                        'february' => 'February Release',
                        'march' => 'March Release',
                        'april' => 'April Release',
                        'may' => 'May Release',
                        'june' => 'June Release',
                        'july' => 'July Release',
                        'august' => 'August Release',
                        'september' => 'September Release',
                        'october' => 'October Release',
                        'november' => 'November Release',
                        'december' => 'December Release',
                    ])
                    ->native(false),
                Filter::make('year')
                    ->label('Year')
                    ->form([
                        Select::make('year')
                            ->label('Year')
                            ->options(array_combine(range(now()->year + 1, 2020), range(now()->year + 1, 2020)))
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['year'] ?? null,
                            fn (Builder $query, $year): Builder => $query->where('year', $year)
                        );
                    }),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('Created From')
                            ->native(false),
                        DatePicker::make('created_to')
                            ->label('Created To')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['created_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('5xl'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
