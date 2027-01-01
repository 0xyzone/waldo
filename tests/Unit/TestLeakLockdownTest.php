<?php

namespace Tests\Unit;

use App\Models\BiometricAllotment;
use App\Models\Employee;
use App\Services\BiometricSheetsService;
use App\Services\GoogleSheetsService;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class TestLeakLockdownTest extends TestCase
{
    public function test_google_sheets_service_is_inert_during_tests(): void
    {
        $service = new GoogleSheetsService;

        $clientProp = new ReflectionProperty(GoogleSheetsService::class, 'client');
        $sheetsProp = new ReflectionProperty(GoogleSheetsService::class, 'service');
        $idProp = new ReflectionProperty(GoogleSheetsService::class, 'spreadsheetId');

        $this->assertNull($clientProp->getValue($service));
        $this->assertNull($sheetsProp->getValue($service));
        $this->assertSame('', $idProp->getValue($service));

        $employee = new Employee(['employee_code' => 'CWD002', 'name' => 'Test Guard']);
        $service->syncEmployee($employee);
        $service->deleteEmployee('CWD002');
        $service->pullRowValuesIntoEmployee($employee, 2);

        $this->addToAssertionCount(1);
    }

    public function test_biometric_sheets_service_is_inert_during_tests(): void
    {
        $service = new BiometricSheetsService;

        $clientProp = new ReflectionProperty(BiometricSheetsService::class, 'client');
        $sheetsProp = new ReflectionProperty(BiometricSheetsService::class, 'service');
        $idProp = new ReflectionProperty(BiometricSheetsService::class, 'spreadsheetId');

        $this->assertNull($clientProp->getValue($service));
        $this->assertNull($sheetsProp->getValue($service));
        $this->assertSame('', $idProp->getValue($service));

        $this->assertSame(['pulled' => 0, 'pushed' => 0], $service->sync());

        $allotment = new BiometricAllotment(['code' => 'CWD999', 'name' => 'Test Guard']);
        $service->syncAllotment($allotment);
        $service->deleteAllotment('CWD999');
    }

    public function test_feature_base_test_case_enforces_sqlite_memory_and_stray_http_block(): void
    {
        $content = file_get_contents(dirname(__DIR__).'/TestCase.php');
        $this->assertIsString($content);
        $this->assertStringContainsString('Http::preventStrayRequests()', $content);
        $this->assertStringContainsString("\$connection !== 'sqlite' || \$database !== ':memory:'", $content);
    }
}
