<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class AccountController
{
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->healthProfile()->first();

        return response()->json([
            'account' => $user->only(['name', 'email', 'email_verified_at', 'created_at']),
            'health_profile' => $profile?->only(['metrics', 'consent_version', 'consented_at']),
            'health_profile_versions' => $user->healthProfileVersions()->get(),
            'favorite_food_ids' => $user->favoriteFoods()->pluck('foods.id'),
            'food_diaries' => $user->foodDiaries()->with('items')->get(),
            'food_scans' => $user->foodScans()->get(['id', 'status', 'provider', 'result', 'input_tokens', 'output_tokens', 'confirmed_at', 'created_at']),
            'meal_plans' => $user->mealPlans()->get(),
            'nutrition_journeys' => $user->nutritionJourneys()->with('adjustments')->get(),
            'daily_check_ins' => $user->dailyCheckIns()->get(),
            'wellness_entries' => $user->wellnessEntries()->get(),
            'notification_preferences' => $user->notificationPreference()->first(),
            'notifications' => $user->notifications()->get(),
            'subscription' => $user->subscription()->with('plan')->first(),
            'feature_usage' => DB::table('usage_records')->where('user_id', $user->id)->get(['feature', 'used_at']),
        ], headers: [
            'Content-Disposition' => 'attachment; filename="fitdaily-data.json"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']], [
            'password.required' => 'Nhập mật khẩu để xác nhận.',
            'password.current_password' => 'Mật khẩu hiện tại không đúng.',
        ]);

        $user = $request->user();
        abort_if($user->is_admin, 403);
        Auth::logout();
        DB::transaction(function () use ($user): void {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/');
    }
}
