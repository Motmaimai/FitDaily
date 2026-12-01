<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\FoodScan\MealScans;
use App\Models\AiProviderProfile;
use App\Models\FoodScan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class ScanOperationsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $local = now('Asia/Ho_Chi_Minh')->toImmutable();
        $scans = FoodScan::query()->where('version', 2)->where('created_at', '>=', $local->startOfMonth()->utc());
        $counts = (clone $scans)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $estimated = (clone $scans)->whereNotNull('estimated_cost_microusd');
        $covered = (clone $estimated)->count();
        $all = $counts->sum();
        $average = (clone $scans)->avg('processing_ms');
        $profile = AiProviderProfile::selected();
        $provider = app(MealScans::class)->configuration($profile);

        return [
            Stat::make('Phân tích tháng này', $all)->description(($counts['complete'] ?? 0).' thành công · '.($counts['failed'] ?? 0).' lỗi'),
            Stat::make('Hôm nay', (clone $scans)->where('created_at', '>=', $local->startOfDay()->utc())->count())
                ->description($average !== null ? number_format($average / 1000, 1, ',', '.').' giây xử lý trung bình tháng này' : 'Chưa có thời gian xử lý'),
            Stat::make('Chi phí ước tính tháng này', $covered ? '$'.number_format($estimated->sum('estimated_cost_microusd') / 1_000_000, 4) : 'Chưa có dữ liệu')
                ->description($covered.'/'.$all.' lượt có số liệu chi phí'),
            Stat::make('Nhà cung cấp', $provider['configured'] ? $provider['providerName'] : 'Chưa cấu hình')
                ->description($profile?->model),
        ];
    }
}
