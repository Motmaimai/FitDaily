<?php

declare(strict_types=1);

use App\Domain\Nutrition\ActivityLevel;
use App\Domain\Nutrition\GoalFeasibility;
use App\Domain\Nutrition\HealthAssessmentService;
use App\Domain\Nutrition\NutritionCalculationService;

it('calculates the requested Vietnamese business example and rejects its deadline', function (): void {
    $assessment = (new HealthAssessmentService)->assess(67.5, 165, 26, 'male', ActivityLevel::Sedentary, false);

    expect(round($assessment->bmi, 2))->toBe(24.79)
        ->and($assessment->bmr)->toBe(1581.25)
        ->and($assessment->tdee)->toBe(1897.5);

    $service = new NutritionCalculationService;
    $start = new DateTimeImmutable('2026-11-25');

    expect($service->assessWeightGoal($assessment, 67.5, 65, $start, new DateTimeImmutable('2027-01-01')))
        ->toBe(GoalFeasibility::OutsidePlanningLimits)
        ->and($service->assessWeightGoal($assessment, 67.5, 65, $start, new DateTimeImmutable('2027-02-01')))
        ->toBe(GoalFeasibility::WithinPlanningLimits);
});

it('withholds energy estimates for minors or people who require individual guidance', function (int $age, bool $guidance): void {
    $assessment = (new HealthAssessmentService)->assess(67.5, 165, $age, 'female', ActivityLevel::Light, $guidance);

    expect($assessment->bmr)->toBeNull()->and($assessment->tdee)->toBeNull();
})->with([[17, false], [26, true]]);

it('applies the female formula and activity factor', function (): void {
    $assessment = (new HealthAssessmentService)->assess(67.5, 165, 26, 'female', ActivityLevel::Moderate, false);

    expect($assessment->bmr)->toBe(1415.25)
        ->and(round($assessment->tdee, 2))->toBe(2193.64);
});
