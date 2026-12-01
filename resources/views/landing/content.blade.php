@php
    $start = $authenticated ? '/dashboard' : '/register';
    $startLabel = $authenticated ? 'Mở tổng quan' : 'Bắt đầu miễn phí';
    $meals = [
        ['bua-sang', 'Bữa sáng'],
        ['bua-trua', 'Bữa trưa'],
        ['bua-toi', 'Bữa tối'],
    ];
    $faqs = [
        'Tôi có thể tính calo mà không đăng ký không?' => 'Có. Bạn có thể tính BMI, BMR và TDEE, rồi xem và đổi gợi ý món sáng, trưa, tối ngay trong công cụ miễn phí.',
        'Gợi ý món ăn dựa trên thông tin nào?' => 'Công cụ miễn phí dùng mức năng lượng ước tính. Khi có tài khoản, gợi ý còn dựa trên mục tiêu, sở thích và các dị ứng bạn khai báo.',
        'AI có thể phân tích gì từ ảnh bữa ăn?' => 'AI nhận diện món trong ảnh và ước tính khẩu phần, năng lượng và dưỡng chất. Kết quả có thể thay đổi theo góc chụp và các nguyên liệu khó thấy.',
        'Tôi cần gì để dùng tính năng phân tích ảnh?' => 'Bạn cần tài khoản đã xác minh email và gói dịch vụ có lượt phân tích ảnh. Bạn có thể xem quyền lợi trong trang Gói dịch vụ sau khi đăng nhập.',
    ];
@endphp

<a class="skip-link" href="#noi-dung">Đến nội dung chính</a>
<header class="border-b border-line bg-surface">
    <div class="public-layout flex min-h-[4.5rem] flex-wrap items-center justify-between gap-x-4 gap-y-0">
        <a href="/" class="brand-logo" aria-label="Calo Mỗi Ngày">
            <img src="/icons/calo-mark.svg" width="40" height="40" alt="">
            <span>Calo Mỗi Ngày</span>
        </a>
        <nav aria-label="Điều hướng công khai" class="order-last flex w-full flex-wrap items-center gap-x-1 border-t border-line text-sm font-medium text-muted md:order-none md:w-auto md:rounded-full md:border-0 md:bg-canvas md:px-1">
            <a href="/cong-cu-nang-luong" class="inline-flex min-h-11 items-center rounded-full px-3 hover:bg-mint hover:text-primary-dark">Tính calo</a>
            <a href="#kho-mon-viet" class="inline-flex min-h-11 items-center rounded-full px-3 hover:bg-mint hover:text-primary-dark">Kho món Việt</a>
            <a href="#phan-tich-ai" class="inline-flex min-h-11 items-center rounded-full px-3 hover:bg-mint hover:text-primary-dark">Phân tích ảnh AI</a>
        </nav>
        <div class="flex min-h-14 items-center gap-3">
            @if (! $authenticated)
                <a href="/login" class="text-link">Đăng nhập</a>
            @endif
            <a href="{{ $start }}" class="action hidden lg:inline-flex">{{ $startLabel }} <x-heroicon-o-arrow-up-right class="size-4" aria-hidden="true" /></a>
        </div>
    </div>
</header>
<main id="noi-dung">
    <section class="public-layout public-hero">
        <div class="min-w-0">
            <h1 class="max-w-xl text-[clamp(2.25rem,4.45vw,4.35rem)] leading-[1.12] font-bold tracking-[-0.055em] text-balance text-ink">
                Tính calo và chọn món Việt cho mỗi bữa
            </h1>
            <p class="mt-4 max-w-lg text-base leading-relaxed text-muted sm:text-lg">
                Ước tính nhu cầu năng lượng, tìm món theo khẩu phần và xem thành phần dinh dưỡng từ ảnh bữa ăn với AI.
            </p>
            <div class="mt-6 flex flex-wrap gap-2.5">
                <a href="/cong-cu-nang-luong" class="action">Tính calo miễn phí <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
                <a href="/mon-an" class="action-secondary">Khám phá món ăn</a>
            </div>
            <p class="mt-4 text-sm text-muted">Tính calo và thử gợi ý món mà không cần tài khoản.</p>
        </div>
        <figure class="public-photo border-8 border-surface shadow-panel">
            <img src="/images/vietnamese-meal-640.webp" srcset="/images/vietnamese-meal-640.webp 640w, /images/vietnamese-meal-1200.webp 1200w"
                sizes="(min-width: 1024px) 46vw, 92vw" width="1200" height="900" fetchpriority="high"
                alt="Bún thịt nướng với rau thơm, dưa leo và nước chấm">
            <figcaption class="absolute right-2 bottom-2 rounded-lg bg-surface px-3 py-2 text-xs font-medium text-forest sm:right-4 sm:bottom-4">Bún thịt nướng · Ảnh minh họa</figcaption>
        </figure>
    </section>

    <section id="phan-tich-ai" class="scroll-mt-4 border-y border-line bg-surface">
        <div class="public-layout grid items-center gap-7 py-10 sm:py-14 lg:grid-cols-[1fr_1.12fr] lg:gap-14">
            <div class="space-y-4">
                <span class="grid size-11 place-items-center rounded-xl bg-mint text-primary-dark"><x-heroicon-o-camera class="size-5" aria-hidden="true" /></span>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Phân tích ảnh bữa ăn bằng AI</h2>
                <p class="max-w-lg leading-relaxed text-muted">Chụp hoặc tải ảnh để nhận diện món, ước tính khẩu phần, calo, chất đạm, tinh bột và chất béo. Xem lại lịch sử và báo cáo từ ảnh đã phân tích.</p>
                <a href="/phan-tich-bua-an" class="action">Mở phân tích ảnh <x-heroicon-o-arrow-up-right class="size-4" aria-hidden="true" /></a>
                <p class="text-sm text-muted">Dành cho tài khoản đã xác minh email và có gói hỗ trợ phân tích ảnh.</p>
            </div>
            <div class="grid min-w-0 items-center gap-3 rounded-panel border border-line bg-canvas p-3 min-[500px]:grid-cols-[1fr_1fr] sm:p-4">
                <figure class="relative min-w-0 overflow-hidden rounded-xl">
                    <img class="aspect-[5/4] w-full object-cover" src="/images/demo-foods/com-ca-kho.webp"
                        width="640" height="480" loading="lazy" decoding="async" alt="Cơm cá kho dùng làm ví dụ phân tích ảnh">
                    <span class="pointer-events-none absolute inset-4 rounded-xl border-2 border-dashed border-white/90" aria-hidden="true"></span>
                </figure>
                <div class="space-y-3 rounded-xl border border-line bg-surface p-4">
                    <p class="text-xs font-semibold text-primary">Minh họa kết quả</p>
                    <div>
                        <p class="font-semibold">Cơm cá kho</p>
                        <p class="text-2xl font-bold text-primary-dark">461 <span class="text-sm font-medium">kcal</span></p>
                    </div>
                    <p class="border-t border-line pt-3 text-xs leading-relaxed text-muted">Số liệu minh họa. Kết quả thực tế thay đổi theo ảnh và khẩu phần.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="kho-mon-viet" class="public-layout scroll-mt-4 space-y-5 py-10 sm:py-14">
        <div class="max-w-2xl space-y-2">
            <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Kho món Việt, công thức và bảng calo</h2>
            <p class="leading-relaxed text-muted">Tìm món theo tên hoặc nguyên liệu. Xem năng lượng, định lượng và cách chế biến trong từng công thức có sẵn.</p>
        </div>
        <form action="/mon-an" method="get" role="search" class="flex max-w-2xl flex-wrap items-end gap-2" aria-label="Tìm món Việt">
            <div class="min-w-0 flex-[1_1_13rem]">
                <label for="landing-food-search" class="text-sm font-semibold">Tìm món hoặc nguyên liệu</label>
                <input id="landing-food-search" name="q" class="field bg-surface" type="search" placeholder="Ví dụ: cơm gà, thịt heo" maxlength="100">
            </div>
            <button type="submit" class="action"><x-heroicon-o-magnifying-glass class="size-4" aria-hidden="true" /> Tìm món</button>
        </form>
        <nav class="flex flex-wrap gap-2" aria-label="Khám phá món theo bữa">
            @foreach ($meals as [$slug, $label])
                <a class="action-secondary" href="/mon-an/{{ $slug }}">{{ $label }}</a>
            @endforeach
            <a class="action-secondary" href="/mon-an">Tất cả món ăn <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
        </nav>
        @if ($foods->isNotEmpty())
            <div class="grid grid-cols-1 gap-3 min-[370px]:grid-cols-2 md:grid-cols-4">
                @foreach ($foods as $food)
                    @php
                        $demo = str_starts_with($food->slug, 'fitdaily-demo-');
                        $illustration = '/images/demo-foods/'.substr($food->slug, strlen('fitdaily-demo-')).'.webp';
                        $image = $food->imageUrl() ?? ($demo && is_file(public_path($illustration)) ? $illustration : null);
                    @endphp
                    <a href="{{ route('catalog.show', $food->slug, false) }}" class="group min-w-0 rounded-xl border border-line bg-surface p-2 shadow-panel hover:border-primary/50">
                        <div class="grid aspect-[4/3] place-items-center overflow-hidden rounded-lg bg-mint text-primary-dark">
                            @if ($image)
                                <img src="{{ $image }}" alt="" width="320" height="240" loading="lazy" decoding="async" class="size-full object-cover">
                            @else
                                <x-heroicon-o-book-open class="size-8" aria-hidden="true" />
                            @endif
                        </div>
                        <div class="space-y-1 px-2 py-3">
                            <h3 class="text-sm font-semibold break-words group-hover:text-primary">{{ $food->name }}</h3>
                            <p class="text-xs text-muted">{{ number_format((float) $food->energy, 1, ',', '.') }} kcal / 100 {{ $food->basis }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section id="thuc-don" class="scroll-mt-4 border-y border-line bg-surface">
        <div class="public-layout grid gap-5 py-10 sm:py-14 lg:grid-cols-2">
            <div class="panel space-y-3 bg-mint">
                <x-heroicon-o-calculator class="size-6 text-primary-dark" aria-hidden="true" />
                <h2 class="text-xl font-bold sm:text-2xl">Tính BMI, BMR và TDEE</h2>
                <p class="text-sm leading-relaxed text-muted">Nhập cân nặng, chiều cao, tuổi và mức vận động để ước tính nhu cầu năng lượng mỗi ngày.</p>
                <a href="/cong-cu-nang-luong" class="text-link inline-flex min-h-11 items-center gap-2">Mở công cụ tính calo <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <div class="panel space-y-3">
                <x-heroicon-o-calendar-days class="size-6 text-primary-dark" aria-hidden="true" />
                <h2 class="text-xl font-bold sm:text-2xl">Thực đơn sáng, trưa và tối</h2>
                <p class="text-sm leading-relaxed text-muted">Thử đổi món theo kết quả tính năng lượng. Có tài khoản, bạn có thể xem lịch bữa ăn và gợi ý theo hồ sơ, mục tiêu và sở thích.</p>
                <a href="{{ $authenticated ? '/dashboard#goi-y' : '/cong-cu-nang-luong' }}" class="text-link inline-flex min-h-11 items-center gap-2">{{ $authenticated ? 'Xem thực đơn của bạn' : 'Thử gợi ý món theo bữa' }} <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
        </div>
    </section>
    <section id="cau-hoi" class="public-layout grid scroll-mt-4 gap-5 py-10 sm:py-14 lg:grid-cols-[1fr_1.45fr]">
        <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Câu hỏi thường gặp</h2>
        <div class="space-y-2">
            @foreach ($faqs as $question => $answer)
                <details class="group rounded-xl border border-line bg-surface px-4">
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 py-2.5 text-sm font-semibold [&::-webkit-details-marker]:hidden">{{ $question }}
                        <x-heroicon-o-chevron-down class="size-4 shrink-0 text-muted group-open:rotate-180" aria-hidden="true" />
                    </summary>
                    <p class="pb-4 text-sm leading-relaxed text-muted">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>
    <section class="public-layout pb-10 sm:pb-14">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-panel bg-mint p-5 sm:p-7">
            <div class="min-w-0 space-y-1">
                <h2 class="text-xl font-bold text-primary-dark sm:text-2xl">Lưu món yêu thích và theo dõi lịch bữa ăn</h2>
                <p class="text-sm text-muted">Dùng tài khoản để lưu hồ sơ và xem gợi ý theo mục tiêu của bạn.</p>
            </div>
            <a href="{{ $start }}" class="action">{{ $startLabel }} <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
    </section>
</main>
<footer class="bg-forest text-white">
    <div class="public-layout flex flex-wrap items-center justify-between gap-4 py-6">
        <a href="/" class="brand-logo brand-logo-inverse" aria-label="Calo Mỗi Ngày">
            <img src="/icons/calo-mark.svg" width="40" height="40" alt="">
            <span>Calo Mỗi Ngày</span>
        </a>
        <nav class="flex flex-wrap gap-x-4 text-sm" aria-label="Liên kết cuối trang">
            <a class="inline-flex min-h-11 items-center hover:underline" href="/cong-cu-nang-luong">Tính calo</a>
            <a class="inline-flex min-h-11 items-center hover:underline" href="/mon-an">Bảng calo món Việt</a>
            <a class="inline-flex min-h-11 items-center hover:underline" href="#phan-tich-ai">Phân tích ảnh AI</a>
        </nav>
    </div>
</footer>
