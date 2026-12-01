<?php

declare(strict_types=1);

namespace App\Filament\Resources\AffiliateResource\Pages;

use App\Filament\Resources\AffiliateResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageAffiliate extends ManageRecords
{
    protected static string $resource = AffiliateResource::class;
}
