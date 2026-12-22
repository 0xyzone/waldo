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
        Schema::table('id_card_print_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('id_card_print_reports', 'issued_date')) {
                $table->date('issued_date')->nullable()->after('batch_date');
            }
            if (! Schema::hasColumn('id_card_print_reports', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('issued_date');
            }
        });

        Schema::table('id_card_print_report_items', function (Blueprint $table) {
            if (! Schema::hasColumn('id_card_print_report_items', 'issued_date')) {
                $table->date('issued_date')->nullable()->after('designation');
            }
            if (! Schema::hasColumn('id_card_print_report_items', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('issued_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('id_card_print_report_items', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('id_card_print_report_items', 'issued_date') ? 'issued_date' : null,
                Schema::hasColumn('id_card_print_report_items', 'expiry_date') ? 'expiry_date' : null,
            ]));

            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('id_card_print_reports', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('id_card_print_reports', 'issued_date') ? 'issued_date' : null,
                Schema::hasColumn('id_card_print_reports', 'expiry_date') ? 'expiry_date' : null,
            ]));

            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
