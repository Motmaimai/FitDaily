<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class FoodDiary extends Model
{
    protected $fillable = ['logged_on', 'confirmed_at'];

    protected $casts = ['confirmed_at' => 'immutable_datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(FoodDiaryItem::class);
    }
}
