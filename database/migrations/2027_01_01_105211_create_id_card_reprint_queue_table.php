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
        if (! Schema::hasTable('id_card_reprint_queue')) {
            Schema::create('id_card_reprint_queue', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('source_report_id')->nullable()->constrained('id_card_print_reports')->nullOnDelete();
                $table->foreignId('source_item_id')->nullable()->constrained('id_card_print_report_items')->nullOnDelete();
                $table->string('employee_code', 100)->index();
                $table->string('employee_name');
                $table->string('department')->nullable();
                $table->string('designation')->nullable();
                $table->string('reason_type', 40)->default('damaged')->index();
                $table->text('reason_notes')->nullable();
                $table->string('status', 30)->default('queued')->index();
                $table->foreignId('target_report_id')->nullable()->constrained('id_card_print_reports')->nullOnDelete();
                $table->foreignId('target_item_id')->nullable()->constrained('id_card_print_report_items')->nullOnDelete();
                $table->foreignId('queued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('queued_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'employee_code'], 'idx_icrq_status_code');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_card_reprint_queue');
    }
};
