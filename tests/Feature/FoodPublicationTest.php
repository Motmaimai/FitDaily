<?php

declare(strict_types=1);

use App\Filament\Resources\FoodResource;
use App\Filament\Resources\FoodResource\Pages\CreateFood;
use App\Filament\Resources\FoodResource\Pages\EditFood;
use App\Filament\Resources\RecipeResource;
use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
    $createUrl = FoodResource::getUrl('create', panel: 'admin');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->get($createUrl)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk()->assertSee($createUrl);
    $this->get($createUrl)->assertOk()->assertSee('Lưu món ăn');
    $this->get(RecipeResource::getUrl(panel: 'admin'))->assertRedirect($url);
    Storage::fake('public');
    $photo = fn (string $name) => UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/vietnamese-meal-640.webp')));
    Livewire::test(CreateFood::class)
        ->fillForm([
            'name' => 'Cơm do quản trị viên thêm', 'slug' => 'com-admin',
            'kind' => 'dish', 'basis' => 'g', 'status' => 'verified',
            'source_label' => 'Test fixture',
            'meal_types' => ['lunch', 'dinner'], 'energy' => 180,
            'recipes' => [[
                'meal' => 'lunch', 'portion_grams' => 300, 'prep_minutes' => 15, 'meal_role' => 'main',
                'instructions' => 'Vo gạo và nấu chín.', 'ingredients' => [['name' => 'Gạo', 'amount' => 120, 'unit' => 'g']],
            ]],
        ])
        ->set('data.image_path', [$photo('cover.webp')])
        ->set('data.gallery_paths', [$photo('detail-a.webp'), $photo('detail-b.webp')])
        ->call('create')
        ->assertHasNoFormErrors();
    $food = Food::query()->where('name', 'Cơm do quản trị viên thêm')->sole();
    expect($food->slug)->toMatch('/^com-do-quan-tri-vien-them-[0-9a-f]{12}$/');
    expect($food->status)->toBe('verified');
    expect($food->source_url)->toBeNull();
    Livewire::test(CreateFood::class)
        ->fillForm(['name' => $food->name])
        ->call('create')
        ->assertHasNoFormErrors();
    expect(Food::query()->where('name', $food->name)->distinct()->count('slug'))->toBe(2);
    expect($food->gallery_paths)->toHaveCount(2);
    Storage::disk('public')->assertExists([$food->image_path, ...$food->gallery_paths]);
    $recipe = $food->recipes()->sole();
    expect($recipe->ingredients()->sole()->name)->toBe('Gạo');
    expect($recipe->ingredients_verified)->toBeFalse();
    $editUrl = FoodResource::getUrl('edit', ['record' => $food], panel: 'admin');
    $this->get($url)->assertSee($editUrl);
    $this->get($editUrl)->assertOk();
    Livewire::test(EditFood::class, ['record' => $food->getRouteKey()])
        ->callAction('verifyIngredients')->assertHasNoActionErrors();
    expect($recipe->fresh()->ingredients_verified)->toBeTrue();
    $editor = Livewire::test(EditFood::class, ['record' => $food->getRouteKey()]);
    $editor->fillForm(['name' => 'Cơm nóng', 'description' => 'Cơm nóng'])
        ->set('data.gallery_paths', array_reverse($editor->get('data.gallery_paths'), true))
        ->call('save')->assertHasNoFormErrors();
    expect($recipe->fresh()->ingredients_verified)->toBeTrue();
    expect($food->fresh()->slug)->toBe($food->slug);
    expect($food->fresh()->gallery_paths)->toBe(array_reverse($food->gallery_paths));
    $recipeKey = array_key_first($editor->get('data.recipes'));
    $ingredientPath = "data.recipes.{$recipeKey}.ingredients";
    $ingredientKey = array_key_first($editor->get($ingredientPath));
    $editor->set("{$ingredientPath}.{$ingredientKey}.amount", 150)->call('save')->assertHasNoFormErrors();
    expect($recipe->fresh()->ingredients_verified)->toBeFalse();
    expect((float) $recipe->ingredients()->sole()->amount)->toBe(150.0);
    $this->withoutVite()->get('/mon-an/bua-trua')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('foods.data', 1)->where('foods.data.0.slug', $food->slug));
});

it('saves new and replacement affiliate product photos while rejecting an unassociated path', function (): void {
    Storage::fake('public');
    $food = fixtureRecipe('com-anh-tiep-thi')->food;
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(FoodResource::getUrl('edit', ['record' => $food], panel: 'admin'))->assertOk();
    $photo = fn (string $name) => UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/vietnamese-meal-640.webp')));
    $editor = Livewire::test(EditFood::class, ['record' => $food->getRouteKey()])
        ->fillForm(['affiliateProducts' => [['name' => 'Bột ngô', 'platform' => 'other', 'url' => 'https://example.test/go', 'active' => true]]]);
    $key = array_key_first($editor->get('data.affiliateProducts'));
    $editor->set("data.affiliateProducts.{$key}.image_path", [$photo('affiliate.webp')])->call('save')->assertHasNoFormErrors();
    $product = $food->affiliateProducts()->sole();
    $original = $product->image_path;
    Storage::disk('public')->assertExists($original);

    $editor = Livewire::test(EditFood::class, ['record' => $food->getRouteKey()]);
    $path = "data.affiliateProducts.record-{$product->id}.image_path";
    $editor->call('save')->assertHasNoFormErrors();
    $editor->set($path, [$photo('replacement.webp')])->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->image_path)->not->toBe($original);
    Storage::disk('public')->assertExists($product->fresh()->image_path);

    $editor->set($path, [$original])->call('save')->assertHasErrors([$path]);
});

it('publishes sourced dishes by meal and ingredient with recipe metadata and safe affiliate links', function (): void {
    $recipe = fixtureRecipe('com-cong-khai');
    $food = $recipe->food;
    $food->update(['name' => 'Cơm công khai', 'meal_types' => ['lunch', 'dinner'], 'image_path' => 'food-images/com.webp',
        'gallery_paths' => ['food-images/com-2.webp', 'food-images/com-3.webp']]);
    $attributes = ['name' => 'Gạo', 'ingredient' => 'Gạo', 'platform' => 'shopee', 'active' => true];
    $valid = $food->affiliateProducts()->create([...$attributes, 'url' => 'https://s.shopee.vn/test-fixture']);
    $invalid = $food->affiliateProducts()->create([...$attributes, 'url' => 'https://s.shopee.vn.example.test/test-fixture']);
    $other = $food->affiliateProducts()->create([...$attributes, 'platform' => 'other', 'url' => 'http://example.test/deal?ref=fitdaily']);
    $unsafe = $food->affiliateProducts()->create([...$attributes, 'platform' => 'other', 'url' => 'javascript:alert(1)']);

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
            ->where('portion.nutrients.energy', 630)->has('food.gallery', 2)
            ->where('food.gallery.0', $food->galleryUrls()[0])
            ->has('products', 2)->where('products.0.id', $valid->id)
            ->where('products.0.merchantDomain', null)
            ->where('products.1.id', $other->id)->where('products.1.platform', 'Nền tảng khác')
            ->where('products.1.merchantDomain', 'example.test')->missing('products.1.url'));
    $this->get('/mon-an/com-cong-khai')->assertOk();
    $this->assertDatabaseHas('catalog_metrics', ['kind' => 'view', 'subject' => 'com-cong-khai', 'total' => 2]);
    $this->assertDatabaseHas('catalog_metrics', ['kind' => 'search', 'subject' => 'Cơm công khai', 'total' => 1]);
    $this->get('/mua-nguyen-lieu/'.$valid->id)->assertRedirect($valid->url)->assertHeader('Referrer-Policy', 'no-referrer');
    $this->get('/mua-nguyen-lieu/'.$invalid->id)->assertNotFound();
    $this->get('/mua-nguyen-lieu/'.$other->id)->assertRedirect($other->url);
    $this->get('/mua-nguyen-lieu/'.$unsafe->id)->assertNotFound();
    expect((int) $valid->fresh()->click_count)->toBe(1);
    $food->update(['status' => 'draft']);
    $this->get('/mua-nguyen-lieu/'.$valid->id)->assertNotFound();
    $this->get('/mon-an/com-cong-khai')->assertNotFound();
});
