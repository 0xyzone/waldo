<?php

namespace App\Filament\Pages;

use Agroezinger\FilamentShieldEnhanced\Traits\HasPageShield;
use App\Models\ActionLog;
use App\Models\AppSetting;
use App\Services\LoyaltyBonusSettingsService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ManageLoyaltyBonusSettings extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Banknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Loyalty Bonus Settings';

    protected static ?string $title = 'Loyalty Bonus (LBS) Settings';

    protected static ?string $slug = 'finance/loyalty-bonus-settings';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.manage-loyalty-bonus-settings';

    public float|string $release_percentage = LoyaltyBonusSettingsService::DEFAULT_RELEASE_PERCENTAGE;

    public float|string $hold_percentage = LoyaltyBonusSettingsService::DEFAULT_HOLD_PERCENTAGE;

    public int|string $hold_months = LoyaltyBonusSettingsService::DEFAULT_HOLD_MONTHS;

    /**
     * @return array<string, string>
     */
    public static function getShieldPagePermissions(): array
    {
        return [
            'view' => 'View Loyalty Bonus Settings',
            'save' => 'Manage Loyalty Bonus Settings',
        ];
    }

    public function mount(): void
    {
        $settings = LoyaltyBonusSettingsService::getSettings();
        $this->release_percentage = $settings['release_percentage'];
        $this->hold_percentage = $settings['hold_percentage'];
        $this->hold_months = $settings['hold_months'];
    }

    public function form(Schema $schema): Schema
    {
        $canSave = $this->canShield('save');

        return $schema
            ->components([
                Section::make('Loyalty Bonus Scheme (LBS) Configuration')
                    ->description('Configure the company-wide Loyalty Bonus release/hold split and hold cycle duration used across the Salary & Benefits Calculator. Saved changes apply immediately for all users.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('release_percentage')
                                    ->label('Monthly Release (%)')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->suffix('%')
                                    ->helperText('Paid out monthly in Net Take-Home & CTC (default 70%).')
                                    ->required()
                                    ->live(debounce: 200)
                                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                                        if ($state === null || $state === '' || ! is_numeric($state)) {
                                            return;
                                        }

                                        $release = LoyaltyBonusSettingsService::normalizeReleasePercentage((string) $state);
                                        $set('release_percentage', $release);
                                        $set('hold_percentage', LoyaltyBonusSettingsService::deriveHoldPercentage($release));
                                    })
                                    ->disabled(! $canSave),

                                TextInput::make('hold_percentage')
                                    ->label('Held Reserve (%)')
                                    ->numeric()
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->suffix('%')
                                    ->helperText('Automatically calculated as 100% minus Monthly Release % (default 30%).')
                                    ->readOnly()
                                    ->dehydrated(false)
                                    ->disabled(! $canSave),

                                TextInput::make('hold_months')
                                    ->label('Hold Cycle Duration (Months)')
                                    ->integer()
                                    ->minValue(LoyaltyBonusSettingsService::MIN_HOLD_MONTHS)
                                    ->maxValue(LoyaltyBonusSettingsService::MAX_HOLD_MONTHS)
                                    ->suffix('months')
                                    ->helperText('Duration for full-cycle budget division and cumulative hold reserve (default 24 months).')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->disabled(! $canSave),
                            ]),

                        TextEntry::make('lbs_formula_preview')
                            ->label('Live Calculation Preview (Example: Rs. 10,000 / month LBS Budget)')
                            ->state(function (Get $get): string {
                                $release = LoyaltyBonusSettingsService::normalizeReleasePercentage($get('release_percentage'));
                                $hold = LoyaltyBonusSettingsService::deriveHoldPercentage($release);
                                $months = LoyaltyBonusSettingsService::normalizeHoldMonths($get('hold_months'));

                                $sampleMonthly = 10000.0;
                                $releasedAmt = round($sampleMonthly * ($release / 100), 2);
                                $heldAmt = round($sampleMonthly * ($hold / 100), 2);
                                $cycleHeldTotal = round($heldAmt * $months, 2);

                                $relLabel = LoyaltyBonusSettingsService::formatPercentageValue($release);
                                $holdLabel = LoyaltyBonusSettingsService::formatPercentageValue($hold);

                                return "Release {$relLabel}%: Rs. ".number_format($releasedAmt, 2)
                                    ."/mo  •  Hold {$holdLabel}%: Rs. ".number_format($heldAmt, 2)
                                    ."/mo  •  {$months}-Mo Reserve: Rs. ".number_format($cycleHeldTotal, 2);
                            })
                            ->fontFamily('mono')
                            ->badge()
                            ->color('warning')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        abort_unless($this->canShield('save'), 403);

        $this->validate([
            'release_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'hold_months' => [
                'required',
                'integer',
                'min:'.LoyaltyBonusSettingsService::MIN_HOLD_MONTHS,
                'max:'.LoyaltyBonusSettingsService::MAX_HOLD_MONTHS,
            ],
        ]);

        $saved = LoyaltyBonusSettingsService::saveSettings(
            $this->release_percentage,
            $this->hold_months
        );

        $this->release_percentage = $saved['release_percentage'];
        $this->hold_percentage = $saved['hold_percentage'];
        $this->hold_months = $saved['hold_months'];

        Notification::make()
            ->title('Loyalty Bonus Settings Saved')
            ->body("Active split is now {$saved['release_label']} Released / {$saved['hold_label']} Held over {$saved['hold_months']} months.")
            ->success()
            ->send();
    }

    /**
     * Fetch chronological Action Log entries for Loyalty Bonus settings.
     *
     * @return Collection<int, ActionLog>
     */
    public function getActionLogsProperty(): Collection
    {
        return ActionLog::query()
            ->where('actionable_type', AppSetting::class)
            ->whereIn('actionable_id', [
                LoyaltyBonusSettingsService::SETTING_RELEASE_PERCENTAGE,
                LoyaltyBonusSettingsService::SETTING_HOLD_PERCENTAGE,
                LoyaltyBonusSettingsService::SETTING_HOLD_MONTHS,
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    public function getSettingLabel(string $key): string
    {
        return match ($key) {
            LoyaltyBonusSettingsService::SETTING_RELEASE_PERCENTAGE => 'Monthly Release (%)',
            LoyaltyBonusSettingsService::SETTING_HOLD_PERCENTAGE => 'Held Reserve (%)',
            LoyaltyBonusSettingsService::SETTING_HOLD_MONTHS => 'Hold Cycle Duration (Months)',
            default => $key,
        };
    }
}
