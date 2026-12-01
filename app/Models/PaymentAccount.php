<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class PaymentAccount extends Model
{
    protected $fillable = ['bank', 'gateway', 'account', 'holder', 'active'];

    protected $casts = ['active' => 'boolean'];
}
