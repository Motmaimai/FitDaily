<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Nutrition\FeatureAccess;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'account' => function () use ($request): ?array {
                $user = $request->user();

                return $user ? ['name' => $user->name, 'verified' => $user->hasVerifiedEmail(),
                    'plan' => app(FeatureAccess::class)->plan($user)->name] : null;
            },
        ];
    }
}
