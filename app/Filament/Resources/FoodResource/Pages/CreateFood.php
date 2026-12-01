<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodResource\Pages;

use App\Filament\Resources\FoodResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateFood extends CreateRecord
{
    protected static string $resource = FoodResource::class;

    protected static ?string $title = 'Thêm món ăn';

    protected ?bool $hasDatabaseTransactions = true;

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Lưu món ăn');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $base = rtrim(substr(Str::slug($data['name'], '-', 'vi'), 0, 127), '-') ?: 'mon-an';
        if (str_starts_with($base, 'fitdaily-demo-') || $base === 'fitdaily-demo') {
            $base = rtrim('mon-'.substr($base, 0, 123), '-');
        }

        for ($attempt = 1; ; $attempt++) {
            $data['slug'] = $base.'-'.bin2hex(random_bytes(6));
            try {
                return DB::transaction(fn () => parent::handleRecordCreation($data));
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 3 || ! Str::contains($exception->getMessage(), ['foods_slug_unique', 'foods.slug'])) {
                    throw $exception;
                }
            }
        }
    }
}
