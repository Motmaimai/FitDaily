import { Head, Link } from "@inertiajs/react";
import {
    ArrowRight,
    ArrowUpRight,
    Calculator,
    Camera,
    ChartNoAxesCombined,
    CookingPot,
    Search,
    Utensils,
} from "lucide-react";
import BrandLogo from "../components/BrandLogo";

export default function Home({ authenticated }: { authenticated: boolean }) {
    const start = authenticated ? "/dashboard" : "/register";
    const startLabel = authenticated ? "Mở tổng quan" : "Bắt đầu miễn phí";
    const tools = [
        {
            title: "Tính BMI",
            description: "Hiểu chỉ số khối cơ thể từ chiều cao và cân nặng.",
            href: "/tinh-bmi",
            icon: Calculator,
        },
        {
            title: "Tính BMR & TDEE",
            description:
                "Ước tính năng lượng lúc nghỉ và mức tiêu hao mỗi ngày.",
            href: "/tinh-calo",
            icon: ChartNoAxesCombined,
        },
        {
            title: "Tra bảng calo",
            description: "Tra cứu món Việt, khẩu phần và nguồn dinh dưỡng.",
            href: "/bang-calo",
            icon: Search,
        },
    ];
    return (
        <div className="bg-canvas">
            <Head>
                <title>
                    Tính calo, thực đơn dinh dưỡng &amp; theo dõi cân nặng
                </title>
            </Head>
            <a className="skip-link" href="#noi-dung">
                Đến nội dung chính
            </a>
            <header className="border-b border-line bg-surface">
                <div className="public-layout flex min-h-[4.5rem] items-center justify-between gap-3">
                    <BrandLogo />
                    <nav
                        className="hidden items-center gap-1 rounded-full bg-canvas p-1 text-sm font-medium text-muted md:flex"
                        aria-label="Điều hướng công khai"
                    >
                        <Link
                            href="/tinh-calo"
                            className="rounded-full px-3 py-2 hover:bg-mint hover:text-primary-dark"
                        >
                            Tính calo
                        </Link>
                        <Link
                            href="/bang-calo"
                            className="rounded-full px-3 py-2 hover:bg-mint hover:text-primary-dark"
                        >
                            Bảng calo
                        </Link>
                        <a
                            href="#thuc-don"
                            className="rounded-full px-3 py-2 hover:bg-mint hover:text-primary-dark"
                        >
                            Thực đơn
                        </a>
                        <a
                            href="#cau-hoi"
                            className="rounded-full px-3 py-2 hover:bg-mint hover:text-primary-dark"
                        >
                            Kiến thức
                        </a>
                    </nav>
                    <div className="flex shrink-0 items-center gap-3">
                        {!authenticated && (
                            <Link href="/login" className="text-link">
                                Đăng nhập
                            </Link>
                        )}
                        <Link
                            href={start}
                            className="action hidden lg:inline-flex"
                        >
                            {startLabel} <ArrowUpRight size={16} />
                        </Link>
                    </div>
                </div>
            </header>
            <main id="noi-dung">
                <section className="public-layout public-hero">
                    <div className="min-w-0">
                        <p className="mb-4 inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-semibold text-forest">
                            <Utensils
                                size={14}
                                className="text-primary-dark"
                                aria-hidden="true"
                            />{" "}
                            Dinh dưỡng cho người Việt
                        </p>
                        <h1 className="max-w-xl text-[clamp(2.25rem,5.1vw,4.9rem)] leading-[1.1] font-bold tracking-[-0.065em] text-ink">
                            Ăn ngon mỗi ngày,
                            <br className="hidden xl:block" />{" "}
                            <span className="text-primary-dark">
                                hiểu cơ thể hơn mỗi ngày.
                            </span>
                        </h1>
                        <p className="mt-5 max-w-lg text-base leading-8 text-muted sm:text-lg">
                            Khám phá món Việt và xây dựng thực đơn phù hợp với
                            mục tiêu của bạn.
                        </p>
                        <div className="mt-6 flex flex-wrap gap-3">
                            <Link href={start} className="action">
                                {startLabel}
                                <ArrowRight size={17} aria-hidden="true" />
                            </Link>
                            <Link
                                href="/tinh-calo"
                                className="action-secondary"
                            >
                                <Calculator size={17} aria-hidden="true" /> Tính
                                nhu cầu calo
                            </Link>
                        </div>
                    </div>
                    <figure className="public-photo border-[0.6rem] border-white shadow-panel">
                        <img
                            src="/images/vietnamese-meal-640.webp"
                            srcSet="/images/vietnamese-meal-640.webp 640w, /images/vietnamese-meal-1200.webp 1200w"
                            sizes="(min-width: 1024px) 46vw, 94vw"
                            width="1200"
                            height="900"
                            fetchPriority="high"
                            alt="Bún thịt nướng với rau thơm, dưa leo và nước chấm"
                        />
                        <figcaption className="absolute right-3 bottom-3 rounded-lg bg-surface px-3 py-2 text-xs font-medium text-forest sm:right-5 sm:bottom-5">
                            Bún thịt nướng · Ảnh minh họa
                        </figcaption>
                    </figure>
                </section>

                <section className="border-y border-line bg-surface">
                    <div className="public-layout py-10 sm:py-14">
                        <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">
                            Công cụ dinh dưỡng miễn phí
                        </h2>
                        <div className="mt-6 grid gap-4 sm:grid-cols-3">
                            {tools.map(
                                ({ title, description, href, icon: Icon }) => (
                                    <Link
                                        href={href}
                                        key={href}
                                        className="panel block hover:border-primary"
                                    >
                                        <span className="mb-4 grid size-10 place-items-center rounded-lg bg-mint text-primary-dark">
                                            <Icon
                                                size={21}
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <span className="flex items-center justify-between gap-2 font-bold">
                                            {title}
                                            <ArrowUpRight
                                                size={18}
                                                className="shrink-0 text-primary-dark"
                                            />
                                        </span>
                                        <span className="mt-2 block text-sm leading-relaxed text-muted">
                                            {description}
                                        </span>
                                    </Link>
                                ),
                            )}
                        </div>
                    </div>
                </section>
                <section
                    id="thuc-don"
                    className="public-layout grid gap-4 py-10 sm:grid-cols-2 sm:py-14"
                >
                    <div className="rounded-panel bg-forest p-6 text-white sm:p-8">
                        <Camera size={24} aria-hidden="true" />
                        <h2 className="mt-4 text-2xl font-bold tracking-tight">
                            Chọn món theo thể trạng
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-mint">
                            Chọn món theo mục tiêu, khẩu phần gợi ý và thời gian
                            chuẩn bị.
                        </p>
                        <Link
                            className="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-white underline"
                            href={authenticated ? "/mon-an" : "/register"}
                        >
                            Khám phá món ăn <ArrowRight size={15} />
                        </Link>
                    </div>
                    <div className="rounded-panel border border-line bg-mint p-6 sm:p-8">
                        <CookingPot
                            size={24}
                            className="text-primary-dark"
                            aria-hidden="true"
                        />
                        <h2 className="mt-4 text-2xl font-bold tracking-tight">
                            Lên thực đơn theo sở thích
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-muted">
                            Dùng hồ sơ đã thiết lập để chọn bữa, xem công thức,
                            đổi món và gom nguyên liệu cần mua.
                        </p>
                        <Link
                            className="text-link mt-5"
                            href={
                                authenticated ? "/dashboard#goi-y" : "/register"
                            }
                        >
                            Lên thực đơn <ArrowRight size={15} />
                        </Link>
                    </div>
                </section>
                <section
                    id="cau-hoi"
                    className="public-layout grid gap-6 pb-12 sm:grid-cols-[1fr_1.4fr] sm:pb-16"
                >
                    <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">
                        Câu hỏi thường gặp
                    </h2>
                    <div className="space-y-3">
                        <details className="panel">
                            <summary className="font-semibold">
                                Gợi ý món ăn dựa trên những thông tin nào?
                            </summary>
                            <p className="mt-3 text-sm leading-relaxed text-muted">
                                Gợi ý dựa trên thể trạng, sở thích, dị ứng đã
                                khai báo và các công thức đã xác minh.
                            </p>
                        </details>
                        <details className="panel">
                            <summary className="font-semibold">
                                Tôi cần làm gì để bắt đầu?
                            </summary>
                            <p className="mt-3 text-sm leading-relaxed text-muted">
                                Tạo tài khoản, hoàn thành hồ sơ, sau đó khám phá
                                món ăn hoặc xem công cụ tính nhu cầu năng lượng.
                            </p>
                        </details>
                    </div>
                </section>
            </main>
            <footer className="bg-forest text-white">
                <div className="public-layout flex flex-wrap items-center justify-between gap-5 py-8">
                    <div>
                        <BrandLogo inverse />
                        <p className="mt-2 text-xs text-mint">
                            Hiểu cơ thể. Ăn ngon. Sống khỏe.
                        </p>
                    </div>
                    <nav
                        className="flex flex-wrap gap-4 text-sm"
                        aria-label="Liên kết cuối trang"
                    >
                        <Link href="/tinh-calo">Tính calo</Link>
                        <Link href="/bang-calo">Bảng calo</Link>
                        <Link href={start}>{startLabel}</Link>
                    </nav>
                </div>
            </footer>
        </div>
    );
}
