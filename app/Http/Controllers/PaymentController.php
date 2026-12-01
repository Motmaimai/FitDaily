<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Payments\PaymentService;
use App\Models\PaymentOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentController
{
    public function store(Request $request, PaymentService $payments): RedirectResponse|JsonResponse
    {
        $input = $request->validate(['plan' => 'required|integer|min:1', 'payment_account' => 'nullable|integer|min:0']);
        $order = $payments->create($request->user(), (int) $input['plan'], isset($input['payment_account']) ? (int) $input['payment_account'] : null);
        if ($request->expectsJson()) {
            return response()->json(self::orderData($order))->header('Cache-Control', 'private, no-store');
        }

        return redirect('/thanh-toan/'.$order->reference, 303);
    }

    public function show(Request $request, string $reference): Response|JsonResponse
    {
        $order = PaymentOrder::query()->where('user_id', $request->user()->id)->where('reference', $reference)->firstOrFail();
        if ($request->expectsJson()) {
            return response()->json(self::orderData($order))->header('Cache-Control', 'private, no-store');
        }

        Inertia::encryptHistory();

        return Inertia::render('Checkout', ['order' => self::orderData($order)]);
    }

    private static function orderData(PaymentOrder $order): array
    {
        $snapshot = $order->snapshot;
        $status = $order->currentStatus();

        return ['reference' => $order->reference, 'amount' => $order->amount, 'name' => $snapshot['name'], 'status' => $status,
            'expiresAt' => $order->deadline()->toISOString(), 'account' => $snapshot['account'], 'bank' => $snapshot['bank'], 'holder' => $snapshot['holder'],
            'qr' => $status === 'pending' ? 'https://vietqr.app/img?'.http_build_query(['acc' => $snapshot['account'], 'bank' => $snapshot['bank'],
                'amount' => $order->amount, 'des' => $order->reference, 'template' => 'compact'], '', '&', PHP_QUERY_RFC3986) : null];
    }

    public function webhook(Request $request, PaymentService $payments): JsonResponse
    {
        $secret = config('sepay.key');
        abort_unless(is_string($secret) && $secret !== '' && hash_equals('Apikey '.$secret, (string) $request->header('Authorization')), 401);
        if (! $request->isJson() || strlen($request->getContent()) > 16384) {
            return response()->json(['success' => false], 422);
        }
        $validator = validator($request->all(), [
            'id' => 'required|integer|min:1', 'gateway' => 'required|string|max:64', 'accountNumber' => 'required|string|max:64',
            'transactionDate' => 'required|date_format:Y-m-d H:i:s', 'transferType' => 'required|in:in,out',
            'transferAmount' => 'required|integer|min:1|max:4294967295', 'referenceCode' => 'required|string|max:120',
            'code' => 'nullable|string|max:120', 'content' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false], 422);
        }
        $payments->receive($validator->validated());

        return response()->json(['success' => true]);
    }
}
