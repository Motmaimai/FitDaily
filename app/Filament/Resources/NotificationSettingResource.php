<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationSettingResource\Pages\EditSetting;
use App\Filament\Resources\NotificationSettingResource\Pages\EditSmtp;
use App\Filament\Resources\NotificationSettingResource\Pages\EditTelegram;
use App\Filament\Resources\NotificationSettingResource\Pages\ListSettings;
use App\Models\AdminAudit;
use App\Models\NotificationSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

use function Filament\Support\original_request;

final class NotificationSettingResource extends Resource
{
    protected static ?string $model = NotificationSetting::class;

    protected static ?string $modelLabel = 'Mẫu email';

    protected static ?string $pluralModelLabel = 'Mẫu email';

    protected static string|\UnitEnum|null $navigationGroup = 'Hệ thống';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->whereIn('key', array_keys(NotificationSetting::TEMPLATES)))->columns([
            TextColumn::make('key')->label('Thông báo')->formatStateUsing(fn (NotificationSetting $record): string => $record->label()),
            TextColumn::make('subject')->label('Tiêu đề mẫu')->getStateUsing(fn (NotificationSetting $record) => NotificationSetting::TEMPLATES[$record->key])->limit(70),
            IconColumn::make('enabled')->label('Đang gửi')->boolean(),
        ])->headerActions([
            Action::make('smtp')->label('Cấu hình SMTP')->icon('heroicon-o-cog-6-tooth')->url(self::getUrl('smtp')),
        ])->recordActions([
            EditSetting::previewAction(),
            EditSetting::sendTestAction(),
            Action::make('toggleSending')->label(fn (NotificationSetting $record): string => $record->enabled ? 'Tắt tự động' : 'Bật tự động')
                ->icon('heroicon-o-power')->schema([
                    TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password'),
                ])->action(function (NotificationSetting $record): void {
                    DB::transaction(function () use ($record): void {
                        $setting = NotificationSetting::query()->lockForUpdate()->findOrFail($record->getKey());
                        $setting->update(['enabled' => ! $setting->enabled]);
                        AdminAudit::record('notification_setting.updated', ['id' => $setting->id, 'enabled' => $setting->enabled], auth()->id());
                    });
                }),
        ]);
    }

    public static function canEdit(Model $record): bool
    {
        return in_array($record->key, ['smtp', 'telegram'], true) && parent::canEdit($record);
    }

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make('Email')->group('Hệ thống')->icon('heroicon-o-envelope')
                ->isActiveWhen(fn () => original_request()->routeIs(self::getRouteBaseName().'.index', self::getRouteBaseName().'.smtp', NotificationDeliveryResource::getRouteBaseName().'.index')),
            NavigationItem::make('Mẫu email')->group('Hệ thống')->parentItem('Email')
                ->url(self::getUrl('index'))->isActiveWhen(fn () => original_request()->routeIs(self::getRouteBaseName().'.index')),
            NavigationItem::make('Cấu hình SMTP')->group('Hệ thống')->parentItem('Email')
                ->url(self::getUrl('smtp'))->isActiveWhen(fn () => original_request()->routeIs(self::getRouteBaseName().'.smtp')),
            NavigationItem::make('Lịch sử gửi email')->group('Hệ thống')->parentItem('Email')
                ->url(NotificationDeliveryResource::getUrl('index'))->isActiveWhen(fn () => original_request()->routeIs(NotificationDeliveryResource::getRouteBaseName().'.index')),
            NavigationItem::make('Telegram')->group('Hệ thống')->icon('heroicon-o-paper-airplane')
                ->isActiveWhen(fn () => original_request()->routeIs(self::getRouteBaseName().'.telegram', NotificationDeliveryResource::getRouteBaseName().'.telegram')),
            NavigationItem::make('Cấu hình Telegram')->group('Hệ thống')->parentItem('Telegram')
                ->url(self::getUrl('telegram'))->isActiveWhen(fn () => original_request()->routeIs(self::getRouteBaseName().'.telegram')),
            NavigationItem::make('Lịch sử gửi Telegram')->group('Hệ thống')->parentItem('Telegram')
                ->url(NotificationDeliveryResource::getUrl('telegram'))->isActiveWhen(fn () => original_request()->routeIs(NotificationDeliveryResource::getRouteBaseName().'.telegram')),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kết nối Telegram')->visible(fn (NotificationSetting $record): bool => $record->key === 'telegram')->schema([
                TextInput::make('chat_id')->label('Chat ID')->regex('/^-?[0-9]{1,20}$/')->required(fn (Get $get): bool => (bool) $get('enabled')),
            ]),
            Section::make('Máy chủ SMTP')->columns(2)->visible(fn (NotificationSetting $record): bool => $record->key === 'smtp')->schema([
                TextInput::make('connection.host')->label('Máy chủ')->required()->maxLength(253)
                    ->regex('/^[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/'),
                TextInput::make('connection.port')->label('Cổng')->required()->integer()->minValue(1)->maxValue(65535)->default(587),
                Select::make('connection.encryption')->label('Mã hóa')->options(['starttls' => 'STARTTLS', 'smtps' => 'TLS trực tiếp'])
                    ->native(false)->required()->default('starttls'),
                TextInput::make('connection.username')->label('Tên đăng nhập')->maxLength(320),
                TextInput::make('connection.from_name')->label('Tên người gửi')->required()->maxLength(120)->default('Calo Mỗi Ngày'),
                TextInput::make('connection.from_address')->label('Email người gửi')->email()->required()->maxLength(254),
            ]),
            Section::make('Thông tin xác thực')->visible(fn (NotificationSetting $record): bool => in_array($record->key, ['smtp', 'telegram'], true))->schema([
                TextInput::make('token')->label(fn (NotificationSetting $record): string => $record->key === 'smtp' ? 'Mật khẩu SMTP' : 'Bot token')
                    ->password()->maxLength(500)
                    ->regex(fn (NotificationSetting $record): ?string => $record->key === 'telegram' ? '/^[0-9]+:[A-Za-z0-9_-]+$/' : null)
                    ->required(fn (Get $get, NotificationSetting $record): bool => $record->key === 'telegram' && (bool) $get('enabled') && blank($record->token))
                    ->saved(fn (?string $state): bool => filled($state))
                    ->helperText('Để trống để giữ thông tin đã lưu.'),
            ]),
            Section::make('Trạng thái')->schema([
                Toggle::make('enabled')->label(fn (NotificationSetting $record): string => $record->key === 'smtp'
                    ? 'Dùng SMTP này cho email khách hàng' : 'Bật gửi thông báo tự động')->live(),
            ]),
            Section::make('Xác nhận thay đổi')->schema([
                TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password')->saved(false),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'smtp' => EditSmtp::route('/smtp'),
            'telegram' => EditTelegram::route('/telegram'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
