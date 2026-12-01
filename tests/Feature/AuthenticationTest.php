<?php

declare(strict_types=1);

use App\Jobs\DeliverCustomerNotification;
use App\Models\NotificationDelivery;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('rejects registration with invalid metrics without creating a partial account', function (): void {
    Notification::fake();
    $this->post('/register', [
        'name' => 'Nguyễn An', 'email' => 'an@example.test',
        'password' => 'FitDaily-Test-123', 'password_confirmation' => 'FitDaily-Test-123',
        'age' => 26, 'sex' => 'male', 'height' => 0, 'weight' => 70,
        'activity' => 'sedentary', 'needs_guidance' => false,
    ])->assertSessionHasErrors(['height', 'consent']);
    $this->assertGuest();
    $this->assertDatabaseEmpty('users');
    $this->assertDatabaseEmpty('health_profiles');
    Notification::assertNothingSent();
});

it('registers with a health profile and opens the dashboard', function (): void {
    Notification::fake();
    Queue::fake();
    NotificationSetting::query()->where('key', 'welcome')->update(['enabled' => true]);
    $this->post('/register', [
        'name' => 'Nguyễn An',
        'email' => 'an@example.test',
        'password' => 'FitDaily-Test-123',
        'password_confirmation' => 'FitDaily-Test-123',
        'is_admin' => true,
        'age' => 26, 'sex' => 'male', 'height' => 165, 'weight' => 70,
        'activity' => 'sedentary', 'needs_guidance' => false, 'consent' => true,
    ])->assertRedirect('/dashboard');

    $user = User::query()->sole();
    Queue::assertPushedOn('notifications', DeliverCustomerNotification::class,
        fn (DeliverCustomerNotification $job): bool => $job->event === 'welcome' && $job->userId === $user->id);
    expect($user->is_admin)->toBeFalse();
    expect($user->hasVerifiedEmail())->toBeFalse()->and($user->healthProfileVersions()->count())->toBe(1);
    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->withoutVite()->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Dashboard')->where('profile.goal', 'maintain')->whereType('profile.energy', 'integer'));
    $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]))->assertRedirect();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->withoutVite()->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Dashboard')->where('profile.goal', 'maintain'));
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->get('/')->assertViewHas('page.clearHistory', true);
});

it('allows password reset using an emailed token', function (): void {
    Notification::fake();
    $user = User::factory()->create();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    $notification = Notification::sent($user, ResetPassword::class)->sole();
    $mail = $notification->toMail($user);
    expect(view($mail->view, $mail->viewData)->render())->toContain('/icons/calo-192.png', 'Đặt lại mật khẩu');
    expect($mail->viewData['url'])->toContain($notification->token);
    $mail->send(Mail::mailer());
    expect(NotificationDelivery::query()->where('event', 'reset')->sole()->status)->toBe('sent');

    $this->post('/reset-password', [
        'email' => $user->email,
        'token' => $notification->token,
        'password' => 'FitDaily-New-Password',
        'password_confirmation' => 'FitDaily-New-Password',
    ])->assertSessionHasNoErrors();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'FitDaily-New-Password',
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});
