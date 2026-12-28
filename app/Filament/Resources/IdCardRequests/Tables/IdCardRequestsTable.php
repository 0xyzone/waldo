<?php

namespace App\Filament\Resources\IdCardRequests\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Filament\Resources\IdCardRequests\IdCardRequestResource;
use App\Models\DiscordSetting;
use App\Models\Employee;
use App\Models\IdCardFine;
use App\Models\IdCardRequest;
use App\Models\User;
use App\Services\DiscordService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class IdCardRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['latestIdCardFine']))
            ->columns([
                SelectColumn::make('status')
                    ->label('Record Status')
                    ->options([
                        'pending' => 'Pending',
                        'designed' => 'Designed',
                        'sent for print' => 'Sent for Print',
                        'done' => 'Done',
                    ])
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->color('secondary')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'employee' => 'Existing Employee',
                        'custom' => 'Custom Entry',
                        default => (string) $state,
                    }),
                TextColumn::make('employee_code')
                    ->label('Employee Code')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('employee_name')
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('employee_designation')
                    ->label('Designation')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('employee_department')
                    ->label('Department')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('notes')
                    ->label('IT Notes')
                    ->limit(30)
                    ->tooltip(fn ($state) => $state)
                    ->placeholder('—'),
                TextColumn::make('latestIdCardFine.amount')
                    ->label('ID Fine')
                    ->badge()
                    ->formatStateUsing(function ($state, IdCardRequest $record): string {
                        $fine = $record->latestIdCardFine;
                        if (! $fine) {
                            return '—';
                        }

                        $ackStatus = ($fine->acknowledged && $fine->finance_acknowledged)
                            ? 'Ack.'
                            : 'Pending Ack.';

                        return 'NPR '.number_format((float) $fine->amount, 0)." • {$ackStatus}";
                    })
                    ->color(function (IdCardRequest $record): string {
                        $fine = $record->latestIdCardFine;
                        if (! $fine) {
                            return 'gray';
                        }

                        return ($fine->acknowledged && $fine->finance_acknowledged) ? 'success' : 'warning';
                    })
                    ->tooltip(function (IdCardRequest $record): ?string {
                        $fine = $record->latestIdCardFine;
                        if (! $fine) {
                            return null;
                        }

                        return "{$fine->reason} — ".ucfirst((string) $fine->for_month)." {$fine->for_year}";
                    })
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Created Date')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Updated Date')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Record Status')
                    ->options([
                        'pending' => 'Pending',
                        'designed' => 'Designed',
                        'sent for print' => 'Sent for Print',
                        'done' => 'Done',
                    ]),
                SelectFilter::make('source')
                    ->label('Source')
                    ->options([
                        'employee' => 'Existing Employee',
                        'custom' => 'Custom Entry',
                    ]),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')
                            ->label('Requested From')
                            ->native(false),
                        DatePicker::make('created_to')
                            ->label('Requested To')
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
                Action::make('log_fine')
                    ->label(fn (IdCardRequest $record): string => $record->latestIdCardFine ? 'Fine Logged' : 'Log Fine')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color(fn (IdCardRequest $record): string => $record->latestIdCardFine ? 'gray' : 'warning')
                    ->button()
                    ->visible(function (): bool {
                        $user = Auth::user();

                        return $user instanceof User && $user->can('Create:IdCardFine');
                    })
                    ->modalHeading('Log ID Card Fine')
                    ->modalDescription(function (IdCardRequest $record): string {
                        if ($record->latestIdCardFine) {
                            $existing = $record->latestIdCardFine;

                            return "Note: Request #{$record->id} already has ID card fine #{$existing->id} (NPR ".number_format((float) $existing->amount, 0)." — {$existing->reason}). Submitting below will log an additional fine.";
                        }

                        return "Record an NPR 500 fine for employee reprint request #{$record->id} ({$record->employee_name}).";
                    })
                    ->modalSubmitActionLabel('Create ID Card Fine')
                    ->schema([
                        Select::make('employee_id')
                            ->label('Employee')
                            ->options(function (): array {
                                return Employee::with('department')
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(function (Employee $emp): array {
                                        $dept = $emp->department?->name ? " [{$emp->department->name}]" : '';

                                        return [$emp->employee_code => strtoupper($emp->employee_code).' | '.$emp->name.$dept];
                                    })
                                    ->toArray();
                            })
                            ->default(function (IdCardRequest $record): ?string {
                                if (blank($record->employee_code)) {
                                    return null;
                                }

                                return Employee::where('employee_code', $record->employee_code)->value('employee_code');
                            })
                            ->searchable()
                            ->preload()
                            ->required(),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Select::make('reason')
                                    ->label('Fine Reason')
                                    ->options(IdCardFine::reasonOptions())
                                    ->default('Lost')
                                    ->required()
                                    ->native(false),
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
                            ->default(fn (IdCardRequest $record): string => filled($record->notes)
                                ? "ID Card Request #{$record->id}: {$record->notes}"
                                : "Logged from ID Card Request #{$record->id}.")
                            ->rows(3),
                    ])
                    ->action(function (array $data, IdCardRequest $record): void {
                        $fine = IdCardFine::create([
                            'employee_id' => $data['employee_id'],
                            'id_card_request_id' => $record->id,
                            'created_by' => Auth::id(),
                            'reason' => $data['reason'],
                            'amount' => IdCardFine::FIXED_AMOUNT,
                            'for_month' => $data['for_month'],
                            'for_year' => (int) $data['for_year'],
                            'remarks' => $data['remarks'] ?? null,
                        ]);

                        Notification::make()
                            ->title('ID Card Fine Logged')
                            ->body("Logged NPR 500 ID card fine (#{$fine->id}) for {$fine->employee_id}.")
                            ->success()
                            ->actions([
                                Action::make('view_id_card_fines')
                                    ->label('View ID Card Fines')
                                    ->button()
                                    ->url(IdCardFineResource::getUrl('index')),
                            ])
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->headerActions([
                Action::make('sendDiscordNotification')
                    ->label('Send to Discord')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn () => IdCardRequestResource::canShield('SendDiscordNotification') || (auth()->user()?->hasRole(['super_admin', 'HR']) ?? false))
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
                    ->modalHeading('Send ID Card Requests to Discord')
                    ->modalDescription('Select the bot, target Discord channel, and roles to notify about pending ID card reprint requests.')
                    ->action(function (array $data) {
                        $pendingRequests = IdCardRequest::where('status', 'pending')->get();

                        if ($pendingRequests->isEmpty()) {
                            Notification::make()
                                ->title('No Pending Requests')
                                ->body('There are no ID card requests with "Pending" status.')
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

                        $description = "The following employees have requested an ID card reprint:\n\n";
                        foreach ($pendingRequests as $req) {
                            $code = $req->employee_code ?: 'N/A';
                            $dept = $req->employee_department ?: 'N/A';
                            $notes = $req->notes ? " — *Notes: {$req->notes}*" : '';
                            $description .= "• **{$req->employee_name}** (Code: `{$code}`, Dept: `{$dept}`){$notes}\n";
                        }

                        $embed = [
                            'title' => '🪪 Pending ID Card Reprint Requests',
                            'description' => $description,
                            'color' => 0x3B82F6,
                            'timestamp' => now()->toISOString(),
                            'footer' => [
                                'text' => 'Waldo IT ID Card Requests',
                            ],
                        ];

                        $content = "{$roleMentions} - New ID card request(s) require action:";

                        $success = DiscordService::sendEmbedMessageForSetting(
                            $setting,
                            $data['channel_id'],
                            $embed,
                            $content
                        );

                        if ($success) {
                            Notification::make()
                                ->title('Discord Notification Sent')
                                ->body('Successfully notified the selected roles/channel on Discord.')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Failed to Send Notification')
                                ->body('An error occurred while sending message to Discord.')
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
