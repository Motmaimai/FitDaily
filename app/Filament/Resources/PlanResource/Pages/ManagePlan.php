<?php

declare(strict_types=1);

namespace App\Filament\Resources\PlanResource\Pages;

use App\Filament\Resources\PlanResource;
use Filament\Resources\Pages\ListRecords;

final class ManagePlan extends ListRecords
{
    protected static string $resource = PlanResource::class;
}
