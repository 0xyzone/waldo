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
            if (! Schema::hasColumn('panel_notices', 'show_in_panel')) {
                $table->boolean('show_in_panel')->default(true)->after('is_dismissible');
            }

            if (! Schema::hasColumn('panel_notices', 'show_on_login')) {
                $table->boolean('show_on_login')->default(false)->after('show_in_panel');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panel_notices', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('panel_notices', 'show_in_panel') ? 'show_in_panel' : null,
                Schema::hasColumn('panel_notices', 'show_on_login') ? 'show_on_login' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
