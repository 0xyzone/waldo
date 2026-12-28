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
        Schema::create('id_card_fines', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_id');
            $table->foreignId('id_card_request_id')->nullable()->constrained('id_card_requests')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason');
            $table->decimal('amount', 8, 2)->default(500);
            $table->string('for_month');
            $table->year('for_year');
            $table->boolean('acknowledged')->default(false);
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->boolean('finance_acknowledged')->default(false);
            $table->foreignId('finance_acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finance_acknowledged_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')
                ->references('employee_code')
                ->on('employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->index(['employee_id', 'for_year', 'for_month'], 'id_card_fines_emp_period_idx');
            $table->index(['acknowledged', 'finance_acknowledged'], 'id_card_fines_ack_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_card_fines');
    }
};
