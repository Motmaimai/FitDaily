<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RecipeResource\Pages\ManageRecipes;
use App\Models\Food;
use App\Models\Recipe;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class RecipeResource extends Resource
{
    protected static ?string $model = Recipe::class;

    protected static ?string $pluralModelLabel = 'Công thức';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('food_id')->label('Món đã xác minh')->options(fn () => Food::query()->verified()->where('basis', 'g')->orderBy('name')->pluck('name', 'id'))->searchable()->required()->unique(ignoreRecord: true),
            Select::make('meal')->label('Bữa')->options(['breakfast' => 'Sáng', 'lunch' => 'Trưa', 'dinner' => 'Tối', 'afternoon_snack' => 'Bữa phụ'])->required(),
            TextInput::make('portion_grams')->label('Gram mỗi phần')->required()->integer()->minValue(1)->maxValue(5000),
            TextInput::make('prep_minutes')->label('Phút chuẩn bị')->required()->integer()->minValue(0)->maxValue(720),
            TextInput::make('cook_minutes')->label('Phút nấu')->integer()->minValue(0)->maxValue(720),
            TextInput::make('serves')->label('Số phần của công thức')->integer()->minValue(1)->maxValue(100),
            Select::make('meal_role')->label('Vai trò')->options(['main' => 'Món chính', 'side' => 'Món phụ'])->required()->default('main'),
            TextInput::make('cost_vnd')->label('Chi phí dự kiến (₫)')->integer()->minValue(0)->maxValue(10000000),
            Select::make('allergens')->label('Chất gây dị ứng đã biết')->multiple()->options(Recipe::ALLERGENS)->default([]),
            Toggle::make('vegetarian')->label('Phù hợp ăn chay'),
            Textarea::make('instructions')->label('Hướng dẫn')->required()->maxLength(4000)->columnSpanFull(),
            Repeater::make('ingredients')->label('Nguyên liệu')->relationship()->minItems(1)->maxItems(30)->schema([
                TextInput::make('name')->label('Tên')->required()->maxLength(140),
                TextInput::make('amount')->label('Lượng')->required()->numeric()->minValue(0.01)->maxValue(5000),
                Select::make('unit')->label('Đơn vị')->options(['g' => 'Gram', 'ml' => 'Milliliter', 'qua' => 'Quả', 'goi' => 'Gói'])->required(),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('food.name')->label('Món')->searchable(),
            TextColumn::make('meal')->label('Bữa'),
            TextColumn::make('prep_minutes')->label('Phút chuẩn bị'),
            TextColumn::make('ingredients_verified')->label('Thành phần')->formatStateUsing(fn ($state) => $state ? 'Đã xác minh' : 'Chờ xác minh')->badge(),
        ])->recordActions([
            EditAction::make()->databaseTransaction()->mutateDataUsing(fn (array $data): array => [...$data, 'ingredients_verified' => false]),
            Action::make('verifyIngredients')->label('Xác minh thành phần')->requiresConfirmation()
                ->modalDescription('Xác nhận rằng bạn đã đối chiếu toàn bộ thành phần và các chất gây dị ứng của công thức này.')
                ->visible(fn (Recipe $record): bool => ! $record->ingredients_verified && $record->ingredients()->exists())
                ->action(fn (Recipe $record) => $record->update(['ingredients_verified' => true])),
        ])->headerActions([CreateAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRecipes::route('/')];
    }
}
