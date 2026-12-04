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
        if (Schema::hasTable('employee_contracts') && Schema::hasTable('employees')) {
            EmployeeContract::syncMissingForEmployees(activeOnly: false);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
