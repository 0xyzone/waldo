<?php

namespace App\Filament\Resources\IdCardHolderDistributions\Tables;

use App\Filament\Forms\Components\CleanDatePicker;
use App\Models\Department;
use App\Models\IdCardHolderDistribution;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IdCardHolderDistributionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'employee.department:id,name',
                'employee.designation:id,name',
                'creator:id,name',
            ]))
            ->columns([
                TextColumn::make('creator.name')
                    ->label('Recorded By')
                    ->searchable()
                    ->sortable()
                    ->placeholder('System'),

                TextColumn::make('employee_id')
                    ->label('Emp. Code')
                    ->badge()
                    ->color('primary')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.name')
                    ->label('Recipient')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('employee.is_manager')
                    ->label('Role')
                    ->badge()
                    ->state(fn (IdCardHolderDistribution $record): string => ($record->employee?->is_manager ?? false) ? 'Manager' : 'Employee')
                    ->color(fn (IdCardHolderDistribution $record): string => ($record->employee?->is_manager ?? false) ? 'warning' : 'gray')
                    ->sortable(),

                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('employee.designation.name')
                    ->label('Designation')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->badge()
                    ->color('success')
                    ->suffix(' pcs')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total Distributed')->suffix(' pcs')),

                TextColumn::make('distribution_date')
                    ->label('Date')
                    ->date('M d, Y')
                    ->sortable(),

                TextColumn::make('distribution_time')
                    ->label('Time')
                    ->state(fn (IdCardHolderDistribution $record): ?string => $record->formatted_time)
                    ->badge()
                    ->color('gray')
                    ->fontFamily('mono')
                    ->sortable(),

                SelectColumn::make('status')
                    ->label('Status')
                    ->options(IdCardHolderDistribution::statusOptions())
                    ->selectablePlaceholder(false)
                    ->sortable(),

                TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(28)
                    ->tooltip(fn (IdCardHolderDistribution $record): ?string => $record->remarks)
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->recordClasses(fn (IdCardHolderDistribution $record): ?string => match ($record->status) {
                IdCardHolderDistribution::STATUS_PENDING => 'border-l-4 border-amber-500',
                IdCardHolderDistribution::STATUS_ISSUED => 'border-l-4 border-emerald-500',
                IdCardHolderDistribution::STATUS_RETURNED => 'border-l-4 border-slate-400',
                default => null,
            })
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(IdCardHolderDistribution::statusOptions())
                    ->native(false),

                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['value'] ?? null),
                            fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $emp): Builder => $emp->where('department_id', $data['value']))
                        );
                    })
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('managers_only')
                    ->label('Recipient Role')
                    ->placeholder('All Employees & Managers')
                    ->trueLabel('Managers Only')
                    ->falseLabel('Non-Managers Only')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('employee', fn (Builder $q): Builder => $q->where('is_manager', true)),
                        false: fn (Builder $query): Builder => $query->whereHas('employee', fn (Builder $q): Builder => $q->where('is_manager', false)),
                        blank: fn (Builder $query): Builder => $query,
                    ),

                Filter::make('date_range')
                    ->schema([
                        CleanDatePicker::make('date_from')
                            ->label('From Date')
                            ->clearable(),
                        CleanDatePicker::make('date_until')
                            ->label('Until Date')
                            ->clearable(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['date_from'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('distribution_date', '>=', $data['date_from'])
                            )
                            ->when(
                                filled($data['date_until'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('distribution_date', '<=', $data['date_until'])
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalWidth('4xl'),
                EditAction::make()
                    ->modalWidth('4xl'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
