<?php

namespace App\Providers;

use App\Domain\FoodScan\HttpMealAnalysis;
use App\Domain\FoodScan\MealAnalysisProvider;
use App\Mail\AccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MealAnalysisProvider::class, HttpMealAnalysis::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        VerifyEmail::toMailUsing(fn ($user, string $url): AccountEmail => new AccountEmail('verify', $user->email, $user->name, $url));
        ResetPassword::toMailUsing(function ($user, string $token): AccountEmail {
            $url = ResetPassword::$createUrlCallback
                ? (ResetPassword::$createUrlCallback)($user, $token)
                : route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);

            return new AccountEmail('reset', $user->email, $user->name, $url);
        });
    }
}
