<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('resumes onboarding and holds energy plans until all steps are complete', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25'));
    $this->withoutVite()->actingAs(User::factory()->create());

    $this->get('/ho-so-suc-khoe')->assertRedirect('/bat-dau');
    $this->post('/bat-dau/5', ['goal' => 'lose'])->assertRedirect();
    $this->assertDatabaseEmpty('health_profiles');

    $personal = [
        'birth_date' => '2010-11-24', 'weight' => 67.5, 'height' => 165, 'sex' => 'male',
        'timezone' => 'Asia/Ho_Chi_Minh',
    ];
    $this->post('/bat-dau/1', $personal)->assertSessionHasErrors('consent');
    $this->assertDatabaseEmpty('health_profiles');
    $this->post('/bat-dau/1', [...$personal, 'consent' => true])->assertRedirect('/bat-dau?step=2');
    $this->get('/bat-dau?step=5')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Onboarding')->where('step', 2)->missing('metrics.birth_date'));
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('result', null));

    $this->post('/bat-dau/2', ['activity' => 'sedentary'])->assertRedirect('/bat-dau?step=3');
    $this->post('/bat-dau/3', ['diet' => 'vegetarian'])->assertRedirect('/bat-dau?step=4');
    $this->post('/bat-dau/4', ['needs_guidance' => false])->assertRedirect('/bat-dau?step=5');
    $this->post('/bat-dau/5', ['goal' => 'lose'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('result.tdee', null));
});
