<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\PaymentOrder;
use App\Models\User;
use Filament\Widgets\ChartWidget;

final class BusinessTrend extends ChartWidget
{
    protected ?string $heading = 'Doanh thu và đăng ký';

    protected ?string $pollingInterval = null;

    public ?string $filter = 'revenue';

    protected function getFilters(): array
    {
        return ['revenue' => 'Thực thu (₫)', 'registrations' => 'Tài khoản đăng ký'];
    }

    protected function getData(): array
    {
        $today = now('Asia/Ho_Chi_Minh')->toImmutable()->startOfDay();
        $start = $today->subDays(29);
        $days = collect(range(0, 29))->map(fn (int $day) => $start->addDays($day));
        $revenue = $this->filter !== 'registrations';
        $query = $revenue ? PaymentOrder::query()->where('status', 'paid') : User::query();
        $timestamp = $revenue ? 'paid_at' : 'created_at';
        $value = $revenue ? 'amount' : '1';
        $bindings = [];
        $columns = [];
        foreach ($days as $index => $day) {
            $columns[] = "SUM(CASE WHEN {$timestamp} >= ? AND {$timestamp} < ? THEN {$value} ELSE 0 END) AS day_{$index}";
            $bindings[] = $day->utc();
            $bindings[] = $day->addDay()->utc();
        }
        $totals = $query->where($timestamp, '>=', $start->utc())
            ->where($timestamp, '<', $today->addDay()->utc())
            ->selectRaw(implode(', ', $columns), $bindings)->toBase()->first();

        return [
            'labels' => $days->map(fn ($day) => $day->format('d/m'))->all(),
            'datasets' => [[
                'label' => $this->getFilters()[$revenue ? 'revenue' : 'registrations'],
                'data' => $days->keys()->map(fn (int $day) => (int) ($totals->{"day_{$day}"} ?? 0))->all(),
                'borderColor' => '#356b4f',
                'backgroundColor' => '#356b4f',
            ]],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
