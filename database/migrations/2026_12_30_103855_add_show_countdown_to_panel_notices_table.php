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
        Schema::table('panel_notices', function (Blueprint $table): void {
            if (! Schema::hasColumn('panel_notices', 'show_countdown')) {
                $table->boolean('show_countdown')->default(false)->after('ends_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panel_notices', function (Blueprint $table): void {
            if (Schema::hasColumn('panel_notices', 'show_countdown')) {
                $table->dropColumn('show_countdown');
            }
        });
    }
};
