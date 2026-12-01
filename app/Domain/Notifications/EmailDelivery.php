<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Models\NotificationSetting;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\Message;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class EmailDelivery
{
    public static function render(NotificationSetting $template, string $name, array $context = []): array
    {
        return self::message($template->key, $name, $context);
    }

    public static function message(string $key, string $name, array $context = []): array
    {
        $site = rtrim(config('brand.url'), '/');
        $plan = $context['plan'] ?? '';
        $expires = $context['expires_at'] ?? '';
        [$subject, $eyebrow, $title, $intro, $button, $url] = match ($key) {
            'welcome' => ['Chào mừng bạn đến với Calo Mỗi Ngày', 'Tài khoản mới', 'Chào mừng bạn!',
                'Tài khoản của bạn đã sẵn sàng. Hoàn thiện hồ sơ để nhận gợi ý món ăn phù hợp với thể trạng và sở thích.',
                'Mở trang chủ của tôi', $site.'/dashboard'],
            'subscription_started' => ["Gói {$plan} đã được kích hoạt", 'Gói dịch vụ', 'Đã kích hoạt gói',
                'Bạn đã có thể sử dụng các quyền lợi của gói vừa đăng ký.', 'Xem gói dịch vụ', $site.'/goi-dich-vu'],
            'subscription_renewed' => ["Gia hạn gói {$plan} thành công", 'Gói dịch vụ', 'Gia hạn thành công',
                'Thời hạn gói của bạn đã được cập nhật. Bạn có thể tiếp tục sử dụng các quyền lợi trong tài khoản.',
                'Xem thời hạn gói', $site.'/goi-dich-vu'],
            'smtp' => ['Calo Mỗi Ngày · Kiểm tra gửi email', 'Kiểm tra SMTP', 'Email thử đã được gửi',
                'Email này được gửi từ trang cấu hình SMTP của Calo Mỗi Ngày.', 'Mở website', $site],
            'verify' => ['Xác minh địa chỉ email', 'Bảo mật tài khoản', 'Xác minh email của bạn',
                'Xác minh địa chỉ email để hoàn tất thiết lập tài khoản Calo Mỗi Ngày.',
                'Xác minh email', $context['url']],
            'reset' => ['Đặt lại mật khẩu', 'Bảo mật tài khoản', 'Đặt lại mật khẩu của bạn',
                'Chúng tôi nhận được yêu cầu đặt lại mật khẩu. Nếu bạn không yêu cầu, hãy bỏ qua email này.',
                'Đặt lại mật khẩu', $context['url']],
        };

        return ['subject' => preg_replace('/[\r\n]+/', ' ', $subject),
            'data' => compact('site', 'name', 'plan', 'expires', 'eyebrow', 'title', 'intro', 'button', 'url')];
    }

    public function send(string $recipient, array $message, bool $useSavedSmtp = false): ?SentMessage
    {
        $settings = NotificationSetting::query()->where('key', 'smtp')->sole();
        if ($useSavedSmtp || $settings->enabled) {
            $mailer = $this->smtpMailer($settings);
            $from = $settings->connection;
        } else {
            $config = config('mail.mailers.'.config('mail.default'));
            if (($config['transport'] ?? null) === 'log' || in_array('log', $config['mailers'] ?? [], true)) {
                throw new RuntimeException('Delivery requires an outbound mail transport.');
            }
            $mailer = Mail::mailer();
            $from = null;
        }

        return $mailer->send('mail.branded', $message['data'], function (Message $email) use ($recipient, $message, $from): void {
            $email->to($recipient)->subject($message['subject']);
            if ($from) {
                $email->from($from['from_address'], $from['from_name']);
            }
        });
    }

    public function check(): void
    {
        $transport = $this->smtpMailer(NotificationSetting::query()->where('key', 'smtp')->sole())->getSymfonyTransport();
        try {
            $transport->start();
        } finally {
            $transport->stop();
        }
    }

    private function smtpMailer(NotificationSetting $settings): Mailer
    {
        $data = $settings->connection;
        if (! $data) {
            throw new RuntimeException('Save an SMTP configuration first.');
        }
        $mailer = Mail::build([
            'transport' => 'smtp', 'scheme' => $data['encryption'] === 'smtps' ? 'smtps' : 'smtp',
            'host' => $data['host'], 'port' => $data['port'], 'username' => $data['username'] ?? null,
            'password' => $settings->token, 'timeout' => 8,
        ]);
        $transport = $mailer->getSymfonyTransport();
        if (! $transport instanceof EsmtpTransport) {
            throw new RuntimeException('Invalid SMTP transport.');
        }
        $transport->setRequireTls(true);

        return $mailer;
    }
}
