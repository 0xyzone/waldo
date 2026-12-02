<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('overtime_entries', function (Blueprint $table) {
            if (! Schema::hasIndex('overtime_entries', 'ot_entries_date_emp_block_idx')) {
                $table->index(['ot_date', 'employee_id', 'ot_block_id'], 'ot_entries_date_emp_block_idx');
            }
            if (! Schema::hasIndex('overtime_entries', 'ot_entries_date_block_emp_idx')) {
                $table->index(['ot_date', 'ot_block_id', 'employee_id'], 'ot_entries_date_block_emp_idx');
            }
        });

        Schema::table('overtime_adjustments', function (Blueprint $table) {
            if (! Schema::hasIndex('overtime_adjustments', 'ot_adj_report_emp_block_idx')) {
                $table->index(['overtime_report_id', 'employee_id', 'ot_block_id'], 'ot_adj_report_emp_block_idx');
            }
            if (! Schema::hasIndex('overtime_adjustments', 'ot_adj_report_block_emp_idx')) {
                $table->index(['overtime_report_id', 'ot_block_id', 'employee_id'], 'ot_adj_report_block_emp_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('overtime_entries', function (Blueprint $table) {
            if (Schema::hasIndex('overtime_entries', 'ot_entries_date_emp_block_idx')) {
                $table->dropIndex('ot_entries_date_emp_block_idx');
            }
            if (Schema::hasIndex('overtime_entries', 'ot_entries_date_block_emp_idx')) {
                $table->dropIndex('ot_entries_date_block_emp_idx');
            }
        });

        Schema::table('overtime_adjustments', function (Blueprint $table) {
            if (Schema::hasIndex('overtime_adjustments', 'ot_adj_report_emp_block_idx')) {
                $table->dropIndex('ot_adj_report_emp_block_idx');
            }
            if (Schema::hasIndex('overtime_adjustments', 'ot_adj_report_block_emp_idx')) {
                $table->dropIndex('ot_adj_report_block_emp_idx');
            }
        });
    }
};
