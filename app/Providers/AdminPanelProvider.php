<?php

declare(strict_types=1);

namespace App\Providers;

use App\Filament\Pages\SystemStatus;
use App\Filament\Resources\AffiliateResource;
use App\Filament\Resources\AiProviderResource;
use App\Filament\Resources\AuditResource;
use App\Filament\Resources\FoodCategoryResource;
use App\Filament\Resources\FoodResource;
use App\Filament\Resources\FoodScanResource;
use App\Filament\Resources\NotificationDeliveryResource;
use App\Filament\Resources\NotificationSettingResource;
use App\Filament\Resources\PaymentAccountResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PlanResource;
use App\Filament\Resources\RecipeResource;
use App\Filament\Resources\TransferResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\BrandOverview;
use App\Filament\Widgets\BusinessTrend;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Enums\Width;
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
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->maxContentWidth(Width::Full)
            ->brandName(config('brand.name'))
            ->brandLogo(asset('icons/calo-wordmark.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('icons/calo-mark.svg'))
            ->colors(['primary' => '#356b4f'])
            ->assets([Css::make('admin-operations', asset('css/admin-operations.css'))])
            ->pages([Dashboard::class, SystemStatus::class])
            ->widgets([BrandOverview::class, BusinessTrend::class])
            ->resources([FoodCategoryResource::class, FoodResource::class, RecipeResource::class, UserResource::class,
                PlanResource::class, PaymentAccountResource::class, PaymentResource::class, TransferResource::class, AuditResource::class, AffiliateResource::class,
                FoodScanResource::class, AiProviderResource::class, NotificationSettingResource::class, NotificationDeliveryResource::class])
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
            ])->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
