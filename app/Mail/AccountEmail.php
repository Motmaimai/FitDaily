<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domain\Notifications\EmailDelivery;
use App\Models\NotificationDelivery;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Transport\LogTransport;
use RuntimeException;
use Throwable;

final class AccountEmail extends Mailable
{
    public function __construct(private string $event, private string $recipient, string $name, string $url)
    {
        $message = EmailDelivery::message($event, $name, ['url' => $url]);
        $this->to($recipient)->subject($message['subject'])->view('mail.branded', $message['data']);
    }

    public function send($mailer)
    {
        try {
            $transportMailer = $mailer instanceof Factory ? $mailer->mailer($this->mailer) : $mailer;

            return NotificationDelivery::track('email', $this->event, $this->recipient, function () use ($transportMailer) {
                $sent = parent::send($transportMailer);

                return $transportMailer->getSymfonyTransport() instanceof LogTransport ? null : $sent;
            });
        } catch (Throwable) {
            throw new RuntimeException('Account email delivery failed.');
        }
    }
}
