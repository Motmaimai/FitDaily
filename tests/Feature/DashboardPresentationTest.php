<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('rebuilds meal suggestions when the goal, profile or catalogue changes', function (): void {
    $user = journeyMember();
    $user->healthProfile->update(['metrics' => [...$user->healthProfile->metrics, 'allergies' => 'Đậu phộng', 'weight' => 70]]);
    $fit = fixtureRecipe('com-phu-hop');
    fixtureRecipe('com-lac', ['lac']);
    fixtureRecipe('com-thieu-du-lieu')->food->update(['fat' => null]);
    fixtureRecipe('mon-phu')->update(['meal_role' => 'side']);
    $this->withoutVite()->actingAs($user)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('profile.goal', 'maintain')->where('profile.energy', 1930));
    $this->patch('/ho-so-suc-khoe/muc-tieu', ['goal' => 'lose'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('profile.goal', 'lose')->where('profile.energy', 1730)->has('groups.dinner', 1)->where('groups.dinner.0.slug', 'com-phu-hop'));
    $fit->update(['ingredients_verified' => false]);
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->has('recommendations.foods', 0));
    $this->post('/ho-so-suc-khoe', [
        'weight' => 65, 'height' => 165, 'age' => 26, 'sex' => 'male',
        'activity' => 'sedentary', 'needs_guidance' => false, 'consent' => true,
    ])->assertRedirect('/dashboard');
    expect($user->healthProfileVersions()->count())->toBe(3);
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('profile.weight', 65)->where('profile.goal', 'lose')->where('profile.energy', 1670));
    $this->assertDatabaseEmpty('food_diaries');
});

it('keeps saved dishes and historical health versions private', function (): void {
    $member = journeyMember();
    $other = User::factory()->create();
    $food = fixtureRecipe('mon-yeu-thich')->food;
    $this->withoutVite()->actingAs($member)->put('/yeu-thich/'.$food->id, ['saved' => true])->assertRedirect('/mon-an/mon-yeu-thich');
    $this->get('/yeu-thich')->assertInertia(fn (AssertableInertia $page) => $page->has('foods.data', 1));
    $this->get('/yeu-thich?q=khong-co&saved_sort=name')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('foods.total', 0)->where('savedSort', 'name'));
    $this->get('/mon-an')->assertInertia(fn (AssertableInertia $page) => $page->where('foods.data.0.saved', true));
    $this->putJson('/yeu-thich/'.$food->id, ['saved' => false])->assertOk()->assertJsonPath('saved', false);
    $this->putJson('/yeu-thich/'.$food->id, ['saved' => true])->assertOk()->assertJsonPath('saved', true);
    $member->healthProfileVersions()->create(['version' => 1, 'snapshot' => $member->healthProfile->metrics]);
    $member->healthProfileVersions()->create(['version' => 2, 'snapshot' => ['weight' => 65, 'height' => 165]]);
    $this->get('/suc-khoe/lich-su')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('entries', 1)->where('entries.0.weight', 65)->where('entries.0.bmi', 23.88));
    $this->actingAs($other)->get('/yeu-thich')->assertInertia(fn (AssertableInertia $page) => $page->has('foods.data', 0));
    $this->get('/mon-an')->assertInertia(fn (AssertableInertia $page) => $page->where('foods.data.0.saved', false));
    $this->get('/suc-khoe/lich-su')->assertInertia(fn (AssertableInertia $page) => $page->has('entries', 0));
});
