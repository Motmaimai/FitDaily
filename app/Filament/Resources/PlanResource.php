<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\PlanResource\Pages\CreatePlan;
use App\Filament\Resources\PlanResource\Pages\EditPlan;
use App\Filament\Resources\PlanResource\Pages\ManagePlan;
use App\Models\SubscriptionPlan;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Table;

final class PlanResource extends Resource
{
    protected static ?string $model = SubscriptionPlan::class;

    protected static ?string $modelLabel = 'Gói dịch vụ';

    protected static ?string $pluralModelLabel = 'Gói dịch vụ';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinh doanh';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên gói')->searchable()->description(fn (SubscriptionPlan $record) => str($record->description ?? '')->limit(85)->toString())->wrap(),
            TextColumn::make('code')->label('Mã')->searchable(),
            TextColumn::make('price_vnd')->label('Giá')->money('VND'),
            TextColumn::make('duration_days')->label('Số ngày'),
            TextColumn::make('is_for_sale')->label('Đang bán')->formatStateUsing(fn ($state) => $state ? 'Có' : 'Không')->badge()
                ->color(fn ($state) => $state ? 'success' : 'gray'),
        ])->headerActions([
            CreateAction::make()->label('Thêm gói cước'),
        ])->recordActions([
            EditAction::make()->label('Chỉnh sửa gói'),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        $paid = fn (?SubscriptionPlan $record): bool => $record?->code !== 'free';

        $details = Section::make('Thông tin gói')->columns(2)->schema([
            TextInput::make('name')->label('Tên gói')->required()->maxLength(120),
            TextInput::make('code')->label('Mã gói')->placeholder('premium-90')
                ->helperText(fn (string $operation): ?string => $operation === 'create' ? 'Dùng chữ thường không dấu, số và dấu gạch ngang.' : null)
                ->required()->maxLength(24)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(table: SubscriptionPlan::class, column: 'code', ignoreRecord: true)->disabledOn('edit'),
            Textarea::make('description')->label('Mô tả hiển thị cho khách hàng')->rows(5)->maxLength(1500)->columnSpanFull(),
        ]);
        $rights = Section::make('Quyền lợi')->columns(2)->visible($paid)->schema([
            Toggle::make('nutrition_csv')->label('Tải CSV dữ liệu lưu trữ'),
            TextInput::make('coach_24h')->label('Lượt dùng trợ lý AI mỗi 24 giờ')->integer()->minValue(0)->maxValue(1000)->default(0)
                ->helperText('Nhập 0 để tắt quyền này. Trợ lý AI cần được cấu hình trên hệ thống.')->required(),
        ]);
        $sales = Section::make('Mở bán')->columns(2)->visible($paid)->schema([
            Toggle::make('is_for_sale')->label('Mở bán')->live()->columnSpanFull(),
            TextInput::make('price_vnd')->label('Giá (₫)')->integer()->minValue(1)->maxValue(1000000000)
                ->required(fn (Get $get) => (bool) $get('is_for_sale')),
            TextInput::make('duration_days')->label('Thời hạn (ngày)')->integer()->minValue(1)->maxValue(730)
                ->required(fn (Get $get) => (bool) $get('is_for_sale')),
        ]);
        $scanner = Section::make('Phân tích ảnh bữa ăn')->columns(2)->visible($paid)->schema([
            TextInput::make('scan_monthly')->label('Lượt mỗi tháng')->integer()->minValue(0)->maxValue(1000)->default(0)
                ->helperText('Nhập 0 để tắt hạn mức tháng.'),
            TextInput::make('scan_daily')->label('Lượt mỗi ngày')->integer()->minValue(0)->maxValue(100)->default(0)
                ->helperText('Hạn mức ngày được ưu tiên khi lớn hơn 0.'),
            Toggle::make('scan_reports')->label('Xem báo cáo tổng hợp từ ảnh')->columnSpanFull(),
        ]);
        $confirm = Section::make('Xác nhận thay đổi')->schema([
            TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password')->saved(false),
        ]);

        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])->columnSpanFull()->schema([
                Group::make([$details, $rights, $scanner])->columnSpan(['xl' => 2]),
                Group::make([$sales, $confirm])->columnSpan(['xl' => 1]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePlan::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }
}
