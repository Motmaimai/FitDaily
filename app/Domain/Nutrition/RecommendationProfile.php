<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\User;

final readonly class RecommendationProfile
{
    public function __construct(private NutritionJourneyService $journeys) {}

    public function forUser(User $user): ?array
    {
        $profile = $user->healthProfile()->first();
        if ($profile === null || isset($profile->metrics['next_step'])) {
            return null;
        }
        $weight = (float) $profile->metrics['weight'];
        $goal = $profile->metrics['nutrition_goal'] ?? 'maintain';
        $reference = $this->journeys->propose($profile, $goal, null, null, requireTarget: false);

        return [
            ...$reference,
            'goal' => $goal,
            'weight' => $weight,
            'height' => (float) $profile->metrics['height'],
            'preferences' => [...$reference['preferences'], 'favorite_ids' => $user->favoriteFoods()->pluck('foods.id')->all()],
        ];
    }
}
