<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodResource\Pages;

use App\Filament\Resources\FoodResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageFoods extends ManageRecords
{
    protected static string $resource = FoodResource::class;
}
