<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodResource\Pages;

use App\Filament\Resources\FoodResource;
use Filament\Resources\Pages\ListRecords;

final class ManageFoods extends ListRecords
{
    protected static string $resource = FoodResource::class;
}
