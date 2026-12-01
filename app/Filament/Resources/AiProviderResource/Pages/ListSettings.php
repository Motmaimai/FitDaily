<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiProviderResource\Pages;

use App\Filament\Resources\AiProviderResource;
use Filament\Resources\Pages\ListRecords;

final class ListSettings extends ListRecords
{
    protected static string $resource = AiProviderResource::class;
}
