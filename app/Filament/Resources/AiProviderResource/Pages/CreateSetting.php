<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiProviderResource\Pages;

use App\Filament\Resources\AiProviderResource;
use App\Models\AdminAudit;
use Filament\Resources\Pages\CreateRecord;

final class CreateSetting extends CreateRecord
{
    protected static string $resource = AiProviderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function afterCreate(): void
    {
        AdminAudit::record('ai_provider.created', ['id' => $this->getRecord()->getKey()], auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('index');
    }
}
