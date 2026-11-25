<?php

declare(strict_types=1);

use App\Domain\Nutrition\MealPlanGeneratorService;
use App\Models\Food;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function fixtureRecipe(string $slug, array $allergens = [], bool $vegetarian = true): Recipe
{
    $food = Food::query()->create(['name' => $slug, 'slug' => $slug, 'basis' => 'g', 'status' => 'verified',
        'energy' => 180, 'protein' => 15, 'fat' => 4, 'carbs' => 22, 'source_label' => 'Test fixture']);
    $recipe = Recipe::query()->create([
        'food_id' => $food->id, 'instructions' => 'Fixture', 'prep_minutes' => 25, 'cost_vnd' => 25000,
        'portion_grams' => 350, 'meal' => 'dinner', 'vegetarian' => $vegetarian, 'ingredients_verified' => true,
        'allergens' => $allergens,
    ]);
    $recipe->ingredients()->create(['name' => 'Gạo', 'amount' => 150, 'unit' => 'g']);

    return $recipe;
}

it('filters allergies and diet constraints, generates reproducibly, and swaps one recipe', function (): void {
    $first = fixtureRecipe('com-mon-mot');
    $second = fixtureRecipe('com-mon-hai');
    fixtureRecipe('com-lac', ['lac']);
    fixtureRecipe('com-thit', [], false);
    $preferences = ['allergies' => 'Đậu phộng', 'diet' => 'vegetarian'];
    $generator = app(MealPlanGeneratorService::class);
    $pool = $generator->candidates($preferences);
    expect($pool->pluck('id')->all())->toBe([$first->id, $second->id]);
    $plan = $generator->generate($pool, $preferences, 1900, 3, 1, 27);
    expect($generator->generate($pool, $preferences, 1900, 3, 1, 27))->toBe($plan)
        ->and(collect($plan)->pluck('dinner.recipe_id')->unique()->count())->toBe(2);
    expect(fn () => $generator->candidates(['allergies' => 'unknown test allergen']))->toThrow(ValidationException::class);
});
