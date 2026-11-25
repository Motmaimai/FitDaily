<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('food_id')->unique()->constrained('foods')->cascadeOnDelete();
            $table->text('instructions');
            $table->unsignedSmallInteger('prep_minutes');
            $table->unsignedInteger('cost_vnd')->nullable();
            $table->unsignedSmallInteger('portion_grams');
            $table->string('meal', 24);
            $table->boolean('vegetarian')->default(false);
            $table->boolean('ingredients_verified')->default(false);
            $table->json('allergens');
            $table->timestamps();
        });
        Schema::create('recipe_ingredients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('name', 140);
            $table->decimal('amount', 8, 2);
            $table->string('unit', 12);
            $table->timestamps();
        });
        Schema::create('meal_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->unsignedTinyInteger('days');
            $table->unsignedInteger('seed');
            $table->longText('snapshot');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_plans');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
    }
};
