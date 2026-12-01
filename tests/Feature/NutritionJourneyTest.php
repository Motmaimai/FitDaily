<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function journeyMember(bool $needsGuidance = false): User
{
    $user = User::factory()->create();
    $user->healthProfile()->create([
        'metrics' => [
            'weight' => 67.5, 'height' => 165, 'age' => 26, 'sex' => 'male', 'activity' => 'sedentary',
            'needs_guidance' => $needsGuidance, 'timezone' => 'Asia/Ho_Chi_Minh',
        ],
        'consented_at' => now(), 'consent_version' => 'health-profile-v1',
    ]);

    return $user;
}

it('withholds energy when the profile requests guidance', function (): void {
    $member = journeyMember(true);
    $member->healthProfile->update(['metrics' => [...$member->healthProfile->metrics, 'allergies' => 'Đậu phộng']]);
    fixtureRecipe('com-tham-khao');
    fixtureRecipe('com-co-dau-phong', ['lac']);
    $this->withoutVite()->actingAs($member)->patch('/ho-so-suc-khoe/muc-tieu', ['goal' => 'lose'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('profile.energy', null)
        ->where('profile.energy_status', 'guidance')->where('result.bmr', null)->where('result.tdee', null)
        ->has('recommendations.foods', 0)->has('browseGroups.dinner', 1)
        ->where('browseGroups.dinner.0.slug', 'com-tham-khao')
        ->where('browseGroups.dinner.0.nutrition.energy', 630));
    $this->get('/hanh-trinh')->assertNotFound();
    $this->get('/ho-so-suc-khoe')->assertInertia(fn ($page) => $page
        ->where('summary.energy_status', 'guidance')->where('summary.energy', null)
        ->where('summary.bmr', null)->where('summary.tdee', null));
});

it('shows resting energy, expenditure and the daily target in both views', function (): void {
    $this->withoutVite()->actingAs(journeyMember())->get('/ho-so-suc-khoe')
        ->assertInertia(fn ($page) => $page->where('summary.energy_status', 'ready')
            ->where('summary.bmr', 1581.25)->where('summary.tdee', 1897.5)->where('summary.energy', 1900));
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('profile.energy_status', 'ready')
        ->where('result.bmr', 1581.25)->where('result.tdee', 1897.5)->where('profile.energy', 1900));
});
