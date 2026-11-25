<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

final readonly class EnergyAssessment
{
    public function __construct(
        public float $bmi,
        public ?float $bmr,
        public ?float $tdee,
    ) {}
}
