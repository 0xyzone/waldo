<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\IdCardPrintReportItem;
use App\Models\IdCardReprintQueueItem;
use App\Services\IdCardBatchExceptionService;
use PHPUnit\Framework\TestCase;

class IdCardPrintWorkflowTest extends TestCase
{
    public function test_workflow_steps_follow_sequential_order(): void
    {
        $this->assertSame('sendForPrint', IdCardPrintReportItem::getNextWorkflowStep('pending')['action'] ?? null);
        $this->assertSame('markAsPrinted', IdCardPrintReportItem::getNextWorkflowStep('sent for print')['action'] ?? null);
        $this->assertSame('markInOffice', IdCardPrintReportItem::getNextWorkflowStep('printed')['action'] ?? null);
        $this->assertSame('markReleased', IdCardPrintReportItem::getNextWorkflowStep('in office')['action'] ?? null);
    }

    public function test_released_on_hold_and_exception_statuses_have_no_quick_transition_action(): void
    {
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('released'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('on hold'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('Released'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep(' ON HOLD '));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep(IdCardPrintReportItem::STATUS_DAMAGED));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep(IdCardPrintReportItem::STATUS_REPRINT_QUEUED));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep(IdCardPrintReportItem::STATUS_VOID));
    }

    public function test_status_normalization_handles_mixed_case_and_whitespace(): void
    {
        $this->assertSame('sent for print', IdCardPrintReportItem::normalizeStatus('  Sent for Print  '));
        $this->assertSame('markAsPrinted', IdCardPrintReportItem::getNextWorkflowStep('Sent for Print')['action'] ?? null);
    }

    public function test_status_labels_colors_and_exception_detection(): void
    {
        $this->assertSame('Damaged', IdCardPrintReportItem::statusLabel('damaged'));
        $this->assertSame('Reprint Queued', IdCardPrintReportItem::statusLabel('reprint queued'));
        $this->assertSame('Void / Left Job', IdCardPrintReportItem::statusLabel('void'));

        $this->assertSame('danger', IdCardPrintReportItem::statusColor('damaged'));
        $this->assertSame('primary', IdCardPrintReportItem::statusColor('reprint queued'));
        $this->assertSame('gray', IdCardPrintReportItem::statusColor('void'));

        $this->assertTrue(IdCardPrintReportItem::isExceptionStatus('damaged'));
        $this->assertTrue(IdCardPrintReportItem::isExceptionStatus('reprint queued'));
        $this->assertTrue(IdCardPrintReportItem::isExceptionStatus('void'));
        $this->assertFalse(IdCardPrintReportItem::isExceptionStatus('printed'));
    }

    public function test_reprint_queue_reason_labels_and_directory_diff_detection(): void
    {
        $this->assertSame('Damaged Card', IdCardReprintQueueItem::reasonLabel(IdCardReprintQueueItem::REASON_DAMAGED));
        $this->assertSame('Promoted / Role Changed', IdCardReprintQueueItem::reasonLabel(IdCardReprintQueueItem::REASON_PROMOTED));
        $this->assertContains('Misprinted / Blurred Text', IdCardReprintQueueItem::damageDefectPresets());

        $dept = new Department(['name' => 'Gaming']);
        $desig = new Designation(['name' => 'Pit Supervisor']);
        $emp = new Employee(['employee_code' => 'CWD100', 'name' => 'Suman Thapa']);
        $emp->setRelation('department', $dept);
        $emp->setRelation('designation', $desig);

        $item = new IdCardPrintReportItem([
            'employee_code' => 'CWD100',
            'employee_name' => 'Suman Thapa',
            'department' => 'Gaming',
            'designation' => 'Dealer',
        ]);

        $service = new IdCardBatchExceptionService;
        $this->assertSame('Desig: Dealer -> Pit Supervisor', $service->describeDirectoryDiff($item, $emp));

        $itemSynced = new IdCardPrintReportItem([
            'employee_code' => 'CWD100',
            'employee_name' => 'suman thapa',
            'department' => 'gaming',
            'designation' => 'pit supervisor',
        ]);
        $this->assertNull($service->describeDirectoryDiff($itemSynced, $emp));
    }
}
