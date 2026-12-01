<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RejectLockedAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [RejectLockedAccount::class, HandleInertiaRequests::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/sepay']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash([
            'weight', 'height', 'age', 'birth_date', 'sex', 'activity', 'needs_guidance',
            'consent', 'target_weight', 'timezone', 'occupation', 'meal_count', 'coffee_habit',
            'eating_out', 'liked_foods', 'disliked_foods', 'allergies', 'excluded_foods', 'diet', 'goal',
            'work_hours', 'sleep_hours', 'exercise_habit', 'daily_budget', 'prep_minutes', 'region',
            'name', 'notes', 'amount', 'energy', 'protein', 'carbs', 'fat', 'fiber', 'sugar',
            'added_sugar', 'sodium', 'items', 'image',
            'ml', 'waist', 'hunger', 'steps', 'minutes', 'event', 'water_target_ml', 'reminder_at',
            'feeling', 'meal_fit', 'duration', 'nutrition_goal',
        ]);
    })->create();
