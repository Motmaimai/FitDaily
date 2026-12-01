<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotificationSettingResource\Pages;

use App\Models\NotificationSetting;

final class EditSmtp extends EditSetting
{
    public function mount(int|string $record = ''): void
    {
        parent::mount(NotificationSetting::query()->where('key', 'smtp')->sole()->getKey());
    }
}
