<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class TelegramDelivery
{
    public function check(NotificationSetting $settings): void
    {
        $this->request($settings, 'getMe', []);
        $this->request($settings, 'getChat', ['chat_id' => $settings->chat_id]);
    }

    public function send(NotificationSetting $settings, string $text): void
    {
        $this->request($settings, 'sendMessage', ['chat_id' => $settings->chat_id, 'text' => $text]);
    }

    private function request(NotificationSetting $settings, string $method, array $payload): void
    {
        if (blank($settings->token) || blank($settings->chat_id)) {
            throw new RuntimeException('Save a bot token and Chat ID first.');
        }
        $reply = Http::connectTimeout(4)->timeout(8)->withoutRedirecting()
            ->post('https://api.telegram.org/bot'.$settings->token.'/'.$method, $payload);
        if (! $reply->successful() || $reply->json('ok') !== true) {
            throw new RuntimeException('Telegram rejected the request.');
        }
    }
}
