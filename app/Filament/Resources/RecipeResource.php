<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RecipeResource\Pages\ManageRecipes;
use App\Models\Recipe;
use Filament\Resources\Resource;

final class RecipeResource extends Resource
{
    protected static ?string $model = Recipe::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return ['index' => ManageRecipes::route('/')];
    }
}
