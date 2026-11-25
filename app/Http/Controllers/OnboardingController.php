<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class OnboardingController
{
    public function show(Request $request): Response|RedirectResponse
    {
        $metrics = $request->user()->healthProfile()->first()?->metrics ?? [];
        $next = $metrics['next_step'] ?? (empty($metrics) ? 1 : null);

        if ($next === null) {
            return redirect()->route('dashboard');
        }

        Inertia::encryptHistory();
        $step = min($next, max(1, $request->integer('step', $next)));

        return Inertia::render('Onboarding', [
            'step' => $step,
            'metrics' => (object) array_intersect_key($metrics, OnboardingRequest::rulesForStep($step)),
        ]);
    }

    public function save(OnboardingRequest $request, int $step): RedirectResponse
    {
        $user = $request->user();

        $nextStep = DB::transaction(function () use ($request, $step, $user): ?int {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $profile = $user->healthProfile()->first();
            $metrics = $profile?->metrics ?? [];
            $next = $metrics['next_step'] ?? ($profile === null ? 1 : null);

            if ($next === null || $step > $next) {
                return $next;
            }

            $metrics = array_replace($metrics, $request->safe()->except('consent'));
            if ($step === 4) {
                $metrics['needs_guidance'] = $request->boolean('needs_guidance');
            }
            if ($step === 5) {
                unset($metrics['next_step']);
            } else {
                $metrics['next_step'] = max($next, $step + 1);
            }

            $user->healthProfile()->updateOrCreate([], [
                'metrics' => $metrics,
                'consent_version' => 'health-profile-v1',
                'consented_at' => $step === 1 ? now() : $profile->consented_at,
            ]);
            if ($step === 5) {
                $user->healthProfileVersions()->create(['version' => 1, 'snapshot' => $metrics]);
            }

            return $step === 5 ? null : $step + 1;
        }, attempts: 3);

        return $nextStep === null ? redirect()->route('dashboard') : redirect('/bat-dau?step='.$nextStep);
    }
}
