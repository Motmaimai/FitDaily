<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Payments\PaymentService;
use App\Filament\Resources\TransferResource\Pages\ManageTransfer;
use App\Models\BankTransfer;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class TransferResource extends Resource
{
    protected static ?string $model = BankTransfer::class;

    protected static ?string $modelLabel = 'Đối soát ngân hàng';

    protected static ?string $pluralModelLabel = 'Đối soát ngân hàng';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinh doanh';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('bank_reference')->label('Mã ngân hàng')->searchable(), TextColumn::make('reference')->label('Mã đơn')->searchable(), TextColumn::make('amount')->label('Số tiền')->money('VND'), TextColumn::make('status')->label('Trạng thái')->badge(), TextColumn::make('transferred_at')->label('Ngày chuyển')->dateTime(timezone: 'Asia/Ho_Chi_Minh')->sortable()])->recordActions([Action::make('match')->label('Đối soát')->visible(fn (BankTransfer $record) => in_array($record->status, ['review', 'unmatched'], true))->schema([
            TextInput::make('reference')->label('Mã đơn cần đối chiếu')->required()->maxLength(32),
            TextInput::make('reason')->label('Lý do và mã chứng từ đã kiểm tra')->required()->maxLength(250),
            TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password'),
        ])->action(function (BankTransfer $record, array $data): void {
            $paid = app(PaymentService::class)->reconcile($record->id, $data['reference'], $data['reason'], auth()->id());
            $notice = Notification::make()->title($paid ? 'Đã đối soát và kích hoạt' : 'Đơn vẫn cần đối soát do đang có gói khác');
            ($paid ? $notice->success() : $notice->warning())->send();
        })]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTransfer::route('/')];
    }
}
