<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Nutrition\DiaryService;
use App\Domain\Nutrition\MealPlanGeneratorService;
use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\Recipe;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DemoCustomersSeeder extends Seeder
{
    public const PASSWORD = 'FitDaily-Demo-2026!';

    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function run(DiaryService $diaries, MealPlanGeneratorService $planner): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo customers can only be seeded in local or testing environments.');
        }

        $today = now(self::TIMEZONE)->startOfDay()->toImmutable();

        DB::transaction(function () use ($today, $diaries, $planner): void {
            $this->call(FoodCategorySeeder::class);
            $foods = $this->catalog();
            $premium = SubscriptionPlan::query()->where('code', 'premium')->sole();
            $names = ['An', 'Bình', 'Chi', 'Dương', 'Hà', 'Khánh', 'Linh', 'Minh', 'Quân', 'Trang'];

            foreach ($names as $index => $name) {
                $number = $index + 1;
                $email = sprintf('demo%02d@fitdaily.example', $number);
                $existing = User::query()->where('email', $email)->first();
                if ($existing !== null) {
                    if ($existing->name === "Demo · {$name}") {
                        $this->seedCurrentFeatures($existing, $planner, $number);
                    }

                    continue;
                }

                $user = User::factory()->create(['name' => "Demo · {$name}", 'email' => $email, 'password' => self::PASSWORD]);
                $weight = 58 + $index * 2.4;
                $preferences = [
                    'age' => 26 + $index,
                    'sex' => $index % 2 === 0 ? 'female' : 'male',
                    'height' => 158 + $index * 2,
                    'weight' => $weight,
                    'timezone' => self::TIMEZONE,
                    'activity' => ['sedentary', 'light', 'moderate'][$index % 3],
                    'nutrition_goal' => ['maintain', 'gain', 'lose'][$index % 3],
                    'diet' => in_array($number, [4, 8], true) ? 'vegetarian' : 'omnivore',
                    'allergies' => $number === 7 ? 'Đậu phộng' : null,
                    'needs_guidance' => $number === 10,
                ];
                $user->healthProfile()->create([
                    'metrics' => $preferences, 'consent_version' => 'health-profile-v1', 'consented_at' => $today->subDays(28)->utc(),
                ]);
                $this->seedCurrentFeatures($user, $planner, $number);
                if (in_array($number, [3, 6, 9], true)) {
                    $user->subscription()->create(['subscription_plan_id' => $premium->id, 'expires_at' => $today->addDays(60)->utc()]);
                }
                $user->notificationPreference()->create(['water_target_ml' => 1750 + $index * 50, 'reminder_at' => '20:30']);

                for ($ago = 27; $ago >= 0; $ago--) {
                    $date = $today->subDays($ago);
                    $day = $date->toDateString();
                    if ($ago === 0 || ($ago + $index) % 5 !== 0) {
                        $diary = $user->foodDiaries()->create([
                            'logged_on' => $day,
                            'confirmed_at' => $ago > 0 && ($ago + $index) % 7 !== 0 ? $date->setTime(21, 0)->utc() : null,
                        ]);
                        foreach ($foods as $meal => $options) {
                            $food = $options[($ago + $index) % ($preferences['diet'] === 'vegetarian' ? 2 : count($options))];
                            $manual = $ago === 0 && $meal === 'dinner' && $index % 3 === 0;
                            $diary->items()->create([
                                'meal' => $meal, 'food_id' => $manual ? null : $food->id,
                                'snapshot' => $diaries->snapshot([
                                    'name' => 'Demo · Bữa tối nhập tay', 'amount' => 300 + ($ago % 4) * 20,
                                    'source' => 'Dữ liệu demo giả lập',
                                ], $manual ? null : $food),
                            ]);
                        }
                    }

                    $user->wellnessEntries()->create(['kind' => 'water', 'logged_on' => $day, 'details' => ['ml' => 1000 + ($ago % 5) * 150]]);
                    if ($ago % 2 === 0) {
                        $user->wellnessEntries()->create(['kind' => 'activity', 'logged_on' => $day,
                            'details' => ['activity' => ['walking', 'cycling', 'yoga'][$index % 3], 'minutes' => 25 + ($ago % 7) * 5]]);
                    }
                    if ($ago % 4 === 0) {
                        $user->wellnessEntries()->create(['kind' => 'weight', 'logged_on' => $day,
                            'details' => ['weight' => round($weight + $ago * ($index % 3 - 1) * 0.03, 1), 'sleep_hours' => 7]]);
                    }
                }

                $providerResult = [
                    'meal_name' => 'Demo · Bữa trưa', 'total_calories' => 420,
                    'uncertainties' => ['Kết quả giả lập để kiểm tra giao diện.'],
                    'items' => [[
                        'name' => 'Demo · Cơm đậu hũ', 'estimated_weight_g' => 350, 'weight_min_g' => 300,
                        'weight_max_g' => 400, 'estimated_calories' => 420, 'confidence' => 0.8, 'source' => 'Dữ liệu demo giả lập',
                    ]],
                ];
                $user->foodScans()->create([
                    'provider' => 'demo', 'status' => 'completed', 'idempotency_key' => (string) Str::uuid(), 'result' => $providerResult,
                ]);
                if ($number % 2 === 0) {
                    $user->foodScans()->create(['provider' => 'demo', 'status' => 'failed', 'idempotency_key' => (string) Str::uuid()]);
                }
                if (! $preferences['needs_guidance']) {
                    $candidates = $planner->candidates($preferences)->filter(fn (Recipe $recipe) => str_starts_with($recipe->food->slug, 'fitdaily-demo-'));
                    $user->mealPlans()->create([
                        'starts_on' => $today->toDateString(), 'days' => 3, 'seed' => $number,
                        'snapshot' => ['meals' => 3, 'tdee' => 1900, 'days' => $planner->generate($candidates, $preferences, 1900, 3, 3, $number)],
                    ]);
                }
            }
        });
    }

    private function seedCurrentFeatures(User $user, MealPlanGeneratorService $planner, int $number): void
    {
        $profile = $user->healthProfile()->first();
        if ($profile === null || isset($profile->metrics['next_step'])) {
            return;
        }

        $versions = $user->healthProfileVersions();
        if (! $versions->exists()) {
            $versions->create(['version' => 1, 'snapshot' => $profile->metrics]);
        }

        // Existing demo accounts may have been edited to test arbitrary allergy labels.
        try {
            $favorites = $planner->candidates($profile->metrics)
                ->filter(fn (Recipe $recipe) => str_starts_with($recipe->food->slug, 'fitdaily-demo-'))
                ->values()->slice($number % 3, 2)->pluck('food_id');
        } catch (ValidationException) {
            return;
        }
        if ($user->favoriteFoods()->doesntExist()) {
            $user->favoriteFoods()->syncWithoutDetaching($favorites->all());
        }
    }

    private function catalog(): array
    {
        $menu = [
            'breakfast' => [
                ['Bánh mì rau củ', 'Bánh mì', 150], ['Cháo đậu xanh', 'Đậu xanh', 120], ['Xôi gà', 'Thịt gà', 170],
                ['Cháo yến mạch bí đỏ', 'Bí đỏ', 108, true], ['Bún đậu hũ sả', 'Đậu hũ', 138, true],
                ['Bánh mì trứng', 'Trứng', 195, true], ['Phở gà', 'Thịt gà', 132], ['Cháo cá lóc', 'Cá', 116],
            ],
            'lunch' => [
                ['Cơm đậu hũ', 'Đậu hũ', 150], ['Bún nấm', 'Nấm', 145], ['Cơm cá kho', 'Cá', 180],
                ['Cơm gạo lứt nấm', 'Nấm', 158, true], ['Cơm gà gừng', 'Thịt gà', 175],
                ['Bún bò rau thơm', 'Thịt bò', 155], ['Mì đậu hũ sốt đậu phộng', 'Đậu phộng', 184, true],
                ['Cơm trứng cà chua', 'Trứng', 159, true],
            ],
            'dinner' => [
                ['Mì rau củ', 'Mì', 160], ['Cơm đậu đỏ', 'Đậu đỏ', 155], ['Bún thịt nướng', 'Thịt heo', 165],
                ['Cơm đậu gà rau củ', 'Đậu gà', 148, true], ['Miến gà nấm', 'Thịt gà', 142],
                ['Cơm cá hấp gừng', 'Cá', 152], ['Bún riêu chay', 'Đậu hũ', 134, true],
                ['Cơm tôm bí xanh', 'Tôm', 161],
            ],
        ];
        $categories = FoodCategory::query()->pluck('id', 'slug');
        $foods = [];
        foreach ($menu as $meal => $options) {
            foreach ($options as $index => [$name, $ingredient, $energy]) {
                $vegetarian = $options[$index][3] ?? $index < 2;
                $allergens = match ($ingredient) {
                    'Đậu hũ' => ['dau-nanh'],
                    'Đậu phộng' => ['lac', 'dau-nanh', 'lua-mi'],
                    'Trứng' => str_starts_with($name, 'Bánh mì') ? ['trung', 'lua-mi'] : ['trung'],
                    'Bánh mì', 'Mì' => ['lua-mi'],
                    'Cá' => ['ca'],
                    'Tôm' => ['giap-xac'],
                    default => [],
                };
                $portion = $meal === 'breakfast' ? 260 : 350;
                $category = match (true) {
                    str_starts_with($name, 'Cơm') => 'com',
                    str_starts_with($name, 'Bánh mì') => 'banh-mi',
                    $vegetarian => 'mon-an-chay',
                    default => 'bun-pho-mi',
                };
                $food = Food::query()->firstOrCreate(['slug' => 'fitdaily-demo-'.Str::slug($name, '-', 'vi')], [
                    'name' => "Demo · {$name}", 'description' => "Món mẫu có {$ingredient}, dùng để kiểm thử gợi ý theo bữa. Dữ liệu dinh dưỡng giả lập.",
                    'status' => 'verified', 'basis' => 'g', 'energy' => $energy, 'protein' => 8,
                    'carbs' => 16 + $index, 'fat' => 3 + $index % 4, 'fiber' => $vegetarian ? 3 : 1.5, 'source_label' => 'Dữ liệu demo giả lập',
                    'kind' => 'dish',
                ]);
                $food->fill([
                    'food_category_id' => $food->food_category_id ?? $categories->get($category),
                    'meal_types' => $food->meal_types ?: [$meal],
                ])->save();
                $food->servings()->firstOrCreate(['label' => 'Phần demo'], ['amount' => $portion]);
                $recipe = Recipe::query()->firstOrCreate(['food_id' => $food->id], [
                    'instructions' => 'Công thức giả lập dành cho kiểm thử giao diện.',
                    'prep_minutes' => 20 + 5 * $index, 'cost_vnd' => 25000 + 5000 * $index,
                    'portion_grams' => $portion, 'meal' => $meal, 'vegetarian' => $vegetarian,
                    'cook_minutes' => 15 + 5 * ($index % 4), 'serves' => 1,
                    'ingredients_verified' => true, 'allergens' => $allergens,
                ]);
                $recipe->ingredients()->firstOrCreate(['name' => $ingredient, 'unit' => 'g'], ['amount' => 150]);
                $foods[$meal][] = $food;
            }
        }

        return $foods;
    }
}
