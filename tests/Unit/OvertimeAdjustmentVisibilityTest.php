<?php

namespace Tests\Unit;

use App\Filament\Resources\OvertimeReports\Pages\ViewOvertimeReport;
use App\Models\Employee;
use App\Models\User;
use App\Services\OvertimeReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;

class OvertimeAdjustmentVisibilityTest extends TestCase
{
    private function createSqliteConnection(): SQLiteConnection
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection = new SQLiteConnection($pdo);

        $schema = $connection->getSchemaBuilder();
        $schema->create('overtime_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('overtime_report_id');
            $table->string('employee_id');
            $table->string('ot_type')->default('normal');
            $table->unsignedBigInteger('ot_block_id')->nullable();
            $table->decimal('hours', 8, 2);
            $table->unsignedBigInteger('created_by')->nullable();
        });

        $connection->table('overtime_adjustments')->insert([
            ['id' => 1, 'overtime_report_id' => 7, 'employee_id' => 'CWD001', 'ot_type' => 'normal', 'ot_block_id' => 1, 'hours' => 2.0, 'created_by' => 10],
            ['id' => 2, 'overtime_report_id' => 7, 'employee_id' => 'CWD001', 'ot_type' => 'normal', 'ot_block_id' => 2, 'hours' => 3.0, 'created_by' => 20],
            ['id' => 3, 'overtime_report_id' => 7, 'employee_id' => 'CWD001', 'ot_type' => 'normal', 'ot_block_id' => null, 'hours' => 1.5, 'created_by' => 10],
            ['id' => 4, 'overtime_report_id' => 7, 'employee_id' => 'CWD001', 'ot_type' => 'normal', 'ot_block_id' => null, 'hours' => 4.0, 'created_by' => 20],
            ['id' => 5, 'overtime_report_id' => 7, 'employee_id' => 'CWD001', 'ot_type' => 'special', 'ot_block_id' => null, 'hours' => 2.5, 'created_by' => 30],
        ]);

        return $connection;
    }

    public function test_resolve_unblocked_creator_user_id_honors_scoping_and_explicit_block_filter(): void
    {
        $user = new User;
        $user->id = 10;

        $this->assertNull(OvertimeReportService::resolveUnblockedCreatorUserId(null, [1]));
        $this->assertNull(OvertimeReportService::resolveUnblockedCreatorUserId($user, null));
        $this->assertNull(OvertimeReportService::resolveUnblockedCreatorUserId($user, [1], 1));

        $this->assertSame(10, OvertimeReportService::resolveUnblockedCreatorUserId($user, [1]));
        $this->assertSame(10, OvertimeReportService::resolveUnblockedCreatorUserId($user, []));
    }

    public function test_apply_adjustment_visibility_scope_implements_option_a_across_block_roles(): void
    {
        $db = $this->createSqliteConnection();

        $fetchIds = function (?array $scopedBlockIds, ?int $unblockedCreatorUserId, string $prefix = '') use ($db): array {
            $query = $db->table('overtime_adjustments')->orderBy('id');
            OvertimeReportService::applyAdjustmentVisibilityScope(
                query: $query,
                scopedBlockIds: $scopedBlockIds,
                unblockedCreatorUserId: $unblockedCreatorUserId,
                tablePrefix: $prefix,
            );

            return $query->pluck('id')->all();
        };

        // Super Admin / unrestricted user sees every adjustment (with and without blocks).
        $this->assertSame([1, 2, 3, 4, 5], $fetchIds(null, null));

        // User 10 assigned to Block 1 sees Block 1 adjustments + their own unblocked adjustments (Option A).
        $this->assertSame([1, 3], $fetchIds([1], 10));
        $this->assertSame([1, 3], $fetchIds([1], 10, 'overtime_adjustments'));

        // Another user (99) also assigned to Block 1 sees Block 1 adjustments, NOT User 10's unblocked adjustment.
        $this->assertSame([1], $fetchIds([1], 99));

        // User 30 with no assigned blocks sees only the unblocked adjustment they recorded.
        $this->assertSame([5], $fetchIds([], 30));

        // Explicit Block 1 filter excludes unblocked rows even for User 10.
        $this->assertSame([1], $fetchIds([1], null));

        // Unauthorized explicit block filter returns nothing.
        $this->assertSame([], $fetchIds([], null));
    }

    public function test_open_adjustment_defaults_to_preferred_default_block_and_keeps_none_optional(): void
    {
        $user = new class extends User
        {
            public function isSuperAdmin(): bool
            {
                return false;
            }
        };
        $user->id = 10;
        $user->default_ot_block_id = 22;

        $page = new class($user) extends ViewOvertimeReport
        {
            /**
             * @var list<int>
             */
            public array $accessible = [11, 22];

            public function __construct(private readonly User $actor) {}

            /**
             * @return list<int>
             */
            public function getAccessibleBlockIds(): array
            {
                return $this->accessible;
            }

            protected function isEmployeeExcluded(?string $employeeCode): bool
            {
                return false;
            }

            public function findEmployeeForOt(?string $employeeCode): ?Employee
            {
                return new Employee(['employee_code' => $employeeCode]);
            }

            protected function currentUser(): ?User
            {
                return $this->actor;
            }
        };

        $page->openAdjustment('CWD001', 'Prabal Pradhan', 'normal');
        $this->assertSame(22, $page->adjBlockId);

        $user->default_ot_block_id = null;
        $page->openAdjustment('CWD001', 'Prabal Pradhan', 'normal');
        $this->assertSame(11, $page->adjBlockId);

        $user->default_ot_block_id = 99;
        $page->openAdjustment('CWD001', 'Prabal Pradhan', 'normal');
        $this->assertSame(11, $page->adjBlockId);

        $user->default_ot_block_id = null;
        $page->accessible = [];
        $page->openAdjustment('CWD001', 'Prabal Pradhan', 'special');
        $this->assertNull($page->adjBlockId);

        $bladeContent = file_get_contents(dirname(__DIR__, 2).'/resources/views/filament/resources/overtime-reports/pages/view-overtime-report.blade.php');
        $this->assertIsString($bladeContent);
        $this->assertStringContainsString('<option value="">None</option>', $bladeContent);
        $this->assertStringContainsString('wire:model="adjBlockId"', $bladeContent);
    }

    public function test_all_ot_adjustment_query_sites_wire_option_a_visibility_helper(): void
    {
        $root = dirname(__DIR__, 2);

        $viewOvertimeReport = file_get_contents($root.'/app/Filament/Resources/OvertimeReports/Pages/ViewOvertimeReport.php');
        $resource = file_get_contents($root.'/app/Filament/Resources/OvertimeReports/OvertimeReportResource.php');
        $summaryPage = file_get_contents($root.'/app/Filament/Pages/OvertimeSummary.php');
        $printController = file_get_contents($root.'/app/Http/Controllers/OvertimeReportPrintController.php');

        $this->assertIsString($viewOvertimeReport);
        $this->assertIsString($resource);
        $this->assertIsString($summaryPage);
        $this->assertIsString($printController);

        $this->assertStringContainsString('OvertimeReportService::applyAdjustmentVisibilityScope(', $viewOvertimeReport);
        $this->assertStringContainsString('$this->adjBlockId = $this->resolveDefaultBlockId();', $viewOvertimeReport);
        $this->assertStringContainsString('OvertimeReportService::applyAdjustmentVisibilityScope(', $resource);
        $this->assertStringContainsString('static::$periodStatsCache[$cacheKey]', $resource);
        $this->assertStringContainsString('unblockedCreatorUserId: $unblockedCreatorId', $summaryPage);
        $this->assertStringContainsString('resolveUnblockedCreatorUserId($user, $scopedBlockIds)', $printController);
    }
}
