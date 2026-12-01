<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Models\Recipe;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

final class FoodRecipeFields
{
    public static function schema(): array
    {
        return [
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
            Repeater::make('ingredients')->label('Nguyên liệu')->relationship()->required()->minItems(1)->maxItems(30)->schema([
                TextInput::make('name')->label('Tên')->required()->maxLength(140),
                TextInput::make('amount')->label('Lượng')->required()->numeric()->minValue(0.01)->maxValue(5000),
                Select::make('unit')->label('Đơn vị')->options(['g' => 'Gram', 'ml' => 'Milliliter', 'qua' => 'Quả', 'goi' => 'Gói'])->required(),
            ])->columns(3)->columnSpanFull(),
        ];
    }
}
