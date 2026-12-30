<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cards a collector sold or traded away, so their value chart still counts them for the time they had them
        Schema::create('past_holdings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('grade_key', 12);
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->boolean('track_price')->default(true);
            $table->date('owned_from');
            $table->date('owned_until');                       // the day it left, when it no longer counts
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('past_holdings');
    }
};
