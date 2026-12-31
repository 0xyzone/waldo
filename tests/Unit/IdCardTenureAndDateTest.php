<?php

namespace Tests\Unit;

use App\Models\IdCardPrintReport;
use PHPUnit\Framework\TestCase;

class IdCardTenureAndDateTest extends TestCase
{
    public function test_tenure_options_and_month_mappings_match_specification(): void
    {
        $options = IdCardPrintReport::tenureOptions();
        $presets = IdCardPrintReport::presetTenureOptions();
        $monthsMap = IdCardPrintReport::tenureMonthsMap();

        $this->assertSame([
            '1_month' => '1 Month',
            '2_months' => '2 Months',
            '3_months' => '3 Months',
            '6_months' => '6 Months',
            '9_months' => '9 Months',
            '1_year' => '1 Year',
            '2_years' => '2 Years',
            '3_years' => '3 Years',
            'custom' => 'Custom Expiry Date',
        ], $options);

        $this->assertArrayNotHasKey(IdCardPrintReport::TENURE_CUSTOM, $presets);
        $this->assertCount(8, $presets);

        $this->assertSame([
            '1_month' => 1,
            '2_months' => 2,
            '3_months' => 3,
            '6_months' => 6,
            '9_months' => 9,
            '1_year' => 12,
            '2_years' => 24,
            '3_years' => 36,
        ], $monthsMap);

        $this->assertTrue(IdCardPrintReport::isPresetTenure('3_months'));
        $this->assertFalse(IdCardPrintReport::isPresetTenure('custom'));
        $this->assertFalse(IdCardPrintReport::isPresetTenure(null));
    }

    public function test_compute_expiry_date_uses_inclusive_calendar_months_minus_one_day(): void
    {
        $this->assertSame('2027-01-31', IdCardPrintReport::computeExpiryDate('2027-01-01', '1_month')?->toDateString());
        $this->assertSame('2027-02-28', IdCardPrintReport::computeExpiryDate('2027-01-01', '2_months')?->toDateString());
        $this->assertSame('2027-03-31', IdCardPrintReport::computeExpiryDate('2027-01-01', '3_months')?->toDateString());
        $this->assertSame('2027-06-30', IdCardPrintReport::computeExpiryDate('2027-01-01', '6_months')?->toDateString());
        $this->assertSame('2027-09-30', IdCardPrintReport::computeExpiryDate('2027-01-01', '9_months')?->toDateString());
        $this->assertSame('2027-12-31', IdCardPrintReport::computeExpiryDate('2027-01-01', '1_year')?->toDateString());
        $this->assertSame('2028-12-31', IdCardPrintReport::computeExpiryDate('2027-01-01', '2_years')?->toDateString());
        $this->assertSame('2029-12-31', IdCardPrintReport::computeExpiryDate('2027-01-01', '3_years')?->toDateString());

        // Leap year & month-end clamp edge cases (no overflow)
        $this->assertSame('2025-02-27', IdCardPrintReport::computeExpiryDate('2024-02-29', '1_year')?->toDateString());
        $this->assertSame('2027-02-27', IdCardPrintReport::computeExpiryDate('2027-01-31', '1_month')?->toDateString());
    }

    public function test_infer_tenure_from_dates_detects_presets_and_custom_dates(): void
    {
        $this->assertSame('1_month', IdCardPrintReport::inferTenureFromDates('2027-01-01', '2027-01-31'));
        $this->assertSame('3_months', IdCardPrintReport::inferTenureFromDates('01 Jan 2027', '31 Mar 2027'));
        $this->assertSame('1_year', IdCardPrintReport::inferTenureFromDates('01 Jan 2027', '31 Dec 2027'));
        $this->assertSame('2_years', IdCardPrintReport::inferTenureFromDates('2027-01-01', '2028-12-31'));

        // Custom / non-preset ranges fall back cleanly to 'custom'
        $this->assertSame(
            IdCardPrintReport::TENURE_CUSTOM,
            IdCardPrintReport::inferTenureFromDates('01 Jan 2028', '31 Dec 2027')
        );
        $this->assertSame(
            IdCardPrintReport::TENURE_CUSTOM,
            IdCardPrintReport::inferTenureFromDates('2027-01-01', '2027-05-15')
        );

        $this->assertSame('31 Dec 2027', IdCardPrintReport::formatExpiryPreview('2027-12-31'));
        $this->assertSame('—', IdCardPrintReport::formatExpiryPreview(null));
    }
}
