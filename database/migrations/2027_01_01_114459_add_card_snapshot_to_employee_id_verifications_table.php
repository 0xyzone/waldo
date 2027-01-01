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
        if (! Schema::hasColumn('employee_id_verifications', 'card_snapshot')) {
            Schema::table('employee_id_verifications', function (Blueprint $table): void {
                $table->json('card_snapshot')->nullable()->after('last_rotated_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('employee_id_verifications', 'card_snapshot')) {
            Schema::table('employee_id_verifications', function (Blueprint $table): void {
                $table->dropColumn('card_snapshot');
            });
        }
    }
};
