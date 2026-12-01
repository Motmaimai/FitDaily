<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class NotificationSetting extends Model
{
    public const TEMPLATES = [
        'welcome' => 'Chào mừng bạn đến với Calo Mỗi Ngày',
        'subscription_started' => 'Gói {plan} đã được kích hoạt',
        'subscription_renewed' => 'Gia hạn gói {plan} thành công',
    ];

    protected $fillable = ['key', 'enabled', 'subject', 'body', 'token', 'chat_id', 'connection'];

    protected $hidden = ['token'];

    protected $casts = ['enabled' => 'boolean', 'token' => 'encrypted', 'connection' => 'array'];

    public function label(): string
    {
        return match ($this->key) {
            'welcome' => 'Email chào mừng',
            'subscription_started' => 'Email kích hoạt gói',
            'subscription_renewed' => 'Email gia hạn gói',
            'telegram' => 'Telegram quản trị',
            'smtp' => 'Cấu hình SMTP',
        };
    }
}
