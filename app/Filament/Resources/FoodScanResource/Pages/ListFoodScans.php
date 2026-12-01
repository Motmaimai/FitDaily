<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodScanResource\Pages;

use App\Filament\Resources\FoodScanResource;
use App\Filament\Widgets\ScanOperationsOverview;
use Filament\Resources\Pages\ListRecords;

final class ListFoodScans extends ListRecords
{
    protected static string $resource = FoodScanResource::class;

    protected function getHeaderWidgets(): array
    {
        return [ScanOperationsOverview::class];
    }
}
