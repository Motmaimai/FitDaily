<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Subscription extends Model
{
    protected $fillable = ['subscription_plan_id', 'expires_at', 'entitlements_snapshot'];

    protected $casts = ['expires_at' => 'immutable_datetime', 'entitlements_snapshot' => 'array'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
