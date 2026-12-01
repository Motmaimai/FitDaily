<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Payments\PaymentService;
use App\Filament\Resources\PaymentResource\Pages\ManagePayment;
use App\Models\PaymentOrder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

final class PaymentResource extends Resource
{
    protected static ?string $model = PaymentOrder::class;

    protected static ?string $modelLabel = 'Đơn thanh toán';

    protected static ?string $pluralModelLabel = 'Đơn thanh toán';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinh doanh';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && $user->is_admin && $user->hasVerifiedEmail();
    }

    public static function table(Table $table): Table
    {
        $statuses = ['pending' => 'Chờ chuyển khoản', 'paid' => 'Đã thanh toán', 'expired' => 'Hết hạn', 'review' => 'Cần đối soát', 'cancelled' => 'Đã hủy'];

        return $table->modifyQueryUsing(fn ($query) => $query->with('customer:id,name,email'))->columns([
            TextColumn::make('reference')->label('Mã đơn')->searchable(),
            TextColumn::make('customer.name')->label('Khách hàng')->searchable(['name', 'email'])->placeholder('Tài khoản đã xóa')
                ->description(fn (PaymentOrder $record): ?string => $record->customer?->email)->wrap(),
            TextColumn::make('snapshot.name')->label('Gói'),
            TextColumn::make('amount')->label('Số tiền')->money('VND')->sortable(),
            TextColumn::make('status')->label('Trạng thái')->state(fn (PaymentOrder $record) => $record->currentStatus())->badge()
                ->formatStateUsing(fn (string $state) => $statuses[$state] ?? $state)
                ->color(fn (string $state) => match ($state) {
                    'paid' => 'success', 'review' => 'warning', 'pending' => 'info', default => 'gray',
                }),
            TextColumn::make('created_at')->label('Tạo lúc')->dateTime(timezone: 'Asia/Ho_Chi_Minh')->sortable(),
            TextColumn::make('paid_at')->label('Ngày thu')->dateTime(timezone: 'Asia/Ho_Chi_Minh')->sortable(),
        ])->filters([SelectFilter::make('status')->label('Trạng thái')->options($statuses)])
            ->defaultSort('created_at', 'desc')->recordActions([
                ActionGroup::make([
                    Action::make('approveStatement')->label('Xác nhận chuyển khoản')->icon('heroicon-o-check-badge')
                        ->visible(fn (PaymentOrder $record) => $record->user_id !== null && in_array($record->status, ['pending', 'expired', 'review'], true))
                        ->modalHeading(fn (PaymentOrder $record) => 'Duyệt đơn '.$record->reference)
                        ->modalDescription(fn (PaymentOrder $record) => 'Đối chiếu sao kê ngân hàng trước khi duyệt. Đơn yêu cầu '
                            .number_format($record->amount, 0, ',', '.').' ₫ vào tài khoản '.$record->snapshot['account']
                            .'. Chỉ chấp nhận tiền chuyển trước '.$record->deadline()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s · d/m/Y').'.')
                        ->modalSubmitActionLabel('Xác nhận đã nhận tiền')
                        ->schema([
                            TextInput::make('bank_reference')->label('Mã giao dịch trên sao kê')->required()->maxLength(120),
                            TextInput::make('gateway')->label('Tên ngân hàng ghi trên SePay')->required()->maxLength(64)
                                ->visible(fn (PaymentOrder $record) => empty($record->snapshot['gateway'])),
                            TextInput::make('account')->label('Số tài khoản nhận trên sao kê')->required()->maxLength(64)->regex('/^[a-zA-Z0-9]+$/'),
                            TextInput::make('amount')->label('Số tiền thực nhận (₫)')->required()->integer()->minValue(1)->maxValue(1000000000),
                            DateTimePicker::make('transferred_at')->label('Thời điểm tiền vào (giờ Việt Nam)')->timezone('Asia/Ho_Chi_Minh')->required(),
                            TextInput::make('reason')->label('Lý do duyệt thủ công')->required()->maxLength(250),
                            TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password')->saved(false),
                        ])->action(function (PaymentOrder $record, array $data, Action $action): void {
                            try {
                                $paid = app(PaymentService::class)->approveStatement($record->reference, $data, auth()->id());
                            } catch (ValidationException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                                $action->halt();
                            }
                            $notice = Notification::make()->title($paid ? 'Đã duyệt đơn và cập nhật gói' : 'Đơn vẫn cần đối soát do tài khoản đang có gói khác');
                            ($paid ? $notice->success() : $notice->warning())->send();
                        }),
                    Action::make('cancelPayment')->label('Hủy giao dịch')->icon('heroicon-o-x-circle')->color('danger')
                        ->visible(fn (PaymentOrder $record): bool => in_array($record->currentStatus(), ['pending', 'review'], true))
                        ->modalDescription('Đơn sẽ ngừng nhận thanh toán. Khoản tiền đến sau khi hủy sẽ được đưa vào đối soát.')
                        ->modalSubmitActionLabel('Xác nhận hủy giao dịch')
                        ->schema([
                            TextInput::make('reason')->label('Lý do hủy')->required()->maxLength(250),
                            TextInput::make('password')->label('Mật khẩu quản trị')->password()->required()->rule('current_password')->saved(false),
                        ])->action(function (PaymentOrder $record, array $data, Action $action): void {
                            try {
                                app(PaymentService::class)->cancel($record->reference, $data['reason'], auth()->id());
                            } catch (ValidationException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                                $action->halt();
                            }
                            Notification::make()->title('Đã hủy giao dịch')->success()->send();
                        }),
                ])->label('Thao tác')->button(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayment::route('/')];
    }
}
