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
        if (! Schema::hasColumn('users', 'default_ot_block_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('default_ot_block_id')
                    ->nullable()
                    ->after('can_view_other_ot_blocks')
                    ->constrained('ot_blocks')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'default_ot_block_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('default_ot_block_id');
            });
        }
    }
};
