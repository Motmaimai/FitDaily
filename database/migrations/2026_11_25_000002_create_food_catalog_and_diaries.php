<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('foods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('food_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('search_name')->index();
            $table->text('description')->nullable();
            $table->string('kind', 24)->default('dish');
            $table->string('basis', 8)->default('g');
            $table->decimal('energy', 7, 2)->nullable();
            $table->decimal('protein', 7, 2)->nullable();
            $table->decimal('carbs', 7, 2)->nullable();
            $table->decimal('fat', 7, 2)->nullable();
            $table->decimal('fiber', 7, 2)->nullable();
            $table->decimal('sugar', 7, 2)->nullable();
            $table->decimal('added_sugar', 7, 2)->nullable();
            $table->decimal('sodium', 8, 2)->nullable();
            $table->string('source_url')->nullable();
            $table->string('source_label')->nullable();
            $table->string('status', 16)->default('draft')->index();
            $table->string('barcode', 32)->nullable()->unique();
            $table->timestamps();
        });
        Schema::create('food_servings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->string('label', 80);
            $table->decimal('amount', 8, 2);
            $table->unique(['food_id', 'label']);
            $table->timestamps();
        });
        Schema::create('food_diaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('logged_on');
            $table->timestamp('confirmed_at')->nullable();
            $table->unique(['user_id', 'logged_on']);
            $table->timestamps();
        });
        Schema::create('food_diary_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('food_diary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->string('meal', 24);
            $table->text('snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_diary_items');
        Schema::dropIfExists('food_diaries');
        Schema::dropIfExists('food_servings');
        Schema::dropIfExists('foods');
        Schema::dropIfExists('food_categories');
    }
};
