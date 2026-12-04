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
        $cols = array_values(array_filter(
            ['printed_time', 'signed_time', 'copy_provided_time'],
            fn (string $col): bool => Schema::hasColumn('employee_contracts', $col),
        ));

        if (! empty($cols)) {
            Schema::table('employee_contracts', function (Blueprint $table) use ($cols): void {
                $table->dropColumn($cols);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table): void {
            if (! Schema::hasColumn('employee_contracts', 'printed_time')) {
                $table->time('printed_time')->nullable()->after('printed_date');
            }
            if (! Schema::hasColumn('employee_contracts', 'signed_time')) {
                $table->time('signed_time')->nullable()->after('signed_date');
            }
            if (! Schema::hasColumn('employee_contracts', 'copy_provided_time')) {
                $table->time('copy_provided_time')->nullable()->after('copy_provided_date');
            }
        });
    }
};
