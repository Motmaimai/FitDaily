<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\FoodScan\MealScans;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class AnalyzeMealPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $scanId) {}

    public function handle(MealScans $scans): void
    {
        $scans->process($this->scanId);
    }
}
