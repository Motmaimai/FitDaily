<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\FeatureAccess;
use App\Domain\Nutrition\NutritionCoach;
use App\Domain\Payments\PaymentAccounts;
use App\Domain\Payments\PaymentService;
use App\Models\Food;
use App\Models\PaymentOrder;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubscriptionController
{
    public function show(Request $request, FeatureAccess $access, NutritionCoach $coach, PaymentAccounts $accounts, PaymentService $payments): Response
    {
        $user = $request->user();
        $current = $access->plan($user);
        $subscription = $user->subscription()->with('plan')->first();
        $receivers = $accounts->available();
        $paymentOrders = PaymentOrder::query()->where('user_id', $user->id)->latest('id')
            ->simplePaginate(8, pageName: 'orders_page')
            ->through(fn (PaymentOrder $order) => [
                'reference' => $order->reference,
                'name' => $order->snapshot['name'],
                'amount' => $order->amount,
                'status' => $order->currentStatus(),
                'createdAt' => $order->created_at->toISOString(),
                'expiresAt' => $order->deadline()->toISOString(),
                'paidAt' => $order->paid_at?->toISOString(),
            ]);

        return Inertia::render('Plans', [
            'current' => $current->code,
            'currentName' => $current->name,
            'currentDescription' => $current->description,
            'currentCoachLimit' => $coach->configured() ? $access->limit($user, 'coach_24h') : 0,
            'expiresAt' => $subscription?->subscription_plan_id === $current->id ? $subscription->expires_at : null,
            'expired' => (bool) $subscription?->expires_at?->isPast(),
            'checkoutAvailable' => (bool) config('sepay.key') && $receivers !== [],
            'paymentAccounts' => array_map(fn (array $account) => array_diff_key($account, ['gateway' => true]), $receivers),
            'paymentOrders' => $paymentOrders,
            'csvEnabled' => $access->limit($user, 'nutrition_csv') > 0,
            'coachAvailable' => $coach->configured(),
            'plans' => SubscriptionPlan::query()->where('is_active', true)
                ->where(fn ($query) => $query->whereIn('code', ['free', 'premium', $current->code])->orWhere('is_for_sale', true))
                ->with('entitlements')->orderBy('id')->get()
                ->map(fn (SubscriptionPlan $plan) => [...$plan->toArray(), 'purchase_action' => $plan->is_for_sale && $plan->code !== 'free'
                    && $plan->price_vnd > 0 && $plan->duration_days > 0
                    ? $payments->purchaseAction($subscription, $plan) : null]),
        ]);
    }

    public function export(Request $request, FeatureAccess $access): StreamedResponse
    {
        $user = $request->user();
        abort_unless($access->limit($user, 'nutrition_csv') > 0, 403);
        $from = now()->subDays(29)->toDateString();

        return response()->streamDownload(function () use ($user, $from): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xef\xbb\xbf");
            fputcsv($output, ['date', 'meal', 'name', ...Food::NUTRIENTS], ',', '"', '');
            foreach ($user->foodDiaries()->with('items')->where('logged_on', '>=', $from)->lazyById(100) as $diary) {
                foreach ($diary->items as $item) {
                    $snapshot = $item->snapshot;
                    $name = preg_match('/^[\s\p{Cf}]*[=+\-@]|^[\t\r\n]/u', $snapshot['name'])
                        ? "'".$snapshot['name'] : $snapshot['name'];
                    fputcsv($output, [
                        $diary->logged_on, $item->meal, $name,
                        ...array_map(fn (string $key) => $snapshot[$key] ?? null, Food::NUTRIENTS),
                    ], ',', '"', '');
                }
            }
            fclose($output);
        }, 'fitdaily-nhat-ky.csv', ['Cache-Control' => 'private, no-store', 'Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
