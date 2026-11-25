<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\Food;
use App\Models\Recipe;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class MealPlanGeneratorService
{
    public const DISTRIBUTION = [
        1 => ['dinner' => 0.35],
        2 => ['lunch' => 0.55, 'dinner' => 0.45],
        3 => ['breakfast' => 0.25, 'lunch' => 0.40, 'dinner' => 0.35],
        4 => ['breakfast' => 0.25, 'lunch' => 0.35, 'dinner' => 0.30, 'afternoon_snack' => 0.10],
    ];

    public function candidates(array $preferences): Collection
    {
        $allergies = $this->terms($preferences['allergies'] ?? null);
        $aliases = ['tom' => 'giap-xac', 'cua' => 'giap-xac', 'dau-phong' => 'lac', 'vung' => 'me'];
        $allergies = array_map(fn ($term) => $aliases[$term] ?? $term, $allergies);
        if (array_diff($allergies, array_keys(Recipe::ALLERGENS))) {
            throw ValidationException::withMessages(['plan' => 'Kho công thức chưa hỗ trợ phân loại dị ứng bạn đã khai báo. Calo Mỗi Ngày không tự động tạo thực đơn cho hồ sơ này.']);
        }
        $excluded = $this->terms(implode(',', [$preferences['excluded_foods'] ?? '', $preferences['disliked_foods'] ?? '']));

        return Recipe::query()->where('ingredients_verified', true)->where('portion_grams', '>', 0)->has('ingredients')
            ->when(($preferences['diet'] ?? '') === 'vegetarian', fn ($query) => $query->where('vegetarian', true))
            ->whereHas('food', fn ($query) => $query->verified()->where('basis', 'g')->where('energy', '>', 0))
            ->with(['food', 'ingredients'])->orderBy('id')->get()
            ->filter(function (Recipe $recipe) use ($allergies, $excluded): bool {
                if (array_intersect($allergies, $recipe->allergens)) {
                    return false;
                }
                $words = $recipe->ingredients->pluck('name')->push($recipe->food->name)->map(fn ($name) => Str::slug($name, '-', 'vi'));
                foreach ($excluded as $term) {
                    if ($words->contains(fn ($word) => str_contains('-'.$word.'-', '-'.$term.'-'))) {
                        return false;
                    }
                }

                return true;
            });
    }

    public function generate(Collection $candidates, array $preferences, float $dailyEnergy, int $days, int $meals, int $seed): array
    {
        $random = new Randomizer(new Mt19937($seed));
        $daysPlan = [];
        $usage = [];
        $previous = [];
        for ($day = 0; $day < $days; $day++) {
            foreach (self::DISTRIBUTION[$meals] as $meal => $share) {
                $item = $this->choose($candidates, $preferences, $meal, $dailyEnergy * $share, $random, $usage, $previous[$meal] ?? null);
                $usage[$item['recipe_id']] = ($usage[$item['recipe_id']] ?? 0) + 1;
                $previous[$meal] = $item['recipe_id'];
                $daysPlan[$day][$meal] = $item;
            }
        }

        return $daysPlan;
    }

    public function choose(Collection $candidates, array $preferences, string $meal, float $energy, Randomizer $random, array $usage, ?int $previous = null): array
    {
        $best = null;
        $bestScore = -INF;
        $liked = $this->terms($preferences['liked_foods'] ?? null);
        $targets = NutritionJourneyService::nutrients($energy);
        foreach ($candidates->where('meal', $meal) as $recipe) {
            $scale = $energy / ((float) $recipe->food->energy * $recipe->portion_grams / 100);
            if ($scale < 0.5 || $scale > 2) {
                continue;
            }
            $fit = 1 - abs(1 - $scale) / max($scale, 1);
            $scoreNutrition = 0;
            foreach ($targets as $key => $target) {
                if ($recipe->food->{$key} !== null && $target > 0) {
                    $amount = (float) $recipe->food->{$key} * $recipe->portion_grams * $scale / 100;
                    $scoreNutrition += max(0, 1 - abs($amount - $target) / $target);
                }
            }
            $preference = in_array(Str::slug($recipe->food->name, '-', 'vi'), $liked, true) ? 1 : 0;
            if (in_array($recipe->food_id, $preferences['favorite_ids'] ?? [], true)) {
                $preference = 1;
            }
            $diversity = 1 / (1 + ($usage[$recipe->id] ?? 0));
            $budget = (int) ($preferences['daily_budget'] ?? 0);
            $time = (int) ($preferences['prep_minutes'] ?? 0);
            $cost = $budget > 0 && $recipe->cost_vnd !== null && $recipe->cost_vnd * $scale <= $budget / 3 ? 1 : 0;
            $convenience = $time > 0 && $recipe->prep_minutes <= $time ? 1 : 0;
            $score = 0.23 * $fit + 0.12 * ($scoreNutrition / count($targets)) + 0.20 * $preference
                + 0.20 * $diversity + 0.15 * $cost + 0.10 * $convenience + $random->getInt(0, 1000) / 5000
                - ($recipe->id === $previous ? 2 : 0);
            if ($score > $bestScore) {
                $best = [$recipe, $scale];
                $bestScore = $score;
            }
        }
        if ($best === null) {
            throw ValidationException::withMessages(['plan' => 'Chưa đủ công thức đã xác minh phù hợp cho bữa này. Hãy thử số bữa khác hoặc chọn món thủ công.']);
        }

        return $this->snapshot(...$best);
    }

    private function snapshot(Recipe $recipe, float $scale): array
    {
        $grams = round($recipe->portion_grams * $scale, 1);
        $nutrients = [];
        foreach (Food::NUTRIENTS as $key) {
            $value = $recipe->food->{$key};
            $nutrients[$key] = $value === null ? null : round((float) $value * $grams / 100, 2);
        }

        return [
            'recipe_id' => $recipe->id, 'name' => $recipe->food->name, 'grams' => $grams,
            'instructions' => $recipe->instructions, 'prep_minutes' => $recipe->prep_minutes,
            'cost_vnd' => $recipe->cost_vnd === null ? null : (int) round($recipe->cost_vnd * $scale),
            'allergens' => $recipe->allergens, 'nutrition' => $nutrients, 'source' => $recipe->food->source_label,
            'ingredients' => $recipe->ingredients->map(fn ($ingredient) => [
                'name' => $ingredient->name, 'unit' => $ingredient->unit, 'amount' => round((float) $ingredient->amount * $scale, 2),
            ])->all(),
        ];
    }

    private function terms(?string $text): array
    {
        return array_values(array_filter(array_map(fn ($term) => Str::slug(trim($term), '-', 'vi'), preg_split('/[,;\r\n]+/u', $text ?? ''))));
    }
}
