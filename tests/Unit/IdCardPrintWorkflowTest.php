<?php

namespace Tests\Unit;

use App\Filament\Resources\IdCardPrintReports\Pages\ViewIdCardPrintReport;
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

    public function test_view_id_card_print_uses_split_workspace_clickable_cards_searchable_dept_and_view_modal(): void
    {
        $root = dirname(__DIR__, 2);
        $pagePhp = file_get_contents($root.'/app/Filament/Resources/IdCardPrintReports/Pages/ViewIdCardPrintReport.php');
        $pageBlade = file_get_contents($root.'/resources/views/filament/resources/id-card-print-reports/pages/view-id-card-print-report.blade.php');
        $viewModalBlade = file_get_contents($root.'/resources/views/filament/resources/id-card-print-reports/components/item-view-modal.blade.php');
        $themeCss = file_get_contents($root.'/resources/css/filament/kamkaj/theme.css');

        $this->assertIsString($pagePhp);
        $this->assertIsString($pageBlade);
        $this->assertIsString($viewModalBlade);
        $this->assertIsString($themeCss);

        // Split workspace (~30% left sidebar + ~70% right table) with viewport-locked internal scroll & fixed thead.
        $this->assertStringContainsString('idcard-print-split-workspace', $pageBlade);
        $this->assertStringContainsString('lg:grid-cols-[minmax(290px,30%)_minmax(0,1fr)]', $pageBlade);
        $this->assertStringNotContainsString('All Status', $pageBlade);
        $this->assertStringContainsString('wire:click="toggleStatusFilter(', $pageBlade);
        $this->assertStringContainsString('placeholder="Search department..."', $pageBlade);
        $this->assertStringContainsString('idcard-print-right-pane', $pageBlade);
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+App\\\\/m', $pageBlade);
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+(App|Illuminate)\\\\/m', $viewModalBlade);

        // Internal scrollable table container & sticky thead styles (zero outer page scroll on desktop).
        $this->assertStringContainsString('.idcard-print-right-pane .fi-ta-content-ctn', $themeCss);
        $this->assertStringContainsString('.idcard-print-right-pane table.fi-ta-table > thead', $themeCss);
        $this->assertStringContainsString('top: 0 !important;', $themeCss);

        // Record View Modal & click-to-view + compact non-truncated columns.
        $this->assertStringContainsString("->recordAction('viewItem')", $pagePhp);
        $this->assertStringContainsString("Action::make('viewItem')", $pagePhp);
        $this->assertStringContainsString('public function toggleStatusFilter(string $status): void', $pagePhp);
        $this->assertStringContainsString('public function quickAdvanceItemStatus(int $itemId): void', $pagePhp);
        $this->assertStringContainsString('public function openItemTableAction(string $actionName, int $itemId): void', $pagePhp);

        // View modal renders photo, non-truncated card details, live directory comparison, quick actions & logs.
        $this->assertStringContainsString('Printed ID Card Details', $viewModalBlade);
        $this->assertStringContainsString('Live Employee Directory', $viewModalBlade);
        $this->assertStringContainsString('Recent Action Logs', $viewModalBlade);
        $this->assertStringContainsString('quickAdvanceItemStatus', $viewModalBlade);
    }

    public function test_toggle_status_filter_and_clear_filters_update_state_and_reset_table(): void
    {
        $page = new class extends ViewIdCardPrintReport
        {
            public int $resetTableCalls = 0;

            public function resetTable(): void
            {
                $this->resetTableCalls++;
            }
        };

        $page->toggleStatusFilter('printed');
        $this->assertSame('printed', $page->activeStatus);
        $this->assertSame(1, $page->resetTableCalls);

        // Clicking an active status card toggles back to ALL.
        $page->toggleStatusFilter('printed');
        $this->assertSame('ALL', $page->activeStatus);
        $this->assertSame(2, $page->resetTableCalls);

        $page->activeStatus = 'damaged';
        $page->activeDepartment = 'Gaming';
        $page->exceptionFilter = 'outdated';
        $page->clearQuickFilters();

        $this->assertSame('ALL', $page->activeStatus);
        $this->assertSame('ALL', $page->activeDepartment);
        $this->assertSame('ALL', $page->exceptionFilter);
        $this->assertSame(3, $page->resetTableCalls);
    }
}
