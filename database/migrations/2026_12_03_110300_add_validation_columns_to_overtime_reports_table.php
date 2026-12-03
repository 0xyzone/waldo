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
            $table->timestamp('hr_validated_at')->nullable()->after('notes');
            $table->foreignId('hr_validated_by')->nullable()->after('hr_validated_at')->constrained('users')->nullOnDelete();
            $table->timestamp('finance_validated_at')->nullable()->after('hr_validated_by');
            $table->foreignId('finance_validated_by')->nullable()->after('finance_validated_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('overtime_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('finance_validated_by');
            $table->dropConstrainedForeignId('hr_validated_by');
            $table->dropColumn(['hr_validated_at', 'finance_validated_at']);
        });
    }
};
