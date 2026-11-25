<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class NotificationPreference extends Model
{
    protected $fillable = ['water_target_ml', 'reminder_at', 'last_reminded_on'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
