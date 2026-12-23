<?php

namespace App\Filament\Resources\IdCardVerificationLogs\Tables;

use App\Models\IdCardVerificationLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IdCardVerificationLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Scanned At')
                    ->dateTime('d M Y, h:i:s A')
                    ->sortable(),

                TextColumn::make('employee_code')
                    ->label('Code')
                    ->badge()
                    ->color('info')
                    ->fontFamily('mono')
                    ->placeholder('Unknown')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee_name_snapshot')
                    ->label('Employee Name')
                    ->placeholder('Unrecognized QR')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('department_snapshot')
                    ->label('Department')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('designation_snapshot')
                    ->label('Designation')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('status_label')
                    ->label('Verification Verdict')
                    ->badge()
                    ->color(fn (IdCardVerificationLog $record): string => match ($record->verification_result) {
                        'verified' => 'success',
                        'caution' => 'warning',
                        default => 'danger',
                    })
                    ->sortable(),

                TextColumn::make('employee_status_snapshot')
                    ->label('Emp Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Active' => 'success',
                        'Suspended', 'Resigning This Month', 'Resigning this month' => 'warning',
                        'Resigned', 'Terminated', 'Inactive' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('—'),

                TextColumn::make('scan_method')
                    ->label('Method')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'camera_scanner' => 'Camera Scanner',
                        'manual_code' => 'Manual Lookup',
                        default => 'QR Link',
                    })
                    ->color('gray'),

                TextColumn::make('scanner_name')
                    ->label('Verified By')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('card_expiry_date')
                    ->label('Card Expiry')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->fontFamily('mono')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('verification_result')
                    ->label('Verdict')
                    ->options([
                        'verified' => 'Verified Active',
                        'caution' => 'Caution (Suspended / Resigning)',
                        'invalid' => 'Invalid / Expired / Inactive',
                        'revoked' => 'Revoked Token',
                        'not_found' => 'Unrecognized QR',
                    ]),

                SelectFilter::make('scan_method')
                    ->label('Scan Method')
                    ->options([
                        'camera_scanner' => 'Camera Scanner',
                        'qr_link' => 'Mobile QR Link',
                        'manual_code' => 'Manual Code / Input',
                    ]),
            ]);
    }
}
