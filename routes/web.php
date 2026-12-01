<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnergyController;
use App\Http\Controllers\FoodAffiliateController;
use App\Http\Controllers\FoodCatalogController;
use App\Http\Controllers\HealthProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MealConfirmationController;
use App\Http\Controllers\MealScanController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SubscriptionController;
use App\Models\Food;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->middleware('cache.headers:private;no_store');
Route::post('/webhooks/sepay', [PaymentController::class, 'webhook'])->middleware('throttle:120,1');

Route::get('/cong-cu-nang-luong', [EnergyController::class, 'show'])->middleware('cache.headers:private;no_store');
Route::post('/cong-cu-nang-luong', [EnergyController::class, 'calculate'])->middleware('throttle:30,1');
Route::get('/mon-an', [FoodCatalogController::class, 'index'])->middleware('cache.headers:private;no_store');
foreach (['bua-sang' => 'breakfast', 'bua-trua' => 'lunch', 'bua-toi' => 'dinner'] as $path => $meal) {
    Route::get('/mon-an/'.$path, [FoodCatalogController::class, 'index'])->defaults('meal', $meal)->middleware('cache.headers:private;no_store');
}
Route::get('/mon-an/{slug}', [FoodCatalogController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->middleware('cache.headers:private;no_store')->name('catalog.show');
Route::get('/mua-nguyen-lieu/{product}', FoodAffiliateController::class)->whereNumber('product')->middleware('throttle:60,1');
foreach (['tinh-calo', 'tinh-bmi', 'tinh-bmr', 'tinh-tdee', 'cong-cu'] as $slug) {
    Route::permanentRedirect('/'.$slug, '/cong-cu-nang-luong');
}
Route::permanentRedirect('/bang-calo', '/mon-an');
Route::get('/sitemap.xml', function () {
    $origin = rtrim(config('brand.url'), '/');

    return response()->stream(function () use ($origin): void {
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $emit = fn (string $path) => print '<url><loc>'.htmlspecialchars($origin.$path, ENT_XML1, 'UTF-8').'</loc></url>';
        foreach (['/', '/cong-cu-nang-luong', '/mon-an', '/mon-an/bua-sang', '/mon-an/bua-trua', '/mon-an/bua-toi'] as $path) {
            $emit($path);
        }
        foreach (Food::query()->verified()->where('slug', 'not like', 'fitdaily-demo-%')->whereNotIn('slug', ['bua-sang', 'bua-trua', 'bua-toi'])->select(['id', 'slug'])->lazyById(250)->take(49994) as $food) {
            $emit('/mon-an/'.$food->slug);
        }
        echo '</urlset>';
    }, headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
});
Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::put('/bua-an/xac-nhan', MealConfirmationController::class)->middleware('throttle:30,1');
    Route::get('/bat-dau', [OnboardingController::class, 'show']);
    Route::post('/bat-dau/{step}', [OnboardingController::class, 'save'])->whereIn('step', ['1', '2', '3', '4', '5']);
    Route::get('/ho-so-suc-khoe', [HealthProfileController::class, 'show']);
    Route::post('/ho-so-suc-khoe', [HealthProfileController::class, 'save']);
    Route::patch('/ho-so-suc-khoe/muc-tieu', [HealthProfileController::class, 'goal'])->middleware('throttle:20,1');
    Route::get('/suc-khoe/lich-su', [HealthProfileController::class, 'history']);
    Route::get('/yeu-thich', [FoodCatalogController::class, 'favorites']);
    Route::put('/yeu-thich/{food}', [FoodCatalogController::class, 'favorite'])->whereNumber('food');
    Route::get('/goi-dich-vu', [SubscriptionController::class, 'show']);
    Route::prefix('phan-tich-bua-an')->group(function (): void {
        Route::get('/', [MealScanController::class, 'index']);
        Route::post('/', [MealScanController::class, 'store'])->middleware(['verified', 'throttle:6,1']);
        Route::get('/lich-su', [MealScanController::class, 'history']);
        Route::get('/bao-cao', [MealScanController::class, 'report']);
        Route::get('/{scan}', [MealScanController::class, 'show'])->whereNumber('scan')->middleware('throttle:90,1');
        Route::get('/{scan}/anh', [MealScanController::class, 'image'])->whereNumber('scan')->middleware('throttle:30,1');
        Route::post('/{scan}/phan-hoi', [MealScanController::class, 'feedback'])->whereNumber('scan')->middleware('throttle:10,1');
        Route::delete('/{scan}', [MealScanController::class, 'destroy'])->whereNumber('scan')->middleware('throttle:20,1');
    });
    Route::post('/thanh-toan', [PaymentController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/thanh-toan/{reference}', [PaymentController::class, 'show'])->middleware('throttle:60,1');
    Route::get('/bao-cao/nhat-ky.csv', [SubscriptionController::class, 'export'])->middleware('throttle:10,1');
    Route::get('/tro-ly', [CoachController::class, 'index'])->name('coach');
    Route::post('/tro-ly', [CoachController::class, 'ask'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'throttle:10,1'])->group(function (): void {
    Route::get('/tai-khoan/xuat-du-lieu', [AccountController::class, 'export']);
    Route::delete('/tai-khoan', [AccountController::class, 'destroy']);
});
