<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Nutrition\CatalogMetrics;
use App\Models\BankTransfer;
use App\Models\Food;
use App\Models\FoodAffiliateProduct;
use App\Models\PaymentOrder;
use App\Models\Recipe;
use App\Models\Subscription;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class BrandOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $now = now('Asia/Ho_Chi_Minh')->toImmutable();
        $paid = PaymentOrder::query()->where('status', 'paid');
        $vnd = fn ($amount) => number_format((int) $amount, 0, ',', '.').' ₫';

        return [
            Stat::make('Tài khoản', User::query()->count())->icon('heroicon-o-users'),
            Stat::make('Tài khoản mới trong 30 ngày', User::query()->where('created_at', '>=', now()->subDays(30))->count()),
            Stat::make('Tài khoản có gói đang hoạt động', Subscription::query()->where('expires_at', '>', now())->distinct()->count('user_id')),
            Stat::make('Món công khai', Food::query()->verified()->count())->icon('heroicon-o-book-open'),
            Stat::make('Công thức', Recipe::query()->count())->icon('heroicon-o-clipboard-document-list'),
            Stat::make('Công thức chờ xác minh', Recipe::query()->where('ingredients_verified', false)->count())->icon('heroicon-o-check-badge'),
            Stat::make('Món thiếu ảnh', Food::query()->verified()->whereNull('image_path')->count()),
            Stat::make('Món thiếu năng lượng', Food::query()->verified()->whereNull('energy')->count()),
            Stat::make('Thực thu đã xác nhận', $vnd((clone $paid)->sum('amount'))),
            Stat::make('Thực thu hôm nay', $vnd((clone $paid)->whereBetween('paid_at', [$now->startOfDay()->utc(), $now->endOfDay()->utc()])->sum('amount'))),
            Stat::make('Thực thu tháng này', $vnd((clone $paid)->whereBetween('paid_at', [$now->startOfMonth()->utc(), $now->endOfMonth()->utc()])->sum('amount'))),
            Stat::make('Giao dịch thành công', (clone $paid)->count()),
            Stat::make('Đơn chờ chuyển khoản', PaymentOrder::query()->where('status', 'pending')->where('expires_at', '>', now())->count()),
            Stat::make('Giao dịch cần đối soát', BankTransfer::query()->whereIn('status', ['review', 'unmatched'])->count()),
            Stat::make('Gói hết hạn trong 7 ngày', Subscription::query()->whereBetween('expires_at', [now(), now()->addDays(7)])->count()),
            Stat::make('Lượt mở liên kết tiếp thị', FoodAffiliateProduct::query()->sum('click_count'))
                ->description(FoodAffiliateProduct::query()->where('click_count', '>', 0)->orderByDesc('click_count')->limit(3)->pluck('name')->implode(' · ')),
            Stat::make('Món được xem nhiều', 'Top 3')->description(CatalogMetrics::top('view')),
            Stat::make('Món được gợi ý nhiều', 'Top 3')->description(CatalogMetrics::top('suggestion')),
            Stat::make('Tên món được tìm nhiều', 'Top 3')->description(CatalogMetrics::top('search')),
        ];
    }
}
