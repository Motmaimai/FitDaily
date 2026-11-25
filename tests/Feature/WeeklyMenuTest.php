<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('plans Monday through Sunday and records only eligible meals for the current account', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00', 'Asia/Ho_Chi_Minh'));
    $user = journeyMember();
    $food = fixtureRecipe('com-tuan')->food;
    $this->withoutVite()->actingAs($user)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('today', '2026-11-25')->has('week', 7)->where('week.0.date', '2026-11-23')
        ->where('week.6.date', '2026-11-29')->where('week.2.groups.dinner.0.id', $food->id));

    $meal = ['date' => '2026-11-25', 'meal' => 'dinner', 'food' => $food->id];
    $this->putJson('/bua-an/xac-nhan', [...$meal, 'date' => '2026-11-26'])->assertUnprocessable();
    $this->putJson('/bua-an/xac-nhan', [...$meal, 'meal' => 'breakfast'])->assertUnprocessable();
    $this->from('/dashboard')->put('/bua-an/xac-nhan', $meal)->assertRedirect('/dashboard');
    $this->from('/dashboard')->put('/bua-an/xac-nhan', $meal)->assertRedirect('/dashboard');
    $this->assertDatabaseCount('food_diary_items', 1);
    $this->get('/dashboard?month=2026-11')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('month', '2026-11')->where('mealCalendar.2026-11-25.dinner.name', 'com-tuan'));
    $this->get('/dashboard?month=2026-10')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('month', '2026-10')->has('mealCalendar', 0));

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('mealCalendar', 0));
    $this->actingAs($user)->from('/dashboard')->put('/bua-an/xac-nhan', [...$meal, 'food' => null])->assertRedirect('/dashboard');
    $this->assertDatabaseEmpty('food_diary_items');
});
