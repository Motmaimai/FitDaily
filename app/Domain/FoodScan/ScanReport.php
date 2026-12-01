<?php

declare(strict_types=1);

namespace App\Domain\FoodScan;

use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class ScanReport
{
    public function __construct(private MealScans $scans) {}

    public function summarize(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $daily = [];
        $foods = [];
        $totals = ['energy' => null, 'protein' => null, 'carbs' => null, 'fat' => null, 'fiber' => null];
        $coverage = array_fill_keys(array_keys($totals), 0);
        $scans = 0;
        $demo = false;
        foreach ($this->scans->history($user)->where('status', 'complete')
            ->where('created_at', '>=', $start->utc())->where('created_at', '<', $end->utc())
            ->select('id', 'created_at', 'result', 'provider')->lazyById() as $scan) {
            $scans++;
            $demo = $demo || $scan->provider === 'demo';
            $day = $scan->created_at->timezone('Asia/Ho_Chi_Minh')->toDateString();
            $daily[$day] ??= ['day' => $day, 'scans' => 0, 'energy' => null];
            $daily[$day]['scans']++;
            foreach ($totals as $key => $value) {
                $amount = $scan->result['totals'][$key] ?? null;
                if ($amount !== null) {
                    $coverage[$key]++;
                    $totals[$key] = ($value ?? 0) + $amount;
                    if ($key === 'energy') {
                        $daily[$day]['energy'] = ($daily[$day]['energy'] ?? 0) + $amount;
                    }
                }
            }
            foreach ($scan->result['dishes'] ?? [] as $dish) {
                $foods[$dish['name']] = ($foods[$dish['name']] ?? 0) + 1;
            }
        }
        ksort($daily);
        arsort($foods);

        return ['count' => $scans, 'totals' => $totals, 'coverage' => $coverage, 'days' => array_values($daily),
            'foods' => array_slice($foods, 0, 5, true), 'demo' => $demo];
    }
}
