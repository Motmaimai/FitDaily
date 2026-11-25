<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use InvalidArgumentException;

final class HealthAssessmentService
{
    public function assess(
        float $weightKg,
        float $heightCm,
        int $age,
        string $equationSex,
        ActivityLevel $activity,
        bool $requiresIndividualGuidance,
    ): EnergyAssessment {
        if (! is_finite($weightKg) || ! is_finite($heightCm) || $weightKg <= 0 || $heightCm <= 0 || $age < 0) {
            throw new InvalidArgumentException('Chiều cao, cân nặng hoặc tuổi không hợp lệ.');
        }

        $offset = match ($equationSex) {
            'male' => 5,
            'female' => -161,
            default => throw new InvalidArgumentException('Tham số giới tính của công thức không hợp lệ.'),
        };
        $bmi = $weightKg / ($heightCm / 100) ** 2;

        if ($age < 18 || $requiresIndividualGuidance) {
            return new EnergyAssessment($bmi, null, null);
        }

        $bmr = 10 * $weightKg + 6.25 * $heightCm - 5 * $age + $offset;

        if ($bmr <= 0) {
            return new EnergyAssessment($bmi, null, null);
        }

        return new EnergyAssessment($bmi, $bmr, $bmr * $activity->factor());
    }
}
