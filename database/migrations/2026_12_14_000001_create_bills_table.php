<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A bill is one receipt being split. All money is whole rupiah.
     */
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 16)->unique();             // public link: /p/{slug}
            $table->char('host_token_hash', 64)->unique();    // secret link: /kelola/{token}
            $table->string('title', 80);
            $table->string('image_path')->nullable();
            $table->string('status', 16)->index();
            $table->unsignedInteger('service')->default(0);
            $table->unsignedInteger('tax')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->integer('rounding')->default(0);           // can be negative
            $table->unsignedInteger('total')->default(0);
            $table->text('payment_info')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
