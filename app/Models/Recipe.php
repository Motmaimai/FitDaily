<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Recipe extends Model
{
    public const ALLERGENS = [
        'sua' => 'Sữa', 'trung' => 'Trứng', 'ca' => 'Cá', 'giap-xac' => 'Giáp xác',
        'dong-vat-than-mem' => 'Động vật thân mềm', 'lac' => 'Lạc', 'hat-cay' => 'Hạt cây',
        'dau-nanh' => 'Đậu nành', 'lua-mi' => 'Lúa mì', 'me' => 'Mè',
    ];

    protected $fillable = ['food_id', 'instructions', 'prep_minutes', 'cook_minutes', 'serves', 'meal_role', 'cost_vnd', 'portion_grams', 'meal', 'vegetarian', 'ingredients_verified', 'allergens'];

    protected $casts = ['vegetarian' => 'boolean', 'ingredients_verified' => 'boolean', 'allergens' => 'array'];

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}
