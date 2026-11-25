import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import type { ReactNode } from "react";
import BrandLogo from "./BrandLogo";

export default function AuthLayout({
    children,
    navigation,
    footer,
}: {
    children: ReactNode;
    navigation: ReactNode;
    footer?: ReactNode;
}) {
    return (
        <main className="mx-auto grid min-h-dvh w-full max-w-[1440px] items-center gap-8 px-5 py-6 sm:px-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-12 lg:py-8 xl:px-12">
            <aside className="relative isolate hidden min-h-[44rem] self-stretch overflow-hidden rounded-[2rem] bg-forest lg:block">
                <img
                    src="/images/vietnamese-meal-1200.webp"
                    alt=""
                    className="absolute inset-0 -z-20 h-full w-full object-cover"
                />
                <div
                    className="absolute inset-0 -z-10 bg-gradient-to-b from-forest/75 via-forest/5 to-forest/95"
                    aria-hidden="true"
                />
                <div className="flex h-full flex-col justify-between p-9 xl:p-12">
                    <BrandLogo inverse />
                    <div className="max-w-sm text-white">
                        <p className="text-4xl leading-tight font-bold tracking-tight xl:text-5xl">
                            Tìm món hợp với bạn
                        </p>
                        <p className="mt-4 max-w-xs text-sm leading-relaxed text-mint">
                            Khám phá món Việt và khẩu phần gợi ý theo thể trạng
                            của bạn.
                        </p>
                    </div>
                </div>
            </aside>
            <section className="mx-auto w-full min-w-0 max-w-lg">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div className="lg:hidden">
                        <BrandLogo />
                    </div>
                    <Link
                        href="/"
                        className="hidden items-center gap-2 text-sm font-semibold text-muted hover:text-forest lg:inline-flex"
                    >
                        <ArrowLeft size={15} aria-hidden="true" /> Trang chủ
                    </Link>
                    {navigation}
                </div>
                <div className="auth-card">{children}</div>
                {footer}
            </section>
        </main>
    );
}
