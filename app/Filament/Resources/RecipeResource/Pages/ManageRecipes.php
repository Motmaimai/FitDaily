<?php

declare(strict_types=1);

namespace App\Filament\Resources\RecipeResource\Pages;

use App\Filament\Resources\FoodResource;
use App\Filament\Resources\RecipeResource;
use Filament\Resources\Pages\ListRecords;

final class ManageRecipes extends ListRecords
{
    protected static string $resource = RecipeResource::class;

    public function mount(): void
    {
        parent::mount();

        $this->redirect(FoodResource::getUrl());
    }
}
