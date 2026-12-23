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
        Schema::create('id_card_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('orientation', 20)->default('portrait');
            $table->decimal('width_mm', 6, 2)->default(55.00);
            $table->decimal('height_mm', 6, 2)->default(85.00);
            $table->unsignedSmallInteger('dpi')->default(300);
            $table->decimal('bleed_mm', 5, 2)->default(0.00);
            $table->decimal('corner_radius_mm', 5, 2)->default(3.00);
            $table->unsignedTinyInteger('jpg_quality')->default(96);
            $table->string('background_type', 20)->default('gradient');
            $table->string('background_color', 32)->default('#ffffff');
            $table->string('background_image_path')->nullable();
            $table->string('background_image_fit', 20)->default('cover');
            $table->json('background_gradient')->nullable();
            $table->json('layers')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_card_templates');
    }
};
