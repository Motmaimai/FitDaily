<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotificationDeliveryResource\Pages;

final class ListTelegramDeliveries extends ListDeliveries
{
    public function channel(): string
    {
        return 'telegram';
    }
}
