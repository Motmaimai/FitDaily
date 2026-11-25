<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use Illuminate\Support\Facades\DB;

final class CatalogMetrics
{
    public static function count(string $kind, array $subjects): void
    {
        if ($subjects === []) {
            return;
        }

        // Consistent lock order for concurrent writes to overlapping subjects.
        $subjects = array_unique($subjects);
        sort($subjects, SORT_STRING);
        DB::table('catalog_metrics')->upsert(
            array_map(fn ($subject) => ['kind' => $kind, 'subject' => $subject, 'total' => 1], $subjects),
            ['kind', 'subject'],
            ['total' => DB::raw('catalog_metrics.total + 1')],
        );
    }

    public static function top(string $kind): string
    {
        return DB::table('catalog_metrics')->where('kind', $kind)
            ->orderByDesc('total')->orderBy('subject')->limit(3)->get()
            ->map(fn ($row) => $row->subject.' ('.$row->total.')')->implode(' · ');
    }
}
