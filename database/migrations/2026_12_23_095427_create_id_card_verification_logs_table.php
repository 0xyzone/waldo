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
        Schema::create('id_card_verification_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_code')->nullable()->index();
            $table->foreign('employee_code')
                ->references('employee_code')
                ->on('employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('employee_id_verification_id')
                ->nullable()
                ->constrained('employee_id_verifications')
                ->nullOnDelete();
            $table->string('scanned_token', 128)->index();
            $table->string('verification_result', 32)->index();
            $table->string('status_label', 100);
            $table->string('employee_name_snapshot')->nullable();
            $table->string('employee_status_snapshot', 64)->nullable();
            $table->string('department_snapshot')->nullable();
            $table->string('designation_snapshot')->nullable();
            $table->date('card_issued_date')->nullable();
            $table->date('card_expiry_date')->nullable();
            $table->string('scan_method', 32)->default('qr_link');
            $table->foreignId('scanned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('scanner_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_card_verification_logs');
    }
};
