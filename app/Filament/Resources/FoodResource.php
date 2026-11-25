<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FoodResource\Pages\ManageFoods;
use App\Models\Food;
use App\Models\FoodAffiliateProduct;
use App\Models\FoodCategory;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

final class FoodResource extends Resource
{
    protected static ?string $model = Food::class;

    protected static ?string $modelLabel = 'món ăn';

    protected static ?string $pluralModelLabel = 'Kho món ăn';

    public static function form(Schema $schema): Schema
    {
        $labels = ['energy' => 'Năng lượng (kcal)', 'protein' => 'Đạm (g)', 'carbs' => 'Carbohydrate (g)',
            'fat' => 'Chất béo (g)', 'fiber' => 'Chất xơ (g)', 'sugar' => 'Đường (g)',
            'added_sugar' => 'Đường bổ sung (g)', 'sodium' => 'Natri (mg)'];

        return $schema->components([
            TextInput::make('name')->label('Tên món')->required()->maxLength(140),
            TextInput::make('slug')->label('Đường dẫn')->required()->maxLength(140)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->rule(Rule::notIn(Food::RESERVED_SLUGS))->unique(ignoreRecord: true),
            Select::make('food_category_id')->label('Nhóm')->options(fn () => FoodCategory::query()->orderBy('name')->pluck('name', 'id')),
            Select::make('kind')->label('Loại')->options(['dish' => 'Món chế biến', 'ingredient' => 'Nguyên liệu', 'packaged' => 'Đóng gói'])->required()->default('dish'),
            Select::make('basis')->label('Đơn vị trên 100')->options(['g' => 'Gram', 'ml' => 'Milliliter'])->required()->default('g'),
            Select::make('status')->label('Trạng thái')->options(['draft' => 'Bản nháp', 'verified' => 'Đã xác minh'])->required()->default('draft')->live(),
            TextInput::make('source_label')->label('Tên nguồn')->maxLength(255)->required(fn (Get $get) => $get('status') === 'verified'),
            TextInput::make('source_url')->label('Liên kết nguồn')->rule('url:http,https')->maxLength(255)->required(fn (Get $get) => $get('status') === 'verified'),
            TextInput::make('barcode')->label('Mã vạch')->maxLength(32)->regex('/^[0-9]+$/')->unique(ignoreRecord: true),
            Textarea::make('description')->label('Mô tả')->maxLength(4000)->columnSpanFull(),
            FileUpload::make('image_path')->label('Ảnh món')->disk('public')->directory('food-images')->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->preventFilePathTampering(),
            Select::make('meal_types')->label('Bữa phù hợp')->multiple()->options(['breakfast' => 'Sáng', 'lunch' => 'Trưa', 'dinner' => 'Tối']),
            ...array_map(fn (string $key) => TextInput::make($key)->label($labels[$key].' / 100 đơn vị')->numeric()->minValue(0)->maxValue(10000), Food::NUTRIENTS),
            Repeater::make('servings')->label('Khẩu phần')->relationship()->defaultItems(0)->columnSpanFull()->schema([
                TextInput::make('label')->label('Tên khẩu phần')->required()->maxLength(80)->distinct(),
                TextInput::make('amount')->label('Khối lượng hoặc thể tích mỗi khẩu phần')->required()->numeric()->minValue(0.01)->maxValue(20000),
            ])->columns(2),
            Repeater::make('affiliateProducts')->label('Sản phẩm tiếp thị')->relationship()->defaultItems(0)->columnSpanFull()->schema([
                TextInput::make('name')->label('Sản phẩm')->required()->maxLength(160),
                TextInput::make('ingredient')->label('Nguyên liệu liên quan')->maxLength(120),
                Select::make('platform')->label('Nền tảng')->options(FoodAffiliateProduct::PLATFORMS)->required()->live(),
                TextInput::make('url')->label('Liên kết tiếp thị đã được cấp')->required()->maxLength(2000)
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                        if (! FoodAffiliateProduct::allowsUrl((string) $value, (string) $get('platform'))) {
                            $fail('Liên kết phải là URL HTTPS hợp lệ của nền tảng đã chọn.');
                        }
                    }),
                FileUpload::make('image_path')->label('Ảnh sản phẩm')->disk('public')->directory('affiliate-images')->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->preventFilePathTampering(),
                TextInput::make('price_vnd')->label('Giá tham khảo (₫)')->integer()->minValue(1)->maxValue(1000000000),
                Toggle::make('active')->label('Hiển thị'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên món')->searchable()->sortable(),
            TextColumn::make('status')->label('Trạng thái')->badge(),
            TextColumn::make('source_label')->label('Nguồn'),
            TextColumn::make('affiliate_products_sum_click_count')->sum('affiliateProducts', 'click_count')->label('Lượt mở liên kết'),
        ])->recordActions([EditAction::make()])->headerActions([CreateAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFoods::route('/')];
    }
}
