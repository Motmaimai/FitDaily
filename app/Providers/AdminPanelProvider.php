<?php

declare(strict_types=1);

namespace App\Providers;

use App\Filament\Resources\FoodCategoryResource;
use App\Filament\Resources\FoodResource;
use App\Filament\Resources\RecipeResource;
use App\Filament\Widgets\BrandOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('admin')
            ->path('admin')
            ->login()
            ->brandName(config('brand.name'))
            ->brandLogo(asset('icons/calo-wordmark.svg'))
            ->favicon(asset('icons/calo-mark.svg'))
            ->colors(['primary' => '#356b4f'])
            ->pages([Dashboard::class])
            ->widgets([BrandOverview::class])
            ->resources([FoodCategoryResource::class, FoodResource::class, RecipeResource::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                ValidateCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])->authMiddleware([Authenticate::class]);
    }
}
