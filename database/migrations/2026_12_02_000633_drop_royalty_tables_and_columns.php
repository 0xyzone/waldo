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
        Schema::dropIfExists('royalty_held_releases');
        Schema::dropIfExists('royalty_report_items');
        Schema::dropIfExists('royalty_reports');
        Schema::dropIfExists('royalty_exempt_employees');

        Schema::table('designations', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'royalty_annual_budget',
                'royalty_monthly_max',
                'royalty_monthly_min',
                'is_royalty_eligible',
            ], fn (string $column): bool => Schema::hasColumn('designations', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'royalty_status')) {
                $table->dropColumn('royalty_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Irreversible removal of the royalty bonus system.
    }
};
