<?php

declare(strict_types=1);

use App\Domain\FoodScan\MealScans;
use App\Domain\Nutrition\NutritionCoach;
use App\Domain\Nutrition\SubscriptionService;
use App\Filament\Resources\AiProviderResource;
use App\Filament\Resources\AiProviderResource\Pages\EditSetting;
use App\Filament\Resources\NotificationDeliveryResource;
use App\Filament\Resources\NotificationDeliveryResource\Pages\ListDeliveries;
use App\Filament\Resources\NotificationDeliveryResource\Pages\ListTelegramDeliveries;
use App\Filament\Resources\NotificationSettingResource;
use App\Filament\Resources\NotificationSettingResource\Pages\EditSetting as EditNotificationSetting;
use App\Filament\Resources\NotificationSettingResource\Pages\EditSmtp;
use App\Filament\Resources\NotificationSettingResource\Pages\EditTelegram;
use App\Filament\Resources\NotificationSettingResource\Pages\ListSettings;
use App\Jobs\DeliverCustomerNotification;
use App\Models\AiProviderProfile;
use App\Models\NotificationDelivery;
use App\Models\NotificationSetting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

uses(RefreshDatabase::class);

it('separates SMTP and Telegram from the email table and keeps SMTP credentials encrypted', function (): void {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $smtp = NotificationSetting::query()->where('key', 'smtp')->sole();
    $telegram = NotificationSetting::query()->where('key', 'telegram')->sole();
    $this->get(NotificationSettingResource::getUrl('smtp', panel: 'admin'))->assertOk()->assertSee('Máy chủ SMTP');
    $this->get(NotificationSettingResource::getUrl('telegram', panel: 'admin'))->assertOk()->assertSee('Gửi tin nhắn thử');
    Livewire::test(ListSettings::class)->assertCanNotSeeTableRecords([$smtp, $telegram]);

    Livewire::test(EditSmtp::class)->fillForm(['connection' => [
        'host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'starttls',
        'username' => 'sample-user', 'from_address' => 'mailer@example.test', 'from_name' => 'Calo Mỗi Ngày',
    ], 'token' => 'smtp-test-secret', 'password' => 'password'])->call('save')->assertHasNoFormErrors();
    expect($smtp->fresh()->connection['host'])->toBe('smtp.example.test');
    expect(DB::table('notification_settings')->where('id', $smtp->id)->value('token'))->not->toBe('smtp-test-secret');
    Livewire::test(EditSmtp::class)->assertFormSet(['token' => null])->assertDontSee('smtp-test-secret');

    $transport = Mockery::mock(EsmtpTransport::class);
    $transport->shouldReceive('setRequireTls')->once()->with(true);
    $transport->shouldReceive('start')->once();
    $transport->shouldReceive('stop')->once();
    $mailer = Mockery::mock(Mailer::class);
    $mailer->shouldReceive('getSymfonyTransport')->twice()->andReturn($transport);
    Mail::shouldReceive('build')->once()->withArgs(fn (array $config): bool => $config['host'] === 'smtp.example.test'
        && $config['password'] === 'smtp-test-secret' && $config['scheme'] === 'smtp')->andReturn($mailer);
    Livewire::test(EditSmtp::class)->callAction('checkConnection')->assertNotified('Kết nối thành công');
});

it('previews and sends a sample template and checks Telegram without posting a message', function (): void {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);
    $this->get(NotificationSettingResource::getUrl(panel: 'admin'))->assertOk();
    $welcome = NotificationSetting::query()->where('key', 'welcome')->sole();
    $this->get(NotificationSettingResource::getUrl('edit', ['record' => $welcome], panel: 'admin'))->assertForbidden();
    $preview = TestAction::make('previewTemplate')->table($welcome);
    $editor = Livewire::test(ListSettings::class)->mountAction($preview)->assertActionMounted($preview);
    expect($editor->instance()->getMountedAction()->getModalContent()->render())->toContain('Chào Nguyễn Minh');
    $editor->unmountAction()->mountAction(TestAction::make('sendTest')->table($welcome))
        ->fillForm(['recipient' => $admin->email])->callMountedAction()->assertHasNoActionErrors();
    $email = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($email->getHtmlBody())->toContain('Chào Nguyễn Minh', '/icons/calo-192.png', config('brand.url').'/dashboard');
    $delivery = NotificationDelivery::query()->sole();
    expect($delivery->status)->toBe('sent')->and($delivery->is_test)->toBeTrue()
        ->and($delivery->recipient)->not->toBe($admin->email);

    NotificationSetting::query()->where('key', 'telegram')->sole()->update(['token' => '123:fake', 'chat_id' => '-12345']);
    Http::preventStrayRequests();
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true])]);
    Livewire::test(EditTelegram::class)->callAction('checkConnection')->assertNotified('Kết nối thành công');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/getChat') && $request['chat_id'] === '-12345');
    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/sendMessage'));
    expect(NotificationDelivery::query()->count())->toBe(1);
});

it('uses the consented provider and stored model even when priority changes', function (): void {
    Queue::fake();
    Http::preventStrayRequests();
    $profile = AiProviderProfile::query()->create(['name' => 'Gemini test', 'provider' => 'gemini', 'model' => 'gemini-test',
        'api_key' => 'gemini-secret', 'priority' => 10, 'enabled' => true, 'input_price' => 1, 'output_price' => 2]);
    expect(DB::table('ai_provider_profiles')->where('id', $profile->id)->value('api_key'))->not->toBe('gemini-secret');
    $user = User::factory()->create();
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    $user->subscription()->create(['subscription_plan_id' => $plan->id, 'expires_at' => now()->addDay(),
        'entitlements_snapshot' => ['scan_monthly' => 2]]);
    $image = fn () => UploadedFile::fake()->createWithContent('meal.webp', file_get_contents(public_path('images/vietnamese-meal-640.webp')));
    $url = '/phan-tich-bua-an';
    $this->actingAs($user)->postJson($url, ['key' => (string) Str::uuid(), 'image' => $image(), 'consent' => true, 'provider' => 'openai'])
        ->assertUnprocessable()->assertJsonValidationErrors('consent');
    $service = app(MealScans::class);
    $scan = $service->submit($user, $image(), (string) Str::uuid(), 'gemini');
    AiProviderProfile::query()->create(['name' => 'OpenAI test', 'provider' => 'openai', 'model' => 'openai-test',
        'api_key' => 'openai-secret', 'priority' => 1, 'enabled' => true]);
    Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
        'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"is_food":false}']]]]],
        'usageMetadata' => ['promptTokenCount' => 20, 'candidatesTokenCount' => 10, 'thoughtsTokenCount' => 5],
    ])]);
    $service->process($scan->id);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/gemini-test:generateContent')
        && $request->hasHeader('x-goog-api-key', 'gemini-secret'));
    expect($scan->fresh()->status)->toBe('non_food')->and($scan->fresh()->estimated_cost_microusd)->toBe(50);
    Http::fake(['https://api.openai.com/v1/responses' => Http::response([
        'output' => [['content' => [['type' => 'output_text', 'text' => '{"ids":["routine"]}']]]],
    ])]);
    expect(app(NutritionCoach::class)->respond('habits', true)['ai_selected'])->toBeTrue();
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
        && $request['model'] === 'openai-test' && $request->hasHeader('Authorization', 'Bearer openai-secret'));
});

it('does not hydrate stored API keys and restricts settings to administrators', function (): void {
    $profile = AiProviderProfile::query()->create(['name' => 'Test', 'provider' => 'gemini', 'model' => 'test', 'api_key' => 'gemini-secret']);
    $this->actingAs(User::factory()->create())->get(AiProviderResource::getUrl(panel: 'admin'))->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->get(NotificationSettingResource::getUrl(panel: 'admin'))->assertOk();
    Livewire::test(EditSetting::class, ['record' => $profile->getRouteKey()])
        ->assertFormSet(['api_key' => null])->assertDontSee('gemini-secret')
        ->fillForm(['priority' => 1, 'password' => 'password'])
        ->call('save')->assertHasNoFormErrors();
    expect($profile->fresh()->api_key)->toBe('gemini-secret');
    $telegram = NotificationSetting::query()->where('key', 'telegram')->sole();
    Livewire::test(EditNotificationSetting::class, ['record' => $telegram->getRouteKey()])
        ->fillForm(['chat_id' => '-12345', 'token' => '123:fake-secret', 'enabled' => true, 'password' => 'password'])
        ->call('save')->assertHasNoFormErrors();
    expect($telegram->fresh()->enabled)->toBeTrue();
    expect(DB::table('notification_settings')->where('id', $telegram->id)->value('token'))->not->toBe('123:fake-secret');
});

it('queues activation and renewal separately and renders customer and admin messages', function (): void {
    Queue::fake();
    $user = User::factory()->create(['name' => 'Linh']);
    $plan = SubscriptionPlan::query()->where('code', 'premium')->sole();
    NotificationSetting::query()->whereIn('key', ['subscription_started', 'subscription_renewed'])->update(['enabled' => true]);
    NotificationSetting::query()->where('key', 'telegram')->sole()->update([
        'enabled' => true, 'token' => '123:fake-token', 'chat_id' => '-12345',
    ]);
    $subscriptions = app(SubscriptionService::class);
    $subscriptions->grant($user, $plan, 30, []);
    $subscriptions->grant($user, $plan, 30, []);
    Queue::assertPushed(DeliverCustomerNotification::class, 4);
    expect(NotificationDelivery::query()->where('status', 'queued')->count())->toBe(4);
    Queue::assertPushed(DeliverCustomerNotification::class, fn ($job) => $job->event === 'subscription_started' && $job->channel === 'subscription_started');
    $jobs = Queue::pushed(DeliverCustomerNotification::class, fn ($job) => $job->event === 'subscription_renewed');
    Http::preventStrayRequests();
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true])]);
    foreach ($jobs as $job) {
        $job->handle();
    }
    expect(NotificationDelivery::query()->where('status', 'sent')->count())->toBe(2);
    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === '-12345'
        && str_contains($request['text'], 'Đã gia hạn gói') && ! str_contains($request['text'], $user->email));
    $transport = app('mailer')->getSymfonyTransport();
    expect($transport)->toBeInstanceOf(ArrayTransport::class);
    $email = $transport->messages()->sole()->getOriginalMessage();
    expect($email->getSubject())->toBe('Gia hạn gói Premium thành công');
    expect($email->getHtmlBody())->toContain('Chào Linh', 'Premium', config('brand.url').'/goi-dich-vu');
});

it('shows channel-specific history and records queue retry and terminal failure', function (): void {
    $email = NotificationDelivery::query()->create(['channel' => 'email', 'event' => 'welcome', 'status' => 'queued']);
    $telegram = NotificationDelivery::query()->create(['channel' => 'telegram', 'event' => 'welcome', 'status' => 'queued']);
    $user = User::factory()->create();
    NotificationSetting::query()->where('key', 'telegram')->sole()->update([
        'enabled' => true, 'token' => '123:fake', 'chat_id' => '-12345',
    ]);
    Http::preventStrayRequests();
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => false], 500)]);
    $job = new DeliverCustomerNotification($user->id, 'welcome', 'telegram', deliveryId: $telegram->id);
    expect(fn () => $job->handle())->toThrow(RuntimeException::class, 'Customer notification delivery failed.');
    expect($telegram->fresh()->status)->toBe('retrying')->and($telegram->fresh()->attempts)->toBe(1);
    $job->failed();
    expect($telegram->fresh()->status)->toBe('failed');

    $url = NotificationDeliveryResource::getUrl(panel: 'admin');
    $this->actingAs($user)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk();
    Livewire::test(ListDeliveries::class)->assertCanSeeTableRecords([$email])->assertCanNotSeeTableRecords([$telegram]);
    Livewire::test(ListTelegramDeliveries::class)->assertCanSeeTableRecords([$telegram])->assertCanNotSeeTableRecords([$email]);
});
