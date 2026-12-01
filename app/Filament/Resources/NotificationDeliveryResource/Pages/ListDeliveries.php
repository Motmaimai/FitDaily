<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotificationDeliveryResource\Pages;

use App\Filament\Resources\NotificationDeliveryResource;
use App\Filament\Resources\NotificationSettingResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListDeliveries extends ListRecords
{
    protected static string $resource = NotificationDeliveryResource::class;

    public function channel(): string
    {
        return 'email';
    }

    public function getTitle(): string
    {
        return $this->channel() === 'email' ? 'Lịch sử gửi email' : 'Lịch sử gửi Telegram';
    }

    public function getSubheading(): string
    {
        return $this->channel() === 'email'
            ? 'Đã gửi nghĩa là máy chủ gửi mail đã chấp nhận email.'
            : 'Đã gửi nghĩa là Telegram đã chấp nhận tin nhắn.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')->label('Cấu hình')->icon('heroicon-o-cog-6-tooth')
                ->url(NotificationSettingResource::getUrl($this->channel() === 'email' ? 'smtp' : 'telegram')),
        ];
    }
}
