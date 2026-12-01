<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotificationSettingResource\Pages;

use App\Domain\Notifications\EmailDelivery;
use App\Domain\Notifications\TelegramDelivery;
use App\Filament\Resources\NotificationDeliveryResource;
use App\Filament\Resources\NotificationSettingResource;
use App\Models\AdminAudit;
use App\Models\NotificationDelivery;
use App\Models\NotificationSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Throwable;

class EditSetting extends EditRecord
{
    protected static string $resource = NotificationSettingResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function getTitle(): string
    {
        return $this->getRecord()->label();
    }

    protected function getHeaderActions(): array
    {
        $settings = $this->getRecord();

        return match ($settings->key) {
            'smtp' => [
                Action::make('deliveryHistory')->label('Lịch sử gửi')->icon('heroicon-o-clock')->url(NotificationDeliveryResource::getUrl('index')),
                self::checkAction('smtp', fn () => app(EmailDelivery::class)->check()),
                self::sendTestAction()->record($settings),
            ],
            'telegram' => [
                Action::make('deliveryHistory')->label('Lịch sử gửi')->icon('heroicon-o-clock')->url(NotificationDeliveryResource::getUrl('telegram')),
                self::checkAction('telegram', fn () => app(TelegramDelivery::class)->check($settings)),
                Action::make('sendTelegramTest')->label('Gửi tin nhắn thử')->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()->modalDescription('Gửi một tin nhắn thử tới Chat ID đã lưu.')
                    ->action(fn () => self::run('telegram-send', 'Đã gửi tin nhắn thử',
                        fn () => NotificationDelivery::track('telegram', 'telegram', $settings->chat_id,
                            fn () => app(TelegramDelivery::class)->send($settings, 'Calo Mỗi Ngày · Tin nhắn kiểm tra từ Admin.'), isTest: true))),
            ],
            default => [],
        };
    }

    public static function previewAction(): Action
    {
        return Action::make('previewTemplate')->label('Xem trước')->icon('heroicon-o-eye')
            ->modalHeading(fn (NotificationSetting $record): string => $record->label())
            ->modalContent(fn (NotificationSetting $record) => view('filament.notification-preview', ['message' => self::sample($record)]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Đóng');
    }

    public static function sendTestAction(): Action
    {
        return Action::make('sendTest')->label('Gửi thử')->icon('heroicon-o-envelope')
            ->modalDescription('Dùng mẫu HTML với dữ liệu minh họa và cấu hình gửi đã lưu.')
            ->schema([TextInput::make('recipient')->label('Email nhận thử')->email()->required()->maxLength(254)
                ->default(fn (): ?string => auth()->user()?->email)])
            ->action(fn (NotificationSetting $record, array $data) => self::run('email-send', 'Máy chủ đã nhận email thử',
                function () use ($record, $data): void {
                    $sent = NotificationDelivery::track('email', $record->key, $data['recipient'],
                        fn () => app(EmailDelivery::class)->send($data['recipient'], self::sample($record), $record->key === 'smtp'), isTest: true);
                    if ($sent === null) {
                        throw new RuntimeException('Test email was suppressed.');
                    }
                }));
    }

    private static function sample(NotificationSetting $record): array
    {
        return $record->key === 'smtp'
            ? EmailDelivery::message('smtp', '')
            : EmailDelivery::render($record, 'Nguyễn Minh', ['plan' => 'Premium', 'expires_at' => '31/12/2026 09:00']);
    }

    private static function checkAction(string $channel, callable $check): Action
    {
        return Action::make('checkConnection')->label('Kiểm tra kết nối')->icon('heroicon-o-signal')
            ->action(fn () => self::run($channel.'-check', 'Kết nối thành công', $check));
    }

    private static function run(string $operation, string $success, callable $callback): void
    {
        try {
            $accepted = RateLimiter::attempt('notification-settings:'.$operation.':'.auth()->id(), 3, fn (): bool => true, 60);
            if ($accepted) {
                $callback();
                Notification::make()->title($success)->success()->send();

                return;
            }
            Notification::make()->title('Quá nhiều lần thử')->body('Hãy thử lại sau một phút.')->warning()->send();
        } catch (Throwable) {
            Notification::make()->title('Thao tác chưa thành công')
                ->body('Kiểm tra thông tin đã lưu, quyền truy cập và kết nối mạng của máy chủ.')->danger()->send();
        }
    }

    public function areFormActionsSticky(): bool
    {
        return true;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['token']);

        return $data;
    }

    protected function afterSave(): void
    {
        AdminAudit::record('notification_setting.updated', ['id' => $this->getRecord()->getKey()], auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl(match ($this->getRecord()->key) {
            'smtp' => 'smtp',
            'telegram' => 'telegram',
            default => 'index',
        });
    }
}
