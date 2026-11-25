<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class JourneyAdjustment extends Model
{
    protected $fillable = ['evaluated_on', 'status', 'snapshot', 'resolved_at'];

    protected $casts = ['snapshot' => 'encrypted:array', 'resolved_at' => 'immutable_datetime'];
}
