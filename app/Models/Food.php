<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class Food extends Model
{
    public const RESERVED_SLUGS = ['bua-sang', 'bua-trua', 'bua-toi'];

    public const NUTRIENTS = ['energy', 'protein', 'carbs', 'fat', 'fiber', 'sugar', 'added_sugar', 'sodium'];

    protected $table = 'foods';

    protected $fillable = [
        'food_category_id', 'slug', 'name', 'description', 'kind', 'basis', 'source_url',
        'source_label', 'status', 'barcode', 'image_path', 'gallery_paths', 'meal_types', ...self::NUTRIENTS,
    ];

    protected $casts = ['meal_types' => 'array', 'gallery_paths' => 'array'];

    protected static function booted(): void
    {
        self::saving(fn (self $food) => $food->search_name = Str::lower(Str::ascii($food->name, 'vi')));
    }

    #[Scope]
    protected function verified(Builder $query): void
    {
        $query->where('status', 'verified');
        if (app()->isProduction()) {
            $query->where('foods.slug', 'not like', 'fitdaily-demo-%');
        }
    }

    public function servings(): HasMany
    {
        return $this->hasMany(FoodServing::class);
    }

    public function affiliateProducts(): HasMany
    {
        return $this->hasMany(FoodAffiliateProduct::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    /** @return list<string> */
    public function galleryUrls(): array
    {
        return array_values(array_map(
            fn (string $path) => Storage::disk('public')->url($path),
            $this->gallery_paths ?? [],
        ));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
