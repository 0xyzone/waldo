<?php

namespace Tests\Unit;

use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use PHPUnit\Framework\TestCase;

class EmployeeQuickAssignSsidActionTest extends TestCase
{
    public function test_can_quick_assign_ssid_rejects_null_and_already_assigned_employees(): void
    {
        $this->assertFalse(EmployeesTable::canQuickAssignSsid(null));

        $assigned = new Employee([
            'employee_code' => 'CWD001',
            'ssid' => 'SSF-123456',
        ]);

        $this->assertFalse(EmployeesTable::canQuickAssignSsid($assigned));
    }

    public function test_resolve_quick_assign_employee_returns_null_for_empty_code(): void
    {
        $this->assertNull(EmployeesTable::resolveQuickAssignEmployee('   '));
    }
}
