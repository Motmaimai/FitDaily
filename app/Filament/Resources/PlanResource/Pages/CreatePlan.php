<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanResource\Pages;

use App\Domain\Payments\PlanPricing;
use App\Filament\Resources\PlanResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreatePlan extends CreateRecord
{
    protected static string $resource = PlanResource::class;

    protected static ?string $title = 'Thêm gói cước';

    protected static bool $canCreateAnother = false;

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Lưu gói cước');
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(PlanPricing::class)->save(null, $data, auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('index');
    }
}
