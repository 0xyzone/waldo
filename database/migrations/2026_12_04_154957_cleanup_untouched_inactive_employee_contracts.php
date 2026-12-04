<?php

use App\Models\EmployeeContract;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('employee_contracts') || ! Schema::hasTable('employees')) {
            return;
        }

        EmployeeContract::query()
            ->whereHas('employee', function ($query): void {
                $query->whereNull('employee_status')
                    ->orWhereNotIn('employee_status', EmployeeContract::CONTRACT_ACTIVE_STATUSES);
            })
            ->whereNull('printed_date')
            ->whereNull('signed_date')
            ->whereNull('copy_provided_date')
            ->where(fn ($query) => $query->whereNull('attachment_path')->orWhere('attachment_path', ''))
            ->where(fn ($query) => $query->whereNull('remarks')->orWhere('remarks', ''))
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-way cleanup of auto-generated empty contracts for non-active employees.
    }
};
