<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FoodScanResource\Pages\ListFoodScans;
use App\Models\AiProviderProfile;
use App\Models\FoodScan;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FoodScanResource extends Resource
{
    protected static ?string $model = FoodScan::class;

    protected static ?string $modelLabel = 'Lịch sử xử lý ảnh';

    protected static ?string $pluralModelLabel = 'Lịch sử xử lý ảnh';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý AI';

    private const STATUSES = ['pending' => 'Đang xếp hàng', 'processing' => 'Đang phân tích',
        'complete' => 'Thành công', 'failed' => 'Thất bại', 'non_food' => 'Không thấy món'];

    private const PROVIDERS = [...AiProviderProfile::PROVIDERS, 'demo' => 'Minh họa'];

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('version', 2)->select(['id', 'user_id', 'plan_code', 'provider', 'model',
            'status', 'failure_code', 'feedback', 'input_tokens', 'output_tokens', 'processing_ms', 'estimated_cost_microusd', 'created_at']);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('ID')->searchable(),
            TextColumn::make('user_id')->label('ID tài khoản')->searchable(),
            TextColumn::make('plan_code')->label('Gói')->searchable(),
            TextColumn::make('provider')->label('Nhà cung cấp')->formatStateUsing(fn (string $state) => self::PROVIDERS[$state] ?? $state),
            TextColumn::make('model')->label('Model')->searchable(),
            TextColumn::make('status')->label('Trạng thái')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state),
            TextColumn::make('failure_code')->label('Nguyên nhân')->placeholder('—')->wrap()
                ->formatStateUsing(fn (string $state) => [
                    'provider_connection' => 'Không kết nối được API hoặc quá thời gian chờ',
                    'provider_auth' => 'Khóa API hoặc quyền dự án không hợp lệ',
                    'provider_model' => 'Model không tồn tại hoặc dự án chưa có quyền',
                    'provider_quota' => 'Project API hết hạn mức hoặc chưa có số dư',
                    'provider_rate_limit' => 'API giới hạn tần suất',
                    'provider_unavailable' => 'API tạm thời gián đoạn',
                    'provider_request' => 'API từ chối yêu cầu',
                    'provider' => 'Lỗi nhà cung cấp chưa phân loại',
                    'invalid_result' => 'Phản hồi AI không hợp lệ',
                    'unavailable' => 'Dịch vụ hoặc quyền dùng không còn khả dụng',
                    'stalled' => 'Tác vụ treo quá thời hạn',
                    'queue' => 'Không gửi được vào hàng đợi',
                ][$state] ?? $state),
            TextColumn::make('feedback')->label('Phản hồi')->placeholder('—')->toggleable(isToggledHiddenByDefault: true)
                ->formatStateUsing(fn ($state) => ['wrong_dish' => 'Sai món', 'wrong_portion' => 'Sai khẩu phần', 'other' => 'Khác'][$state] ?? $state),
            TextColumn::make('input_tokens')->label('Token vào')->numeric()->placeholder('—'),
            TextColumn::make('output_tokens')->label('Token ra')->numeric()->placeholder('—'),
            TextColumn::make('processing_ms')->label('Xử lý')->suffix(' ms')->placeholder('—'),
            TextColumn::make('estimated_cost_microusd')->label('Chi phí ước tính')
                ->formatStateUsing(fn ($state) => '$'.number_format($state / 1_000_000, 6))->placeholder('Chưa có dữ liệu'),
            TextColumn::make('created_at')->label('Thời điểm')->dateTime('d/m/Y H:i', timezone: 'Asia/Ho_Chi_Minh')->sortable(),
        ])->filters([
            SelectFilter::make('status')->label('Trạng thái')->options(self::STATUSES),
            SelectFilter::make('provider')->label('Nhà cung cấp')->options(self::PROVIDERS),
        ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListFoodScans::route('/')];
    }
}
