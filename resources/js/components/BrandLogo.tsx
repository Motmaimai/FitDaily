import { Link } from "@inertiajs/react";

export const brand = "Calo Mỗi Ngày";

export default function BrandLogo({
    compact = false,
    href = "/",
    inverse = false,
}: {
    compact?: boolean;
    href?: string;
    inverse?: boolean;
}) {
    return (
        <Link
            href={href}
            aria-label={brand}
            className={`brand-logo ${inverse ? "brand-logo-inverse" : ""}`}
        >
            <img src="/icons/calo-mark.svg" width="40" height="40" alt="" />
            {!compact && <span>{brand}</span>}
        </Link>
    );
}
