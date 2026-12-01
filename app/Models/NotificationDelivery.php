<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

final class NotificationDelivery extends Model
{
    public const STATUSES = [
        'queued' => 'Chờ gửi',
        'sending' => 'Đang gửi',
        'retrying' => 'Chờ thử lại',
        'sent' => 'Đã gửi',
        'failed' => 'Thất bại',
        'skipped' => 'Bỏ qua',
    ];

    public const EVENTS = [
        'welcome' => 'Chào mừng',
        'subscription_started' => 'Kích hoạt gói',
        'subscription_renewed' => 'Gia hạn gói',
        'smtp' => 'Kiểm tra gửi SMTP',
        'telegram' => 'Tin nhắn thử',
        'verify' => 'Xác minh email',
        'reset' => 'Đặt lại mật khẩu',
    ];

    protected $fillable = ['channel', 'event', 'is_test', 'status', 'recipient', 'attempts', 'reason', 'sent_at'];

    protected $casts = ['is_test' => 'boolean', 'sent_at' => 'immutable_datetime'];

    public static function mask(string $channel, ?string $recipient): ?string
    {
        if (blank($recipient)) {
            return null;
        }
        if ($channel === 'email' && str_contains($recipient, '@')) {
            [$local, $domain] = explode('@', $recipient, 2);

            return mb_substr($local, 0, 1).'•••@'.$domain;
        }

        return '•••'.substr($recipient, -2);
    }

    public static function track(string $channel, string $event, ?string $recipient, callable $send, bool $isTest = false): mixed
    {
        $entry = self::query()->create([
            'channel' => $channel, 'event' => $event, 'is_test' => $isTest, 'status' => 'sending',
            'recipient' => self::mask($channel, $recipient), 'attempts' => 1,
        ]);
        try {
            $result = $send();
        } catch (Throwable $exception) {
            $entry->update(['status' => 'failed', 'reason' => 'transport']);
            throw $exception;
        }
        $entry->update($result === null && $channel === 'email'
            ? ['status' => 'skipped', 'reason' => 'suppressed']
            : ['status' => 'sent', 'sent_at' => now()]);

        return $result;
    }
}
