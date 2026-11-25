<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class HealthProfile extends Model
{
    protected $fillable = ['metrics', 'consent_version', 'consented_at'];

    protected $casts = ['metrics' => 'encrypted:array', 'consented_at' => 'immutable_datetime'];

    public function assessmentAge(): int
    {
        if (isset($this->metrics['birth_date'])) {
            return Carbon::parse($this->metrics['birth_date'], $this->metrics['timezone'])->age;
        }

        return (int) $this->metrics['age'];
    }
}
