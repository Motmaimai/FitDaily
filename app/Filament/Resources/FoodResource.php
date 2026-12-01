<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FoodResource\Pages\CreateFood;
use App\Filament\Resources\FoodResource\Pages\EditFood;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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

        $details = Section::make('Thông tin món')->columns(2)->schema([
            TextInput::make('name')->label('Tên món')->placeholder('Ví dụ Cơm gà xé')->required()->maxLength(140)->columnSpanFull()
                ->helperText(fn (string $operation): ?string => $operation === 'create' ? 'Đường dẫn được tạo từ tên món khi lưu.' : null),
            Select::make('food_category_id')->label('Danh mục')->options(fn () => FoodCategory::query()->orderBy('name')->pluck('name', 'id'))
                ->searchable()->placeholder('Chọn danh mục'),
            Select::make('kind')->label('Loại')->options(['dish' => 'Món chế biến', 'ingredient' => 'Nguyên liệu', 'packaged' => 'Đóng gói'])->required()->default('dish'),
            Select::make('meal_types')->label('Bữa phù hợp')->multiple()->options(['breakfast' => 'Sáng', 'lunch' => 'Trưa', 'dinner' => 'Tối']),
            TextInput::make('barcode')->label('Mã vạch')->maxLength(32)->regex('/^[0-9]+$/')->unique(ignoreRecord: true),
            Textarea::make('description')->label('Mô tả')->rows(3)->maxLength(4000)->columnSpanFull(),
        ]);

        $publication = Section::make('Xuất bản')->schema([
            Select::make('status')->label('Trạng thái')->options(['draft' => 'Bản nháp', 'verified' => 'Đã xác minh'])->required()->default('draft')->live(),
            TextInput::make('source_label')->label('Tên nguồn')->maxLength(255)->required(fn (Get $get) => $get('status') === 'verified'),
            TextInput::make('source_url')->label('Liên kết nguồn')->placeholder('https://')->rule('url:http,https')->maxLength(255),
            TextInput::make('slug')->label('Đường dẫn công khai')->prefix('/mon-an/')->disabled()->visibleOn('edit'),
        ]);

        $media = Section::make('Hình ảnh')->schema([
            FileUpload::make('image_path')->label('Ảnh bìa')->disk('public')->directory('food-images')->image()
                ->required(fn (Get $get): bool => filled($get('gallery_paths')))
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->preventFilePathTampering(),
            FileUpload::make('gallery_paths')->label('Ảnh bổ sung')->disk('public')->directory('food-images')->image()
                ->multiple()->reorderable()->maxFiles(8)->panelLayout('grid')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->preventFilePathTampering()
                ->helperText('Tối đa 8 ảnh. Kéo để sắp xếp thứ tự hiển thị.'),
        ]);

        $nutrition = Section::make('Dinh dưỡng')->columns(['sm' => 2, '2xl' => 4])->schema([
            Select::make('basis')->label('Đơn vị tham chiếu')->options(['g' => '100 g', 'ml' => '100 ml'])->required()->default('g')->live()->columnSpanFull(),
            ...array_map(fn (string $key) => TextInput::make($key)->label($labels[$key])->numeric()->minValue(0)->maxValue(10000), Food::NUTRIENTS),
        ]);

        $recipe = Section::make('Công thức')->schema([
            Repeater::make('recipes')->label('Công thức')->hiddenLabel()->relationship()->defaultItems(0)
                ->minItems(fn (?Food $record): int => $record?->recipes()->exists() ? 1 : 0)
                ->maxItems(fn (Get $get): int => $get('basis') === 'g' ? 1 : 0)
                ->addable(fn (Get $get): bool => $get('basis') === 'g')
                ->deletable(fn (?Food $record): bool => ! $record?->recipes()->exists())
                ->addActionLabel('Thêm công thức')->reorderable(false)
                ->helperText('Công thức dùng khẩu phần theo gram. Xác minh thành phần sau khi lưu để đưa công thức vào gợi ý.')
                ->schema(FoodRecipeFields::schema())->columns(2),
        ]);

        $servings = Section::make('Khẩu phần')->collapsible()->collapsed(fn (string $operation): bool => $operation === 'create')->schema([
            Repeater::make('servings')->label('Khẩu phần')->hiddenLabel()->addActionLabel('Thêm khẩu phần')->relationship()->defaultItems(0)->schema([
                TextInput::make('label')->label('Tên khẩu phần')->required()->maxLength(80)->distinct(),
                TextInput::make('amount')->label('Khối lượng hoặc thể tích mỗi khẩu phần')->required()->numeric()->minValue(0.01)->maxValue(20000),
            ])->columns(2),
        ]);

        $storeAffiliateImage = static function (array $data, Repeater $component): array {
            if (($image = $data['image_path'] ?? null) instanceof TemporaryUploadedFile) {
                $path = 'affiliate-images/'.$image->hashName();
                if (! Storage::disk('public')->put($path, $image->readStream(), 'public')) {
                    throw ValidationException::withMessages([$component->getStatePath() => 'Chưa lưu được ảnh sản phẩm. Hãy thử lại.']);
                }
                $data['image_path'] = $path;
            }

            return $data;
        };

        $affiliate = Section::make('Sản phẩm tiếp thị')->collapsible()->collapsed(fn (string $operation): bool => $operation === 'create')->schema([
            Repeater::make('affiliateProducts')->label('Sản phẩm tiếp thị')->hiddenLabel()->addActionLabel('Thêm sản phẩm')->relationship()->defaultItems(0)
                ->mutateRelationshipDataBeforeCreateUsing($storeAffiliateImage)
                ->mutateRelationshipDataBeforeSaveUsing($storeAffiliateImage)
                ->schema([
                    TextInput::make('name')->label('Sản phẩm')->required()->maxLength(160),
                    TextInput::make('ingredient')->label('Nguyên liệu liên quan')->maxLength(120),
                    Select::make('platform')->label('Nền tảng')->options(FoodAffiliateProduct::PLATFORMS)->required()->live(),
                    TextInput::make('url')->label('Liên kết tiếp thị đã được cấp')->required()->maxLength(2000)
                        ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                            if (! FoodAffiliateProduct::allowsUrl((string) $value, (string) $get('platform'))) {
                                $fail($get('platform') === 'other'
                                    ? 'Nhập địa chỉ web bắt đầu bằng https:// hoặc http://.'
                                    : 'Liên kết phải là URL HTTPS hợp lệ của nền tảng đã chọn.');
                            }
                        }),
                    FileUpload::make('image_path')->label('Ảnh sản phẩm')->disk('public')->directory('affiliate-images')->image()
                        // Keep the upload temporary until the repeater finishes validating its item.
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->storeFiles(false)
                        ->preventFilePathTampering()->validationMessages(['tampered' => 'Ảnh sản phẩm không hợp lệ. Hãy chọn lại ảnh.']),
                    TextInput::make('price_vnd')->label('Giá tham khảo (₫)')->integer()->minValue(1)->maxValue(1000000000),
                    Toggle::make('active')->label('Hiển thị'),
                ])->columns(2),
        ]);

        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])->columnSpanFull()->schema([
                Group::make([$details, $nutrition, $recipe, $servings, $affiliate])->columnSpan(['xl' => 2]),
                Group::make([$publication, $media])->columnSpan(['xl' => 1]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên món')->searchable()->sortable(),
            TextColumn::make('status')->label('Trạng thái')->badge()
                ->formatStateUsing(fn (string $state) => $state === 'verified' ? 'Đã xác minh' : 'Bản nháp')
                ->color(fn (string $state) => $state === 'verified' ? 'success' : 'gray'),
            TextColumn::make('source_label')->label('Nguồn'),
            TextColumn::make('affiliate_products_sum_click_count')->sum('affiliateProducts', 'click_count')->label('Lượt mở liên kết'),
        ])->filters([
            SelectFilter::make('kind')->label('Loại')->options(['dish' => 'Món chế biến', 'ingredient' => 'Nguyên liệu', 'packaged' => 'Đóng gói']),
            SelectFilter::make('status')->label('Trạng thái')->options(['draft' => 'Bản nháp', 'verified' => 'Đã xác minh']),
            Filter::make('missing_image')->label('Thiếu ảnh')->query(fn ($query) => $query->whereNull('image_path')),
            Filter::make('missing_energy')->label('Thiếu năng lượng')->query(fn ($query) => $query->whereNull('energy')),
            Filter::make('missing_source')->label('Thiếu nguồn')->query(fn ($query) => $query->where(fn ($query) => $query->whereNull('source_url')->orWhereNull('source_label'))),
        ])->recordActions([EditAction::make()])->headerActions([CreateAction::make()->label('Thêm món ăn')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFoods::route('/'),
            'create' => CreateFood::route('/create'),
            'edit' => EditFood::route('/{record}/edit'),
        ];
    }
}
