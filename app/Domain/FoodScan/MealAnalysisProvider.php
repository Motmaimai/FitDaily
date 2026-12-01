<?php

declare(strict_types=1);

namespace App\Domain\FoodScan;

use App\Models\AiProviderProfile;

interface MealAnalysisProvider
{
    public function configured(): bool;

    public function analyze(string $jpeg, string $model, ?AiProviderProfile $profile = null): array;
}
