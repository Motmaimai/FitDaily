<?php

declare(strict_types=1);

use App\Domain\FoodScan\MealScans;
use App\Filament\Resources\FoodScanResource;
use App\Jobs\AnalyzeMealPhoto;
use App\Models\FoodScan;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('reserves a scan once, validates the result and keeps images and reports private', function (): void {
    config(['food_scan.model' => 'test-vision', 'food_scan.openai.key' => 'fake-key',
        'food_scan.input_usd_per_million' => 2, 'food_scan.output_usd_per_million' => 4]);
    Http::preventStrayRequests();
    Queue::fake();
    $url = '/phan-tich-bua-an';
    $user = User::factory()->create();
    $other = User::factory()->create();
    $image = fn () => UploadedFile::fake()->createWithContent('meal.webp', file_get_contents(public_path('images/vietnamese-meal-640.webp')));
    $data = fn ($key) => ['key' => $key, 'image' => $image(), 'consent' => true];
    $key = (string) Str::uuid();
    $this->actingAs($user)->post($url, $data($key))->assertForbidden();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $user->subscription()->create(['subscription_plan_id' => $plan->id, 'expires_at' => now()->addDay(),
        'entitlements_snapshot' => ['scan_monthly' => 1, 'scan_reports' => 1]]);
    $this->post($url, $data($key))->assertRedirect();
    $scan = FoodScan::query()->sole();
    $this->post($url, $data($key))->assertRedirect($url.'/'.$scan->id);
    Queue::assertPushed(AnalyzeMealPhoto::class, 1);
    $this->post($url, $data((string) Str::uuid()), ['Accept' => 'application/json'])->assertUnprocessable();
    $dishes = [['name' => 'Bún', 'serving' => null, 'grams' => 120, 'energy' => 200,
        'energy_min' => 170, 'energy_max' => 230, 'protein' => null, 'carbs' => 10, 'fat' => 1, 'fiber' => null]];
    Http::fake([config('food_scan.openai.endpoint') => Http::response([
        'status' => 'completed', 'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
        'output' => [['content' => [['type' => 'output_text', 'text' => json_encode([
            'is_food' => true, 'meal' => 'Bún', 'limitations' => 'Chưa rõ lượng nước sốt.', 'quality' => 'medium', 'dishes' => $dishes,
        ])]]]],
    ])]);
    $service = app(MealScans::class);
    $service->process($scan->id);
    $service->process($scan->id);
    Http::assertSentCount(1);
    expect($scan->fresh()->status)->toBe('complete')->and($scan->fresh()->estimated_cost_microusd)->toEqual(400);
    expect($scan->fresh()->result['totals']['protein'])->toBeNull();
    $this->withoutVite()->get($url.'/bao-cao')->assertInertia(fn (AssertableInertia $page) => $page->where('report.count', 1)->where('report.totals.energy', 200));
    $this->get($url.'/'.$scan->id.'/anh')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->actingAs($other)->get($url.'/'.$scan->id.'/anh')->assertNotFound();
    $this->get($url.'/'.$scan->id)->assertNotFound();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(FoodScanResource::getUrl(panel: 'admin'))
        ->assertOk()->assertDontSee('Chưa rõ lượng nước sốt.');
    $this->actingAs($user)->delete($url.'/'.$scan->id)->assertRedirect($url.'/lich-su');
    expect($scan->fresh()->image)->toBeNull()->and($service->quota($user)['used'])->toBe(1);
    $this->get($url.'/'.$scan->id)->assertNotFound();
});

it('releases the reservation for non-food images and malformed provider output', function (): void {
    config(['food_scan.model' => 'test-vision', 'food_scan.openai.key' => 'fake-key']);
    Queue::fake();
    $user = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $user->subscription()->create(['subscription_plan_id' => $plan->id, 'expires_at' => now()->addDay(), 'entitlements_snapshot' => ['scan_daily' => 1]]);
    $service = app(MealScans::class);
    $image = fn () => UploadedFile::fake()->createWithContent('meal.webp', file_get_contents(public_path('images/vietnamese-meal-640.webp')));
    Http::fake([config('food_scan.openai.endpoint') => Http::sequence()->push([
        'status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => '{"is_food":false}']]]],
    ])->push(['status' => 'completed', 'output' => []])->push(['error' => ['code' => 'insufficient_quota']], 429)]);
    $notFood = $service->submit($user, $image(), (string) Str::uuid());
    $service->process($notFood->id);
    expect($notFood->fresh()->status)->toBe('non_food')->and($service->quota($user)['remaining'])->toBe(1);
    $invalid = $service->submit($user, $image(), (string) Str::uuid());
    $service->process($invalid->id);
    expect($invalid->fresh()->status)->toBe('failed')->and($service->quota($user)['remaining'])->toBe(1);
    $limited = $service->submit($user, $image(), (string) Str::uuid());
    $service->process($limited->id);
    expect($limited->fresh()->failure_code)->toBe('provider_quota')->and($service->quota($user)['remaining'])->toBe(1);
});
