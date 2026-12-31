<?php

namespace Tests\Unit;

use App\Filament\Resources\BiometricAllotment\BiometricAllotmentResource;
use App\Filament\Resources\BiometricAllotment\Tables\BiometricAllotmentsTable;
use App\Models\Employee;
use PHPUnit\Framework\TestCase;

class BiometricAllotmentConvertedEmployeeActionTest extends TestCase
{
    public function test_resource_declares_view_converted_employee_shield_permission(): void
    {
        $permissions = BiometricAllotmentResource::getShieldResourcePermissions();

        $this->assertSame([
            'ViewConvertedEmployee' => 'View Converted Employee',
        ], $permissions);
    }

    public function test_can_view_converted_employee_rejects_unconverted_records(): void
    {
        $this->assertFalse(BiometricAllotmentsTable::canViewConvertedEmployee(null));
    }

    public function test_converted_employee_url_parameters_open_view_modal_for_active_and_non_active_staff(): void
    {
        $activeEmployee = new Employee([
            'employee_code' => 'CWD1486',
            'employee_status' => 'Active',
        ]);

        $this->assertSame([
            'tableAction' => 'view',
            'tableActionRecord' => 'CWD1486',
        ], BiometricAllotmentsTable::convertedEmployeeUrlParameters($activeEmployee));

        $resignedEmployee = new Employee([
            'employee_code' => 'CWD1400',
            'employee_status' => 'Resigned',
        ]);

        $this->assertSame([
            'tableAction' => 'view',
            'tableActionRecord' => 'CWD1400',
            'tab' => 'all',
        ], BiometricAllotmentsTable::convertedEmployeeUrlParameters($resignedEmployee));
    }
}
