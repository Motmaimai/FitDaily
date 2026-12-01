<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FoodScan extends Model
{
    protected $fillable = ['idempotency_key', 'provider', 'status', 'image', 'result', 'input_tokens', 'output_tokens', 'confirmed_at',
        'version', 'model', 'plan_code', 'failure_code', 'feedback', 'processing_ms', 'estimated_cost_microusd', 'hidden_at', 'ai_profile_id'];

    protected $hidden = ['image'];

    protected $casts = ['image' => 'encrypted', 'result' => 'encrypted:array', 'confirmed_at' => 'immutable_datetime'];
}
