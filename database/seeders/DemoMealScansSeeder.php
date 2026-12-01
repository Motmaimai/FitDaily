<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\FoodScan\MealImage;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DemoMealScansSeeder extends Seeder
{
    private const EMAIL = 'demo-scan@fitdaily.example';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Meal scan fixtures are available only in local and testing environments.');
        }

        DB::transaction(function (): void {
            $user = User::query()->firstOrCreate(['email' => self::EMAIL], [
                'name' => 'Demo · Phân tích ảnh', 'password' => DemoCustomersSeeder::PASSWORD,
            ]);
            if ($user->name !== 'Demo · Phân tích ảnh' || $user->is_admin) {
                throw new RuntimeException('The demo email is already used by another account.');
            }
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->subscription()->updateOrCreate([], [
                'subscription_plan_id' => SubscriptionPlan::query()->where('code', 'premium')->sole()->id,
                'expires_at' => now()->addDays(30), 'entitlements_snapshot' => ['scan_reports' => 1],
            ]);
            $fixtures = [
                ['Bún thịt nướng và rau thơm', 'vietnamese-meal-640.webp', [['Bún tươi', 150, 165, 3, 38, 0.5, 1.2], ['Thịt nướng', 100, 245, 21, 6, 15, 0], ['Rau và đồ chua', 85, 42, 1.4, 8, 0.3, 2.5]]],
                ['Cơm cá kho', 'demo-foods/com-ca-kho.webp', [['Cơm trắng', 170, 221, 4, 48, 0.5, 0.7], ['Cá kho', 130, 240, 23, 6, 13, 0]]],
                ['Phở gà', 'demo-foods/pho-ga.webp', [['Phở gà', 360, 390, 26, 48, 10, null]]],
                ['Bánh mì trứng', 'demo-foods/banh-mi-trung.webp', [['Bánh mì trứng', 180, 405, 16, 49, 15, 3]]],
                ['Cháo đậu xanh', 'demo-foods/chao-dau-xanh.webp', [['Cháo đậu xanh', 280, 290, 10, 52, 4, 5]]],
                ['Bún riêu chay', 'demo-foods/bun-rieu-chay.webp', [['Bún riêu chay', 350, 420, 15, 64, 12, 5]]],
            ];
            $today = now('Asia/Ho_Chi_Minh')->toImmutable();
            foreach ($fixtures as $index => [$meal, $path, $foods]) {
                $dishes = array_map(fn (array $food): array => [
                    'name' => $food[0], 'grams' => $food[1], 'serving' => null, 'energy' => $food[2],
                    'energy_min' => round($food[2] * .8), 'energy_max' => round($food[2] * 1.2),
                    'protein' => $food[3], 'carbs' => $food[4], 'fat' => $food[5], 'fiber' => $food[6], 'catalog_slug' => null,
                ], $foods);
                $totals = [];
                foreach (['energy', 'energy_min', 'energy_max', 'protein', 'carbs', 'fat', 'fiber'] as $metric) {
                    $values = array_column($dishes, $metric);
                    $totals[$metric] = in_array(null, $values, true) ? null : round(array_sum($values), 1);
                }
                $image = MealImage::normalize(new UploadedFile(public_path('images/'.$path), basename($path), test: true));
                $this->scan($user, $index, $today->subDays($index)->subMinutes(10)->utc(), [
                    'status' => 'complete', 'image' => $image, 'result' => ['meal' => $meal, 'quality' => $index % 3 === 2 ? 'low' : 'medium',
                        'limitations' => 'Số liệu minh họa. Lượng dầu, nước sốt và phần ăn thật có thể khác ảnh.', 'dishes' => $dishes, 'totals' => $totals],
                ]);
            }
            $this->scan($user, 6, $today->subDays(2)->utc(), ['status' => 'failed', 'failure_code' => 'provider_connection']);
            $this->scan($user, 7, $today->subDays(3)->utc(), ['status' => 'non_food']);
        });
    }

    private function scan(User $user, int $index, mixed $time, array $attributes): void
    {
        $scan = $user->foodScans()->firstOrNew(['idempotency_key' => 'demo-scan-'.$index]);
        $scan->fill(['version' => 2, 'provider' => 'demo', 'model' => 'fixture', 'plan_code' => 'premium',
            'hidden_at' => null, ...$attributes]);
        $scan->created_at = $time;
        $scan->save();
    }
}
