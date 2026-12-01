<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PaymentOrder extends Model
{
    public const PAYMENT_MINUTES = 15;

    protected $fillable = ['user_id', 'subscription_plan_id', 'reference', 'amount', 'snapshot', 'status', 'expires_at', 'paid_at'];

    protected $casts = ['snapshot' => 'array', 'expires_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'amount' => 'integer'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function deadline(): CarbonImmutable
    {
        return $this->expires_at->min($this->created_at->toImmutable()->addMinutes(self::PAYMENT_MINUTES));
    }

    public function currentStatus(): string
    {
        return $this->status === 'pending' && $this->deadline()->lte(now()) ? 'expired' : $this->status;
    }

    public function scopePastDeadline(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('expires_at', '<=', now())->orWhere('created_at', '<=', now()->subMinutes(self::PAYMENT_MINUTES)));
    }
}
