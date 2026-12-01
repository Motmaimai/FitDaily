<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditResource\Pages;

use App\Filament\Resources\AuditResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewAudit extends ViewRecord
{
    protected static string $resource = AuditResource::class;

    protected string $view = 'filament.pages.audit-details';

    public function getTitle(): string
    {
        return AuditResource::activityLabel($this->getRecord()->action);
    }

    protected function getViewData(): array
    {
        return ['sections' => AuditResource::detailSections($this->getRecord())];
    }
}
