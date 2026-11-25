<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodCategoryResource\Pages;

use App\Filament\Resources\FoodCategoryResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageCategories extends ManageRecords
{
    protected static string $resource = FoodCategoryResource::class;
}
