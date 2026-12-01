<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentAccountResource\Pages\CreatePaymentAccount;
use App\Filament\Resources\PaymentAccountResource\Pages\EditPaymentAccount;
use App\Filament\Resources\PaymentAccountResource\Pages\ListPaymentAccounts;
use App\Models\PaymentAccount;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

final class PaymentAccountResource extends Resource
{
    protected static ?string $model = PaymentAccount::class;

    protected static ?string $modelLabel = 'Tài khoản nhận tiền';

    protected static ?string $pluralModelLabel = 'Tài khoản nhận tiền';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinh doanh';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin VietQR')->columnSpanFull()->columns(2)->schema([
                TextInput::make('bank')->label('Mã ngân hàng VietQR')->required()->maxLength(32)->regex('/^[a-zA-Z0-9]+$/')
                    ->helperText('Ví dụ VCB hoặc mã BIN của ngân hàng.'),
                TextInput::make('gateway')->label('Tên ngân hàng từ webhook SePay')->required()->maxLength(64)
                    ->helperText('Nhập đúng trường gateway do SePay gửi, ví dụ Vietcombank.'),
                TextInput::make('account')->label('Số tài khoản')->required()->maxLength(64)->regex('/^[a-zA-Z0-9]+$/')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('gateway', $get('gateway'))),
                TextInput::make('holder')->label('Chủ tài khoản')->required()->maxLength(120),
                Toggle::make('active')->label('Cho phép khách hàng chọn tài khoản')->columnSpanFull(),
            ]),
            Section::make('Xác nhận thay đổi')->columnSpanFull()->schema([
                TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password')->saved(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('bank')->label('Ngân hàng')->searchable(),
            TextColumn::make('account')->label('Số tài khoản')->searchable(),
            TextColumn::make('holder')->label('Chủ tài khoản')->searchable(),
            TextColumn::make('active')->label('Trạng thái')->badge()
                ->formatStateUsing(fn (bool $state) => $state ? 'Đang dùng' : 'Đang tắt')
                ->color(fn (bool $state) => $state ? 'success' : 'gray'),
        ])->headerActions([CreateAction::make()->label('Thêm tài khoản')])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentAccounts::route('/'),
            'create' => CreatePaymentAccount::route('/create'),
            'edit' => EditPaymentAccount::route('/{record}/edit'),
        ];
    }
}
