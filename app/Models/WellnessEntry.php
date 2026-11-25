<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class WellnessEntry extends Model
{
    protected $fillable = ['kind', 'logged_on', 'details'];

    protected $casts = ['details' => 'encrypted:array'];
}
