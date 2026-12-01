<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RejectLockedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->locked_at) {
            $this->reject($request);
        }

        $response = $next($request);
        if ($request->routeIs('login.store') && $request->user()?->locked_at) {
            $this->reject($request);
        }

        return $response;
    }

    private function reject(Request $request): never
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        abort(403);
    }
}
