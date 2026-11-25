<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use DateTimeImmutable;
use InvalidArgumentException;

final class NutritionCalculationService
{
    public function assessWeightGoal(
        EnergyAssessment $assessment,
        float $currentWeightKg,
        float $targetWeightKg,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
    ): GoalFeasibility {
        if ($end <= $start || ! is_finite($currentWeightKg) || ! is_finite($targetWeightKg)
            || $currentWeightKg <= 0 || $targetWeightKg <= 0) {
            throw new InvalidArgumentException('Cân nặng hoặc thời hạn mục tiêu không hợp lệ.');
        }

        $days = $start->diff($end)->days;

        if ($days < 1) {
            throw new InvalidArgumentException('Thời hạn mục tiêu phải có ít nhất một ngày.');
        }

        if ($assessment->bmr === null || $assessment->tdee === null) {
            return GoalFeasibility::ReviewRequired;
        }

        if ($assessment->bmi * $targetWeightKg / $currentWeightKg < 18.5) {
            return GoalFeasibility::ReviewRequired;
        }

        $dailyChange = ($targetWeightKg - $currentWeightKg) * 7700 / $days;

        if (abs($dailyChange) > 500 || $assessment->tdee + $dailyChange < $assessment->bmr) {
            return GoalFeasibility::OutsidePlanningLimits;
        }

        return GoalFeasibility::WithinPlanningLimits;
    }
}
