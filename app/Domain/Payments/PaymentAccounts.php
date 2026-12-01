<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentAccount;

final class PaymentAccounts
{
    public function available(): array
    {
        $accounts = PaymentAccount::query()->where('active', true)->orderBy('id')->get()
            ->map(fn (PaymentAccount $account) => $account->only(['id', 'bank', 'gateway', 'account', 'holder']))->all();

        if (! $accounts && ! PaymentAccount::query()->exists() && config('sepay.bank') && config('sepay.account') && config('sepay.holder')) {
            $accounts[] = ['id' => 0, 'bank' => config('sepay.bank'), 'gateway' => null,
                'account' => (string) config('sepay.account'), 'holder' => config('sepay.holder')];
        }

        return $accounts;
    }

    public function recognizes(array $event): bool
    {
        return (config('sepay.account') && hash_equals((string) config('sepay.account'), $event['accountNumber']))
            || PaymentAccount::query()->where('account', $event['accountNumber'])
                ->whereRaw('LOWER(gateway) = ?', [strtolower($event['gateway'])])->exists();
    }
}
