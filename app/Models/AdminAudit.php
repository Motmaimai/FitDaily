<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdminAudit extends Model
{
    protected $fillable = ['actor_id', 'action', 'details'];

    protected $casts = ['details' => 'array'];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(string $action, array $details, ?int $actor = null): void
    {
        self::query()->create(['actor_id' => $actor, 'action' => $action, 'details' => $details]);
    }
}
