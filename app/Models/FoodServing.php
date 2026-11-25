<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FoodServing extends Model
{
    protected $fillable = ['label', 'amount'];
}
