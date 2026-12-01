<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiProviderResource\Pages;

use App\Filament\Resources\AiProviderResource;
use App\Models\AdminAudit;
use Filament\Resources\Pages\EditRecord;

final class EditSetting extends EditRecord
{
    protected static string $resource = AiProviderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['api_key']);

        return $data;
    }

    protected function afterSave(): void
    {
        AdminAudit::record('ai_provider.updated', ['id' => $this->getRecord()->getKey()], auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('index');
    }
}
