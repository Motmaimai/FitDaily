<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\Food;

final class DiaryService
{
    public function snapshot(array $data, ?Food $food): array
    {
        $amount = isset($data['amount']) ? (float) $data['amount'] : null;
        $snapshot = [
            'name' => $food?->name ?? $data['name'],
            'amount' => $amount,
            'unit' => $food?->basis ?? 'g',
            'source' => $food?->source_label ?? $data['source'] ?? 'Nhập thủ công',
            'notes' => $data['notes'] ?? null,
        ];

        foreach (Food::NUTRIENTS as $key) {
            $value = $food
                ? ($food->{$key} !== null ? (float) $food->{$key} * $amount / 100 : null)
                : ($data[$key] ?? null);
            $snapshot[$key] = $value === null ? null : round((float) $value, 2);
        }

        return $snapshot;
    }
}
