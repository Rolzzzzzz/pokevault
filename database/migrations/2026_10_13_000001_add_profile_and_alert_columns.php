<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 280)->nullable()->after('avatar');
        });

        Schema::table('vault_items', function (Blueprint $table) {
            // Set when the price alert has been sent, so it is only sent once
            $table->timestamp('price_alerted_at')->nullable()->after('price_alert');
            // Removed cards stay in the table so old listings and offers keep their history
            $table->softDeletes();
        });

        // "Active listings, newest first" is the most common marketplace query
        Schema::table('listings', function (Blueprint $table) {
            // What the card really sold for (an accepted offer can be lower than the asking price)
            $table->decimal('sold_price', 10, 2)->nullable()->after('price');
            $table->index(['status', 'created_at']);
        });
        Schema::table('offers', function (Blueprint $table) {
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('offers', fn (Blueprint $table) => $table->dropIndex(['status', 'expires_at']));
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('sold_price');
        });
        Schema::table('vault_items', function (Blueprint $table) {
            $table->dropColumn('price_alerted_at');
            $table->dropSoftDeletes();
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('bio'));
    }
};
