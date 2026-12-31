<?php

namespace Tests\Unit;

use App\Models\IdCardPrintReportItem;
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

    public function test_released_and_on_hold_have_no_quick_transition_action(): void
    {
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('released'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('on hold'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep('Released'));
        $this->assertNull(IdCardPrintReportItem::getNextWorkflowStep(' ON HOLD '));
    }

    public function test_status_normalization_handles_mixed_case_and_whitespace(): void
    {
        $this->assertSame('sent for print', IdCardPrintReportItem::normalizeStatus('  Sent for Print  '));
        $this->assertSame('markAsPrinted', IdCardPrintReportItem::getNextWorkflowStep('Sent for Print')['action'] ?? null);
    }
}
