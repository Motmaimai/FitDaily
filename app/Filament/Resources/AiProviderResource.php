<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\AiProviderResource\Pages\CreateSetting;
use App\Filament\Resources\AiProviderResource\Pages\EditSetting;
use App\Filament\Resources\AiProviderResource\Pages\ListSettings;
use App\Models\AiProviderProfile;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class AiProviderResource extends Resource
{
    protected static ?string $model = AiProviderProfile::class;

    protected static ?string $modelLabel = 'Nhà cung cấp AI';

    protected static ?string $pluralModelLabel = 'Nhà cung cấp AI';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý AI';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Cấu hình')->searchable(),
            TextColumn::make('provider')->label('Nhà cung cấp')->formatStateUsing(fn (string $state): string => AiProviderProfile::PROVIDERS[$state])->badge(),
            TextColumn::make('model')->label('Model')->searchable(),
            TextColumn::make('priority')->label('Ưu tiên')->sortable(),
            TextColumn::make('input_price')->label('Đầu vào / 1 triệu')->money('USD', decimalPlaces: 6),
            TextColumn::make('output_price')->label('Đầu ra / 1 triệu')->money('USD', decimalPlaces: 6),
            IconColumn::make('enabled')->label('Đang bật')->boolean(),
        ])->defaultSort('priority')->headerActions([CreateAction::make()->label('Thêm cấu hình')])->recordActions([EditAction::make()]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kết nối API')->columns(2)->schema([
                TextInput::make('name')->label('Tên cấu hình')->required()->maxLength(120),
                Select::make('provider')->label('Nhà cung cấp')->options(AiProviderProfile::PROVIDERS)->native(false)->required(),
                TextInput::make('model')->label('Mã model')->required()->maxLength(120)->regex('/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/')
                    ->helperText('Dùng model hỗ trợ ảnh và đầu ra JSON có cấu trúc.'),
                TextInput::make('api_key')->label('API key')->password()->maxLength(500)->regex('/^[!-~]+$/')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->saved(fn (?string $state): bool => filled($state))
                    ->helperText('Khi chỉnh sửa, để trống để giữ khóa hiện tại.'),
            ]),
            Section::make('Ưu tiên và chi phí')->columns(2)->schema([
                Toggle::make('enabled')->label('Bật cấu hình')->default(false),
                TextInput::make('priority')->label('Thứ tự ưu tiên')->required()->integer()->minValue(1)->maxValue(100000)->default(100)
                    ->helperText('Số nhỏ hơn được chọn trước. Đổi thứ tự để chuyển nhà cung cấp.'),
                TextInput::make('input_price')->label('USD / 1 triệu token đầu vào')->numeric()->minValue(0)->maxValue(999999),
                TextInput::make('output_price')->label('USD / 1 triệu token đầu ra')->numeric()->minValue(0)->maxValue(999999),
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
            'create' => CreateSetting::route('/create'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
