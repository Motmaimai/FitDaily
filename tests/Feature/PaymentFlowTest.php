<?php

declare(strict_types=1);

use App\Domain\Administration\UserAdministration;
use App\Domain\Nutrition\FeatureAccess;
use App\Domain\Payments\PaymentService;
use App\Filament\Pages\SystemStatus;
use App\Filament\Resources\AuditResource;
use App\Filament\Resources\PaymentAccountResource;
use App\Filament\Resources\PaymentAccountResource\Pages\CreatePaymentAccount;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PaymentResource\Pages\ManagePayment;
use App\Filament\Resources\PlanResource;
use App\Filament\Resources\PlanResource\Pages\CreatePlan;
use App\Filament\Resources\PlanResource\Pages\EditPlan;
use App\Filament\Resources\TransferResource;
use App\Filament\Widgets\BusinessTrend;
use App\Models\AdminAudit;
use App\Models\BankTransfer;
use App\Models\PaymentAccount;
use App\Models\PaymentOrder;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('cancels an unpaid order from the action menu and sends any later transfer to review', function (): void {
    config(['sepay.key' => 'test-key', 'sepay.bank' => 'VCB', 'sepay.account' => '00123', 'sepay.holder' => 'Test Receiver']);
    $customer = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 60000, 'duration_days' => 30, 'is_for_sale' => true]);
    $order = app(PaymentService::class)->create($customer, $plan->id);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get(PaymentResource::getUrl(panel: 'admin'))->assertOk()->assertSee('Hủy giao dịch');
    Livewire::test(ManagePayment::class)->mountAction(TestAction::make('cancelPayment')->table($order))
        ->fillForm(['reason' => 'Người dùng yêu cầu', 'password' => 'password'])->callMountedAction()->assertHasNoActionErrors();
    $this->assertDatabaseHas('admin_audits', ['action' => 'payment.cancelled', 'actor_id' => $admin->id]);
    $this->postJson('/webhooks/sepay', ['id' => 451, 'gateway' => 'Vietcombank', 'accountNumber' => '00123',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'transferAmount' => 60000, 'referenceCode' => 'CANCEL-TEST', 'code' => $order->reference],
        ['Authorization' => 'Apikey test-key'])->assertOk();
    expect(BankTransfer::query()->sole()->status)->toBe('review');
    $this->assertDatabaseEmpty('subscriptions');
    $this->actingAs($customer)->getJson('/thanh-toan/'.$order->reference)->assertJsonPath('status', 'cancelled')->assertJsonPath('qr', null);
});

it('allows a verified admin to approve a statement transfer once and ignores a matching webhook retry', function (): void {
    config(['sepay.key' => 'test-only-key', 'sepay.bank' => 'VCB', 'sepay.account' => '0010000000', 'sepay.holder' => 'Test Receiver']);
    $customer = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 60000, 'duration_days' => 30, 'is_for_sale' => true]);
    $this->freezeSecond();
    $service = app(PaymentService::class);
    $order = $service->create($customer, $plan->id);
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get(PaymentResource::getUrl(panel: 'admin'))->assertOk()
        ->assertSee('Thao tác')->assertSee('Xác nhận chuyển khoản')->assertSee($customer->email);
    $editor = Livewire::test(ManagePayment::class)
        ->mountAction(TestAction::make('approveStatement')->table($order))
        ->fillForm([
            'gateway' => 'Vietcombank', 'account' => '0010000000', 'bank_reference' => 'Test-Manual-1',
            'amount' => 60000, 'transferred_at' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'reason' => 'Đã kiểm tra sao kê ngân hàng', 'password' => 'wrong-password',
        ]);
    $editor->callMountedAction()->assertHasActionErrors(['password' => 'current_password']);
    $this->assertDatabaseEmpty('bank_transfers');
    $editor->fillForm(['password' => 'password'])->callMountedAction()->assertHasNoActionErrors();
    expect($order->fresh()->status)->toBe('paid');
    $expiry = $customer->subscription()->sole()->expires_at;
    $this->assertDatabaseHas('admin_audits', ['actor_id' => $admin->id, 'action' => 'payment.settled']);
    $payload = ['id' => 99182, 'gateway' => 'Vietcombank', 'accountNumber' => '0010000000', 'transferAmount' => 60000,
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'referenceCode' => 'Test-Manual-1', 'code' => $order->reference];
    $this->postJson('/webhooks/sepay', $payload, ['Authorization' => 'Apikey test-only-key'])->assertOk();
    expect(BankTransfer::query()->count())->toBe(1);
    expect($customer->subscription()->sole()->expires_at->toISOString())->toBe($expiry->toISOString());
    $another = $service->create(User::factory()->create(), $plan->id);
    expect(fn () => $service->approveStatement($another->reference, [
        'gateway' => 'VIETCOMBANK', 'account' => '0010000000', 'bank_reference' => 'test-manual-1',
        'amount' => 60000, 'transferred_at' => now()->format('Y-m-d H:i:s'), 'reason' => 'Test',
    ], $admin->id))->toThrow(ValidationException::class);
    $this->travelBack();
});

it('lets customers resume their own order for 15 minutes and rejects late transfers even during reconciliation', function (): void {
    config(['sepay.key' => 'test-only-key', 'sepay.bank' => 'VCB', 'sepay.account' => '0010000000', 'sepay.holder' => 'Test Receiver']);
    $customer = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 60000, 'duration_days' => 30, 'is_for_sale' => true]);
    $this->actingAs($customer)->freezeSecond();
    $order = $this->postJson('/thanh-toan', ['plan' => $plan->id])->assertOk()->json();
    expect(CarbonImmutable::parse($order['expiresAt'])->equalTo(now()->addMinutes(15)))->toBeTrue();
    $this->withoutVite()->get('/goi-dich-vu')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('paymentOrders.data.0.reference', $order['reference'])->where('paymentOrders.data.0.status', 'pending')
        ->missing('paymentOrders.data.0.account'));
    $this->actingAs(User::factory()->create())->getJson('/thanh-toan/'.$order['reference'])->assertNotFound();
    $this->get('/goi-dich-vu')->assertInertia(fn (AssertableInertia $page) => $page->has('paymentOrders.data', 0));
    $this->actingAs($customer)->getJson('/thanh-toan/'.$order['reference'])->assertJsonPath('status', 'pending');
    $this->travel(15)->minutes();
    $this->getJson('/thanh-toan/'.$order['reference'])->assertJsonPath('status', 'expired')->assertJsonPath('qr', null);
    $payload = ['id' => 811, 'gateway' => 'Vietcombank', 'accountNumber' => '0010000000',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'transferAmount' => 60000, 'referenceCode' => 'TEST-811', 'code' => $order['reference']];
    $headers = ['Authorization' => 'Apikey test-only-key'];
    $this->postJson('/webhooks/sepay', $payload, $headers)->assertOk();
    expect(BankTransfer::query()->sole()->status)->toBe('review');
    $this->assertDatabaseEmpty('subscriptions');
    expect(fn () => app(PaymentService::class)->reconcile(BankTransfer::query()->sole()->id, $order['reference'], 'Test đối soát', 1))
        ->toThrow(ValidationException::class);
    $fresh = $this->postJson('/thanh-toan', ['plan' => $plan->id])->assertOk()->json();
    expect($fresh['reference'])->not->toBe($order['reference']);
    $this->postJson('/webhooks/sepay', [...$payload, 'id' => 812, 'referenceCode' => 'TEST-812',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->subSecond()->format('Y-m-d H:i:s')], $headers)->assertOk();
    $this->getJson('/thanh-toan/'.$order['reference'])->assertJsonPath('status', 'paid');
    $this->travelBack();
});

it('exposes the paid offer for the free tier while payment activation is unavailable', function (): void {
    config(['sepay.key' => null]);
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 60000, 'duration_days' => 30, 'is_for_sale' => true]);
    PaymentAccount::query()->create(['bank' => 'VCB', 'gateway' => 'Vietcombank', 'account' => '00123', 'holder' => 'Test Receiver', 'active' => true]);
    $this->actingAs(User::factory()->create())->withoutVite()->get('/goi-dich-vu')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('current', 'free')->where('checkoutAvailable', false)
            ->where('plans.1.purchase_action', 'subscribe')->where('plans.1.price_vnd', 60000));
    $this->postJson('/thanh-toan', ['plan' => $plan->id])->assertServiceUnavailable();
    $this->assertDatabaseEmpty('payment_orders');
});

it('uses an admin-configured recipient and carries the existing term into upgrades and renewals', function (): void {
    config(['sepay.key' => 'test-only-key', 'sepay.account' => null, 'sepay.bank' => null, 'sepay.holder' => null]);
    $customer = User::factory()->create();
    $url = PaymentAccountResource::getUrl(panel: 'admin');
    $this->actingAs($customer)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk();
    Livewire::test(CreatePaymentAccount::class)->fillForm([
        'bank' => 'VCB', 'gateway' => 'Vietcombank', 'account' => '00123', 'holder' => 'Test Receiver', 'active' => true, 'password' => 'password',
    ])->call('create')->assertHasNoFormErrors();
    $chosen = PaymentAccount::query()->sole();
    $other = PaymentAccount::query()->create(['bank' => 'ACB', 'gateway' => 'ACB', 'account' => '00456', 'holder' => 'Other Receiver', 'active' => true]);
    $base = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $base->update(['price_vnd' => 60000, 'duration_days' => 30, 'is_for_sale' => true]);
    $upgrade = SubscriptionPlan::query()->create(['name' => 'VIP', 'code' => 'vip', 'description' => 'Chi tiết VIP', 'price_vnd' => 129000, 'duration_days' => 30, 'is_for_sale' => true]);
    $expires = now()->addDays(10)->startOfSecond();
    $customer->subscription()->create(['subscription_plan_id' => $base->id, 'expires_at' => $expires]);
    $this->actingAs($customer)->withoutVite()->get('/goi-dich-vu')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('plans.1.purchase_action', 'renew')->where('plans.2.purchase_action', 'upgrade')->where('paymentAccounts.0.account', '00123'));
    $order = $this->postJson('/thanh-toan', ['plan' => $upgrade->id, 'payment_account' => $other->id])
        ->assertOk()->assertJsonPath('amount', 129000)->assertJsonPath('account', '00456')->json();
    $chosen->update(['active' => false]);
    $other->update(['active' => false]);
    $payload = ['id' => 991, 'gateway' => 'ACB', 'accountNumber' => '00456',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'transferAmount' => 129000, 'referenceCode' => 'TEST-991', 'code' => $order['reference']];
    $headers = ['Authorization' => 'Apikey test-only-key'];
    $this->postJson('/webhooks/sepay', [...$payload, 'gateway' => 'Vietcombank', 'id' => 992], $headers)->assertOk();
    $this->getJson('/thanh-toan/'.$order['reference'])->assertOk()->assertJsonPath('status', 'pending');
    $this->postJson('/webhooks/sepay', $payload, $headers)->assertOk();
    $this->getJson('/thanh-toan/'.$order['reference'])->assertOk()->assertJsonPath('status', 'paid');
    expect($customer->subscription()->sole()->expires_at->toISOString())->toBe($expires->copy()->addDays(30)->toISOString());
    $this->postJson('/thanh-toan', ['plan' => $base->id, 'payment_account' => $other->id])->assertUnprocessable();

    $other->update(['active' => true]);
    $renewal = $this->postJson('/thanh-toan', ['plan' => $upgrade->id, 'payment_account' => $other->id])->assertOk()->json();
    $this->postJson('/webhooks/sepay', [...$payload, 'id' => 993, 'referenceCode' => 'TEST-993', 'code' => $renewal['reference']], $headers)->assertOk();
    expect($customer->subscription()->sole()->expires_at->toISOString())->toBe($expires->copy()->addDays(60)->toISOString());
});

it('lets verified admins create and publish a plan with editable content and real entitlements', function (): void {
    $customer = User::factory()->create();
    $url = PlanResource::getUrl(panel: 'admin');
    $createUrl = PlanResource::getUrl('create', panel: 'admin');
    $this->actingAs($customer)->get($url)->assertForbidden();
    $this->get($createUrl)->assertForbidden();
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get($url)->assertOk()->assertSee($createUrl);
    $this->get($createUrl)->assertOk()->assertSee('Lưu gói cước');
    $creator = Livewire::test(CreatePlan::class)->fillForm([
        'name' => 'Gói theo quý', 'code' => 'theo-quy', 'description' => 'Mô tả gói theo quý.',
        'nutrition_csv' => true, 'coach_24h' => 12, 'password' => 'wrong-password',
    ]);
    $creator->call('create')->assertHasFormErrors(['password' => 'current_password']);
    $this->assertDatabaseMissing('subscription_plans', ['code' => 'theo-quy']);
    $creator->fillForm(['password' => 'password'])->call('create')->assertHasNoFormErrors()->assertRedirect($url);
    $plan = SubscriptionPlan::query()->where('code', 'theo-quy')->sole();
    expect($plan->is_for_sale)->toBeFalse();
    expect((int) $plan->entitlements()->where('feature', 'coach_24h')->value('limit_value'))->toBe(12);
    $customer->subscription()->create(['subscription_plan_id' => $plan->id, 'expires_at' => now()->addDays(30)]);
    $editUrl = PlanResource::getUrl('edit', ['record' => $plan], panel: 'admin');
    $this->get($url)->assertSee($editUrl);
    $this->get($editUrl)->assertOk();
    Livewire::test(EditPlan::class, ['record' => $plan->getRouteKey()])->fillForm([
        'is_for_sale' => true, 'price_vnd' => 150000, 'duration_days' => 90, 'coach_24h' => 8, 'password' => 'password',
    ])->call('save')->assertHasNoFormErrors()->assertRedirect($url);
    $this->assertDatabaseHas('admin_audits', ['actor_id' => $admin->id, 'action' => 'plan.created']);
    expect(app(FeatureAccess::class)->limit($customer, 'coach_24h'))->toBe(12);
    $this->actingAs(User::factory()->create())->withoutVite()->get('/goi-dich-vu')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('plans.2.code', 'theo-quy')->where('plans.2.description', 'Mô tả gói theo quý.')
        ->where('plans.2.price_vnd', 150000));
});

it('creates priced orders and activates one entitlement snapshot only after a valid transfer', function (): void {
    config(['sepay.key' => 'test-only-key', 'sepay.bank' => 'VCB', 'sepay.account' => '0010000000', 'sepay.holder' => 'Test Receiver']);
    $user = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 99000, 'duration_days' => 30, 'is_for_sale' => true]);
    $this->actingAs($user)->post('/thanh-toan', ['plan' => $plan->id, 'amount' => 1])->assertRedirect();
    $order = PaymentOrder::query()->sole();
    expect($order->amount)->toBe(99000);
    $plan->update(['price_vnd' => 199000]);
    $this->actingAs(User::factory()->create())->get('/thanh-toan/'.$order->reference)->assertNotFound();
    $this->actingAs($user)->withoutVite()->get('/thanh-toan/'.$order->reference)->assertOk();
    $payload = ['id' => 184, 'gateway' => 'Vietcombank', 'accountNumber' => '0010000000',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'transferAmount' => 99000, 'referenceCode' => 'TEST-184', 'code' => $order->reference];
    $this->postJson('/webhooks/sepay', $payload)->assertUnauthorized();
    $this->postJson('/webhooks/sepay', [...$payload, 'id' => 185, 'referenceCode' => 'TEST-185', 'transferAmount' => 1], ['Authorization' => 'Apikey test-only-key'])->assertOk();
    expect($order->fresh()->status)->toBe('review');
    $this->assertDatabaseEmpty('subscriptions');
    $this->postJson('/webhooks/sepay', $payload, ['Authorization' => 'Apikey test-only-key'])->assertOk()->assertJsonPath('success', true);
    $expiry = $user->subscription()->sole()->expires_at->toISOString();
    $this->postJson('/webhooks/sepay', $payload, ['Authorization' => 'Apikey test-only-key'])->assertOk();
    expect($order->fresh()->status)->toBe('paid')
        ->and($user->subscription()->sole()->expires_at->toISOString())->toBe($expiry)
        ->and(BankTransfer::query()->whereNotNull('payment_order_id')->count())->toBe(1)
        ->and(app(FeatureAccess::class)->limit($user, 'nutrition_csv'))->toBe(1);
});

it('restricts the new operations screens to administrators', function (): void {
    $resource = TransferResource::getUrl(panel: 'admin');
    $this->actingAs(User::factory()->create())->get($resource)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($resource)->assertOk();
    $this->get(SystemStatus::getUrl(panel: 'admin'))->assertOk()->assertSee('Cấu hình thanh toán')
        ->assertSee('Kiểm tra lại')->assertSee('admin-operations.css');
    Livewire::withoutLazyLoading()->test(BusinessTrend::class)->set('filter', 'registrations')->assertOk();
});

it('presents administrative changes with labels and structured before and after values', function (): void {
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Quản trị thử nghiệm']);
    $audit = AdminAudit::query()->create(['actor_id' => $admin->id, 'action' => 'plan.pricing', 'details' => [
        'plan_id' => 2, 'before' => ['price_vnd' => 60000], 'after' => ['price_vnd' => 90000],
    ]]);
    $url = AuditResource::getUrl(panel: 'admin');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($admin)->get($url)->assertOk()->assertSee('Đổi cấu hình bán')->assertSee('Gói dịch vụ #2');
    $this->get(AuditResource::getUrl('view', ['record' => $audit], panel: 'admin'))->assertOk()
        ->assertSee('Trước thay đổi')->assertSee('Sau thay đổi')->assertSee('60.000 ₫')->assertSee('90.000 ₫');
});

it('blocks locked accounts from signing in or using an existing session and audits access changes', function (): void {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create();
    $service = app(UserAdministration::class);
    $service->changeAccess($customer, $admin, 'lock', 'Yêu cầu của chủ tài khoản');
    $this->assertDatabaseHas('admin_audits', ['actor_id' => $admin->id, 'action' => 'user.lock']);
    $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertForbidden();
    $this->assertGuest();
    $this->actingAs($customer->fresh())->get('/dashboard')->assertForbidden();
    $this->assertGuest();

    $service->changeAccess($customer, $admin, 'unlock', 'Đã xác minh lại');
    $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($customer);
});

it('allows an exact verified transfer to be reconciled only once', function (): void {
    config(['sepay.key' => 'test-only-key', 'sepay.bank' => 'VCB', 'sepay.account' => '0010000000', 'sepay.holder' => 'Test Receiver']);
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $plan->update(['price_vnd' => 99000, 'duration_days' => 30, 'is_for_sale' => true]);
    $service = app(PaymentService::class);
    $order = $service->create($customer, $plan->id);
    $payload = ['id' => 723, 'gateway' => 'Vietcombank', 'accountNumber' => '0010000000',
        'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'), 'transferType' => 'in',
        'transferAmount' => 99000, 'referenceCode' => 'TEST-723', 'content' => 'No checkout reference'];
    $this->postJson('/webhooks/sepay', $payload, ['Authorization' => 'Apikey test-only-key'])->assertOk();
    $transfer = BankTransfer::query()->sole();
    expect($transfer->status)->toBe('unmatched');
    $this->assertDatabaseEmpty('subscriptions');
    $reason = 'Đã kiểm tra chứng từ TEST-723';
    expect($service->reconcile($transfer->id, $order->reference, $reason, $admin->id))->toBeTrue();
    expect($transfer->fresh()->payment_order_id)->toBe($order->id);
    $this->assertDatabaseHas('admin_audits', ['actor_id' => $admin->id, 'action' => 'payment.settled']);
    expect(fn () => $service->reconcile($transfer->id, $order->reference, $reason, $admin->id))
        ->toThrow(ValidationException::class);
});
