<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationDeliveryResource\Pages\ListDeliveries;
use App\Filament\Resources\NotificationDeliveryResource\Pages\ListTelegramDeliveries;
use App\Models\NotificationDelivery;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class NotificationDeliveryResource extends Resource
{
    protected static ?string $model = NotificationDelivery::class;

    protected static ?string $modelLabel = 'Lịch sử gửi';

    protected static ?string $pluralModelLabel = 'Lịch sử gửi';

    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
    {
        return NotificationSettingResource::canViewAny();
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query, ListDeliveries $livewire) => $query->where('channel', $livewire->channel()))
            ->columns([
                TextColumn::make('event')->label('Sự kiện')->formatStateUsing(fn (string $state): string => NotificationDelivery::EVENTS[$state] ?? $state)
                    ->description(fn (NotificationDelivery $record): ?string => $record->is_test ? 'Gửi thử' : null),
                TextColumn::make('recipient')->label('Đích nhận')->placeholder('—')->searchable(),
                TextColumn::make('status')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => NotificationDelivery::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success', 'failed' => 'danger', 'retrying' => 'warning', 'sending' => 'info', default => 'gray',
                    }),
                TextColumn::make('reason')->label('Chi tiết')->placeholder('—')->wrap()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'transport' => 'Lỗi khi gửi qua kênh đã cấu hình',
                        'inactive' => 'Tài khoản hoặc kênh gửi không còn hoạt động',
                        'suppressed' => 'Mailer không gửi ra ngoài',
                        default => '—',
                    }),
                TextColumn::make('attempts')->label('Số lần thử')->numeric()->sortable(),
                TextColumn::make('created_at')->label('Tạo lúc')->dateTime('d/m/Y H:i:s', timezone: 'Asia/Ho_Chi_Minh')->sortable(),
                TextColumn::make('sent_at')->label('Gửi lúc')->dateTime('d/m/Y H:i:s', timezone: 'Asia/Ho_Chi_Minh')->sortable()->placeholder('—'),
            ])->filters([
                SelectFilter::make('status')->label('Trạng thái')->options(NotificationDelivery::STATUSES)->native(false),
                TernaryFilter::make('is_test')->label('Loại gửi')->trueLabel('Gửi thử')->falseLabel('Tự động'),
            ])->defaultSort('id', 'desc')->poll('15s')
            ->emptyStateHeading('Chưa có lịch sử gửi')
            ->emptyStateDescription('Lượt gửi mới sẽ xuất hiện tại đây khi được đưa vào hàng đợi hoặc gửi thử.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveries::route('/'),
            'telegram' => ListTelegramDeliveries::route('/telegram'),
        ];
    }
}
