<?php

namespace App\Filament\Resources\PanelNotices\Schemas;

use App\Filament\Components\ActionLogSection;
use App\Models\PanelNotice;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class PanelNoticeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Notice Content')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])->schema([
                            TextInput::make('title')
                                ->label('Heading')
                                ->required()
                                ->maxLength(255)
                                ->placeholder('e.g. Good news! Kamkaj is staying')
                                ->columnSpanFull(),
                            Textarea::make('message')
                                ->label('Message')
                                ->required()
                                ->rows(3)
                                ->placeholder('Write a clear, friendly message for panel users...')
                                ->columnSpanFull(),
                            TextInput::make('badge_label')
                                ->label('Badge Text')
                                ->default('Notice')
                                ->placeholder('Notice')
                                ->required()
                                ->maxLength(20)
                                ->helperText('Short 1–2 word pill label (max 20 characters).'),
                            Select::make('style')
                                ->label('Banner Style')
                                ->options(PanelNotice::styleOptions())
                                ->default(PanelNotice::STYLE_INFO)
                                ->required()
                                ->native(false),
                            Select::make('icon')
                                ->label('Notification Icon')
                                ->options(fn (): array => PanelNotice::iconSelectOptions())
                                ->default(PanelNotice::DEFAULT_ICON)
                                ->required()
                                ->allowHtml()
                                ->searchable()
                                ->native(false)
                                ->in(array_keys(PanelNotice::iconCatalog())),
                        ]),
                    ]),

                Section::make('Visibility & Schedule')
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('is_active')
                                ->label('Active')
                                ->default(true)
                                ->live()
                                ->helperText('Only active notices are shown.'),
                            Toggle::make('is_dismissible')
                                ->label('Allow Users to Dismiss')
                                ->default(true)
                                ->helperText('Users can close dismissible notices in their browser.'),
                            Toggle::make('show_in_panel')
                                ->label('Show Inside Portal')
                                ->default(true)
                                ->live()
                                ->helperText('Display this notice at the top of logged-in workspace pages.')
                                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    if ($get('is_active') && ! $value && ! $get('show_on_login')) {
                                        $fail('Enable at least one display location (Portal or Login / Sign-in Page), or turn off Active.');
                                    }
                                }),
                            Toggle::make('show_on_login')
                                ->label('Show on Login / Sign-in Page')
                                ->default(false)
                                ->live()
                                ->helperText('Display this notice on the sign-in screen before users log in (only allowed when Target Roles is empty).')
                                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    if ($value && filled($get('target_roles'))) {
                                        $fail('Login page notices cannot target specific roles because visitors are not signed in yet. Clear Target Roles or turn off Show on Login / Sign-in Page.');
                                    }
                                }),
                            DateTimePicker::make('starts_at')
                                ->label('Starts At')
                                ->nullable()
                                ->native(false)
                                ->helperText('Optional start date & time.'),
                            DateTimePicker::make('ends_at')
                                ->label('Ends At')
                                ->nullable()
                                ->live()
                                ->native(false)
                                ->afterStateUpdated(function (Set $set, mixed $state): void {
                                    if (blank($state)) {
                                        $set('show_countdown', false);
                                    }
                                })
                                ->helperText('Optional expiry date & time.'),
                            Toggle::make('show_countdown')
                                ->label('Show Expiry Countdown')
                                ->default(false)
                                ->live()
                                ->disabled(fn (Get $get): bool => blank($get('ends_at')))
                                ->helperText(fn (Get $get): string => filled($get('ends_at'))
                                    ? 'Shows remaining time on the notice banner and automatically hides it once expired.'
                                    : 'Set an Ends At date & time first to show a countdown.')
                                ->rule(fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    if ($value && blank($get('ends_at'))) {
                                        $fail('Set an Ends At date & time before enabling Show Expiry Countdown.');
                                    }
                                }),
                            TextInput::make('sort_order')
                                ->label('Display Order')
                                ->numeric()
                                ->default(0)
                                ->helperText('Lower numbers appear first.'),
                            Select::make('target_roles')
                                ->label('Target Roles')
                                ->multiple()
                                ->live()
                                ->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'name')->toArray())
                                ->searchable()
                                ->preload()
                                ->helperText(fn (Get $get): string => $get('show_on_login')
                                    ? 'Must remain empty when "Show on Login / Sign-in Page" is enabled (visitors on login are not signed in yet).'
                                    : 'Leave empty to show to all panel users.')
                                ->columnSpanFull(),
                        ]),
                    ]),

                ActionLogSection::make(),
            ]);
    }
}
