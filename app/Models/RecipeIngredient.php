<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RecipeIngredient extends Model
{
    protected $fillable = ['name', 'amount', 'unit'];
}
