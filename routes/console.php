<?php

use App\Models\PaymentOrder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    DB::table('food_scans')->where('version', 1)->whereIn('status', ['pending', 'processing'])
        ->where('updated_at', '<', now()->subHour())
        ->update(['status' => 'failed', 'image' => null, 'updated_at' => now()]);
    DB::table('usage_records')->where('used_at', '<', now()->subMonths(3))->delete();
})->name('fitdaily-prune-temporary-data')->hourly()->withoutOverlapping();

Schedule::call(function (): void {
    DB::table('food_scans')->where('version', 2)->whereIn('status', ['pending', 'processing'])
        ->where('updated_at', '<', now()->subMinutes(15))
        ->update(['status' => 'failed', 'failure_code' => 'stalled', 'updated_at' => now()]);
    DB::table('food_scans')->where('version', 2)->whereNotNull('image')
        ->where('created_at', '<', now()->subDays(max(1, config('food_scan.image_days'))))->update(['image' => null]);
})->name('fitdaily-release-scans')->everyFiveMinutes()->withoutOverlapping();

Schedule::call(fn () => PaymentOrder::query()->where('status', 'pending')->pastDeadline()
    ->update(['status' => 'expired']))->name('fitdaily-expire-unpaid-orders')->everyMinute()->withoutOverlapping();
