<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_sets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('symbol')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_set_id')->constrained()->cascadeOnDelete();
            $table->string('name')->index();
            $table->string('number', 20)->nullable();
            $table->string('rarity', 20)->nullable();
            $table->string('type', 20)->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('language', 30)->default('English');
            $table->timestamps();
        });

        // Demo grading registry for the cert lookup in the Add Card wizard
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->string('grader', 10);
            $table->string('cert_number', 40);
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->decimal('grade', 3, 1);
            $table->string('grade_label', 40)->nullable();
            $table->date('graded_at')->nullable();
            $table->unsignedInteger('population')->default(0);
            $table->unsignedInteger('population_higher')->default(0);
            $table->timestamps();
            $table->unique(['grader', 'cert_number']);
        });

        // Weekly market price per card and grade ("PSA 10", "BGS 9.5", "RAW")
        Schema::create('price_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('grade_key', 12);
            $table->decimal('price', 10, 2);
            $table->date('recorded_on');
            $table->index(['card_id', 'grade_key', 'recorded_on']);
        });

        // Completed sales (price guide + recent sales lists)
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('grade_key', 12);
            $table->decimal('price', 10, 2);
            $table->string('source', 60);
            $table->dateTime('sold_at')->index();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
        Schema::dropIfExists('price_points');
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('card_sets');
    }
};
