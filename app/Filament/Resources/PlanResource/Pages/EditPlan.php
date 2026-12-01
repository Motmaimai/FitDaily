<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanResource\Pages;

use App\Domain\FoodScan\MealScans;
use App\Domain\Payments\PlanPricing;
use App\Filament\Resources\PlanResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditPlan extends EditRecord
{
    protected static string $resource = PlanResource::class;

    protected static ?string $title = 'Chỉnh sửa gói cước';

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...$data,
            ...$this->getRecord()->entitlements()->whereIn('feature', ['nutrition_csv', 'coach_24h', ...MealScans::RIGHTS])
                ->pluck('limit_value', 'feature')->all(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PlanPricing::class)->save($record, $data, auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('index');
    }
}
