<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\User;
use Carbon\CarbonImmutable;

final class HealthHistory
{
    public function entries(User $user, CarbonImmutable $today, int $days): array
    {
        $entries = [];
        foreach ($user->healthProfileVersions()->where('created_at', '>=', $today->startOfDay()->subDays($days - 1)->utc())
            ->latest('version')->cursor() as $entry) {
            $date = $entry->created_at->copy()->setTimezone($today->getTimezone())->toDateString();
            $weight = $entry->snapshot['weight'] ?? null;
            $height = $entry->snapshot['height'] ?? null;
            if (isset($entries[$date]) || ! is_numeric($weight) || $weight <= 0) {
                continue;
            }
            $entries[$date] = [
                'date' => $date, 'weight' => (float) $weight,
                'bmi' => is_numeric($height) && $height > 0 ? round($weight / ($height / 100) ** 2, 2) : null,
            ];
        }
        ksort($entries);

        return array_values($entries);
    }
}
