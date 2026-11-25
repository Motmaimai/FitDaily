<?php

declare(strict_types=1);

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('sends no intake history and renders only approved tip IDs', function (): void {
    config(['food_scan.openai.key' => 'test-key', 'food_scan.coach_model' => 'fixture-model']);
    Http::fake(['api.openai.com/*' => Http::response(['output' => [['content' => [[
        'type' => 'output_text', 'text' => '{"ids":["routine"]}',
    ]]]]])]);
    $user = User::factory()->create();
    $form = ['topic' => 'habits', 'use_ai' => true, 'send_summary' => true];
    $this->actingAs($user)->post('/tro-ly', $form)->assertSessionHasErrors('topic');
    Http::assertNothingSent();
    $user->subscription()->create(['subscription_plan_id' => SubscriptionPlan::query()->where('code', 'premium')->sole()->id]);
    $this->post('/tro-ly', $form)->assertRedirect('/tro-ly')->assertSessionHas('coach_response.ai_selected', true);
    Http::assertSent(fn (Request $request) => ! str_contains($request['input'], '"confirmed_diary_days"')
        && ! str_contains($request['input'], $user->email) && ! str_contains($request['input'], $user->name));
    $this->assertDatabaseCount('usage_records', 1);
});
