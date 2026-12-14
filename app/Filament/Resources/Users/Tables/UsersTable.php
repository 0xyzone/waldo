<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\UserReactivationOtpService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use STS\FilamentImpersonate\Actions\Impersonate;
use STS\FilamentImpersonate\Facades\Impersonation;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('impersonate')
                    ->label('Impersonate')
                    ->state(fn (User $record): ?string => static::canImpersonateUser($record) ? 'Impersonate' : null)
                    ->badge()
                    ->color('warning')
                    ->icon('impersonate-icon')
                    ->alignCenter()
                    ->tooltip(fn (User $record): ?string => static::canImpersonateUser($record) ? "Impersonate {$record->name}" : null)
                    ->disabledClick(fn (User $record): bool => ! static::canImpersonateUser($record))
                    ->visible(fn (): bool => static::canAccessImpersonateAction())
                    ->extraHeaderAttributes(['class' => 'w-1 whitespace-nowrap'])
                    ->extraCellAttributes(['class' => 'w-1 whitespace-nowrap'])
                    ->extraAttributes(fn (User $record): array => static::canImpersonateUser($record) ? ['class' => 'cursor-pointer hover:opacity-85 transition'] : [])
                    ->action(function (User $record, Component $livewire): void {
                        if (! static::canAccessImpersonateAction() || ! static::canImpersonateUser($record)) {
                            return;
                        }

                        Impersonate::make()
                            ->livewire($livewire)
                            ->backTo(request()->header('referer') ?: UserResource::getUrl('index'))
                            ->redirectTo(Dashboard::getUrl())
                            ->impersonate($record);
                    }),
                TextColumn::make('#')
                    ->rowIndex(),
                ImageColumn::make('avatar_url')
                    ->label('Avatar')
                    ->circular()
                    ->disk('public')
                    ->defaultImageUrl(fn (User $record): string => $record->getDefaultAvatarDataUri()),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label('Username')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->onColor('success')
                    ->offColor('danger')
                    ->disabled(fn (User $record): bool => $record->id === auth()->id() || ! (bool) $record->is_active)
                    ->tooltip(fn (User $record): ?string => $record->id === auth()->id()
                        ? 'You cannot deactivate your own account.'
                        : (! (bool) $record->is_active ? 'Reactivation requires Super Admin OTP verification. Use the Reactivate button in Actions.' : 'Click to deactivate account.')
                    )
                    ->afterStateUpdated(function (User $record, bool $state): void {
                        Notification::make()
                            ->title('User Status Updated')
                            ->body("User {$record->name} is now ".($state ? 'Active' : 'Inactive').'.')
                            ->color($state ? 'success' : 'danger')
                            ->send();
                    }),
                TextColumn::make('email_verified_at')
                    ->label('Verified At')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge(),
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
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Account Status')
                    ->placeholder('All Users')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
                SelectFilter::make('role')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('Registered From')
                            ->native(false),
                        DatePicker::make('created_to')
                            ->label('Registered To')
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
                Action::make('reactivate')
                    ->label('Reactivate')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->visible(fn (User $record): bool => ! (bool) $record->is_active && (UserResource::canShield('ToggleActive') || (auth()->user()?->hasRole('super_admin') ?? false)))
                    ->modalHeading(fn (User $record): string => "Reactivate {$record->name}")
                    ->modalDescription(function (User $record, UserReactivationOtpService $otpService): HtmlString {
                        $masked = $otpService->getMaskedEmail();

                        return new HtmlString("A 6-digit security OTP code has been dispatched to <strong>{$masked}</strong>. Please enter the OTP to reactivate this account.");
                    })
                    ->modalSubmitActionLabel('Verify & Reactivate')
                    ->modalWidth('md')
                    ->mountUsing(function (Action $action, User $record, UserReactivationOtpService $otpService): void {
                        try {
                            $otpInfo = $otpService->generateAndSendOtp($record, auth()->user(), isResend: false);
                            if ($otpInfo['status'] === 'sent') {
                                Notification::make()
                                    ->title('OTP Dispatched')
                                    ->body("A 6-digit OTP code was sent to {$otpInfo['masked_email']}.")
                                    ->info()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Active OTP Available')
                                    ->body("An active OTP was already sent to {$otpInfo['masked_email']}. Cooldown active ({$otpInfo['cooldown']}s remaining).")
                                    ->info()
                                    ->send();
                            }
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Rate Limit Active')
                                ->body($e->getMessage())
                                ->warning()
                                ->send();
                        }
                    })
                    ->extraModalActions([
                        Action::make('resendOtp')
                            ->label('Resend Code')
                            ->icon('heroicon-o-arrow-path')
                            ->color('gray')
                            ->action(function (User $record, UserReactivationOtpService $otpService): void {
                                try {
                                    $otpInfo = $otpService->generateAndSendOtp($record, auth()->user(), isResend: true);
                                    Notification::make()
                                        ->title('New OTP Dispatched')
                                        ->body("A fresh 6-digit OTP code was sent to {$otpInfo['masked_email']}. Please wait {$otpInfo['cooldown']}s before requesting another.")
                                        ->success()
                                        ->send();
                                } catch (ValidationException $e) {
                                    Notification::make()
                                        ->title('Cannot Resend Yet')
                                        ->body($e->getMessage())
                                        ->warning()
                                        ->send();
                                }
                            }),
                    ])
                    ->form([
                        TextInput::make('otp')
                            ->label('6-Digit OTP Code')
                            ->placeholder('••••••')
                            ->required()
                            ->length(6)
                            ->numeric()
                            ->autocomplete(false)
                            ->autofocus()
                            ->helperText('Valid for 10 minutes. Check the configured admin email inbox.')
                            ->extraInputAttributes(['style' => 'letter-spacing: 0.35em; font-family: monospace; font-size: 1.25rem; text-align: center; font-weight: bold;']),
                    ])
                    ->action(function (array $data, User $record, UserReactivationOtpService $otpService): void {
                        $result = $otpService->verifyOtp($record, $data['otp']);

                        if ($result['status'] !== 'success') {
                            Notification::make()
                                ->title('Verification Failed')
                                ->body($result['message'])
                                ->danger()
                                ->send();

                            throw ValidationException::withMessages([
                                'otp' => $result['message'],
                            ]);
                        }

                        User::$allowReactivationWithoutOtp = true;
                        try {
                            $record->update(['is_active' => true]);
                        } finally {
                            User::$allowReactivationWithoutOtp = false;
                        }

                        Notification::make()
                            ->title('User Successfully Reactivated')
                            ->body("Account {$record->name} ({$record->email}) is now Active.")
                            ->success()
                            ->send();
                    }),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => "Deactivate {$record->name}")
                    ->modalDescription('Are you sure you want to deactivate this account? They will be immediately blocked from accessing the panel.')
                    ->modalSubmitActionLabel('Deactivate Account')
                    ->visible(fn (User $record): bool => (bool) $record->is_active && $record->id !== auth()->id() && (UserResource::canShield('ToggleActive') || (auth()->user()?->hasRole('super_admin') ?? false)))
                    ->action(function (User $record): void {
                        $record->update(['is_active' => false]);

                        Notification::make()
                            ->title('Account Deactivated')
                            ->body("User {$record->name} is now Inactive.")
                            ->danger()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assignRoles')
                        ->label('Assign Roles')
                        ->icon('heroicon-o-shield-check')
                        ->color('primary')
                        ->modalHeading('Assign Roles to Selected Users')
                        ->modalDescription('Select the roles to assign and specify whether to append them to existing roles or replace current roles for the selected users.')
                        ->modalSubmitActionLabel('Update Roles')
                        ->visible(fn (): bool => UserResource::canShield('AssignRoles') || (auth()->user()?->can('Update:User') ?? false) || (auth()->user()?->hasRole('super_admin') ?? false))
                        ->form([
                            Select::make('roles')
                                ->label('Roles to Assign')
                                ->options(function (): array {
                                    $query = Role::query()->orderBy('name');
                                    if (! (auth()->user()?->hasRole('super_admin') ?? false)) {
                                        $query->where('name', '!=', 'super_admin');
                                    }

                                    return $query->pluck('name', 'name')->toArray();
                                })
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->required()
                                ->helperText('Select one or more roles to assign.'),
                            Radio::make('assignment_mode')
                                ->label('Assignment Mode')
                                ->options([
                                    'append' => 'Append to existing roles (preserve current roles and add newly selected ones)',
                                    'replace' => 'Replace existing roles (overwrite and keep only the newly selected roles)',
                                ])
                                ->default('append')
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $roles = $data['roles'] ?? [];
                            $mode = $data['assignment_mode'] ?? 'append';

                            if (empty($roles)) {
                                return;
                            }

                            $records->each(function (User $user) use ($roles, $mode): void {
                                if ($mode === 'replace') {
                                    $user->syncRoles($roles);
                                } else {
                                    $user->assignRole($roles);
                                }
                            });

                            app(PermissionRegistrar::class)->forgetCachedPermissions();

                            $actionText = $mode === 'replace' ? 'replaced' : 'appended';
                            $userCount = $records->count();

                            Notification::make()
                                ->title('Roles Successfully Updated')
                                ->body("Roles were {$actionText} for {$userCount} user(s).")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function canAccessImpersonateAction(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        return (UserResource::canShield('Impersonate') || $user->hasRole('super_admin'))
            && ! Impersonation::isImpersonating();
    }

    public static function canImpersonateUser(User $record): bool
    {
        return static::canAccessImpersonateAction() && $record->id !== Auth::id();
    }
}
