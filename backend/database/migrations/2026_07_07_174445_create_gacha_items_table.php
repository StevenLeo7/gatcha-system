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
        Schema::create('gacha_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gacha_event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('rarity', ['legendary', 'rare', 'common'])->default('common');
            $table->decimal('drop_rate', 5, 2); // e.g. 19.50
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gacha_items');
    }
};
