<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class DailyCheckIn extends Model
{
    protected $fillable = ['logged_on', 'details'];

    protected $casts = ['details' => 'encrypted:array'];
}
