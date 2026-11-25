<?php

declare(strict_types=1);

use App\Domain\Nutrition\FeatureAccess;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('enforces entitlements, protects CSV values, and falls back when a subscription expires', function (): void {
    $member = User::factory()->create();
    $access = app(FeatureAccess::class);
    expect($access->limit($member, 'ai_scan_24h'))->toBe(5);
    $this->actingAs($member)->get('/bao-cao/nhat-ky.csv')->assertForbidden();
    $member->subscription()->create(['subscription_plan_id' => SubscriptionPlan::query()->where('code', 'premium')->sole()->id,
        'expires_at' => now()->addDay()]);
    expect($access->limit($member, 'ai_scan_24h'))->toBe(30);
    $member->foodDiaries()->create(['logged_on' => now()->toDateString()])->items()->create(['meal' => 'lunch', 'snapshot' => ['name' => '=1+1', 'energy' => 500]]);
    $response = $this->get('/bao-cao/nhat-ky.csv')->assertOk()->assertDownload('fitdaily-nhat-ky.csv');
    expect($response->streamedContent())->toContain("'=1+1");
    $member->subscription()->update(['expires_at' => now()->subDay()]);
    $this->get('/bao-cao/nhat-ky.csv')->assertForbidden();
});

it('cascades account removal to the new private modules', function (): void {
    $member = User::factory()->create();
    $this->actingAs($member);
    $member->wellnessEntries()->create(['kind' => 'water', 'logged_on' => '2026-11-25', 'details' => ['ml' => 250]]);
    $member->foodDiaries()->create(['logged_on' => '2026-11-25'])->items()->create(['meal' => 'lunch', 'snapshot' => ['name' => 'Món']]);
    $this->get('/tai-khoan/xuat-du-lieu')->assertOk()->assertJsonCount(1, 'food_diaries')->assertJsonCount(1, 'wellness_entries');
    $this->delete('/tai-khoan', ['password' => 'password'])->assertRedirect('/');
    $this->assertDatabaseEmpty('food_diaries');
    $this->assertDatabaseEmpty('food_diary_items');
    $this->assertDatabaseEmpty('wellness_entries');
});
