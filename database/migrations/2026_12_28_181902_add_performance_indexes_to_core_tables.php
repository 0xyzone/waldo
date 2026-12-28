<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index map: table => [[columns], index_name]
     *
     * @var array<string, list<array{0: list<string>, 1: string}>>
     */
    private const INDEXES = [
        'employees' => [
            [['employee_status'], 'perf_employees_status_idx'],
            [['employee_status', 'onboarded'], 'perf_employees_status_onboard_idx'],
            [['tips_status'], 'perf_employees_tips_status_idx'],
            [['gender'], 'perf_employees_gender_idx'],
            [['dob_ad'], 'perf_employees_dob_idx'],
            [['ssid'], 'perf_employees_ssid_idx'],
            [['name'], 'perf_employees_name_idx'],
            [['email'], 'perf_employees_email_idx'],
            [['is_manager'], 'perf_employees_manager_idx'],
        ],
        'candidates' => [
            [['status'], 'perf_candidates_status_idx'],
        ],
        'adjustments' => [
            [['status'], 'perf_adjustments_status_idx'],
        ],
        'biometric_allotments' => [
            [['status'], 'perf_biometrics_status_idx'],
            [['enrolled_date'], 'perf_biometrics_enrolled_idx'],
        ],
        'designations' => [
            [['is_active'], 'perf_designations_active_idx'],
        ],
        'leavers' => [
            [['offboarded'], 'perf_leavers_offboarded_idx'],
            [['status'], 'perf_leavers_status_idx'],
            [['leaving_date'], 'perf_leavers_leaving_date_idx'],
        ],
        'id_card_requests' => [
            [['status', 'created_at'], 'perf_id_req_status_created_idx'],
        ],
        'id_card_fines' => [
            [['acknowledged', 'finance_acknowledged'], 'perf_id_fines_ack_idx'],
        ],
        'nametag_fines' => [
            [['acknowledged', 'finance_acknowledged'], 'perf_nt_fines_ack_idx'],
        ],
        'employee_promotions' => [
            [['acknowledged', 'hrms_synced'], 'perf_promotions_ack_hrms_idx'],
            [['promotion_date'], 'perf_promotions_date_idx'],
        ],
        'employee_transfers' => [
            [['acknowledged', 'hrms_synced'], 'perf_transfers_ack_hrms_idx'],
        ],
        'salary_increment_requests' => [
            [['hr_acknowledged', 'finance_acknowledged'], 'perf_salary_inc_ack_idx'],
            [['status'], 'perf_salary_inc_status_idx'],
        ],
        'terminated_employees' => [
            [['is_letter_printed', 'is_letter_released'], 'perf_terminated_letter_idx'],
        ],
        'employee_suspensions' => [
            [['status'], 'perf_suspensions_status_idx'],
        ],
        'tips_adjustments' => [
            [['status'], 'perf_tips_adj_status_idx'],
        ],
        'nametag_distributions' => [
            [['status', 'date'], 'perf_nt_dist_status_date_idx'],
        ],
        'nametag_returns' => [
            [['condition', 'return_date'], 'perf_nt_ret_cond_date_idx'],
        ],
        'id_card_holder_distributions' => [
            [['status', 'distribution_date'], 'perf_holder_dist_status_date_idx'],
        ],
        'potential_transfers' => [
            [['status'], 'perf_pot_transfers_status_idx'],
        ],
        'schedule_runs' => [
            [['status'], 'perf_schedule_runs_status_idx'],
        ],
        'panel_notices' => [
            [['is_active'], 'perf_panel_notices_active_idx'],
        ],
        'unofficial_nametag_requests' => [
            [['status'], 'perf_unofficial_nt_status_idx'],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::INDEXES as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $tableBlueprint) use ($table, $definitions): void {
                foreach ($definitions as [$columns, $indexName]) {
                    if (! Schema::hasIndex($table, $indexName)) {
                        $tableBlueprint->index($columns, $indexName);
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::INDEXES as $table => $definitions) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $tableBlueprint) use ($table, $definitions): void {
                foreach ($definitions as [$columns, $indexName]) {
                    if (Schema::hasIndex($table, $indexName)) {
                        $tableBlueprint->dropIndex($indexName);
                    }
                }
            });
        }
    }
};
