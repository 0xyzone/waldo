<?php

namespace Tests\Unit;

use App\Services\LoyaltyBonusSettingsService;
use PHPUnit\Framework\TestCase;

class LoyaltyBonusSettingsServiceTest extends TestCase
{
    public function test_default_constants_use_70_30_split_and_24_month_cycle(): void
    {
        $this->assertSame(70.0, LoyaltyBonusSettingsService::DEFAULT_RELEASE_PERCENTAGE);
        $this->assertSame(30.0, LoyaltyBonusSettingsService::DEFAULT_HOLD_PERCENTAGE);
        $this->assertSame(24, LoyaltyBonusSettingsService::DEFAULT_HOLD_MONTHS);
    }

    public function test_release_percentage_normalization_and_hold_complement(): void
    {
        $this->assertSame(70.0, LoyaltyBonusSettingsService::normalizeReleasePercentage(null));
        $this->assertSame(70.0, LoyaltyBonusSettingsService::normalizeReleasePercentage('invalid'));
        $this->assertSame(0.0, LoyaltyBonusSettingsService::normalizeReleasePercentage(-15));
        $this->assertSame(100.0, LoyaltyBonusSettingsService::normalizeReleasePercentage(125));
        $this->assertSame(72.55, LoyaltyBonusSettingsService::normalizeReleasePercentage('72.554'));

        $this->assertSame(30.0, LoyaltyBonusSettingsService::deriveHoldPercentage(70.0));
        $this->assertSame(27.45, LoyaltyBonusSettingsService::deriveHoldPercentage(72.55));
        $this->assertSame(0.0, LoyaltyBonusSettingsService::deriveHoldPercentage(100.0));
        $this->assertSame(100.0, LoyaltyBonusSettingsService::deriveHoldPercentage(0.0));
    }

    public function test_hold_months_normalization_and_percentage_formatting(): void
    {
        $this->assertSame(24, LoyaltyBonusSettingsService::normalizeHoldMonths(null));
        $this->assertSame(24, LoyaltyBonusSettingsService::normalizeHoldMonths('abc'));
        $this->assertSame(1, LoyaltyBonusSettingsService::normalizeHoldMonths(0));
        $this->assertSame(120, LoyaltyBonusSettingsService::normalizeHoldMonths(360));
        $this->assertSame(18, LoyaltyBonusSettingsService::normalizeHoldMonths('18'));

        $this->assertSame('70', LoyaltyBonusSettingsService::formatPercentageValue(70.0));
        $this->assertSame('72.5', LoyaltyBonusSettingsService::formatPercentageValue(72.50));
        $this->assertSame('27.25', LoyaltyBonusSettingsService::formatPercentageValue(27.25));
    }
}
