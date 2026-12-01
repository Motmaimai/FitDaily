<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Payments\PaymentAccounts;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class SystemStatus extends Page
{
    protected static ?string $navigationLabel = 'Tình trạng hệ thống';

    protected static ?string $title = 'Tình trạng hệ thống';

    protected static ?string $slug = 'system-status';

    protected static string|\UnitEnum|null $navigationGroup = 'Hệ thống';

    protected string $view = 'filament.pages.system-status';

    public function getViewData(): array
    {
        return [
            'checkedAt' => now('Asia/Ho_Chi_Minh')->format('H:i:s · d/m/Y'),
            'paymentsConfigured' => (bool) config('sepay.key') && self::probe(fn () => app(PaymentAccounts::class)->available() !== []),
            'paymentKeyConfigured' => (bool) config('sepay.key'),
            'queueDriver' => config('queue.default'),
            'checks' => [
                ['name' => 'Cơ sở dữ liệu', 'icon' => 'heroicon-o-circle-stack', 'description' => 'Thử truy vấn kết nối mặc định.',
                    'ready' => self::probe(fn () => DB::selectOne('SELECT 1') !== null)],
                ['name' => 'Bộ nhớ đệm', 'icon' => 'heroicon-o-bolt', 'description' => 'Thử ghi và đọc một giá trị tạm.',
                    'ready' => self::probe(function (): bool {
                        $key = 'fitdaily:health:'.bin2hex(random_bytes(8));

                        return Cache::put($key, true, 15) && Cache::pull($key) === true;
                    })],
                ['name' => 'Kho ảnh món', 'icon' => 'heroicon-o-photo', 'description' => 'Kiểm tra thư mục lưu ảnh món ăn.',
                    'ready' => self::probe(fn () => Storage::disk('public')->directoryExists('food-images'))],
            ],
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkAgain')->label('Kiểm tra lại')->icon('heroicon-o-arrow-path')->action(static function (): void {}),
        ];
    }

    private static function probe(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable) {
            return false;
        }
    }
}
