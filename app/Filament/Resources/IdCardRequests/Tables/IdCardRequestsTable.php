<?php

namespace App\Filament\Resources\IdCardRequests\Tables;

use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Pages\GenerateIdCards;
use App\Filament\Resources\IdCardFines\IdCardFineResource;
use App\Filament\Resources\IdCardRequests\IdCardRequestResource;
use App\Models\DiscordSetting;
use App\Models\Employee;
use App\Models\IdCardFine;
use App\Models\IdCardRequest;
use App\Models\User;
use App\Services\DiscordService;
use App\Support\TabCountCache;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class IdCardRequestsTable
{
    /**
     * Status workflow options in progression order.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'pending' => 'Pending',
            'designed' => 'Designed',
            'sent for print' => 'Sent for Print',
            'done' => 'Done',
        ];
    }

    public static function nextStatusFor(?string $current): ?string
    {
        return match ($current) {
            'pending' => 'designed',
            'designed' => 'sent for print',
            'sent for print' => 'done',
            default => null,
        };
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'designed' => 'info',
            'sent for print' => 'primary',
            'done' => 'success',
            default => 'gray',
        };
    }

    public static function statusIcon(?string $status): Heroicon
    {
        return match ($status) {
            'pending' => Heroicon::OutlinedClock,
            'designed' => Heroicon::OutlinedPencilSquare,
            'sent for print' => Heroicon::OutlinedPrinter,
            'done' => Heroicon::OutlinedCheckCircle,
            default => Heroicon::OutlinedQuestionMarkCircle,
        };
    }

    public static function makeSendToDiscordAction(): Action
    {
        return Action::make('sendDiscordNotification')
            ->label('Send to Discord')
            ->icon('heroicon-o-paper-airplane')
            ->color('gray')
            ->visible(function (): bool {
                $user = Auth::user();

                return IdCardRequestResource::canShield('SendDiscordNotification')
                    || ($user instanceof User && $user->hasRole(['super_admin', 'HR']));
            })
            ->schema([
                Select::make('setting_id')
                    ->label('Bot Configuration')
                    ->options(fn (): array => DiscordSetting::whereNotNull('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->placeholder('Select a bot')
                    ->required()
                    ->live(),
                Select::make('channel_id')
                    ->label('Target Discord Channel')
                    ->options(fn (Get $get): array => $get('setting_id')
                        ? DiscordService::getChannelsGroupedByCategoryForSetting($get('setting_id'))
                        : [])
                    ->searchable()
                    ->placeholder('Select a channel')
                    ->required()
                    ->disabled(fn (Get $get): bool => ! $get('setting_id')),
                Select::make('role_ids')
                    ->label('Mention Roles (Optional)')
                    ->multiple()
                    ->options(fn (Get $get): array => $get('setting_id')
                        ? DiscordService::getRolesForSetting($get('setting_id'))
                        : [])
                    ->default(fn (Get $get): array => $get('setting_id')
                        ? DiscordService::getDefaultRoleIdsForSetting($get('setting_id'))
                        : [])
                    ->searchable()
                    ->preload()
                    ->placeholder('Select role(s) to ping')
                    ->disabled(fn (Get $get): bool => ! $get('setting_id')),
            ])
            ->modalHeading('Send ID Card Requests to Discord')
            ->modalDescription('Select the bot, target Discord channel, and roles to notify about pending ID card reprint requests.')
            ->action(function (array $data): void {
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
            });
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['latestIdCardFine']))
            ->striped()
            ->columns([
                TextColumn::make('employee_code')
                    ->label('Code')
                    ->badge()
                    ->fontFamily('mono')
                    ->color(fn (IdCardRequest $record): string => filled($record->employee_code) ? 'primary' : 'gray')
                    ->state(fn (IdCardRequest $record): string => filled($record->employee_code) ? strtoupper((string) $record->employee_code) : 'Custom')
                    ->tooltip(fn (IdCardRequest $record): string => $record->source === 'employee' ? 'Existing Employee Record' : 'Custom Entry')
                    ->copyable(fn (IdCardRequest $record): bool => filled($record->employee_code))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee_name')
                    ->label('Employee')
                    ->searchable(['employee_name', 'employee_code', 'employee_designation'])
                    ->sortable()
                    ->weight('bold')
                    ->wrap()
                    ->description(function (IdCardRequest $record): string {
                        $desig = trim((string) ($record->employee_designation ?? ''));
                        $sourceLabel = $record->source === 'custom' && filled($record->employee_code) ? 'Custom Entry' : null;

                        return collect([$desig !== '' ? $desig : null, $sourceLabel])
                            ->filter()
                            ->implode(' · ') ?: 'No designation';
                    }),
                TextColumn::make('employee_department')
                    ->label('Department')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('notes')
                    ->label('IT Notes')
                    ->wrap()
                    ->lineClamp(2)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('No notes')
                    ->color(fn (?string $state): string => filled($state) ? 'gray' : 'gray'),
                TextColumn::make('latestIdCardFine.amount')
                    ->label('ID Fine')
                    ->badge()
                    ->state(function (IdCardRequest $record): string {
                        $fine = $record->latestIdCardFine;
                        if (! $fine) {
                            return 'No Fine';
                        }

                        $ackStatus = ($fine->acknowledged && $fine->finance_acknowledged)
                            ? 'Ack.'
                            : 'Pending';

                        return 'NPR '.number_format((float) $fine->amount, 0)." · {$ackStatus}";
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
                            return 'No fine logged for this request';
                        }

                        return "{$fine->reason} — ".ucfirst((string) $fine->for_month)." {$fine->for_year}";
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::statusOptions()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => self::statusColor($state))
                    ->icon(fn (?string $state): Heroicon => self::statusIcon($state))
                    ->sortable()
                    ->tooltip('Click to update request status')
                    ->action(
                        Action::make('update_status')
                            ->modalHeading(fn (IdCardRequest $record): string => "Update Status — {$record->employee_name}")
                            ->modalDescription(fn (IdCardRequest $record): string => 'Select the current stage for this ID card request.')
                            ->modalWidth('md')
                            ->modalSubmitActionLabel('Save Status')
                            ->visible(fn (IdCardRequest $record): bool => IdCardRequestResource::canEdit($record))
                            ->fillForm(fn (IdCardRequest $record): array => [
                                'status' => $record->status,
                                'notes' => $record->notes,
                            ])
                            ->schema([
                                Select::make('status')
                                    ->label('Request Status')
                                    ->options(self::statusOptions())
                                    ->required()
                                    ->native(false),
                                Textarea::make('notes')
                                    ->label('IT Notes')
                                    ->rows(3),
                            ])
                            ->action(function (array $data, IdCardRequest $record): void {
                                $record->update([
                                    'status' => $data['status'],
                                    'notes' => $data['notes'] ?? $record->notes,
                                ]);

                                TabCountCache::flush();

                                Notification::make()
                                    ->title('Status Updated')
                                    ->body("{$record->employee_name} marked as ".(self::statusOptions()[$data['status']] ?? $data['status']).'.')
                                    ->success()
                                    ->send();
                            }),
                    ),
                TextColumn::make('created_at')
                    ->label('Requested')
                    ->date('M d, Y')
                    ->description(fn (IdCardRequest $record): ?string => $record->created_at?->format('h:i A'))
                    ->tooltip(fn (IdCardRequest $record): ?string => $record->created_at?->format('M d, Y h:i A'))
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'employee' => 'Existing Employee',
                        'custom' => 'Custom Entry',
                        default => (string) $state,
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employee_designation')
                    ->label('Designation')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (IdCardRequest $record): string => match ($record->status) {
                'done' => 'border-l-4 border-emerald-500',
                'sent for print' => 'border-l-4 border-orange-500',
                'designed' => 'border-l-4 border-sky-500',
                default => 'border-l-4 border-amber-500',
            })
            ->emptyStateHeading('No ID Card Requests')
            ->emptyStateDescription('Create a new ID card request or clear your search and filters.')
            ->emptyStateIcon(Heroicon::OutlinedIdentification)
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::statusOptions())
                    ->native(false),
                SelectFilter::make('employee_department')
                    ->label('Department')
                    ->options(fn (): array => IdCardRequest::query()
                        ->whereNotNull('employee_department')
                        ->where('employee_department', '!=', '')
                        ->distinct()
                        ->orderBy('employee_department')
                        ->pluck('employee_department', 'employee_department')
                        ->toArray())
                    ->searchable()
                    ->native(false),
                SelectFilter::make('source')
                    ->label('Source')
                    ->options([
                        'employee' => 'Existing Employee',
                        'custom' => 'Custom Entry',
                    ])
                    ->native(false),
                Filter::make('created_at')
                    ->schema([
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
                                $data['created_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['created_to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                Action::make('generate_id_card')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->color('success')
                    ->hiddenLabel()
                    ->tooltip('Design & Download ID Card (.jpg)')
                    ->visible(fn (): bool => GenerateIdCards::canAccess())
                    ->modalHeading(fn (IdCardRequest $record): string => 'Generate ID Card — '.(filled($record->employee_code) ? strtoupper((string) $record->employee_code).' • ' : '').$record->employee_name)
                    ->modalDescription('Preview the ID card, override any fields or upload a temporary circular photo if needed, and download directly as a print-ready .jpg.')
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (IdCardRequest $record): HtmlString => new HtmlString(
                        Blade::render(
                            '@livewire(\'id-card-request-quick-generator\', [\'requestId\' => $requestId], key($componentKey))',
                            [
                                'requestId' => $record->id,
                                'componentKey' => 'quick-id-req-'.$record->id.'-'.($record->updated_at?->timestamp ?? 0),
                            ]
                        )
                    )),
                Action::make('advance_status')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->color('primary')
                    ->hiddenLabel()
                    ->tooltip(function (IdCardRequest $record): string {
                        $next = self::nextStatusFor($record->status);

                        return $next ? 'Move to '.self::statusOptions()[$next] : 'Completed';
                    })
                    ->visible(fn (IdCardRequest $record): bool => self::nextStatusFor($record->status) !== null && IdCardRequestResource::canEdit($record))
                    ->action(function (IdCardRequest $record): void {
                        $next = self::nextStatusFor($record->status);
                        if (! $next) {
                            return;
                        }

                        $record->update(['status' => $next]);
                        TabCountCache::flush();

                        Notification::make()
                            ->title('Status Updated')
                            ->body("{$record->employee_name} moved to ".self::statusOptions()[$next].'.')
                            ->success()
                            ->send();
                    }),
                Action::make('log_fine')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color(fn (IdCardRequest $record): string => $record->latestIdCardFine ? 'gray' : 'warning')
                    ->hiddenLabel()
                    ->tooltip(fn (IdCardRequest $record): string => $record->latestIdCardFine ? 'Fine already logged — click to add another' : 'Log NPR 500 ID Card Fine')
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
                ViewAction::make()
                    ->hiddenLabel()
                    ->tooltip('View full request details')
                    ->slideOver()
                    ->modalWidth('xl')
                    ->modalHeading(fn (IdCardRequest $record): string => "ID Card Request #{$record->id} — {$record->employee_name}")
                    ->schema([
                        Section::make('Request Summary')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('employee_code')
                                    ->label('Employee Code')
                                    ->badge()
                                    ->fontFamily('mono')
                                    ->state(fn (IdCardRequest $record): string => filled($record->employee_code) ? strtoupper((string) $record->employee_code) : 'Custom Entry'),
                                TextEntry::make('status')
                                    ->label('Current Status')
                                    ->badge()
                                    ->color(fn (IdCardRequest $record): string => self::statusColor($record->status))
                                    ->state(fn (IdCardRequest $record): string => self::statusOptions()[$record->status] ?? ucfirst((string) $record->status)),
                                TextEntry::make('employee_name')
                                    ->label('Employee Name')
                                    ->weight('bold'),
                                TextEntry::make('employee_department')
                                    ->label('Department')
                                    ->placeholder('—'),
                                TextEntry::make('employee_designation')
                                    ->label('Designation')
                                    ->placeholder('—'),
                                TextEntry::make('source')
                                    ->label('Entry Source')
                                    ->state(fn (IdCardRequest $record): string => $record->source === 'employee' ? 'Existing Employee' : 'Custom Entry'),
                                TextEntry::make('notes')
                                    ->label('IT Notes')
                                    ->placeholder('No IT notes recorded.')
                                    ->columnSpanFull(),
                                TextEntry::make('created_at')
                                    ->label('Requested At')
                                    ->dateTime('M d, Y h:i A'),
                                TextEntry::make('updated_at')
                                    ->label('Last Updated')
                                    ->dateTime('M d, Y h:i A'),
                            ]),
                    ]),
                ActionGroup::make([
                    EditAction::make()
                        ->label('Edit Request'),
                    DeleteAction::make()
                        ->label('Delete Request'),
                ])
                    ->tooltip('More actions'),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('generate_selected_id_cards_zip')
                        ->label('Generate ID Cards (ZIP)')
                        ->icon('heroicon-m-archive-box-arrow-down')
                        ->color('success')
                        ->visible(fn (): bool => GenerateIdCards::canAccess())
                        ->action(function (Collection $records, $livewire): void {
                            $ids = $records->pluck('id')->filter()->values()->all();
                            $livewire->redirect(GenerateIdCards::getUrl([
                                'request_ids' => implode(',', $ids),
                            ]));
                        }),
                    BulkAction::make('bulk_status')
                        ->label('Update Status')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('primary')
                        ->schema([
                            Select::make('status')
                                ->label('New Status')
                                ->options(self::statusOptions())
                                ->required()
                                ->native(false),
                        ])
                        ->action(function (array $data, Collection $records): void {
                            $records->each(fn (IdCardRequest $record) => $record->update(['status' => $data['status']]));
                            TabCountCache::flush();

                            Notification::make()
                                ->title('Statuses Updated')
                                ->body("Updated {$records->count()} request(s) to ".(self::statusOptions()[$data['status']] ?? $data['status']).'.')
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
