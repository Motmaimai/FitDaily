<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentAccountResource\Pages;

use App\Filament\Resources\PaymentAccountResource;
use App\Models\AdminAudit;
use Filament\Resources\Pages\EditRecord;

final class EditPaymentAccount extends EditRecord
{
    protected static string $resource = PaymentAccountResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function afterSave(): void
    {
        AdminAudit::record('payment-account.updated', ['payment_account_id' => $this->record->getKey()], auth()->id());
    }
}
