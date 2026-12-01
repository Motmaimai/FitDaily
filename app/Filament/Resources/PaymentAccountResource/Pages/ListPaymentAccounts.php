<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentAccountResource\Pages;

use App\Filament\Resources\PaymentAccountResource;
use Filament\Resources\Pages\ListRecords;

final class ListPaymentAccounts extends ListRecords
{
    protected static string $resource = PaymentAccountResource::class;
}
