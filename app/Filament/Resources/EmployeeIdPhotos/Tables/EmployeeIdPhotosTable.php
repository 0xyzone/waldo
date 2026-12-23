<?php

namespace App\Filament\Resources\EmployeeIdPhotos\Tables;

use App\Filament\Pages\VerifyIdCard;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeIdPhoto;
use App\Models\EmployeeIdVerification;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeIdPhotosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'employee.department',
                'employee.designation',
                'uploader',
            ]))
            ->recordAction(EditAction::class)
            ->columns([
                ImageColumn::make('photo_preview')
                    ->label('ID Photo')
                    ->state(fn (EmployeeIdPhoto $record): ?string => $record->photo_url)
                    ->circular()
                    ->imageSize(52)
                    ->placeholder('Missing'),
                TextColumn::make('employee_code')
                    ->label('Code')
                    ->badge()
                    ->color('info')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        if (DB::connection()->getDriverName() === 'sqlite') {
                            return $query->orderByRaw('CAST(SUBSTR(employee_id_photos.employee_code, 4) AS INTEGER) '.$direction);
                        }

                        return $query->orderByRaw('CAST(SUBSTR(employee_id_photos.employee_code, 4) AS UNSIGNED) '.$direction);
                    }),
                TextColumn::make('employee.name')
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (EmployeeIdPhoto $record): ?string => $record->employee?->is_manager ? 'Manager / Supervisor' : null),
                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Unassigned')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.designation.name')
                    ->label('Designation')
                    ->placeholder('Unassigned')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.employee_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Active' => 'success',
                        'Suspended' => 'warning',
                        'Resigned' => 'info',
                        'Terminated' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('photo_status')
                    ->label('Photo')
                    ->badge()
                    ->state(fn (EmployeeIdPhoto $record): string => $record->hasPhoto() ? 'Uploaded' : 'Missing')
                    ->color(fn (EmployeeIdPhoto $record): string => $record->hasPhoto() ? 'success' : 'warning')
                    ->icon(fn (EmployeeIdPhoto $record): Heroicon => $record->hasPhoto() ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationCircle),
                TextColumn::make('photo_uploaded_at')
                    ->label('Updated At')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Not uploaded')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('uploader.name')
                    ->label('Uploaded By')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('employee_code', 'asc')
            ->filters([
                TernaryFilter::make('has_photo')
                    ->label('Photo Status')
                    ->placeholder('All Employees')
                    ->trueLabel('Uploaded Only')
                    ->falseLabel('Missing Photo Only')
                    ->queries(
                        true: fn (Builder $query): Builder => $query
                            ->whereNotNull('photo_path')
                            ->where('photo_path', '!=', ''),
                        false: fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                            $inner->whereNull('photo_path')
                                ->orWhere('photo_path', '');
                        }),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                SelectFilter::make('department')
                    ->label('Department')
                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('department_id', $data['value']))
                        : $query),
                SelectFilter::make('designation')
                    ->label('Designation')
                    ->options(fn (): array => Designation::query()->orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('designation_id', $data['value']))
                        : $query),
                SelectFilter::make('employee_status')
                    ->label('Employment Status')
                    ->options([
                        'Active' => 'Active',
                        'Suspended' => 'Suspended',
                        'Resigned' => 'Resigned',
                        'Terminated' => 'Terminated',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('employee_status', $data['value']))
                        : $query),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(fn (EmployeeIdPhoto $record): string => $record->hasPhoto() ? 'Change Photo' : 'Upload Photo')
                    ->icon(Heroicon::OutlinedCamera)
                    ->color(fn (EmployeeIdPhoto $record): string => $record->hasPhoto() ? 'gray' : 'primary')
                    ->modalHeading(fn (EmployeeIdPhoto $record): string => 'ID Photo — '.($record->employee?->name ?? $record->employee_code).' ('.$record->employee_code.')')
                    ->modalDescription('Upload and circle-crop the portrait photo for employee ID card printing.')
                    ->modalSubmitActionLabel('Save ID Photo')
                    ->modalWidth('3xl')
                    ->slideOver(false),
                Action::make('downloadPhoto')
                    ->label('Download PNG')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (EmployeeIdPhoto $record): bool => $record->hasPhoto()
                        && Storage::disk(EmployeeIdPhoto::PHOTO_DISK)->exists((string) $record->photo_path))
                    ->action(fn (EmployeeIdPhoto $record): StreamedResponse => Storage::disk(EmployeeIdPhoto::PHOTO_DISK)
                        ->download((string) $record->photo_path, $record->download_filename)),
                Action::make('regenerateQrToken')
                    ->label('Rotate QR Token')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(fn (EmployeeIdPhoto $record): string => 'Rotate QR Token — '.strtoupper((string) $record->employee_code))
                    ->modalDescription('Generating a new security QR token immediately invalidates any previously printed ID card QR codes for this employee. Proceed?')
                    ->visible(fn (): bool => VerifyIdCard::canRegenerateTokens())
                    ->action(function (EmployeeIdPhoto $record): void {
                        $verification = EmployeeIdVerification::ensureForEmployeeCode((string) $record->employee_code)->rotateToken();

                        Notification::make()
                            ->title('QR Verification Token Rotated')
                            ->body(strtoupper((string) $record->employee_code)." updated to Token v{$verification->token_version}. Old card QRs are now invalid.")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
