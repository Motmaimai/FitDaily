<?php

declare(strict_types=1);

use App\Filament\Resources\FoodResource;
use App\Filament\Resources\FoodResource\Pages\ManageFoods;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('excludes demo food from the production catalog', function (): void {
    fixtureRecipe('fitdaily-demo-khong-xuat-ban');
    fixtureRecipe('mon-da-xac-minh');
    $environment = app()->environment();
    app()->instance('env', 'production');
    try {
        $this->withoutVite()->get('/mon-an')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('foods.total', 1)->where('foods.data.0.slug', 'mon-da-xac-minh'));
        $this->get('/mon-an/fitdaily-demo-khong-xuat-ban')->assertNotFound();
    } finally {
        app()->instance('env', $environment);
    }
});

it('allows a verified administrator to publish a dish through Filament', function (): void {
    $url = FoodResource::getUrl(panel: 'admin');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk();
    Livewire::test(ManageFoods::class)
        ->mountAction(TestAction::make('create')->table())
        ->fillForm([
            'name' => 'Cơm do quản trị viên thêm', 'slug' => 'com-admin',
            'kind' => 'dish', 'basis' => 'g', 'status' => 'verified',
            'source_label' => 'Test fixture', 'source_url' => 'https://example.test/food',
            'meal_types' => ['lunch', 'dinner'], 'energy' => 180,
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();
    $this->assertDatabaseHas('foods', ['slug' => 'com-admin', 'status' => 'verified']);
    $this->withoutVite()->get('/mon-an/bua-trua')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('foods.data', 1)->where('foods.data.0.slug', 'com-admin'));
});

it('publishes sourced dishes by meal and ingredient with recipe metadata and safe affiliate links', function (): void {
    $recipe = fixtureRecipe('com-cong-khai');
    $food = $recipe->food;
    $food->update(['name' => 'Cơm công khai', 'meal_types' => ['lunch', 'dinner'], 'image_path' => 'food-images/com.webp']);
    $attributes = ['name' => 'Gạo', 'ingredient' => 'Gạo', 'platform' => 'shopee', 'active' => true];
    $valid = $food->affiliateProducts()->create([...$attributes, 'url' => 'https://s.shopee.vn/test-fixture']);
    $invalid = $food->affiliateProducts()->create([...$attributes, 'url' => 'https://s.shopee.vn.example.test/test-fixture']);

    $this->withoutVite()->get('/mon-an/bua-trua?q=G%E1%BA%A1o')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('meal', 'lunch')->has('foods.data', 1));
    $this->get('/mon-an/bua-sang')->assertInertia(fn (AssertableInertia $page) => $page->has('foods.data', 0));
    $this->get('/mon-an/bua-trua?min_kcal=170&max_kcal=185&basis=g&sort=energy_asc')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('foods.total', 1)->where('foods.data.0.slug', 'com-cong-khai'));
    $this->get('/mon-an/bua-trua?max_kcal=179')->assertInertia(fn (AssertableInertia $page) => $page->where('foods.total', 0));
    $this->getJson('/mon-an?min_kcal=200&max_kcal=100')->assertUnprocessable()->assertJsonValidationErrors('max_kcal');
    $this->get('/mon-an?q=C%C6%A1m%20c%C3%B4ng%20khai')->assertOk();
    $this->get('/mon-an/com-cong-khai')->assertSee('application/ld+json', false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('portion.nutrients.energy', 630)->has('products', 1)->where('products.0.id', $valid->id));
    $this->get('/mon-an/com-cong-khai')->assertOk();
    $this->assertDatabaseHas('catalog_metrics', ['kind' => 'view', 'subject' => 'com-cong-khai', 'total' => 2]);
    $this->assertDatabaseHas('catalog_metrics', ['kind' => 'search', 'subject' => 'Cơm công khai', 'total' => 1]);
    $this->get('/mua-nguyen-lieu/'.$valid->id)->assertRedirect($valid->url)->assertHeader('Referrer-Policy', 'no-referrer');
    $this->get('/mua-nguyen-lieu/'.$invalid->id)->assertNotFound();
    expect((int) $valid->fresh()->click_count)->toBe(1);
    $food->update(['status' => 'draft']);
    $this->get('/mua-nguyen-lieu/'.$valid->id)->assertNotFound();
    $this->get('/mon-an/com-cong-khai')->assertNotFound();
});
