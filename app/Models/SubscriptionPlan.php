<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class SubscriptionPlan extends Model
{
    protected $fillable = ['code', 'name', 'description', 'is_active', 'price_vnd', 'duration_days', 'is_for_sale'];

    protected $casts = ['is_active' => 'boolean', 'is_for_sale' => 'boolean', 'price_vnd' => 'integer', 'duration_days' => 'integer'];

    public function entitlements(): HasMany
    {
        return $this->hasMany(FeatureEntitlement::class);
    }
}
