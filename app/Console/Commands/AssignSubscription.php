<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Nutrition\SubscriptionService;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Console\Command;

final class AssignSubscription extends Command
{
    protected $signature = 'fitdaily:grant-plan {user : Numeric user ID} {plan : Plan code} {--days=30}';

    protected $description = 'Assign a Calo Mỗi Ngày plan for a specified number of days';

    public function handle(SubscriptionService $subscriptions): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 730]]);
        $user = filter_var($this->argument('user'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($days === false || $user === false) {
            $this->error('Enter a valid user ID and between 1 and 730 days.');

            return self::INVALID;
        }
        $plan = SubscriptionPlan::query()->where('code', $this->argument('plan'))->where('is_active', true)->firstOrFail();
        $subscriptions->grant(User::query()->findOrFail($user), $plan, $days, $plan->entitlements()->pluck('limit_value', 'feature')->all());
        $this->info('Plan assigned.');

        return self::SUCCESS;
    }
}
