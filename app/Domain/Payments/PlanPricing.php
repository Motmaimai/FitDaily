<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\FoodScan\MealScans;
use App\Models\AdminAudit;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class PlanPricing
{
    public function save(?SubscriptionPlan $plan, array $input, int $actor): SubscriptionPlan
    {
        return DB::transaction(function () use ($plan, $input, $actor): SubscriptionPlan {
            $record = $plan ? SubscriptionPlan::query()->lockForUpdate()->findOrFail($plan->id) : new SubscriptionPlan;
            $fields = ['name', 'description'];
            if ($record->code !== 'free') {
                array_push($fields, 'price_vnd', 'duration_days', 'is_for_sale');
            }
            if (! $plan) {
                $fields[] = 'code';
            }
            $before = $plan ? $record->only($fields) : null;
            $record->fill(Arr::only($input, $fields))->save();

            $oldRights = $record->entitlements()->pluck('limit_value', 'feature')->map(fn ($limit) => (int) $limit)->all();
            $newRights = array_replace($oldRights, array_map('intval', Arr::only($input, ['nutrition_csv', 'coach_24h', ...MealScans::RIGHTS])));
            if ($record->code !== 'free' && $oldRights !== $newRights) {
                Subscription::query()->where('subscription_plan_id', $record->id)->whereNull('entitlements_snapshot')
                    ->update(['entitlements_snapshot' => json_encode($oldRights, JSON_THROW_ON_ERROR)]);
                foreach ($newRights as $feature => $limit) {
                    $record->entitlements()->updateOrCreate(['feature' => $feature], ['limit_value' => $limit]);
                }
            }

            AdminAudit::record($plan ? 'plan.updated' : 'plan.created', [
                'plan_id' => $record->id, 'before' => $before, 'after' => $record->only($fields),
                'entitlements_before' => $oldRights, 'entitlements_after' => $record->code === 'free' ? $oldRights : $newRights,
            ], $actor);

            return $record;
        }, 3);
    }
}
