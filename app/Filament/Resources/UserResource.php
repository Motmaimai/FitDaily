<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Administration\UserAdministration;
use App\Domain\Nutrition\SubscriptionService;
use App\Filament\Resources\UserResource\Pages\ManageUser;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'Người dùng';

    protected static ?string $pluralModelLabel = 'Người dùng';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinh doanh';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Họ tên')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('is_admin')->label('Quyền')->formatStateUsing(fn ($state) => $state ? 'Admin' : 'Khách hàng')->badge(),
            TextColumn::make('locked_at')->label('Khóa từ')->dateTime(timezone: 'Asia/Ho_Chi_Minh')->placeholder('Hoạt động'),
            TextColumn::make('subscription.plan.name')->label('Gói đã cấp')->placeholder('Miễn phí'),
            TextColumn::make('subscription.expires_at')->label('Hết hạn')->dateTime(timezone: 'Asia/Ho_Chi_Minh'),
            TextColumn::make('created_at')->label('Đăng ký')->dateTime(timezone: 'Asia/Ho_Chi_Minh')->sortable(),
        ])->filters([
            TernaryFilter::make('is_admin')->label('Quyền')->trueLabel('Quản trị viên')->falseLabel('Khách hàng'),
            TernaryFilter::make('locked_at')->nullable()->label('Trạng thái')->trueLabel('Đã khóa')->falseLabel('Hoạt động'),
        ])->recordActions([Action::make('grant')->label('Cấp / gia hạn')->schema([
            Select::make('plan')->label('Gói')->options(fn () => SubscriptionPlan::query()->where('is_active', true)->pluck('name', 'id'))->required(),
            TextInput::make('days')->label('Số ngày')->integer()->minValue(1)->maxValue(730)->required(),
            TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password'),
        ])->action(function (User $record, array $data): void {
            $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($data['plan']);
            app(SubscriptionService::class)->grant($record, $plan, (int) $data['days'], $plan->entitlements()->pluck('limit_value', 'feature')->all(), auth()->id());
            Notification::make()->title('Đã cập nhật gói')->success()->send();
        }),
            Action::make('revoke')->label('Thu hồi gói')->color('danger')->schema([
                TextInput::make('reason')->label('Lý do')->required()->maxLength(250),
                TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password'),
            ])->action(fn (User $record, array $data) => app(SubscriptionService::class)->revoke($record, auth()->id(), $data['reason'])),
            self::accessAction('lock', 'Khóa tài khoản', fn (User $user) => ! $user->locked_at),
            self::accessAction('unlock', 'Mở khóa', fn (User $user) => (bool) $user->locked_at),
            self::accessAction('promote', 'Cấp quyền admin', fn (User $user) => ! $user->is_admin && $user->hasVerifiedEmail() && ! $user->locked_at),
            self::accessAction('demote', 'Thu hồi quyền admin', fn (User $user) => $user->is_admin),
        ]);
    }

    private static function accessAction(string $operation, string $label, \Closure $available): Action
    {
        return Action::make($operation)->label($label)
            ->visible(fn (User $record) => $record->id !== auth()->id() && $available($record))
            ->schema([
                TextInput::make('reason')->label('Lý do')->required()->maxLength(250),
                TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password'),
            ])->action(function (User $record, array $data) use ($operation): void {
                app(UserAdministration::class)->changeAccess($record, auth()->user(), $operation, $data['reason']);
                Notification::make()->title('Đã cập nhật tài khoản')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageUser::route('/')];
    }
}
