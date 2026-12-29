<?php

namespace App\Filament\Resources\BiometricAllotment\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Filament\Forms\Components\CleanDatePicker as DatePicker;
use App\Filament\Resources\BiometricAllotment\BiometricAllotmentResource;
use App\Models\BiometricAllotment;
use App\Models\MapUser;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;
use Livewire\Component;

class BiometricAllotmentForm
{
    public static function configure(Schema $schema): Schema
    {
        $isIt = function (): bool {
            /** @var User|null $user */
            $user = Auth::user();

            return $user instanceof User && $user->hasRole('IT');
        };

        return $schema
            ->components([
                Section::make('Biometric Allotment Details')
                    ->headerActions([
                        Action::make('mark_done')
                            ->label('Mark as Done')
                            ->icon('heroicon-o-check-circle')
                            ->color('success')
                            ->size('sm')
                            ->labeledFrom('md')
                            ->tooltip('Mark as Done')
                            ->form([
                                Toggle::make('old_checkout_device')
                                    ->label('Old Checkout Device')
                                    ->required(),
                                Toggle::make('new_checkin')
                                    ->label('New Checkin')
                                    ->required(),
                                Toggle::make('new_checkout')
                                    ->label('New Checkout')
                                    ->required(),
                                Textarea::make('remarks')
                                    ->label('Remarks'),
                            ])
                            ->action(function (BiometricAllotment $record, array $data, Component $livewire) {
                                $mapuser = MapUser::where('user_id', Auth::id())->first();
                                $record->update([
                                    'status' => 'Done',
                                    'enrolled_date' => now(),
                                    'set_by' => $mapuser?->setby_name,
                                    'old_checkout_device' => $data['old_checkout_device'],
                                    'new_checkin' => $data['new_checkin'],
                                    'new_checkout' => $data['new_checkout'],
                                    'remarks' => $data['remarks'],
                                ]);
                                Notification::make()
                                    ->title('Marked as Done')
                                    ->body('Successfully Marked as Done')
                                    ->success()
                                    ->send();

                                $livewire->redirect(BiometricAllotmentResource::getUrl('index'));
                            })
                            ->hidden(fn (string $operation): bool => $operation === 'create')
                            ->visible(function ($record) {
                                return MapUser::where('user_id', Auth::id())->exists() && $record?->status != 'Done';
                            }),
                        Action::make('mark_as_left')
                            ->label('Mark as Left')
                            ->icon('heroicon-o-arrow-left-on-rectangle')
                            ->color('danger')
                            ->size('sm')
                            ->labeledFrom('md')
                            ->tooltip('Mark as Left Job')
                            ->requiresConfirmation()
                            ->modalHeading('Mark as Left Job')
                            ->modalDescription(fn (BiometricAllotment $record) => "Are you sure you want to mark {$record->name} as Left Job?")
                            ->modalSubmitActionLabel('Confirm Left Job')
                            ->form([
                                Textarea::make('remarks')
                                    ->label('Remarks')
                                    ->placeholder('Optional reason or remarks...')
                                    ->default(fn (BiometricAllotment $record) => $record->remarks),
                            ])
                            ->action(function (BiometricAllotment $record, array $data, Component $livewire) {
                                $mapuser = MapUser::where('user_id', Auth::id())->first();
                                $record->update([
                                    'status' => 'Left Job',
                                    'set_by' => $mapuser?->setby_name,
                                    'remarks' => $data['remarks'] ?? $record->remarks,
                                ]);
                                Notification::make()
                                    ->title('Marked as Left Job')
                                    ->body('Successfully Marked as Left Job')
                                    ->danger()
                                    ->send();

                                $livewire->redirect(BiometricAllotmentResource::getUrl('index'));
                            })
                            ->hidden(fn (string $operation): bool => $operation === 'create')
                            ->visible(function ($record) {
                                return MapUser::where('user_id', Auth::id())->exists() && $record?->status !== 'Left Job';
                            }),
                        Action::make('mark_as_not_required')
                            ->label('Mark as Not Required')
                            ->icon('heroicon-o-no-symbol')
                            ->color('warning')
                            ->size('sm')
                            ->labeledFrom('md')
                            ->tooltip('Mark as Bio Not Required')
                            ->requiresConfirmation()
                            ->modalHeading('Mark as Bio Not Required')
                            ->modalDescription(fn (BiometricAllotment $record) => "Are you sure you want to mark biometrics as not required for {$record->name}?")
                            ->modalSubmitActionLabel('Confirm Not Required')
                            ->form([
                                Textarea::make('remarks')
                                    ->label('Remarks')
                                    ->placeholder('Optional reason (e.g. outsourced, management)...')
                                    ->default(fn (BiometricAllotment $record) => $record->remarks),
                            ])
                            ->action(function (BiometricAllotment $record, array $data, Component $livewire) {
                                $mapuser = MapUser::where('user_id', Auth::id())->first();
                                $record->update([
                                    'status' => 'Bio Not Required',
                                    'set_by' => $mapuser?->setby_name,
                                    'remarks' => $data['remarks'] ?? $record->remarks,
                                ]);
                                Notification::make()
                                    ->title('Marked as Bio Not Required')
                                    ->body('Successfully Marked as Bio Not Required')
                                    ->warning()
                                    ->send();

                                $livewire->redirect(BiometricAllotmentResource::getUrl('index'));
                            })
                            ->hidden(fn (string $operation): bool => $operation === 'create')
                            ->visible(function ($record) {
                                return MapUser::where('user_id', Auth::id())->exists() && $record?->status !== 'Bio Not Required';
                            }),
                        Action::make('call')
                            ->label('Call')
                            ->icon('heroicon-o-phone')
                            ->color('info')
                            ->size('sm')
                            ->labeledFrom('md')
                            ->tooltip('Call Employee')
                            ->url(fn ($record) => $record?->phone ? 'tel:'.$record->phone : null)
                            ->openUrlInNewTab(false)
                            ->visible(fn ($record) => filled($record?->phone)),
                    ])
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Full Name')
                                    ->autofocus(true)
                                    ->extraAlpineAttributes(function (TextInput $component, Component $livewire, string $operation): array {
                                        if ($operation !== 'create') {
                                            return [];
                                        }

                                        $livewireId = Js::from($livewire->getId());
                                        $schemaKey = Js::from($component->getRootContainer()->getKey());

                                        return [
                                            'x-on:reset-schema-component-state.window' => "if ((\$event.detail?.livewireId === {$livewireId}) && (\$event.detail?.schemaKey === {$schemaKey})) { \$nextTick(() => setTimeout(() => { if (! \$el.disabled && \$el.offsetParent !== null) { \$el.focus(); } }, 50)); }",
                                        ];
                                    })
                                    ->required(),
                                Select::make('department_id')
                                    ->relationship(
                                        name: 'department',
                                        titleAttribute: 'name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                DatePicker::make('join_date')
                                    ->label('Joined Date')
                                    ->native(false)
                                    ->afterStateHydrated(function ($component, $state): void {
                                        if (blank($state)) {
                                            return;
                                        }

                                        try {
                                            $parsed = Carbon::createFromFormat('d F, Y', $state);
                                            $component->state($parsed->format('Y-m-d'));
                                        } catch (\Throwable) {
                                            // already Y-m-d or unparseable — leave as-is
                                        }
                                    })
                                    ->dehydrateStateUsing(function ($state): ?string {
                                        if (blank($state)) {
                                            return null;
                                        }

                                        try {
                                            return Carbon::parse($state)->format('d F, Y');
                                        } catch (\Throwable) {
                                            return $state;
                                        }
                                    })
                                    ->default(function (): string {
                                        $today = now();

                                        if ($today->day >= 15) {
                                            return $today->copy()->addMonthNoOverflow()->startOfMonth()->toDateString();
                                        }

                                        return $today->copy()->day(15)->toDateString();
                                    }),
                            ])
                            ->disabled($isIt),
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'Done' => 'Done',
                                        'Left Job' => 'Left Job',
                                        'Not Done Yet' => 'Not Done Yet',
                                        'Bio Not Required' => 'Bio Not Required',
                                    ])
                                    ->native(false)
                                    ->default('Not Done Yet')
                                    ->disabled($isIt)
                                    ->hidden(fn (string $operation): bool => $operation === 'create'),
                                DatePicker::make('enrolled_date')
                                    ->label('Enrolled Date')
                                    ->native(false)
                                    ->disabled($isIt)
                                    ->hidden(fn (string $operation): bool => $operation === 'create'),
                                Select::make('set_by')
                                    ->label('Set By')
                                    ->options([
                                        'Shuraz' => 'Shuraz',
                                        'Saugat' => 'Saugat',
                                        'Suraj Raj Karmacharya' => 'Suraj Raj Karmacharya',
                                    ])
                                    ->native(false)
                                    ->searchable()
                                    ->preload()
                                    ->disabled($isIt)
                                    ->hidden(fn (string $operation): bool => $operation === 'create'),
                            ]),
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                Toggle::make('old_checkout_device')
                                    ->label('Olde Check out Device')
                                    ->disabled($isIt),
                                Toggle::make('new_checkin')
                                    ->label('New Checkin')
                                    ->disabled($isIt),
                                Toggle::make('new_checkout')
                                    ->label('New CheckOut')
                                    ->disabled($isIt),
                            ])
                            ->hidden(fn (string $operation): bool => $operation === 'create'),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([
                                Select::make('shift')
                                    ->label('Shift')
                                    ->options([
                                        'Morning' => 'Morning',
                                        'Evening' => 'Evening',
                                        'Night' => 'Night',
                                        '10-6' => '10-6',
                                    ])
                                    ->searchable()
                                    ->preload()
                                    ->default('Morning')
                                    ->native(false),
                                TextInput::make('phone')
                                    ->label('Phone Number')
                                    ->tel()
                                    ->autocomplete(false)
                                    ->maxLength(20)
                                    ->placeholder('+977 9800000000')
                                    ->disabled($isIt),
                            ]),
                        Textarea::make('remarks')
                            ->label('Remarks')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                ActionLogSection::make(),
            ]);
    }
}
