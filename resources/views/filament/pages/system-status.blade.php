<x-filament-panels::page>
    @php($ready = count(array_filter(array_column($checks, 'ready'))))
    <x-filament::section>
        <x-slot name="heading">Tổng quan kiểm tra</x-slot>
        <div class="admin-ops-summary">
            <div>
                <strong class="admin-ops-count">{{ $ready }}/{{ count($checks) }}</strong>
                <span>kiểm tra hạ tầng đạt</span>
            </div>
            <p>Lần kiểm tra gần nhất {{ $checkedAt }} (giờ Việt Nam)</p>
        </div>
    </x-filament::section>

    <div class="admin-ops-grid">
        @foreach ($checks as $check)
            <x-filament::section :icon="$check['icon']" icon-color="primary">
                <x-slot name="heading">{{ $check['name'] }}</x-slot>
                <x-slot name="description">{{ $check['description'] }}</x-slot>
                <x-filament::badge :color="$check['ready'] ? 'success' : 'warning'"
                    :icon="$check['ready'] ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle'">
                    {{ $check['ready'] ? 'Sẵn sàng' : 'Cần kiểm tra' }}
                </x-filament::badge>
            </x-filament::section>
        @endforeach
    </div>

    <div class="admin-ops-grid admin-ops-grid--integrations">
        <x-filament::section icon="heroicon-o-credit-card" icon-color="primary">
            <x-slot name="heading">Cấu hình thanh toán</x-slot>
            <x-slot name="description">Kiểm tra các trường cấu hình SePay bắt buộc.</x-slot>
            <x-filament::badge :color="$paymentsConfigured ? 'success' : 'warning'">
                {{ $paymentsConfigured ? 'Đã cấu hình' : 'Chưa đủ cấu hình' }}
            </x-filament::badge>
            @unless ($paymentsConfigured)
                <p>{{ $paymentKeyConfigured ? 'Cần bật ít nhất một tài khoản nhận tiền.' : 'Thiếu SEPAY_WEBHOOK_KEY trong cấu hình môi trường.' }}</p>
            @endunless
        </x-filament::section>
        <x-filament::section icon="heroicon-o-queue-list" icon-color="primary">
            <x-slot name="heading">Hàng đợi</x-slot>
            <x-slot name="description">Trình xử lý đang cấu hình. Tiến trình worker chưa được giám sát ở đây.</x-slot>
            <x-filament::badge color="gray">{{ $queueDriver ?: 'Chưa cấu hình' }}</x-filament::badge>
        </x-filament::section>
    </div>
</x-filament-panels::page>
