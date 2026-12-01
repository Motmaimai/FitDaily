<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Notifications\EmailDelivery;
use App\Domain\Notifications\TelegramDelivery;
use App\Models\NotificationDelivery;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

final class DeliverCustomerNotification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public array $backoff = [30, 120];

    public ?int $deliveryId = null;

    public function __construct(public int $userId, public string $event, public string $channel, public array $context = [], ?int $deliveryId = null)
    {
        $this->deliveryId = $deliveryId;
    }

    public static function dispatchEvent(int $userId, string $event, array $context = []): void
    {
        $enabled = NotificationSetting::query()->whereIn('key', [$event, 'telegram'])->where('enabled', true)->pluck('key');
        $queueConnection = config('queue.connections.'.config('queue.default'));
        $transactionalQueue = ($queueConnection['driver'] ?? null) === 'database'
            && ($queueConnection['connection'] ?? config('database.default')) === config('database.default');
        foreach ($enabled as $channel) {
            $delivery = NotificationDelivery::query()->create([
                'channel' => $channel === 'telegram' ? 'telegram' : 'email', 'event' => $event, 'status' => 'queued',
            ]);
            $job = self::dispatch($userId, $event, $channel, $context, $delivery->id)->onQueue('notifications');
            // A job in the same database becomes visible to the worker when the business transaction commits.
            $transactionalQueue ? $job->beforeCommit() : $job->afterCommit();
        }
    }

    public function handle(): void
    {
        $delivery = $this->deliveryId ? NotificationDelivery::query()->find($this->deliveryId) : null;
        if ($delivery && in_array($delivery->status, ['sent', 'skipped'], true)) {
            return;
        }
        try {
            $user = User::query()->find($this->userId);
            $settings = NotificationSetting::query()->where('key', $this->channel)->where('enabled', true)->first();
            if (! $user || ! $settings) {
                $delivery?->update(['status' => 'skipped', 'reason' => 'inactive']);

                return;
            }
            $telegram = $this->channel === 'telegram';
            $delivery?->increment('attempts', 1, ['status' => 'sending', 'reason' => null,
                'recipient' => NotificationDelivery::mask($telegram ? 'telegram' : 'email', $telegram ? $settings->chat_id : $user->email)]);
            $accepted = $telegram
                ? $this->sendTelegram($settings)
                : app(EmailDelivery::class)->send($user->email, EmailDelivery::render($settings, $user->name, $this->context)) !== null;
            $delivery?->update($accepted ? ['status' => 'sent', 'sent_at' => now()] : ['status' => 'skipped', 'reason' => 'suppressed']);
        } catch (Throwable) {
            // Transport errors can include credentials, addresses or message content.
            $delivery?->update(['status' => 'retrying', 'reason' => 'transport']);
            throw new RuntimeException('Customer notification delivery failed.');
        }
    }

    public function failed(): void
    {
        if ($this->deliveryId) {
            NotificationDelivery::query()->whereKey($this->deliveryId)->whereNotIn('status', ['sent', 'skipped'])
                ->update(['status' => 'failed', 'reason' => 'transport']);
        }
    }

    private function sendTelegram(NotificationSetting $settings): bool
    {
        $event = match ($this->event) {
            'welcome' => 'Có tài khoản mới',
            'subscription_started' => 'Đã kích hoạt gói',
            'subscription_renewed' => 'Đã gia hạn gói',
        };
        $text = "Calo Mỗi Ngày · {$event}\nID khách hàng: {$this->userId}";
        if ($this->event !== 'welcome') {
            $text .= "\nGói: {$this->context['plan']}\nHết hạn: {$this->context['expires_at']}";
        }
        app(TelegramDelivery::class)->send($settings, $text);

        return true;
    }
}
