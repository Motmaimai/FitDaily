import { CookingPot } from "lucide-react";
import { useState } from "react";

const existingPhoto = "fitdaily-demo-bun-thit-nuong";
const demoPrefix = "fitdaily-demo-";
const illustratedDishes = new Set([
    "banh-mi-trung",
    "chao-dau-xanh",
    "bun-nam",
    "com-ca-kho",
    "com-dau-hu",
    "com-dau-do",
    "banh-mi-rau-cu",
    "bun-bo-rau-thom",
    "bun-dau-hu-sa",
    "bun-rieu-chay",
    "chao-ca-loc",
    "chao-yen-mach-bi-do",
    "pho-ga",
    "xoi-ga",
    "com-ga-gung",
    "com-gao-lut-nam",
    "mi-dau-hu-sot-dau-phong",
    "com-trung-ca-chua",
    "mi-rau-cu",
    "com-dau-ga-rau-cu",
    "mien-ga-nam",
    "com-ca-hap-gung",
    "com-tom-bi-xanh",
]);

export default function FoodPhoto({
    slug,
    large = false,
    source,
    name = "",
    compact = false,
}: {
    slug: string;
    large?: boolean;
    source?: string | null;
    name?: string;
    compact?: boolean;
}) {
    const [broken, setBroken] = useState<string | null>(null);
    const shape =
        "relative aspect-[4/3] w-full overflow-hidden " +
        (large ? "rounded-panel" : "");
    const dish = slug.startsWith(demoPrefix)
        ? slug.slice(demoPrefix.length)
        : "";
    const illustration =
        slug === existingPhoto
            ? "/images/vietnamese-meal-640.webp"
            : illustratedDishes.has(dish)
              ? `/images/demo-foods/${dish}.webp`
              : null;
    const image = source || illustration;
    if (image && image !== broken) {
        return (
            <div className={shape}>
                <img
                    src={image}
                    alt={source && !compact ? name : ""}
                    onError={() => setBroken(image)}
                    loading={large ? "eager" : "lazy"}
                    className="size-full object-cover"
                />
                {!source && !compact && (
                    <span className="absolute bottom-2 left-2 rounded-md bg-white/95 px-2 py-1 text-xs text-forest">
                        Ảnh minh họa
                    </span>
                )}
            </div>
        );
    }

    return (
        <div
            className={
                shape +
                " grid place-items-center bg-gradient-to-br from-mint to-canvas text-primary-dark"
            }
        >
            <div className="flex flex-col items-center gap-2">
                <CookingPot
                    size={compact ? 18 : large ? 45 : 32}
                    aria-hidden="true"
                />
                {!compact && (
                    <span className="text-xs text-muted">Chưa có ảnh</span>
                )}
            </div>
        </div>
    );
}
