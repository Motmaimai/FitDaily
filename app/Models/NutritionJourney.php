<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class NutritionJourney extends Model
{
    protected $fillable = ['status', 'active_slot', 'rule_version', 'starts_on', 'ends_on', 'snapshot'];

    protected $casts = ['snapshot' => 'encrypted:array'];

    public function adjustments(): HasMany
    {
        return $this->hasMany(JourneyAdjustment::class);
    }
}
