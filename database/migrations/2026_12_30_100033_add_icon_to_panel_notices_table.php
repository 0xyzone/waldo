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
            if (! Schema::hasColumn('panel_notices', 'icon')) {
                $table->string('icon', 50)->default('megaphone')->after('badge_label');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panel_notices', function (Blueprint $table): void {
            if (Schema::hasColumn('panel_notices', 'icon')) {
                $table->dropColumn('icon');
            }
        });
    }
};
