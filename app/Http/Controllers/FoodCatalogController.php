<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Nutrition\CatalogMetrics;
use App\Domain\Nutrition\FoodRecommendationService;
use App\Domain\Nutrition\RecommendationProfile;
use App\Models\Food;
use App\Models\FoodAffiliateProduct;
use App\Models\Recipe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class FoodCatalogController
{
    public function index(Request $request, ?string $meal = null): Response
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'collection' => 'nullable|in:protein,fiber,quick',
            'min_kcal' => 'nullable|numeric|between:0,10000',
            'max_kcal' => ['nullable', 'numeric', 'between:0,10000', ...($request->filled('min_kcal') ? ['gte:min_kcal'] : [])],
            'basis' => 'nullable|in:g,ml', 'sort' => 'nullable|in:energy_asc,energy_desc',
        ]);
        $query = trim($filters['q'] ?? '');
        $normalized = Str::lower(Str::ascii($query, 'vi'));
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $normalized).'%';
        $ingredientPattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
        $foods = Food::query()->verified()->when($query !== '', fn ($builder) => $builder
            ->where(fn ($match) => $match->whereRaw("search_name LIKE ? ESCAPE '!'", [$pattern])->orWhere('barcode', $query)
                ->orWhereExists(fn ($ingredients) => $ingredients->selectRaw('1')->from('recipe_ingredients')
                    ->join('recipes', 'recipes.id', '=', 'recipe_ingredients.recipe_id')->whereColumn('recipes.food_id', 'foods.id')
                    ->where('recipes.ingredients_verified', true)->whereRaw("recipe_ingredients.name LIKE ? ESCAPE '!'", [$ingredientPattern]))))
            ->when(($filters['collection'] ?? null) === 'protein', fn ($builder) => $builder->where('basis', 'g')->where('protein', '>=', 10))
            ->when(($filters['collection'] ?? null) === 'fiber', fn ($builder) => $builder->where('basis', 'g')->where('fiber', '>=', 3))
            ->when(($filters['collection'] ?? null) === 'quick', fn ($builder) => $builder->whereIn('id', Recipe::query()->where('ingredients_verified', true)->where('prep_minutes', '<=', 20)->select('food_id')))
            ->when($meal, fn ($builder) => $builder->where(fn ($items) => $items->whereJsonContains('meal_types', $meal)
                ->orWhere(fn ($items) => $items->where(fn ($items) => $items->whereNull('meal_types')->orWhereJsonLength('meal_types', 0))
                    ->whereIn('id', Recipe::query()->where('ingredients_verified', true)->where('meal', $meal)->select('food_id')))))
            ->when(isset($filters['basis']), fn ($builder) => $builder->where('basis', $filters['basis']))
            ->when(isset($filters['min_kcal']), fn ($builder) => $builder->where('energy', '>=', $filters['min_kcal']))
            ->when(isset($filters['max_kcal']), fn ($builder) => $builder->where('energy', '<=', $filters['max_kcal']))
            ->when(isset($filters['sort']), fn ($builder) => $builder->orderByRaw('energy IS NULL')
                ->orderBy('energy', $filters['sort'] === 'energy_asc' ? 'asc' : 'desc'))
            ->orderBy('name')->orderBy('id')->paginate(24, ['id', 'slug', 'name', 'basis', 'energy', 'source_label', 'image_path'])->withQueryString();
        $user = $request->user();
        $saved = $user?->favoriteFoods()->whereIn('foods.id', $foods->getCollection()->modelKeys())->pluck('foods.id')->flip();
        $foods->through(fn (Food $item) => [...$item->only(['id', 'slug', 'name', 'basis', 'energy', 'source_label']),
            'image' => $item->imageUrl(), 'saved' => $saved?->has($item->id)]);
        if ($user !== null) {
            Inertia::encryptHistory();
        }

        if ($normalized !== '' && $foods->currentPage() === 1) {
            // Keep only exact matches to published names. Never store the search input.
            $published = $foods->getCollection()->first(fn ($entry) => Str::lower(Str::ascii($entry['name'], 'vi')) === $normalized);
            if ($published !== null) {
                CatalogMetrics::count('search', [$published['name']]);
            }
        }

        return Inertia::render('Catalog', ['foods' => $foods, 'q' => $query, 'food' => null, 'meal' => $meal,
            'filters' => array_filter(array_diff_key($filters, ['q' => true]), fn ($value) => $value !== null)]);
    }

    public function show(Request $request, string $slug, RecommendationProfile $profiles, FoodRecommendationService $recommendations): Response
    {
        $food = Food::query()->verified()->where('slug', $slug)->with('servings:id,food_id,label,amount')->firstOrFail();
        CatalogMetrics::count('view', [$food->slug]);

        $user = $request->user();
        if ($user !== null) {
            Inertia::encryptHistory();
        }
        $suggestions = $user ? $recommendations->forUser($user, $profiles->forUser($user))['foods'] : [];
        $recipe = Recipe::query()->where('food_id', $food->id)->where('ingredients_verified', true)->with('ingredients')->first();
        $amount = $food->servings->first()?->amount ?? $recipe?->portion_grams;
        $portion = $amount === null ? null : [
            'amount' => (float) $amount, 'unit' => $food->basis,
            'nutrients' => collect(Food::NUTRIENTS)->mapWithKeys(fn ($key) => [
                $key => $food->{$key} === null ? null : round((float) $food->{$key} * (float) $amount / 100, 1),
            ]),
        ];
        $products = $food->affiliateProducts()->where('active', true)->orderBy('id')->get()
            ->filter(fn (FoodAffiliateProduct $product) => FoodAffiliateProduct::allowsUrl($product->url, $product->platform))
            ->map(fn (FoodAffiliateProduct $product) => [
                'id' => $product->id, 'name' => $product->name, 'ingredient' => $product->ingredient,
                'platform' => FoodAffiliateProduct::PLATFORMS[$product->platform], 'price' => $product->price_vnd,
                'merchantDomain' => $product->platform === 'other' ? parse_url($product->url, PHP_URL_HOST) : null,
                'image' => $product->image_path ? Storage::disk('public')->url($product->image_path) : null,
            ])->values();
        $related = $user ? collect($suggestions)->where('id', '!=', $food->id)->unique('slug')->take(4)->values()
            : Food::query()->verified()->whereKeyNot($food->getKey())->where('food_category_id', $food->food_category_id)
                ->orderBy('id')->limit(4)->get(['id', 'slug', 'name', 'image_path'])->map(fn (Food $item) => [
                    'slug' => $item->slug, 'name' => $item->name, 'image' => $item->imageUrl(),
                ]);

        return Inertia::render('Catalog', [
            'foods' => null, 'q' => '',
            'food' => [...$food->only(['slug', 'name', 'description', 'basis', 'source_label', 'source_url', ...Food::NUTRIENTS, 'servings']),
                'image' => $food->imageUrl(), 'gallery' => $food->galleryUrls()],
            'favorite' => $user ? ['id' => $food->id, 'saved' => $user->favoriteFoods()->whereKey($food->id)->exists()] : null,
            'suggestion' => collect($suggestions)->firstWhere('id', $food->id),
            'recipe' => $recipe ? [...$recipe->only(['instructions', 'prep_minutes', 'cook_minutes', 'serves', 'ingredients']),
                'allergens' => array_map(fn (string $code) => Recipe::ALLERGENS[$code] ?? $code, $recipe->allergens ?? [])] : null,
            'portion' => $portion, 'products' => $products, 'related' => $related,
        ]);
    }

    public function favorites(Request $request): Response
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'saved_sort' => 'nullable|in:recent,name',
            'meal' => 'nullable|in:breakfast,lunch,dinner']);
        $search = trim($filters['q'] ?? '');
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower(Str::ascii($search, 'vi'))).'%';
        $meal = $filters['meal'] ?? null;
        Inertia::encryptHistory();

        return Inertia::render('Catalog', ['foods' => $request->user()->favoriteFoods()->verified()
            ->when($search !== '', fn ($query) => $query->whereRaw("foods.search_name LIKE ? ESCAPE '!'", [$pattern]))
            ->when($meal !== null, fn ($query) => $query->where(fn ($items) => $items->whereJsonContains('foods.meal_types', $meal)
                ->orWhere(fn ($items) => $items->where(fn ($items) => $items->whereNull('foods.meal_types')->orWhereJsonLength('foods.meal_types', 0))
                    ->whereIn('foods.id', Recipe::query()->where('ingredients_verified', true)->where('meal', $meal)->select('food_id')))))
            ->when(($filters['saved_sort'] ?? 'recent') === 'recent', fn ($query) => $query->orderByDesc('food_favorites.created_at'))
            ->orderBy('name')->orderBy('foods.id')->paginate(24, ['foods.id', 'foods.slug', 'foods.name', 'foods.basis', 'foods.energy', 'foods.source_label', 'foods.image_path'])->withQueryString()
            ->through(fn (Food $item) => [...$item->only(['id', 'slug', 'name', 'basis', 'energy', 'source_label']), 'image' => $item->imageUrl(), 'saved' => true]),
            'q' => $search, 'food' => null, 'favoritesOnly' => true, 'savedSort' => $filters['saved_sort'] ?? 'recent', 'savedMeal' => $meal]);
    }

    public function favorite(Request $request, int $food): RedirectResponse|JsonResponse
    {
        $saved = $request->validate(['saved' => 'required|boolean'])['saved'];
        $entry = Food::query()->verified()->findOrFail($food);
        $relation = $request->user()->favoriteFoods();
        if ($saved) {
            DB::table('food_favorites')->insertOrIgnore([
                'user_id' => $request->user()->id, 'food_id' => $entry->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $relation->detach($entry->id);
        }

        return $request->expectsJson() ? response()->json(['saved' => $saved]) : redirect('/mon-an/'.$entry->slug);
    }
}
