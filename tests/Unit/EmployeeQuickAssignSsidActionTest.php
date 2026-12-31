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

    public function test_quick_assign_ssid_action_configuration_is_compact_centered_modal(): void
    {
        $action = EmployeesTable::makeQuickAssignSsidAction();

        $this->assertSame('assign_ssid', $action->getName());
        $this->assertFalse($action->isModalSlideOver());
        $this->assertSame('md', $action->getModalWidth());
    }
}
