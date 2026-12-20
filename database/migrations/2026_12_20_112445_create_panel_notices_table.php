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
        Schema::create('panel_notices', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('badge_label', 40)->default('Notice');
            $table->string('style', 20)->default('info'); // info, success, warning, danger
            $table->boolean('is_active')->default(true);
            $table->boolean('is_dismissible')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('target_roles')->nullable();
            $table->integer('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('panel_notices')->insert([
            'title' => 'Good news! Kamkaj is staying',
            'message' => 'the planned January 2027 shutdown has been cancelled, and you can continue using all features as usual.',
            'badge_label' => 'Update',
            'style' => 'success',
            'is_active' => true,
            'is_dismissible' => true,
            'starts_at' => null,
            'ends_at' => null,
            'target_roles' => null,
            'sort_order' => 1,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panel_notices');
    }
};
