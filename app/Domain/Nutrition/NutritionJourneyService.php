<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\HealthProfile;

final readonly class NutritionJourneyService
{
    public const RULE_VERSION = 'adult-conservative-v1';

    public function __construct(private HealthAssessmentService $health) {}

    public function propose(HealthProfile $profile, string $goal, ?float $target, ?int $requestedDays, bool $requireTarget = true): array
    {
        $metrics = $profile->metrics;
        $weight = (float) $metrics['weight'];
        $assessment = $this->health->assess($weight, (float) $metrics['height'], $profile->assessmentAge(),
            $metrics['sex'], ActivityLevel::from($metrics['activity']), (bool) $metrics['needs_guidance']);
        $delta = match ($goal) {
            'lose' => -200,
            'gain' => 150,
            default => 0,
        };
        $energy = $assessment->tdee === null ? null : (int) round(($assessment->tdee + $delta) / 10) * 10;
        $review = $energy === null || $assessment->bmi < 18.5 || $energy < max(1200, (float) $assessment->bmr)
            || $energy > 4000 || ($target !== null && $assessment->bmi * $target / $weight < 18.5);
        $minimumDays = $target !== null && $delta !== 0 ? (int) ceil(abs($target - $weight) * 7700 / abs($delta)) : 28;
        $days = max(28, $minimumDays, $requestedDays ?? 0);
        $review = $review || $days > 365
            || ($requireTarget && $goal === 'lose' && ($target === null || $target >= $weight))
            || ($requireTarget && $goal === 'gain' && ($target === null || $target <= $weight));

        return [
            'goal' => $goal, 'starting_weight' => $weight, 'target_weight' => $target,
            'requested_days' => $requestedDays, 'recommended_days' => $review ? null : $days,
            'energy' => $review ? null : $energy, 'needs_review' => $review,
            'energy_low' => $review ? null : max((int) ceil($assessment->bmr), 1200, $energy - 75),
            'energy_high' => $review ? null : min(4000, $energy + 75),
            'nutrient_targets' => $review ? null : self::nutrients((float) $energy),
            'assessment' => ['bmi' => $assessment->bmi, 'bmr' => $assessment->bmr, 'tdee' => $assessment->tdee],
            'preferences' => array_intersect_key($metrics, array_flip(['diet', 'allergies', 'liked_foods', 'disliked_foods', 'excluded_foods', 'prep_minutes', 'daily_budget', 'meal_count', 'timezone'])),
        ];
    }

    public static function nutrients(float $energy): array
    {
        return [
            'protein' => round($energy * 0.20 / 4, 1),
            'carbs' => round($energy * 0.50 / 4, 1),
            'fat' => round($energy * 0.30 / 9, 1),
            'fiber' => round($energy * 14 / 1000, 1),
        ];
    }
}
