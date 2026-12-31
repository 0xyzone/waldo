<?php

namespace App\Filament\Resources\BiometricAllotment\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\BiometricAllotment\BiometricAllotmentResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\BiometricAllotment;
use App\Models\DiscordSetting;
use App\Models\Employee;
use App\Services\DiscordService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BiometricAllotmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Done' => 'success',
                        'Left Job' => 'danger',
                        'Not Done Yet' => 'warning',
                        'Bio Not Required' => 'info',
                    }),
                TextColumn::make('code')
                    ->label('Code')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('department.name')
                    ->label('Department'),
                TextColumn::make('join_date')
                    ->label('Joined Date'),
                TextColumn::make('enrolled_date')
                    ->date(),
                TextColumn::make('set_by')
                    ->label('Set By')
                    ->limit(10)
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Shuraz' => 'info',
                        'Saugat' => 'danger',
                        'Suraj Raj Karmacharya' => 'warning',
                        'Prabesh' => 'primary',
                        default => 'gray',
                    }),
                IconColumn::make('old_checkout_device')
                    ->label('Old CO Device')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('new_checkin')
                    ->label('New Checkin')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('new_checkout')
                    ->label('New Checkout')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('shift')
                    ->label('Shift'),
                TextColumn::make('remarks')
                    ->label('Remarks')
                    ->limit(20)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->icon('heroicon-o-phone')
                    ->iconColor('info')
                    ->copyable()
                    ->copyMessage('Phone number copied!')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('M d, Y H:i A')
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('M d, Y H:i A')
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['department', 'employee:employee_code,employee_status'])
                ->orderByRaw('CAST(REGEXP_REPLACE(code, "[^0-9]", "") AS UNSIGNED) DESC'))
            ->filters([
                SelectFilter::make('department_id')
                    ->label('Department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'Done' => 'Done',
                        'Left Job' => 'Left Job',
                        'Not Done Yet' => 'Not Done Yet',
                        'Bio Not Required' => 'Bio Not Required',
                    ]),
                Filter::make('enrolled_date')
                    ->form([
                        DatePicker::make('enrolled_from')
                            ->label('Enrolled From')
                            ->native(false),
                        DatePicker::make('enrolled_to')
                            ->label('Enrolled To')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['enrolled_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('enrolled_date', '>=', $date)
                            )
                            ->when(
                                $data['enrolled_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('enrolled_date', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                Action::make('call')
                    ->label('Call')
                    ->icon('heroicon-o-phone')
                    ->color('info')
                    ->iconButton()
                    ->url(fn ($record) => $record->phone ? 'tel:'.$record->phone : null)
                    ->openUrlInNewTab(false)
                    ->requiresConfirmation()
                    ->visible(fn ($record) => filled($record->phone)),
                Action::make('viewConvertedEmployee')
                    ->label('View Employee')
                    ->tooltip('View Converted Employee')
                    ->icon('heroicon-o-user')
                    ->color('success')
                    ->iconButton()
                    ->visible(fn (BiometricAllotment $record): bool => self::canViewConvertedEmployee($record->employee))
                    ->url(fn (BiometricAllotment $record): string => self::convertedEmployeeUrl($record)),
                Action::make('add to employee')
                    ->label('Convert')
                    ->button()
                    ->visible(function ($record) {
                        $auth = auth()->user();
                        if ($auth->hasRole('HR')) {
                            return ! ($record->employee instanceof Employee) && $record?->status !== 'Bio Not Required';
                        }

                        return false;
                    })
                    ->form([
                        TextInput::make('code')
                            ->label('Employee Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->default(fn ($record) => $record->code),
                        TextInput::make('name')
                            ->label('Employee Name')
                            ->required()
                            ->default(fn ($record) => $record->name),
                        TextInput::make('phone_number')
                            ->default(fn ($record) => $record?->phone),
                        Select::make('department_id')
                            ->relationship('department', 'name')
                            ->label('Department')
                            ->required()
                            ->default(fn ($record) => $record->department_id),
                        Select::make('shift')
                            ->label('Shift')
                            ->options([
                                'Morning' => 'Morning',
                                'Evening' => 'Evening',
                                'Night' => 'Night',
                            ])
                            ->default(fn ($record) => $record->shift),
                        TextInput::make('join_date_formatted')
                            ->label('Joined Date')
                            ->default(fn ($record) => self::formatConvertedJoinDate($record->join_date)),
                        TextInput::make('marital_status')
                            ->default('Single'),
                    ])
                    ->action(function (array $data) {
                        $employee = Employee::create([
                            'employee_code' => $data['code'],
                            'name' => $data['name'],
                            'department_id' => $data['department_id'],
                            'contact_number' => $data['phone_number'],
                            'employee_status' => 'Active',
                            'shift' => $data['shift'],
                            'tips_status' => 'Release',
                            'point_value' => 1,
                            'publish_tips' => false,
                            'tips_fixed' => true,
                            'join_date_formatted' => self::formatConvertedJoinDate($data['join_date_formatted'] ?? null),
                            'marital_status' => $data['marital_status'],
                        ]);
                        Notification::make()
                            ->title('Employee Created')
                            ->body('Employee created successfully')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->headerActions([
                Action::make('sendDiscordNotification')
                    ->label('Send to Discord')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn () => auth()->user()->hasRole('HR'))
                    ->form([
                        Select::make('setting_id')
                            ->label('Bot Configuration')
                            ->options(fn () => DiscordSetting::whereNotNull('name')->pluck('name', 'id'))
                            ->searchable()
                            ->placeholder('Select a bot')
                            ->required()
                            ->live(),
                        Select::make('channel_id')
                            ->label('Target Discord Channel')
                            ->options(fn (Get $get) => $get('setting_id')
                                ? DiscordService::getChannelsGroupedByCategoryForSetting($get('setting_id'))
                                : [])
                            ->searchable()
                            ->placeholder('Select a channel')
                            ->required()
                            ->disabled(fn (Get $get) => ! $get('setting_id')),
                        Select::make('role_ids')
                            ->label('Mention Roles (Optional)')
                            ->multiple()
                            ->options(fn (Get $get) => $get('setting_id')
                                ? DiscordService::getRolesForSetting($get('setting_id'))
                                : [])
                            ->default(fn (Get $get) => $get('setting_id')
                                ? DiscordService::getDefaultRoleIdsForSetting($get('setting_id'))
                                : [])
                            ->searchable()
                            ->preload()
                            ->placeholder('Select role(s) to ping')
                            ->disabled(fn (Get $get) => ! $get('setting_id')),
                    ])
                    ->modalHeading('Send Biometric Requests to Discord')
                    ->modalDescription('Select the bot, target channel, and optional roles to ping about pending biometric allotment requests.')
                    ->action(function (array $data) {
                        $pendingAllotments = BiometricAllotment::where('status', 'Not Done Yet')->get();

                        if ($pendingAllotments->isEmpty()) {
                            Notification::make()
                                ->title('No Pending Allotments')
                                ->body('There are no biometric allotments with "Not Done Yet" status.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $setting = DiscordSetting::find($data['setting_id']);
                        if (! $setting || ! $setting->bot_token || ! $setting->guild_id) {
                            Notification::make()
                                ->title('Discord Setup Incomplete')
                                ->body('Please configure the Discord bot settings first in the Discord Setup page.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $selectedRoleIds = array_filter((array) ($data['role_ids'] ?? []));
                        if (! empty($selectedRoleIds)) {
                            $roleMentions = implode(' ', array_map(fn ($roleId) => "<@&{$roleId}>", $selectedRoleIds));
                        } else {
                            $roleMentions = DiscordService::getItRoleMentionForSetting($setting);
                        }

                        $description = "The following employees have been added and need their biometric enrollment completed:\n\n";
                        foreach ($pendingAllotments as $allotment) {
                            $description .= "• **{$allotment->name}** (Code: `{$allotment->code}`)\n";
                        }

                        $embed = [
                            'title' => '🚨 Pending Biometric Allotments',
                            'description' => $description,
                            'color' => 0xFFCC00,
                            'timestamp' => now()->toISOString(),
                            'footer' => [
                                'text' => 'Waldo Biometric Allotments',
                            ],
                        ];

                        $content = "{$roleMentions} - New biometric allotment(s) require action:";

                        $success = DiscordService::sendEmbedMessageForSetting(
                            $setting,
                            $data['channel_id'],
                            $embed,
                            $content
                        );

                        if ($success) {
                            Notification::make()
                                ->title('Discord Notification Sent')
                                ->body('Successfully notified the IT role on Discord.')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Failed to Send Notification')
                                ->body('An error occurred while trying to send the message to Discord. Please check your token and channel setup.')
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('bulk_convert_to_employee')
                        ->label('Convert to Employee')
                        ->icon('heroicon-o-user-plus')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Convert to Employee')
                        ->modalDescription('Selected records will be converted to employees in ascending employee code order. Records that are already converted or marked as "Bio Not Required" will be skipped.')
                        ->visible(function (): bool {
                            $user = auth()->user();

                            return $user->hasRole('super_admin') || $user->hasRole('HR');
                        })
                        ->action(function (Collection $records): void {
                            $sorted = $records->sortBy(fn ($record) => (int) preg_replace('/[^0-9]/', '', $record->code));

                            $converted = 0;
                            $skipped = 0;

                            foreach ($sorted as $record) {
                                if ($record->status === 'Bio Not Required') {
                                    $skipped++;

                                    continue;
                                }

                                $alreadyExists = Employee::where('employee_code', $record->code)->exists();

                                if ($alreadyExists) {
                                    $skipped++;

                                    continue;
                                }

                                Employee::create([
                                    'employee_code' => $record->code,
                                    'name' => $record->name,
                                    'department_id' => $record->department_id,
                                    'contact_number' => $record->phone,
                                    'employee_status' => 'Active',
                                    'shift' => $record->shift,
                                    'tips_status' => 'Release',
                                    'point_value' => 1,
                                    'publish_tips' => false,
                                    'tips_fixed' => true,
                                    'join_date_formatted' => self::formatConvertedJoinDate($record->join_date),
                                    'marital_status' => 'Single',
                                ]);

                                $converted++;
                            }

                            Notification::make()
                                ->title('Bulk Conversion Complete')
                                ->body("Converted: {$converted} | Skipped: {$skipped}")
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    /**
     * Check whether the current user may jump from a converted biometric allotment row to the employee's View modal.
     */
    public static function canViewConvertedEmployee(?Employee $employee): bool
    {
        if (! $employee instanceof Employee) {
            return false;
        }

        return BiometricAllotmentResource::canShield('ViewConvertedEmployee')
            && EmployeeResource::canViewAny()
            && EmployeeResource::canView($employee);
    }

    /**
     * Build the Employees list URL that opens the converted employee's View modal in the same tab.
     */
    public static function convertedEmployeeUrl(BiometricAllotment $record): string
    {
        $employee = $record->employee;

        if (! $employee instanceof Employee) {
            return EmployeeResource::getUrl('index');
        }

        return EmployeeResource::getUrl('index', self::convertedEmployeeUrlParameters($employee));
    }

    /**
     * Compute query parameters needed to deep-link to an employee's View modal across all status tabs.
     *
     * @return array<string, string>
     */
    public static function convertedEmployeeUrlParameters(Employee $employee): array
    {
        $parameters = [
            'tableAction' => 'view',
            'tableActionRecord' => (string) $employee->employee_code,
        ];

        // Non-active employees are filtered out of the default 'active' tab on ListEmployees.
        if ($employee->employee_status !== 'Active') {
            $parameters['tab'] = 'all';
        }

        return $parameters;
    }

    /**
     * Normalize biometric joining date strings (including "d F, Y" comma-year values) without PHP strtotime() year fallback.
     */
    private static function formatConvertedJoinDate(?string $joinDate): ?string
    {
        $trimmed = trim((string) ($joinDate ?? ''));

        if ($trimmed === '') {
            return null;
        }

        return Employee::parseDateValue($trimmed)?->format('d F, Y') ?? $trimmed;
    }
}
