<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\AuditResource\Pages\ManageAudit;
use App\Filament\Resources\AuditResource\Pages\ViewAudit;
use App\Models\AdminAudit;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AuditResource extends Resource
{
    protected static ?string $model = AdminAudit::class;

    protected static ?string $modelLabel = 'Nhật ký quản trị';

    protected static ?string $pluralModelLabel = 'Nhật ký quản trị';

    protected static string|\UnitEnum|null $navigationGroup = 'Hệ thống';

    private const ACTIVITIES = [
        'plan.created' => 'Tạo gói dịch vụ',
        'plan.updated' => 'Sửa gói dịch vụ',
        'plan.pricing' => 'Đổi cấu hình bán',
        'payment.settled' => 'Xác nhận thanh toán',
        'payment.cancelled' => 'Hủy giao dịch',
        'payment-account.created' => 'Thêm tài khoản nhận tiền',
        'payment-account.updated' => 'Sửa tài khoản nhận tiền',
        'subscription.payment' => 'Kích hoạt gói qua thanh toán',
        'subscription.manual' => 'Cấp hoặc gia hạn gói',
        'subscription.revoked' => 'Thu hồi gói',
        'user.lock' => 'Khóa tài khoản',
        'user.unlock' => 'Mở khóa tài khoản',
        'user.promote' => 'Cấp quyền quản trị',
        'user.demote' => 'Thu hồi quyền quản trị',
        'admin.bootstrap' => 'Thiết lập quản trị viên đầu tiên',
    ];

    private const FIELDS = [
        'user_id' => 'Tài khoản', 'plan_id' => 'Gói dịch vụ', 'subscription_id' => 'Lượt cấp gói',
        'order_id' => 'Đơn thanh toán', 'transfer_id' => 'Giao dịch ngân hàng', 'reason' => 'Lý do',
        'payment_account_id' => 'Tài khoản nhận tiền',
        'expires_at' => 'Hết hạn', 'name' => 'Tên gói', 'code' => 'Mã gói', 'description' => 'Mô tả',
        'price_vnd' => 'Giá', 'duration_days' => 'Thời hạn', 'is_for_sale' => 'Mở bán',
        'nutrition_csv' => 'Tải CSV', 'coach_24h' => 'Lượt trợ lý AI / 24 giờ', 'ai_scan_24h' => 'Lượt quét ảnh V1 / 24 giờ',
    ];

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('actor:id,name'))
            ->columns([
                TextColumn::make('action')->label('Hoạt động')->searchable()->badge()
                    ->formatStateUsing(fn (string $state) => self::ACTIVITIES[$state] ?? $state)
                    ->color(fn (string $state) => match (true) {
                        in_array($state, ['user.lock', 'user.demote', 'subscription.revoked'], true) => 'warning',
                        $state === 'payment.settled' => 'success',
                        default => 'primary',
                    }),
                TextColumn::make('actor.name')->label('Người thực hiện')->searchable()->placeholder('Hệ thống / tài khoản đã xóa')
                    ->description(fn (AdminAudit $record) => $record->actor_id ? 'ID '.$record->actor_id : null)->visibleFrom('md'),
                TextColumn::make('subject')->label('Đối tượng')->state(fn (AdminAudit $record) => self::subject($record))
                    ->placeholder('—')->visibleFrom('md'),
                TextColumn::make('created_at')->label('Thời điểm')->dateTime('d/m/Y H:i:s', timezone: 'Asia/Ho_Chi_Minh')->sortable(),
            ])
            ->filters([SelectFilter::make('action')->label('Hoạt động')->options(self::ACTIVITIES)->searchable()])
            ->defaultSort(fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->emptyStateHeading('Chưa có hoạt động quản trị')
            ->recordActions([
                Action::make('inspect')->label('Chi tiết')->icon('heroicon-o-eye')->color('gray')
                    ->url(fn (AdminAudit $record) => self::getUrl('view', ['record' => $record])),
            ]);
    }

    public static function activityLabel(string $action): string
    {
        return self::ACTIVITIES[$action] ?? $action;
    }

    public static function detailSections(AdminAudit $record): array
    {
        return [
            'Hoạt động' => [
                'Người thực hiện' => $record->actor?->name ?? 'Hệ thống / tài khoản đã xóa',
                'Thời điểm' => $record->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s').' · Giờ Việt Nam',
                ...self::fields($record->details ?? []),
            ],
            'Trước thay đổi' => self::fields((array) ($record->details['before'] ?? []) + (array) ($record->details['entitlements_before'] ?? [])),
            'Sau thay đổi' => self::fields((array) ($record->details['after'] ?? []) + (array) ($record->details['entitlements_after'] ?? [])),
        ];
    }

    private static function subject(AdminAudit $record): ?string
    {
        foreach (['order_id', 'user_id', 'plan_id', 'transfer_id', 'subscription_id', 'payment_account_id'] as $key) {
            if (isset($record->details[$key])) {
                return self::FIELDS[$key].' #'.$record->details[$key];
            }
        }

        return null;
    }

    private static function fields(array $values): array
    {
        $fields = [];
        foreach (array_intersect_key($values, self::FIELDS) as $key => $value) {
            $fields[self::FIELDS[$key]] = match (true) {
                $value === null => '—',
                in_array($key, ['is_for_sale', 'nutrition_csv'], true) => $value ? 'Có' : 'Không',
                $key === 'price_vnd' => number_format((int) $value, 0, ',', '.').' ₫',
                $key === 'duration_days' => $value.' ngày',
                is_scalar($value) => (string) $value,
                default => '—',
            };
        }

        return $fields;
    }

    public static function getPages(): array
    {
        return ['index' => ManageAudit::route('/'), 'view' => ViewAudit::route('/{record}')];
    }
}
