<?php

namespace App\Services;

use App\Models\AppSetting;

class LoyaltyBonusSettingsService
{
    public const SETTING_RELEASE_PERCENTAGE = 'loyalty_bonus_release_percentage';

    public const SETTING_HOLD_PERCENTAGE = 'loyalty_bonus_hold_percentage';

    public const SETTING_HOLD_MONTHS = 'loyalty_bonus_hold_months';

    public const DEFAULT_RELEASE_PERCENTAGE = 70.0;

    public const DEFAULT_HOLD_PERCENTAGE = 30.0;

    public const DEFAULT_HOLD_MONTHS = 24;

    public const MIN_HOLD_MONTHS = 1;

    public const MAX_HOLD_MONTHS = 120;

    /**
     * Normalize release percentage to [0, 100] rounded to 2 decimal places.
     */
    public static function normalizeReleasePercentage(float|int|string|null $value): float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return self::DEFAULT_RELEASE_PERCENTAGE;
        }

        $numeric = round((float) $value, 2);

        return max(0.0, min(100.0, $numeric));
    }

    /**
     * Derive complementary hold percentage so release + hold always equals 100%.
     */
    public static function deriveHoldPercentage(float $releasePercentage): float
    {
        $normalized = self::normalizeReleasePercentage($releasePercentage);

        return round(max(0.0, min(100.0, 100.0 - $normalized)), 2);
    }

    /**
     * Normalize hold duration in months within safe bounds.
     */
    public static function normalizeHoldMonths(int|string|null $months): int
    {
        if ($months === null || $months === '' || ! is_numeric($months)) {
            return self::DEFAULT_HOLD_MONTHS;
        }

        $intMonths = (int) round((float) $months);

        return max(self::MIN_HOLD_MONTHS, min(self::MAX_HOLD_MONTHS, $intMonths));
    }

    /**
     * Format a percentage number cleanly (e.g. 70 instead of 70.00, 72.5 instead of 72.50).
     */
    public static function formatPercentageValue(float $value): string
    {
        $rounded = round($value, 2);
        if (abs($rounded - round($rounded)) < 0.0001) {
            return (string) ((int) round($rounded));
        }

        return rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');
    }

    /**
     * Retrieve current global Loyalty Bonus Scheme settings.
     *
     * @return array{
     *     release_percentage: float,
     *     hold_percentage: float,
     *     hold_months: int,
     *     release_label: string,
     *     hold_label: string
     * }
     */
    public static function getSettings(): array
    {
        $release = self::normalizeReleasePercentage(AppSetting::get(self::SETTING_RELEASE_PERCENTAGE));
        $hold = self::deriveHoldPercentage($release);
        $months = self::normalizeHoldMonths(AppSetting::get(self::SETTING_HOLD_MONTHS));

        return [
            'release_percentage' => $release,
            'hold_percentage' => $hold,
            'hold_months' => $months,
            'release_label' => self::formatPercentageValue($release).'%',
            'hold_label' => self::formatPercentageValue($hold).'%',
        ];
    }

    /**
     * Persist updated Loyalty Bonus Scheme settings to app_settings.
     *
     * @return array{
     *     release_percentage: float,
     *     hold_percentage: float,
     *     hold_months: int,
     *     release_label: string,
     *     hold_label: string
     * }
     */
    public static function saveSettings(float|int|string $releasePercentage, int|string $holdMonths): array
    {
        $release = self::normalizeReleasePercentage($releasePercentage);
        $hold = self::deriveHoldPercentage($release);
        $months = self::normalizeHoldMonths($holdMonths);

        AppSetting::set(self::SETTING_RELEASE_PERCENTAGE, self::formatPercentageValue($release));
        AppSetting::set(self::SETTING_HOLD_PERCENTAGE, self::formatPercentageValue($hold));
        AppSetting::set(self::SETTING_HOLD_MONTHS, (string) $months);

        return self::getSettings();
    }
}
