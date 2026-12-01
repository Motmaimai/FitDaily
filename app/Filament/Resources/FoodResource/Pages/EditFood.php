<?php

declare(strict_types=1);

namespace App\Filament\Resources\FoodResource\Pages;

use App\Filament\Resources\FoodResource;
use App\Models\Food;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

final class EditFood extends EditRecord
{
    protected static string $resource = FoodResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    private ?array $originalRecipe = null;

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function beforeSave(): void
    {
        Food::query()->lockForUpdate()->findOrFail($this->record->getKey());
        $this->originalRecipe = $this->recipeState();
    }

    protected function afterSave(): void
    {
        if ($this->originalRecipe !== $this->recipeState()) {
            $this->record->recipes()->update(['ingredients_verified' => false]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verifyIngredients')->label('Xác minh thành phần')->requiresConfirmation()
                ->modalDescription('Xác nhận rằng bạn đã lưu và đối chiếu toàn bộ thành phần và chất gây dị ứng trong công thức.')
                ->visible(fn (): bool => $this->record->status === 'verified' && $this->record->basis === 'g'
                    && $this->record->recipes()->where('ingredients_verified', false)->whereHas('ingredients')->exists())
                ->action(fn () => DB::transaction(function (): void {
                    $food = Food::query()->lockForUpdate()->findOrFail($this->record->getKey());
                    if ($food->status === 'verified' && $food->basis === 'g') {
                        $food->recipes()->whereHas('ingredients')->update(['ingredients_verified' => true]);
                    }
                })),
        ];
    }

    private function recipeState(): ?array
    {
        $recipe = $this->record->recipes()->with(['ingredients' => fn ($query) => $query->orderBy('id')])->first();
        if (! $recipe) {
            return null;
        }

        return [
            $recipe->only($recipe->getFillable()),
            $recipe->ingredients->map(fn ($ingredient) => $ingredient->only($ingredient->getFillable()))->all(),
        ];
    }
}
