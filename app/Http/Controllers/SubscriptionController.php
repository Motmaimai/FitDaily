<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\FeatureAccess;
use App\Models\Food;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubscriptionController
{
    public function show(Request $request, FeatureAccess $access): Response
    {
        $user = $request->user();
        $current = $access->plan($user);
        $subscription = $user->subscription()->first();

        return Inertia::render('Plans', [
            'current' => $current->code,
            'currentName' => $current->name,
            'expiresAt' => $subscription?->subscription_plan_id === $current->id ? $subscription->expires_at : null,
            'expired' => (bool) $subscription?->expires_at?->isPast(),
            'plans' => SubscriptionPlan::query()->where('is_active', true)->with('entitlements')->orderBy('id')->get(),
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
