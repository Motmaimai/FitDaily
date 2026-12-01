<?php

declare(strict_types=1);

namespace App\Domain\Nutrition;

use App\Jobs\DeliverCustomerNotification;
use App\Models\AdminAudit;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SubscriptionService
{
    public function revoke(User $user, int $actor, string $reason): void
    {
        DB::transaction(function () use ($user, $actor, $reason): void {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $subscription = $user->subscription()->lockForUpdate()->first();
            if ($subscription) {
                $subscription->update(['expires_at' => now()]);
                AdminAudit::record('subscription.revoked', ['user_id' => $user->id, 'subscription_id' => $subscription->id, 'reason' => $reason], $actor);
            }
        }, 3);
    }

    public function grant(User $user, SubscriptionPlan $plan, int $days, array $entitlements, ?int $actor = null, string $source = 'manual', bool $carryRemaining = false): void
    {
        DB::transaction(function () use ($user, $plan, $days, $entitlements, $actor, $source, $carryRemaining): void {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $subscription = $user->subscription()->lockForUpdate()->first();
            $renewal = ($subscription?->subscription_plan_id === $plan->id || $carryRemaining) && $subscription?->expires_at?->isFuture();
            if ($renewal) {
                $current = $subscription->entitlements_snapshot ?? $subscription->plan->entitlements()->pluck('limit_value', 'feature')->all();
                foreach ($current as $feature => $limit) {
                    $entitlements[$feature] = max($limit, $entitlements[$feature] ?? 0);
                }
            }
            $expires = ($renewal ? $subscription->expires_at : now())->addDays($days);
            $result = $user->subscription()->updateOrCreate([], [
                'subscription_plan_id' => $plan->id, 'expires_at' => $expires, 'entitlements_snapshot' => $entitlements,
            ]);
            AdminAudit::record('subscription.'.$source, ['user_id' => $user->id, 'subscription_id' => $result->id, 'plan_id' => $plan->id, 'expires_at' => $expires->toISOString()], $actor);
            if ($plan->code !== 'free') {
                DeliverCustomerNotification::dispatchEvent($user->id,
                    $subscription?->subscription_plan_id === $plan->id ? 'subscription_renewed' : 'subscription_started',
                    ['plan' => $plan->name, 'expires_at' => $expires->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')]);
            }
        }, 3);
    }
}
