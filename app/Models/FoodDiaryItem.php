<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FoodDiaryItem extends Model
{
    protected $fillable = ['food_id', 'meal', 'snapshot', 'source_key'];

    protected $casts = ['snapshot' => 'encrypted:array'];
}
