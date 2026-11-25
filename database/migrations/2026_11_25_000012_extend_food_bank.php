<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table): void {
            $table->string('image_path')->nullable();
            $table->json('meal_types')->nullable();
        });
        Schema::table('recipes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('cook_minutes')->nullable();
            $table->unsignedSmallInteger('serves')->nullable();
            $table->string('meal_role', 12)->default('main');
        });
        Schema::create('food_affiliate_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('ingredient', 120)->nullable();
            $table->string('platform', 20);
            $table->text('url');
            $table->string('image_path')->nullable();
            $table->unsignedInteger('price_vnd')->nullable();
            $table->boolean('active')->default(false);
            $table->unsignedBigInteger('click_count')->default(0);
            $table->timestamps();
            $table->index(['food_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_affiliate_products');
        Schema::table('recipes', fn (Blueprint $table) => $table->dropColumn(['cook_minutes', 'serves', 'meal_role']));
        Schema::table('foods', fn (Blueprint $table) => $table->dropColumn(['image_path', 'meal_types']));
    }
};
