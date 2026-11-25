<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    DB::table('food_scans')->whereIn('status', ['pending', 'processing'])
        ->where('updated_at', '<', now()->subHour())
        ->update(['status' => 'failed', 'image' => null, 'updated_at' => now()]);
    DB::table('usage_records')->where('used_at', '<', now()->subMonths(3))->delete();
})->name('fitdaily-prune-temporary-data')->hourly()->withoutOverlapping();
