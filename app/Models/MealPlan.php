<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MealPlan extends Model
{
    protected $fillable = ['starts_on', 'days', 'seed', 'snapshot'];

    protected $casts = ['snapshot' => 'encrypted:array'];
}
