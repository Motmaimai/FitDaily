<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateUser;
use App\Actions\Fortify\ResetPassword;
use App\Http\Responses\LogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;

final class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateUser::class);
        Fortify::resetUserPasswordsUsing(ResetPassword::class);
        Fortify::loginView(fn () => Inertia::render('Auth', ['mode' => 'login']));
        Fortify::registerView(fn () => Inertia::render('Registration'));
        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('Auth', [
            'mode' => 'forgot',
            'status' => $request->session()->get('status'),
        ]));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('Auth', [
            'mode' => 'reset',
            'email' => $request->query('email'),
            'token' => $request->route('token'),
        ]));
        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('Auth', [
            'mode' => 'verify',
            'status' => $request->session()->get('status'),
        ]));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::transliterate(Str::lower($request->string('email')->toString())).'|'.$request->ip()));
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        $this->app->booted(function (): void {
            Route::getRoutes()->refreshNameLookups();
            Route::getRoutes()->getByName('register.store')?->middleware('throttle:registration');
        });
    }
}
