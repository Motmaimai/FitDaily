<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\FeatureAccess;
use App\Domain\Nutrition\NutritionCoach;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class CoachController
{
    public function index(Request $request, NutritionCoach $coach, FeatureAccess $access): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('Coach', [
            'topics' => NutritionCoach::TOPICS,
            'enabled' => $coach->configured() && $access->limit($request->user(), 'coach_24h') > 0,
            'response' => $request->session()->get('coach_response'),
        ]);
    }

    public function ask(Request $request, NutritionCoach $coach, FeatureAccess $access): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', Rule::in(array_keys(NutritionCoach::TOPICS))],
            'use_ai' => ['required', 'boolean'],
        ]);
        $user = $request->user();
        $useAI = $coach->configured() && $request->boolean('use_ai');
        if ($useAI) {
            DB::transaction(function () use ($user, $access): void {
                User::query()->lockForUpdate()->findOrFail($user->id);
                if ($access->usedSinceYesterday($user, 'coach_24h') >= $access->limit($user, 'coach_24h')) {
                    throw ValidationException::withMessages(['topic' => 'Gói hiện tại không có lượt dùng AI còn lại.']);
                }
                $access->recordUse($user, 'coach_24h');
            }, attempts: 3);
        }

        return redirect()->route('coach')->with('coach_response', $coach->respond($data['topic'], $useAI));
    }
}
