<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('calculates the public estimate without creating a profile', function (): void {
    $this->post('/cong-cu-nang-luong', [
        'weight' => 67.5, 'height' => 165, 'age' => 26, 'sex' => 'male',
        'activity' => 'sedentary', 'needs_guidance' => false,
    ])->assertRedirect('/cong-cu-nang-luong')->assertSessionHas('energy_result.tdee', 1897.5);

    $this->assertDatabaseEmpty('health_profiles');
});

it('requires consent, encrypts health data, and exports only the authenticated account', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $metrics = [
        'weight' => 67.5, 'height' => 165, 'age' => 26, 'sex' => 'male',
        'activity' => 'sedentary', 'needs_guidance' => false,
    ];

    $user->healthProfile()->create([
        'metrics' => $metrics,
        'consent_version' => 'health-profile-v1',
        'consented_at' => now(),
    ]);
    $this->actingAs($user)->post('/ho-so-suc-khoe', $metrics)->assertSessionHasErrors('consent');
    $this->post('/ho-so-suc-khoe', [...$metrics, 'consent' => true, 'user_id' => $other->id])
        ->assertRedirect('/dashboard');

    expect(decrypt(DB::table('health_profiles')->value('metrics'), false))->toBe(json_encode($metrics));
    $this->assertDatabaseMissing('health_profiles', ['user_id' => $other->id]);

    $this->get('/tai-khoan/xuat-du-lieu')->assertOk()
        ->assertJsonPath('account.email', $user->email)
        ->assertJsonPath('health_profile.metrics.weight', 67.5)
        ->assertJsonMissingPath('account.password');
});

it('keeps the admin panel closed to regular and unverified users', function (): void {
    $member = User::factory()->create();
    $this->actingAs($member)->get('/admin')->assertForbidden();

    $unverified = User::factory()->unverified()->create();
    $unverified->forceFill(['is_admin' => true])->save();
    $this->actingAs($unverified)->get('/admin')->assertForbidden();
});

it('renders the rebranded Filament dashboard for a verified administrator', function (): void {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Calo Mỗi Ngày');
});

it('requires the current password and deletes the account and health profile', function (): void {
    $user = User::factory()->create();
    $user->healthProfile()->create(['metrics' => [], 'consent_version' => 'health-profile-v1', 'consented_at' => now()]);

    $this->actingAs($user)->delete('/tai-khoan', ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->delete('/tai-khoan', ['password' => 'password'])->assertRedirect('/');

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('health_profiles', ['user_id' => $user->id]);
    $this->assertGuest();
});
