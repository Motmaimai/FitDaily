<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentAccountResource\Pages;

use App\Filament\Resources\PaymentAccountResource;
use App\Models\AdminAudit;
use Filament\Resources\Pages\CreateRecord;

final class CreatePaymentAccount extends CreateRecord
{
    protected static string $resource = PaymentAccountResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function afterCreate(): void
    {
        AdminAudit::record('payment-account.created', ['payment_account_id' => $this->record->getKey()], auth()->id());
    }
}
