<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class BankTransfer extends Model
{
    protected $fillable = ['provider_id', 'bank_reference', 'bank', 'reference', 'amount', 'transferred_at', 'payment_order_id', 'status'];

    protected $casts = ['transferred_at' => 'immutable_datetime', 'amount' => 'integer'];
}
