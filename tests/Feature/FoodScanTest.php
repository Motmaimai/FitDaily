<?php

declare(strict_types=1);

use App\Jobs\AnalyzeFoodImageJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

uses(RefreshDatabase::class);

it('retires intake and scan routes while retaining authenticated history export', function (): void {
    $user = User::factory()->create();
    $user->foodDiaries()->create(['logged_on' => '2026-11-25'])->items()->create(['meal' => 'lunch', 'snapshot' => ['name' => 'Lịch sử cũ']]);
    $this->actingAs($user);
    foreach (['/nhat-ky', '/nhat-ky/xac-nhan', '/nhat-ky/sao-chep', '/quet-mon', '/quet-mon/1/xac-nhan',
        '/thuc-don/1/ghi-nhat-ky', '/check-in', '/theo-doi/water', '/hanh-trinh/danh-gia', '/api/foods'] as $route) {
        $this->postJson($route, ['name' => 'Không ghi'])->assertNotFound();
    }
    $this->get('/nhat-ky')->assertNotFound();
    $this->get('/quet-mon')->assertNotFound();
    $this->get('/tai-khoan/xuat-du-lieu')->assertOk()->assertJsonPath('food_diaries.0.items.0.snapshot.name', 'Lịch sử cũ');
    expect(collect(Schedule::events())->contains(fn ($event) => str_contains((string) $event->command, 'diary-reminders')))->toBeFalse();
    Http::fake();
    (new AnalyzeFoodImageJob(123))->handle();
    Http::assertNothingSent();
});
