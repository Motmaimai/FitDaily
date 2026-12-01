<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Nutrition\SubscriptionService;
use App\Models\AdminAudit;
use App\Models\BankTransfer;
use App\Models\PaymentOrder;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class PaymentService
{
    public function __construct(private SubscriptionService $subscriptions, private PaymentAccounts $accounts) {}

    public function create(User $user, int $planId, ?int $accountId = null): PaymentOrder
    {
        abort_unless(config('sepay.key'), 503);

        return DB::transaction(function () use ($user, $planId, $accountId): PaymentOrder {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $plan = SubscriptionPlan::query()->lockForUpdate()->findOrFail($planId);
            if (! $plan->is_active || ! $plan->is_for_sale || $plan->code === 'free' || $plan->price_vnd <= 0 || $plan->duration_days <= 0) {
                throw ValidationException::withMessages(['plan' => 'Gói hiện chưa mở bán.']);
            }
            $subscription = $user->subscription()->with('plan')->first();
            $pending = PaymentOrder::query()->where('user_id', $user->id)->where('status', 'pending');
            (clone $pending)->pastDeadline()->update(['status' => 'expired']);
            $existing = $pending->first();
            if ($existing) {
                if ($existing->subscription_plan_id !== $planId) {
                    throw ValidationException::withMessages(['plan' => 'Bạn đang có một đơn chuyển khoản khác chưa hết hạn.']);
                }

                return $existing;
            }
            $action = $this->purchaseAction($subscription, $plan);
            if ($action === null) {
                throw ValidationException::withMessages(['plan' => 'Chỉ có thể nâng cấp sang gói có giá theo ngày cao hơn khi gói hiện tại còn hiệu lực.']);
            }
            $accounts = collect($this->accounts->available());
            $account = $accountId === null ? $accounts->first() : $accounts->firstWhere('id', $accountId);
            if (! $account) {
                throw ValidationException::withMessages(['payment_account' => 'Tài khoản này hiện không nhận thanh toán. Vui lòng chọn lại.']);
            }

            return PaymentOrder::query()->create([
                'user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'reference' => 'SEVQR'.strtoupper(bin2hex(random_bytes(6))),
                'amount' => $plan->price_vnd, 'status' => 'pending', 'expires_at' => now()->addMinutes(PaymentOrder::PAYMENT_MINUTES),
                'snapshot' => ['name' => $plan->name, 'days' => $plan->duration_days, 'entitlements' => $plan->entitlements()->pluck('limit_value', 'feature')->all(),
                    'account' => $account['account'], 'bank' => $account['bank'], 'holder' => $account['holder'], 'gateway' => $account['gateway'],
                    'action' => $action, 'previous_plan_id' => $action === 'upgrade' ? $subscription->subscription_plan_id : null],
            ]);
        }, 3);
    }

    public function purchaseAction(?Subscription $subscription, SubscriptionPlan $plan): ?string
    {
        if (! $subscription || $subscription->plan->code === 'free' || $subscription->expires_at?->isPast()) {
            return 'subscribe';
        }
        if ($subscription->subscription_plan_id === $plan->id) {
            return $subscription->expires_at ? 'renew' : null;
        }
        $current = $subscription->plan;
        if (! $subscription->expires_at || ! $current->price_vnd || ! $current->duration_days
            || $plan->price_vnd * $current->duration_days <= $current->price_vnd * $plan->duration_days) {
            return null;
        }

        return 'upgrade';
    }

    public function receive(array $event): void
    {
        if ($event['transferType'] !== 'in') {
            return;
        }
        $code = strtoupper($event['code'] ?? '');
        if (! preg_match('/^SEVQR[A-F0-9]{12}$/D', $code)) {
            preg_match('/\\bSEVQR[A-F0-9]{12}\\b/i', $event['content'] ?? '', $matches);
            $code = strtoupper($matches[0] ?? '');
        }
        DB::transaction(function () use ($event, $code): void {
            $order = $code === '' ? null : PaymentOrder::query()->where('reference', $code)->lockForUpdate()->first();
            if (! ($order && $this->matchesRecipient($order, $event['accountNumber'], $event['gateway'])) && ! $this->accounts->recognizes($event)) {
                return;
            }
            $bankReference = strtoupper(trim($event['referenceCode']));
            $bank = strtolower(trim($event['gateway']));
            if (BankTransfer::query()->where('receiving_account', $event['accountNumber'])
                ->whereRaw('LOWER(bank) = ?', [$bank])->whereRaw('UPPER(bank_reference) = ?', [$bankReference])->exists()) {
                return;
            }
            $inserted = DB::table('bank_transfers')->insertOrIgnore([
                'provider_id' => $event['id'], 'bank_reference' => $bankReference, 'bank' => $bank,
                'receiving_account' => $event['accountNumber'],
                'reference' => $code ?: null, 'amount' => $event['transferAmount'],
                'transferred_at' => CarbonImmutable::createFromFormat('Y-m-d H:i:s', $event['transactionDate'], 'Asia/Ho_Chi_Minh')->utc(),
                'status' => 'unmatched', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $inserted || $code === '') {
                return;
            }
            $transfer = BankTransfer::query()->where('provider_id', $event['id'])->firstOrFail();
            if (! $order) {
                return;
            }
            if ($order->status === 'paid' || ! in_array($order->status, ['pending', 'expired', 'review'], true)) {
                $transfer->update(['status' => $order->status === 'cancelled' ? 'review' : 'duplicate']);

                return;
            }
            if ($transfer->transferred_at->gte($order->deadline())) {
                $transfer->update(['status' => 'review']);
                if ($order->currentStatus() === 'expired') {
                    $order->update(['status' => 'expired']);
                }

                return;
            }
            if ($transfer->amount !== $order->amount
                || $transfer->transferred_at->lt($order->created_at->copy()->subMinute())
                || ! $this->matchesRecipient($order, $event['accountNumber'], $event['gateway']) || ! $order->user_id) {
                $transfer->update(['status' => 'review']);
                $order->update(['status' => 'review']);

                return;
            }
            $this->settle($transfer, $order);
        }, 3);
    }

    public function cancel(string $reference, string $reason, int $actor): void
    {
        DB::transaction(function () use ($reference, $reason, $actor): void {
            $order = PaymentOrder::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();
            if (! in_array($order->currentStatus(), ['pending', 'review'], true)) {
                throw ValidationException::withMessages(['reference' => 'Chỉ có thể hủy đơn đang chờ chuyển khoản hoặc cần đối soát.']);
            }
            $order->update(['status' => 'cancelled']);
            AdminAudit::record('payment.cancelled', ['order_id' => $order->id, 'reason' => $reason], $actor);
        }, 3);
    }

    private function settle(BankTransfer $transfer, PaymentOrder $order, ?int $actor = null, ?string $reason = null): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($order->user_id);
        $active = $user->subscription()->lockForUpdate()->first();
        $upgrade = ($order->snapshot['action'] ?? null) === 'upgrade'
            && $active?->subscription_plan_id === ($order->snapshot['previous_plan_id'] ?? null) && $active?->expires_at?->isFuture();
        if ($active && $active->plan->code !== 'free' && ! $upgrade && $active->subscription_plan_id !== $order->subscription_plan_id && ($active->expires_at === null || $active->expires_at->isFuture())) {
            $transfer->update(['status' => 'review']);
            $order->update(['status' => 'review']);

            return;
        }
        $plan = SubscriptionPlan::query()->findOrFail($order->subscription_plan_id);
        $this->subscriptions->grant($user, $plan, $order->snapshot['days'], $order->snapshot['entitlements'], $actor, 'payment', carryRemaining: $upgrade);
        $transfer->update(['status' => 'matched', 'payment_order_id' => $order->id]);
        $order->update(['status' => 'paid', 'paid_at' => $transfer->transferred_at]);
        AdminAudit::record('payment.settled', ['order_id' => $order->id, 'transfer_id' => $transfer->id, 'reason' => $reason], $actor);
    }

    public function reconcile(int $transferId, string $reference, string $reason, int $actor): bool
    {
        return DB::transaction(function () use ($transferId, $reference, $reason, $actor): bool {
            $order = PaymentOrder::query()->where('reference', strtoupper(trim($reference)))->lockForUpdate()->first();
            $transfer = BankTransfer::query()->lockForUpdate()->findOrFail($transferId);
            $this->validateReconciliation($order, $transfer);
            $this->settle($transfer, $order, $actor, $reason);

            return $order->status === 'paid';
        }, 3);
    }

    public function approveStatement(string $reference, array $input, int $actor): bool
    {
        return DB::transaction(function () use ($reference, $input, $actor): bool {
            $order = PaymentOrder::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();
            $gateway = $order->snapshot['gateway'] ?? trim($input['gateway'] ?? '');
            $transferredAt = CarbonImmutable::parse($input['transferred_at'], config('app.timezone'))->utc();
            if ($gateway === '') {
                throw ValidationException::withMessages(['gateway' => 'Cần tên ngân hàng giao dịch.']);
            }
            // A bank reference is unique for the receiving account, including when SePay retries later.
            $identity = [
                'bank' => strtolower($gateway),
                'receiving_account' => $input['account'],
                'bank_reference' => strtoupper(trim($input['bank_reference'])),
            ];
            $transfer = new BankTransfer([
                'amount' => (int) $input['amount'], 'transferred_at' => $transferredAt, 'status' => 'unmatched',
            ]);
            $transfer->bank = $identity['bank'];
            $transfer->receiving_account = $identity['receiving_account'];
            $this->validateReconciliation($order, $transfer);
            $existing = BankTransfer::query()->whereRaw('LOWER(bank) = ?', [strtolower($identity['bank'])])
                ->where('receiving_account', $identity['receiving_account'])
                ->whereRaw('UPPER(bank_reference) = ?', [$identity['bank_reference']])->lockForUpdate()->first();
            if (! $existing) {
                DB::table('bank_transfers')->insertOrIgnore([
                    ...$identity, 'reference' => $order->reference, 'amount' => $transfer->amount, 'transferred_at' => $transferredAt,
                    'status' => 'unmatched', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $existing = BankTransfer::query()->where($identity)->lockForUpdate()->firstOrFail();
            }
            $this->validateReconciliation($order, $existing);
            $this->settle($existing, $order, $actor, $input['reason']);

            return $order->status === 'paid';
        }, 3);
    }

    private function validateReconciliation(?PaymentOrder $order, BankTransfer $transfer): void
    {
        if (! $order || ! $order->user_id || ! in_array($order->status, ['pending', 'expired', 'review'], true)
            || ! in_array($transfer->status, ['unmatched', 'review'], true) || $transfer->payment_order_id
            || $transfer->amount !== $order->amount || ! $this->matchesRecipient($order, $transfer->receiving_account, $transfer->bank)
            || $transfer->transferred_at->isFuture() || $transfer->transferred_at->gte($order->deadline())
            || $transfer->transferred_at->lt($order->created_at->copy()->subMinute())) {
            throw ValidationException::withMessages(['reference' => 'Cần giao dịch chưa sử dụng, khớp số tiền và tài khoản nhận, được chuyển trong thời hạn của đơn.']);
        }
    }

    private function matchesRecipient(PaymentOrder $order, string $account, string $gateway): bool
    {
        return $order->snapshot['account'] === $account
            && (empty($order->snapshot['gateway']) || strcasecmp($order->snapshot['gateway'], $gateway) === 0);
    }
}
