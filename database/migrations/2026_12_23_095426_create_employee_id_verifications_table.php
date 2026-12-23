<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_id_verifications', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_code')->unique();
            $table->foreign('employee_code')
                ->references('employee_code')
                ->on('employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('verify_token', 64)->unique();
            $table->unsignedInteger('token_version')->default(1);
            $table->boolean('is_revoked')->default(false);
            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('last_rotated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('employees')
            ->select('employee_code')
            ->orderBy('employee_code')
            ->chunk(200, function ($employees) use ($now): void {
                $rows = [];
                foreach ($employees as $employee) {
                    $rows[] = [
                        'employee_code' => $employee->employee_code,
                        'verify_token' => bin2hex(random_bytes(20)),
                        'token_version' => 1,
                        'is_revoked' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('employee_id_verifications')->insertOrIgnore($rows);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_id_verifications');
    }
};
