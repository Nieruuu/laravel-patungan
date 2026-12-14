<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who picked which item. Deleting an item or a participant
     * removes their picks too.
     */
    public function up(): void
    {
        Schema::create('item_participant', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();

            $table->primary(['item_id', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_participant');
    }
};
