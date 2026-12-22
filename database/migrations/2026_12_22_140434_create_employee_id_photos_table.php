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
        Schema::create('employee_id_photos', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_code')->unique();
            $table->foreign('employee_code')
                ->references('employee_code')
                ->on('employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('photo_path')->nullable();
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('photo_uploaded_at')->nullable();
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
                        'photo_path' => null,
                        'uploaded_by' => null,
                        'photo_uploaded_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('employee_id_photos')->insertOrIgnore($rows);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_id_photos');
    }
};
