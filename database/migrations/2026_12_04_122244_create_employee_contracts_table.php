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
        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id');
            $table->string('contract_label')->default('Employment Contract');
            $table->boolean('is_current')->default(true);

            $table->date('printed_date')->nullable();
            $table->time('printed_time')->nullable();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->date('signed_date')->nullable();
            $table->time('signed_time')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->date('copy_provided_date')->nullable();
            $table->time('copy_provided_time')->nullable();
            $table->foreignId('copy_provided_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('attachment_path')->nullable();
            $table->text('remarks')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('employee_id')->references('employee_code')->on('employees')->cascadeOnDelete();
            $table->index(['employee_id', 'is_current']);
            $table->index('printed_date');
            $table->index('signed_date');
            $table->index('copy_provided_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_contracts');
    }
};
