<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\AffiliateResource\Pages\ManageAffiliate;
use App\Models\FoodAffiliateProduct;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class AffiliateResource extends Resource
{
    protected static ?string $model = FoodAffiliateProduct::class;

    protected static ?string $modelLabel = 'Sản phẩm affiliate';

    protected static ?string $pluralModelLabel = 'Sản phẩm affiliate';

    protected static string|\UnitEnum|null $navigationGroup = 'Tiếp thị';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên sản phẩm')->searchable(),
            TextColumn::make('food.name')->label('Món ăn'),
            TextColumn::make('platform')->label('Nền tảng')->formatStateUsing(fn (string $state): string => FoodAffiliateProduct::PLATFORMS[$state] ?? $state),
            TextColumn::make('click_count')->label('Lượt mở')->sortable(),
        ])->recordActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAffiliate::route('/')];
    }
}
