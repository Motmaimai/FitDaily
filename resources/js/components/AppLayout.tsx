import { Link, usePage } from "@inertiajs/react";
import {
    Camera,
    Compass,
    CreditCard,
    Heart,
    Home,
    UserRound,
} from "lucide-react";
import type { ReactNode } from "react";
import BrandLogo from "./BrandLogo";

const favorites = {
    href: "/yeu-thich",
    label: "Món yêu thích",
    mobile: "Yêu thích",
    icon: Heart,
};
const links = [
    { href: "/dashboard", label: "Trang chủ", mobile: "Trang chủ", icon: Home },
    {
        href: "/mon-an",
        label: "Khám phá món ăn",
        mobile: "Món ăn",
        icon: Compass,
    },
    {
        href: "/goi-dich-vu",
        label: "Gói dịch vụ",
        mobile: "Gói dịch vụ",
        icon: CreditCard,
    },
    {
        href: "/ho-so-suc-khoe",
        label: "Hồ sơ cá nhân",
        mobile: "Cá nhân",
        icon: UserRound,
    },
];

export default function AppLayout({ children }: { children: ReactNode }) {
    const { props, url } = usePage<{
        account: { name: string; plan: string | null } | null;
    }>();
    if (!props.account) return children;
    const scanner = {
        href: "/phan-tich-bua-an",
        label: "Phân tích bữa ăn",
        mobile: "Quét ảnh",
        icon: Camera,
    };
    const desktopLinks = [
        ...links.slice(0, 2),
        scanner,
        favorites,
        ...links.slice(2),
    ];
    const path = url.split(/[?#]/)[0];
    const isCurrent = (href: string) =>
        path === href ||
        path.startsWith(href + "/") ||
        (href === "/ho-so-suc-khoe" && path.startsWith("/suc-khoe/"));
    return (
        <div className="food-app min-h-dvh lg:grid lg:grid-cols-[clamp(15rem,17vw,16rem)_minmax(0,1fr)] lg:items-start lg:gap-6 lg:px-[clamp(1.5rem,1.7vw,2rem)] lg:py-4">
            <a className="skip-link" href="#noi-dung">
                Đến nội dung chính
            </a>
            <aside className="sticky top-4 hidden h-[calc(100dvh-2rem)] flex-col overflow-y-auto rounded-panel border border-line bg-surface px-[clamp(0.875rem,1.35vw,1.75rem)] py-6 shadow-panel lg:flex">
                <div className="px-2">
                    <BrandLogo href="/dashboard" />
                </div>
                <nav
                    aria-label="Điều hướng ứng dụng"
                    className="mt-8 space-y-1"
                >
                    {desktopLinks.map(({ href, label, icon: Icon }) => (
                        <Link
                            aria-current={isCurrent(href) ? "page" : undefined}
                            href={href}
                            key={href}
                            className="flex min-h-12 items-center gap-3 rounded-lg px-3 text-sm font-semibold text-muted hover:bg-mint aria-[current=page]:bg-mint aria-[current=page]:text-primary-dark xl:min-h-13 xl:px-4 "
                        >
                            <Icon
                                size={19}
                                className="shrink-0"
                                aria-hidden="true"
                            />{" "}
                            {label}
                        </Link>
                    ))}
                </nav>
                <Link
                    href="/ho-so-suc-khoe"
                    className="mt-auto flex min-w-0 items-center gap-3 border-t border-line px-2 pt-4 text-sm font-semibold text-forest"
                >
                    <span className="grid size-10 shrink-0 place-items-center rounded-full bg-mint">
                        <UserRound size={17} aria-hidden="true" />
                    </span>
                    <span className="min-w-0">
                        <span className="block truncate">
                            {props.account.name}
                        </span>
                        {props.account.plan && (
                            <span className="block truncate text-xs font-normal text-muted">
                                {props.account.plan}
                            </span>
                        )}
                    </span>
                </Link>
            </aside>
            <header className="sticky top-0 z-20 border-b border-line bg-surface lg:hidden">
                <div className="public-layout flex min-h-16 items-center justify-between gap-4">
                    <BrandLogo href="/dashboard" />
                    <Link
                        href="/ho-so-suc-khoe"
                        className="max-w-40 truncate text-sm font-semibold text-primary-dark"
                    >
                        {props.account.name}
                    </Link>
                </div>
            </header>
            <div
                id="noi-dung"
                tabIndex={-1}
                className="food-app-content min-w-0 pb-[calc(5rem+env(safe-area-inset-bottom))] lg:pb-0"
            >
                {children}
            </div>
            <nav
                aria-label="Điều hướng nhanh"
                className="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-line bg-surface/95 backdrop-blur pb-[env(safe-area-inset-bottom)] lg:hidden"
            >
                {[...links.slice(0, 2), scanner, favorites, links[3]].map(
                    ({ href, mobile, icon: Icon }) => (
                        <Link
                            key={href}
                            href={href}
                            aria-current={isCurrent(href) ? "page" : undefined}
                            className="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 px-1 text-center text-xs font-semibold text-muted aria-[current=page]:bg-mint aria-[current=page]:text-primary-dark"
                        >
                            <Icon size={19} aria-hidden="true" />
                            {mobile}
                        </Link>
                    ),
                )}
            </nav>
        </div>
    );
}
