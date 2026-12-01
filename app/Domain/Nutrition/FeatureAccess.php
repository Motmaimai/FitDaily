<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class FeatureAccess
{
    public function plan(User $user): SubscriptionPlan
    {
        $subscription = $user->subscription()->with('plan')->first();
        if ($subscription?->plan->is_active && ($subscription->expires_at === null || $subscription->expires_at->isFuture())) {
            return $subscription->plan;
        }

        return SubscriptionPlan::query()->where('code', 'free')->firstOrFail();
    }

    public function limit(User $user, string $feature): int
    {
        $subscription = $user->subscription()->with('plan')->first();
        if ($subscription?->plan->is_active && ($subscription->expires_at === null || $subscription->expires_at->isFuture())
            && $subscription->entitlements_snapshot !== null) {
            return (int) ($subscription->entitlements_snapshot[$feature] ?? 0);
        }

        return (int) $this->plan($user)->entitlements()->where('feature', $feature)->value('limit_value');
    }

    public function usedSinceYesterday(User $user, string $feature): int
    {
        return DB::table('usage_records')->where('user_id', $user->id)->where('feature', $feature)
            ->where('used_at', '>=', now()->subDay())->count();
    }

    public function recordUse(User $user, string $feature): void
    {
        DB::table('usage_records')->insert(['user_id' => $user->id, 'feature' => $feature, 'used_at' => now()]);
    }
}
