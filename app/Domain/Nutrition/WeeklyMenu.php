<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\FoodDiaryItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final readonly class WeeklyMenu
{
    public const SLOTS = ['breakfast', 'lunch', 'dinner'];

    private const PREFIX = 'weekly-confirm:';

    public function __construct(private FoodRecommendationService $recommendations) {}

    public function today(User $user, ?array $profile): CarbonImmutable
    {
        $timezone = $profile['preferences']['timezone']
            ?? $user->healthProfile()->first()?->metrics['timezone']
            ?? 'Asia/Ho_Chi_Minh';

        return CarbonImmutable::now($timezone)->startOfDay();
    }

    public function start(CarbonImmutable $today): CarbonImmutable
    {
        return $today->startOfWeek(CarbonInterface::MONDAY);
    }

    public function options(User $user, ?array $profile, CarbonImmutable $start): array
    {
        $ranked = $this->recommendations->forUser($user, $profile, $start->toDateString(), 7);
        $browse = $ranked['status'] === 'needs_review'
            ? $this->recommendations->browseByMeal($profile['preferences'])
            : collect();

        return [$ranked, $browse];
    }

    public function groups(Collection $pool, int $offset): Collection
    {
        return $pool->map(function ($foods) use ($offset) {
            $index = $offset % $foods->count();

            return $foods->slice($index)->concat($foods->take($index))->take(2)->values();
        });
    }

    public function records(User $user, CarbonImmutable $from, CarbonImmutable $to)
    {
        return FoodDiaryItem::query()->join('food_diaries', 'food_diaries.id', '=', 'food_diary_items.food_diary_id')
            ->where('food_diaries.user_id', $user->id)
            ->whereBetween('food_diaries.logged_on', [$from->toDateString(), $to->toDateString()])
            ->where('food_diary_items.source_key', 'like', self::PREFIX.'%')
            ->select('food_diary_items.*', 'food_diaries.logged_on');
    }

    public function record(FoodDiaryItem $item): array
    {
        return [
            'date' => $item->logged_on, 'meal' => $item->meal, 'foodId' => $item->food_id,
            'name' => $item->snapshot['name'], 'energy' => $item->snapshot['energy'] ?? null,
            'grams' => $item->snapshot['amount'] ?? null,
        ];
    }

    public function key(string $meal): string
    {
        return self::PREFIX.$meal;
    }
}
