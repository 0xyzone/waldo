<?php

namespace Tests\Unit;

use App\Services\BirthdayListService;
use PHPUnit\Framework\TestCase;

class BirthdayListServiceTest extends TestCase
{
    public function test_invalid_month_or_year_returns_empty_collection(): void
    {
        $this->assertTrue(BirthdayListService::getEmployeesForMonth(0, 2026)->isEmpty());
        $this->assertTrue(BirthdayListService::getEmployeesForMonth(13, 2026)->isEmpty());
        $this->assertTrue(BirthdayListService::getEmployeesForMonth(12, 1800)->isEmpty());
        $this->assertTrue(BirthdayListService::getEmployeesForMonth(12, 2200)->isEmpty());
    }

    public function test_eligible_statuses_include_active_and_resigning_variants(): void
    {
        $this->assertContains('Active', BirthdayListService::ELIGIBLE_STATUSES);
        $this->assertContains('Resigning this month', BirthdayListService::ELIGIBLE_STATUSES);
        $this->assertContains('Resigning This Month', BirthdayListService::ELIGIBLE_STATUSES);
    }
}
