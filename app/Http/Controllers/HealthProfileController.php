<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\HealthHistory;
use App\Domain\Nutrition\RecommendationProfile;
use App\Http\Requests\SaveHealthProfileRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class HealthProfileController
{
    public function show(Request $request, RecommendationProfile $recommendations): Response|RedirectResponse
    {
        $profile = $request->user()->healthProfile()->first();

        if ($profile === null || isset($profile->metrics['next_step'])) {
            return redirect('/bat-dau');
        }

        Inertia::encryptHistory();
        $summary = $recommendations->forUser($request->user());

        return Inertia::render('HealthProfile', [
            'edit' => $request->boolean('edit'),
            'summary' => ['age' => $profile->assessmentAge(), 'bmi' => $summary['assessment']['bmi'] ?? null,
                'goal' => $summary['goal'] ?? 'maintain', 'energy' => $summary['energy'] ?? null,
                'bmr' => $summary['assessment']['bmr'] ?? null, 'tdee' => $summary['assessment']['tdee'] ?? null,
                'energy_status' => $summary['energy_status'] ?? 'unsupported'],
            'profile' => [
                ...array_intersect_key($profile->metrics, array_flip(['height', 'weight', 'sex', 'activity', 'needs_guidance', 'diet', 'allergies', 'liked_foods', 'disliked_foods', 'excluded_foods', 'daily_budget', 'prep_minutes'])),
                'age' => isset($profile->metrics['birth_date']) ? null : (string) $profile->assessmentAge(),
            ],
        ]);
    }

    public function save(SaveHealthProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $saved = DB::transaction(function () use ($request, $user): bool {
            $profile = $user->healthProfile()->lockForUpdate()->first();
            if ($profile === null || isset($profile->metrics['next_step'])) {
                return false;
            }

            $metrics = array_replace($profile->metrics, $request->safe()->except('consent'));
            $metrics['needs_guidance'] = $request->boolean('needs_guidance');
            if ($metrics != $profile->metrics) {
                $versions = $user->healthProfileVersions();
                $version = (int) $versions->max('version');
                if ($version === 0) {
                    $versions->create(['version' => ++$version, 'snapshot' => $profile->metrics, 'created_at' => $profile->updated_at]);
                }
                $versions->create(['version' => $version + 1, 'snapshot' => $metrics]);
            }

            return $profile->update([
                'metrics' => $metrics,
                'consent_version' => 'health-profile-v1',
                'consented_at' => now(),
            ]);
        }, attempts: 3);

        return $saved ? redirect()->route('dashboard')->with('profile_updated', true) : redirect('/bat-dau');
    }

    public function history(Request $request, HealthHistory $history): Response
    {
        $user = $request->user();
        $timezone = $user->healthProfile()->first()?->metrics['timezone'] ?? 'Asia/Ho_Chi_Minh';
        $today = CarbonImmutable::now($timezone);
        Inertia::encryptHistory();

        return Inertia::render('HealthHistory', ['entries' => $history->entries($user, $today, 90), 'today' => $today->toDateString()]);
    }

    public function goal(Request $request): RedirectResponse
    {
        $goal = $request->validate(['goal' => ['required', 'in:maintain,lose,gain']])['goal'];
        $user = $request->user();
        DB::transaction(function () use ($user, $goal): void {
            $profile = $user->healthProfile()->lockForUpdate()->firstOrFail();
            abort_if(isset($profile->metrics['next_step']), 409);
            if (($profile->metrics['nutrition_goal'] ?? 'maintain') === $goal) {
                return;
            }
            $metrics = [...$profile->metrics, 'nutrition_goal' => $goal];
            $versions = $user->healthProfileVersions();
            $version = (int) $versions->max('version');
            if ($version === 0) {
                $versions->create(['version' => ++$version, 'snapshot' => $profile->metrics, 'created_at' => $profile->updated_at]);
            }
            $versions->create(['version' => $version + 1, 'snapshot' => $metrics]);
            $profile->update(['metrics' => $metrics]);
        }, attempts: 3);

        return redirect()->route('dashboard');
    }
}
