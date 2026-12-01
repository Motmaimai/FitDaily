<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Random\Engine\Mt19937;
use Random\Randomizer;

final readonly class FoodRecommendationService
{
    public function __construct(private MealPlanGeneratorService $meals) {}

    public function candidates(array $preferences): Collection
    {
        return $this->meals->candidates($preferences)->filter(fn (Recipe $recipe) => $recipe->meal_role === 'main'
            && collect(['protein', 'carbs', 'fat'])->every(fn (string $key) => $recipe->food->{$key} !== null))
            ->flatMap(function (Recipe $recipe) {
                $slots = $recipe->food->meal_types ?: [$recipe->meal];

                return array_map(fn (string $slot) => (clone $recipe)->setAttribute('meal', $slot), array_unique($slots));
            })->values();
    }

    public function forUser(User $user, ?array $profile, ?string $seedDate = null, int $optionsPerMeal = 3): array
    {
        if ($profile === null || $profile['needs_review']) {
            return ['status' => $profile === null ? 'profile_required' : 'needs_review', 'foods' => [], 'menus' => []];
        }
        $preferences = $profile['preferences'];
        try {
            $pool = $this->candidates($preferences);
        } catch (ValidationException) {
            return ['status' => 'unsupported_allergy', 'foods' => [], 'menus' => []];
        }

        $date = $seedDate ?? now($preferences['timezone'] ?? 'Asia/Ho_Chi_Minh')->toDateString();
        $fingerprint = hash('sha256', serialize([$date, $optionsPerMeal, NutritionJourneyService::RULE_VERSION, $profile, $pool->toArray()]));
        $seed = (int) hexdec(substr(hash('sha256', $user->getKey().':'.$date), 0, 7));
        $key = 'v4-recommendations:'.$user->getKey().':'.$fingerprint;

        return Cache::remember($key, now()->addHours(2),
            fn (): array => $this->rank($pool, $preferences, (float) $profile['energy'], $seed, $optionsPerMeal));
    }

    public function forGuest(float $dailyEnergy): array
    {
        $ranked = $this->rank($this->candidates([]), [], $dailyEnergy, random_int(0, 1_000_000), 7);

        return collect($ranked['foods'])->groupBy('meal')
            ->map(fn (Collection $items) => $items->unique('id')->map(fn (array $item) => [
                'slug' => $item['slug'], 'name' => $item['name'], 'grams' => $item['grams'],
                'energy' => $item['nutrition']['energy'], 'image' => $item['image'],
            ])->values()->all())->all();
    }

    private function rank(Collection $pool, array $preferences, float $dailyEnergy, int $seed, int $optionsPerMeal): array
    {
        $menus = [];
        $foods = [];
        $featuredRecipes = [];
        foreach (MealPlanGeneratorService::DISTRIBUTION[3] as $slot => $share) {
            $energy = $dailyEnergy * $share;
            $options = $pool->where('meal', $slot)->filter(function (Recipe $recipe) use ($energy): bool {
                $base = (float) $recipe->food->energy * $recipe->portion_grams / 100;

                return $base > 0 && $energy >= $base * 0.5 && $energy <= $base * 2;
            });
            $random = new Randomizer(new Mt19937($seed + count($menus)));
            $used = [];
            foreach (range(1, $optionsPerMeal) as $rank) {
                if ($options->isEmpty()) {
                    break;
                }
                $fresh = $rank === 1 ? $options->whereNotIn('id', $featuredRecipes) : $options;
                $item = $this->meals->choose($fresh->isEmpty() ? $options : $fresh, $preferences, $slot, $energy, $random, $used);
                $recipe = $options->firstWhere('id', $item['recipe_id']);
                $options = $options->where('id', '!=', $item['recipe_id']);
                $card = ['id' => $recipe->food->id, 'name' => $item['name'], 'slug' => $recipe->food->slug,
                    'meal' => $slot, 'grams' => $item['grams'], 'nutrition' => $item['nutrition'],
                    'image' => $recipe->food->imageUrl(),
                    'minutes' => $item['prep_minutes'], 'source' => $item['source'],
                    'reason' => 'Khẩu phần được tính theo mức năng lượng tham khảo của bữa.'];
                $foods[] = $card;
                if ($rank === 1) {
                    $menus[] = $card;
                    $featuredRecipes[] = $recipe->id;
                }
            }
        }

        return ['status' => count($menus) === 3 ? 'ready' : 'limited', 'foods' => $foods, 'menus' => $menus];
    }

    public function browseByMeal(array $preferences): Collection
    {
        try {
            $pool = $this->candidates($preferences);
        } catch (ValidationException) {
            return collect();
        }

        return $pool->groupBy('meal')->map(fn ($recipes) => $recipes->take(2)->map(fn (Recipe $recipe) => [
            'id' => $recipe->food_id,
            'name' => $recipe->food->name,
            'slug' => $recipe->food->slug,
            'grams' => (float) $recipe->portion_grams,
            'nutrition' => ['energy' => round((float) $recipe->food->energy * $recipe->portion_grams / 100, 1)],
            'image' => $recipe->food->imageUrl(),
            'minutes' => $recipe->prep_minutes,
        ])->values());
    }
}
