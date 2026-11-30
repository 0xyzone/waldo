<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ot_block_hotkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ot_block_id')->constrained('ot_blocks')->cascadeOnDelete();
            $table->string('hotkey', 32);
            $table->timestamps();

            $table->unique(['user_id', 'ot_block_id'], 'ot_block_hotkeys_user_block_unique');
            $table->unique(['user_id', 'hotkey'], 'ot_block_hotkeys_user_hotkey_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ot_block_hotkeys');
    }
};
