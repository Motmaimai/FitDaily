<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class AnalyzeFoodImageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $scanId) {}

    public function handle(): void
    {
        // Acknowledge V1 queue payloads without sending images or writing intake records.
    }
}
