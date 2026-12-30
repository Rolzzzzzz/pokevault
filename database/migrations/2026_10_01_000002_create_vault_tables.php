<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vault_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('grader', 10)->nullable();          // PSA, BGS, CGC or null for raw
            $table->decimal('grade', 3, 1)->nullable();
            $table->string('grade_label', 40)->nullable();      // Gem Mint, Pristine...
            $table->string('cert_number', 40)->nullable();
            $table->string('condition', 5)->nullable();         // NM, LP... for raw cards
            $table->string('finish')->nullable();               // "Holo, First edition"
            $table->string('front_image')->nullable();
            $table->string('back_image')->nullable();
            $table->decimal('purchase_price', 10, 2)->default(0);
            $table->decimal('fees', 10, 2)->default(0);
            $table->date('purchased_at')->nullable();
            $table->string('purchased_from')->nullable();
            $table->string('storage_location')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('price_alert', 10, 2)->nullable();
            $table->boolean('track_price')->default(true);
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('price', 10, 2);
            $table->string('status', 20)->default('active');    // active, sold, cancelled
            $table->dateTime('sold_at')->nullable();
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('trade_item_id')->nullable()->constrained('vault_items')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->text('message')->nullable();
            $table->string('shipping', 40)->default('Tracked and insured');
            $table->dateTime('expires_at')->nullable();
            $table->string('status', 20)->default('pending');   // pending, accepted, declined, withdrawn
            $table->timestamps();
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('grade_key', 12)->nullable();        // null = any grade
            $table->decimal('max_price', 10, 2)->nullable();
            $table->boolean('alert')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('vault_items');
    }
};
