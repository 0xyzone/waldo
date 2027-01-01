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
        Schema::table('overtime_reports', function (Blueprint $table) {
            $table->dateTime('lockdown_at')->nullable()->after('cutoff_date');
            $table->foreignId('lockdown_set_by')->nullable()->after('lockdown_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('overtime_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lockdown_set_by');
            $table->dropColumn('lockdown_at');
        });
    }
};
