import { Head, Link, router, usePage } from "@inertiajs/react";
import {
    ArrowUpRight,
    Clock3,
    Flame,
    Heart,
    Search,
    ShoppingBag,
    SlidersHorizontal,
    Utensils,
} from "lucide-react";

import axios from "axios";
import { useEffect, useRef, useState } from "react";
import FoodPhoto from "../components/FoodPhoto";
import BrandLogo from "../components/BrandLogo";
import FilterDropdown from "../components/FilterDropdown";

type Listing = {
    id?: number;
    saved?: boolean | null;
    slug: string;
    name: string;
    image?: string | null;
    basis?: string;
    energy?: number | string | null;
    source_label?: string | null;
};
type Detail = Listing & {
    description: string | null;
    gallery: string[];
    source_url: string | null;
    servings: { id: number; label: string; amount: string }[];
} & Record<string, unknown>;
type Page = {
    data: Listing[];
    total?: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
type Filters = Partial<
    Record<"min_kcal" | "max_kcal" | "basis" | "collection" | "sort", string>
>;
type Nutrition = Record<string, number | string | null | undefined>;
type Portion = { amount: number; unit: string; nutrients: Nutrition };
type Favorite = { id: number; saved: boolean };
type Recipe = {
    instructions: string;
    prep_minutes: number;
    cook_minutes: number | null;
    serves: number | null;
    allergens: string[];
    ingredients: { id: number; name: string; amount: string; unit: string }[];
};
type Product = {
    id: number;
    name: string;
    ingredient: string | null;
    platform: string;
    merchantDomain: string | null;
    image: string | null;
    price: number | null;
};
const slots = {
    breakfast: { slug: "bua-sang", label: "Bữa sáng" },
    lunch: { slug: "bua-trua", label: "Bữa trưa" },
    dinner: { slug: "bua-toi", label: "Bữa tối" },
};
const nutrients = [
    ["energy", "Năng lượng", "kcal"],
    ["protein", "Chất đạm", "g"],
    ["carbs", "Tinh bột", "g"],
    ["fat", "Chất béo", "g"],
    ["fiber", "Chất xơ", "g"],
] as const;
const number = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 1 });

function AffiliateProductCard({ item }: { item: Product }) {
    const [brokenImage, setBrokenImage] = useState<string | null>(null);
    const destination = item.merchantDomain ?? item.platform;

    return (
        <article className="flex min-w-0 flex-col gap-3 rounded-xl border border-line bg-surface p-3">
            <div className="flex min-w-0 flex-1 items-start gap-3">
                <div className="grid size-22 shrink-0 place-items-center overflow-hidden rounded-lg border border-line bg-canvas text-primary-dark">
                    {item.image && item.image !== brokenImage ? (
                        <img
                            src={item.image}
                            alt=""
                            loading="lazy"
                            className="size-full object-contain"
                            onError={() => setBrokenImage(item.image)}
                        />
                    ) : (
                        <ShoppingBag size={22} aria-hidden="true" />
                    )}
                </div>
                <div className="min-w-0 flex-1 space-y-1.5">
                    <span className="inline-block max-w-full rounded-md bg-mint px-2 py-1 text-xs font-semibold break-all text-primary-dark">
                        {destination}
                    </span>
                    <h3 className="text-sm leading-snug font-semibold break-words text-ink">
                        {item.name}
                    </h3>
                    {item.ingredient && (
                        <p className="text-xs leading-snug break-words text-muted">
                            Nguyên liệu liên quan · {item.ingredient}
                        </p>
                    )}
                </div>
            </div>
            <div className="flex flex-wrap items-end justify-between gap-2 border-t border-line pt-3">
                <div className="self-center">
                    {item.price != null ? (
                        <>
                            <p className="text-xs text-muted">Giá tham khảo</p>
                            <p className="text-base font-bold text-primary-dark tabular-nums">
                                {number.format(item.price)} ₫
                            </p>
                        </>
                    ) : (
                        <p className="text-xs text-muted">Giá tại nơi bán</p>
                    )}
                </div>
                <a
                    className="action-secondary"
                    href={`/mua-nguyen-lieu/${item.id}`}
                    target="_blank"
                    rel="sponsored noreferrer noopener"
                    referrerPolicy="no-referrer"
                    aria-label={`Xem ${item.name} tại ${destination} (mở tab mới)`}
                >
                    Xem sản phẩm <ArrowUpRight size={15} aria-hidden="true" />
                </a>
            </div>
        </article>
    );
}

export default function Catalog({
    foods,
    q,
    filters: incomingFilters = {},
    food,
    meal,
    favoritesOnly,
    savedSort = "recent",
    savedMeal = "",
    favorite,
    suggestion,
    recipe,
    portion,
    products = [],
    related = [],
}: {
    foods: Page | null;
    q: string;
    filters?: Filters;
    food: Detail | null;
    meal?: keyof typeof slots | null;
    favoritesOnly?: boolean;
    savedSort?: string;
    savedMeal?: string | null;
    favorite?: Favorite | null;
    suggestion?: { grams: number; reason: string } | null;
    recipe?: Recipe | null;
    portion?: Portion | null;
    products?: Product[];
    related?: Listing[];
}) {
    const filters = Array.isArray(incomingFilters) ? {} : incomingFilters;
    const savedFiltersActive = Boolean(
        q || savedMeal || savedSort !== "recent",
    );
    const account = usePage<{ account: { name: string } | null }>().props
        .account;

    const path = meal ? `/mon-an/${slots[meal].slug}` : "/mon-an";
    const title =
        food?.name ??
        (favoritesOnly
            ? "Món yêu thích"
            : meal
              ? `Món ăn cho ${slots[meal].label.toLowerCase()}`
              : "Khám phá món ăn");

    return (
        <main className="public-layout space-y-6 py-6 sm:py-9">
            <Head title={title} />
            {!account && (
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <BrandLogo />
                    <Link className="text-link" href="/register">
                        Nhận gợi ý cá nhân
                    </Link>
                </header>
            )}
            {food ? (
                <>
                    <nav className="text-link" aria-label="Đường dẫn">
                        <Link href="/mon-an">Khám phá món ăn</Link>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page">{title}</span>
                    </nav>
                    <FoodOverview
                        key={`overview-${food.slug}`}
                        food={food}
                        recipe={recipe}
                        portion={portion}
                        suggestion={suggestion}
                        favorite={favorite}
                    />
                    <FoodRecipe key={`recipe-${food.slug}`} recipe={recipe} />
                    <FoodNutrition food={food} portion={portion} />
                    {products.length > 0 && (
                        <section
                            className="panel space-y-4"
                            aria-labelledby="affiliate-products-heading"
                        >
                            <div className="flex items-center gap-3">
                                <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-mint text-primary-dark">
                                    <ShoppingBag size={19} aria-hidden="true" />
                                </span>
                                <h2
                                    id="affiliate-products-heading"
                                    className="panel-title"
                                >
                                    Mua nguyên liệu và dụng cụ
                                </h2>
                            </div>
                            <div className="grid grid-cols-[repeat(auto-fill,minmax(min(100%,19rem),1fr))] gap-3">
                                {products.map((item) => (
                                    <AffiliateProductCard
                                        key={item.id}
                                        item={item}
                                    />
                                ))}
                            </div>
                            <p className="border-t border-line pt-3 text-xs leading-relaxed text-muted">
                                Giá và tình trạng hàng do nơi bán cập nhật. Calo
                                Mỗi Ngày có thể nhận hoa hồng từ các liên kết
                                tiếp thị.
                            </p>
                        </section>
                    )}
                    {related.length > 0 && (
                        <section className="space-y-3">
                            <h2 className="panel-title">
                                Món bạn có thể xem thêm
                            </h2>
                            <FoodGrid foods={related} />
                        </section>
                    )}
                </>
            ) : (
                <>
                    {favoritesOnly ? (
                        <header className="space-y-4">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h1 className="text-3xl font-bold tracking-tight">
                                        {title}
                                    </h1>
                                    <span className="rounded-full bg-mint px-2.5 py-1 text-xs font-semibold text-primary-dark">
                                        {number.format(foods?.total ?? 0)} món
                                    </span>
                                </div>
                                <Link
                                    href="/mon-an"
                                    className="action-secondary"
                                >
                                    Khám phá món ăn{" "}
                                    <ArrowUpRight
                                        size={16}
                                        aria-hidden="true"
                                    />
                                </Link>
                            </div>
                            <form
                                className="panel grid items-stretch gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))] [&_summary]:h-14"
                                key={JSON.stringify([q, savedSort, savedMeal])}
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    router.get(
                                        "/yeu-thich",
                                        Object.fromEntries(
                                            new FormData(event.currentTarget),
                                        ),
                                        { preserveScroll: true },
                                    );
                                }}
                            >
                                <label className="relative flex h-14 min-w-0 items-center gap-2 rounded-xl border border-line bg-surface px-3 focus-within:outline-2 focus-within:outline-primary">
                                    <span className="sr-only">
                                        Tìm trong món đã lưu
                                    </span>
                                    <Search
                                        size={18}
                                        className="shrink-0 text-muted"
                                        aria-hidden="true"
                                    />
                                    <input
                                        name="q"
                                        type="search"
                                        maxLength={100}
                                        defaultValue={q}
                                        placeholder="Tìm trong món đã lưu"
                                        className="h-full min-w-0 flex-1 rounded-lg bg-transparent text-sm outline-none"
                                    />
                                </label>
                                <div className="contents">
                                    <CatalogChoice
                                        name="meal"
                                        label="Bữa ăn"
                                        initial={savedMeal ?? ""}
                                        options={[
                                            { value: "", label: "Tất cả bữa" },
                                            ...Object.entries(slots).map(
                                                ([value, slot]) => ({
                                                    value,
                                                    label: slot.label,
                                                }),
                                            ),
                                        ]}
                                    />
                                    <CatalogChoice
                                        name="saved_sort"
                                        label="Sắp xếp"
                                        initial={savedSort}
                                        options={[
                                            {
                                                value: "recent",
                                                label: "Lưu gần đây",
                                            },
                                            {
                                                value: "name",
                                                label: "Theo tên",
                                            },
                                        ]}
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="action h-14 w-full justify-center rounded-xl"
                                >
                                    Lọc món đã lưu
                                </button>
                                {savedFiltersActive && (
                                    <div className="flex items-center justify-end border-t border-line pt-2 sm:col-span-2 lg:col-span-4">
                                        <Link
                                            href="/yeu-thich"
                                            preserveScroll
                                            className="text-link inline-flex min-h-11 items-center text-sm"
                                        >
                                            Xóa bộ lọc
                                        </Link>
                                    </div>
                                )}
                            </form>
                        </header>
                    ) : (
                        <>
                            <header className="space-y-2">
                                <h1 className="text-3xl font-bold tracking-tight">
                                    {title}
                                </h1>
                                <p className="text-sm text-muted">
                                    Tìm món theo bữa, nguyên liệu và mức năng
                                    lượng bạn muốn.
                                </p>
                            </header>
                            <nav
                                className="flex flex-wrap gap-2"
                                aria-label="Nhóm món ăn"
                            >
                                <Link
                                    className="action-secondary aria-[current=page]:border-primary/40 aria-[current=page]:bg-mint aria-[current=page]:text-primary-dark"
                                    href="/mon-an"
                                    data={{ ...filters, q }}
                                    aria-current={meal ? undefined : "page"}
                                >
                                    Tất cả
                                </Link>
                                {Object.entries(slots).map(([key, slot]) => (
                                    <Link
                                        className="action-secondary aria-[current=page]:border-primary/40 aria-[current=page]:bg-mint aria-[current=page]:text-primary-dark"
                                        href={`/mon-an/${slot.slug}`}
                                        data={{ ...filters, q }}
                                        key={key}
                                        aria-current={
                                            meal === key ? "page" : undefined
                                        }
                                    >
                                        {slot.label}
                                    </Link>
                                ))}
                                <Link
                                    className="action-secondary"
                                    href={
                                        account
                                            ? "/dashboard#goi-y"
                                            : "/register"
                                    }
                                >
                                    Phù hợp với bạn
                                </Link>
                            </nav>
                        </>
                    )}
                    <div
                        className={
                            favoritesOnly
                                ? ""
                                : "grid items-start gap-5 xl:grid-cols-[15rem_minmax(0,1fr)]"
                        }
                    >
                        {!favoritesOnly && (
                            <DiscoveryFilters
                                key={JSON.stringify([path, q, filters])}
                                path={path}
                                q={q}
                                filters={filters}
                            />
                        )}
                        <div className="min-w-0 space-y-4">
                            {!favoritesOnly && (
                                <div className="flex items-baseline justify-between gap-2">
                                    <h2 className="text-xl font-bold">
                                        Kết quả
                                    </h2>
                                    <p className="text-sm text-muted">
                                        {number.format(foods?.total ?? 0)} món
                                    </p>
                                </div>
                            )}
                            {foods?.data.length ? (
                                <FoodGrid
                                    foods={foods.data}
                                    favoritesOnly={favoritesOnly}
                                />
                            ) : (
                                <p className="rounded-xl bg-surface p-4 text-muted">
                                    {favoritesOnly
                                        ? savedFiltersActive
                                            ? "Không có món đã lưu khớp bộ lọc."
                                            : "Bạn chưa lưu món yêu thích nào."
                                        : "Chưa có món khớp. Hãy thử mở rộng khoảng calo hoặc đổi bộ lọc."}
                                </p>
                            )}
                            <nav
                                className="flex flex-wrap gap-2"
                                aria-label="Phân trang"
                            >
                                {foods?.prev_page_url && (
                                    <Link
                                        className="action-secondary"
                                        href={foods.prev_page_url}
                                    >
                                        Trang trước
                                    </Link>
                                )}
                                {foods?.next_page_url && (
                                    <Link
                                        className="action-secondary"
                                        href={foods.next_page_url}
                                    >
                                        Trang tiếp
                                    </Link>
                                )}
                            </nav>
                        </div>
                    </div>
                </>
            )}
        </main>
    );
}

function FoodOverview({
    food,
    recipe,
    portion,
    suggestion,
    favorite,
}: {
    food: Detail;
    recipe?: Recipe | null;
    portion?: Portion | null;
    suggestion?: { grams: number; reason: string } | null;
    favorite?: Favorite | null;
}) {
    const [selectedImage, setSelectedImage] = useState<string | null>(
        food.image ?? null,
    );
    const images = [...new Set([food.image ?? null, ...food.gallery])];
    const energy = portion?.nutrients.energy ?? (portion ? null : food.energy);

    return (
        <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <div className="min-w-0 space-y-2">
                <div className="overflow-hidden rounded-panel border border-line bg-canvas [&>div]:aspect-[16/10]">
                    <FoodImage
                        image={selectedImage}
                        name={food.name}
                        slug={food.slug}
                        large
                    />
                </div>
                {images.length > 1 && (
                    <ul
                        className="flex gap-2 overflow-x-auto px-1 py-1"
                        aria-label="Ảnh món ăn"
                    >
                        {images.map((image, index) => (
                            <li key={image ?? "cover"} className="shrink-0">
                                <button
                                    type="button"
                                    aria-pressed={selectedImage === image}
                                    aria-label={`Xem ảnh ${index + 1} của ${food.name}`}
                                    onClick={() => setSelectedImage(image)}
                                    className="block w-20 cursor-pointer overflow-hidden rounded-lg border-2 border-line aria-pressed:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:w-24"
                                >
                                    <FoodPhoto
                                        slug={image ? "" : food.slug}
                                        source={image}
                                        compact
                                    />
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            <section className="panel space-y-4">
                <div className="flex items-start justify-between gap-3">
                    <h1 className="min-w-0 text-3xl font-bold break-words tracking-tight sm:text-4xl">
                        {food.name}
                    </h1>
                    {favorite && (
                        <button
                            type="button"
                            aria-pressed={favorite.saved}
                            aria-label={
                                favorite.saved
                                    ? "Bỏ yêu thích"
                                    : "Lưu món yêu thích"
                            }
                            className="action-secondary shrink-0 aria-pressed:border-primary/40 aria-pressed:bg-mint"
                            onClick={() =>
                                router.put(
                                    `/yeu-thich/${favorite.id}`,
                                    { saved: !favorite.saved },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Heart
                                size={19}
                                fill={favorite.saved ? "currentColor" : "none"}
                                aria-hidden="true"
                            />
                        </button>
                    )}
                </div>
                {food.description && (
                    <p className="max-w-prose text-sm leading-relaxed text-muted sm:text-base">
                        {food.description}
                    </p>
                )}
                <dl className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    {recipe && (
                        <OverviewMetric
                            label="Chuẩn bị"
                            text={`${recipe.prep_minutes} phút`}
                        />
                    )}
                    {recipe?.cook_minutes != null && (
                        <OverviewMetric
                            label="Nấu"
                            text={`${recipe.cook_minutes} phút`}
                        />
                    )}
                    {recipe?.serves != null && (
                        <OverviewMetric
                            label="Công thức cho"
                            text={`${recipe.serves} phần`}
                        />
                    )}
                    {portion && (
                        <OverviewMetric
                            label="Khẩu phần tham khảo"
                            text={`${number.format(portion.amount)} ${portion.unit}`}
                        />
                    )}
                    {energy != null && (
                        <OverviewMetric
                            label={
                                portion
                                    ? "Năng lượng / phần"
                                    : `Năng lượng / 100 ${food.basis}`
                            }
                            text={`${number.format(Number(energy))} kcal`}
                        />
                    )}
                </dl>
                {suggestion && (
                    <p className="rounded-xl bg-mint p-3 text-sm text-primary-dark">
                        <strong>
                            Gợi ý cho bạn · {number.format(suggestion.grams)} g.
                        </strong>{" "}
                        {suggestion.reason}
                    </p>
                )}
                <div className="flex flex-wrap gap-2">
                    {recipe && (
                        <a className="action" href="#cach-che-bien">
                            <Utensils size={17} aria-hidden="true" /> Bắt đầu
                            chế biến
                        </a>
                    )}
                    <a className="action-secondary" href="#dinh-duong">
                        Xem dinh dưỡng
                    </a>
                </div>
            </section>
        </div>
    );
}

function OverviewMetric({ label, text }: { label: string; text: string }) {
    return (
        <div className="rounded-xl border border-line bg-canvas px-3 py-2">
            <dt className="text-xs text-muted">{label}</dt>
            <dd className="mt-1 text-sm font-semibold tabular-nums">{text}</dd>
        </div>
    );
}

function FoodRecipe({ recipe }: { recipe?: Recipe | null }) {
    const [checked, setChecked] = useState<number[]>([]);
    if (!recipe)
        return (
            <section className="panel space-y-2">
                <h2 className="panel-title">Cách chế biến</h2>
                <p className="text-sm text-muted">
                    Món này chưa có công thức đã xác minh.
                </p>
            </section>
        );
    const steps = recipe.instructions
        .trim()
        .split(/\r?\n+|\s+(?=Bước\s+\d{1,2}[.):]\s+)/iu)
        .map((step) =>
            step.trim().replace(/^(?:Bước\s+)?\d{1,2}[.):]\s*/iu, ""),
        )
        .filter(Boolean);
    const units: Record<string, string> = { qua: "quả", goi: "gói" };

    return (
        <div
            id="cach-che-bien"
            className="grid scroll-mt-20 items-start gap-4 lg:grid-cols-[minmax(0,0.76fr)_minmax(0,1.24fr)]"
        >
            <section className="panel space-y-3">
                <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 className="panel-title">Nguyên liệu</h2>
                    {recipe.ingredients.length > 0 && (
                        <span
                            className="text-xs font-semibold text-muted"
                            role="status"
                        >
                            {checked.length}/{recipe.ingredients.length} đã
                            chuẩn bị
                        </span>
                    )}
                </div>
                {recipe.ingredients.length ? (
                    <ul className="divide-y divide-line">
                        {recipe.ingredients.map((item) => (
                            <li key={item.id}>
                                <label className="flex min-h-11 cursor-pointer flex-wrap items-center justify-between gap-2 py-2 text-sm">
                                    <span className="flex min-w-0 items-center gap-2">
                                        <input
                                            type="checkbox"
                                            checked={checked.includes(item.id)}
                                            className="size-4 shrink-0 accent-primary"
                                            onChange={(event) => {
                                                const selected =
                                                    event.currentTarget.checked;
                                                setChecked((previous) =>
                                                    selected
                                                        ? [...previous, item.id]
                                                        : previous.filter(
                                                              (id) =>
                                                                  id !==
                                                                  item.id,
                                                          ),
                                                );
                                            }}
                                        />
                                        <span
                                            className={
                                                checked.includes(item.id)
                                                    ? "text-muted line-through"
                                                    : "font-medium"
                                            }
                                        >
                                            {item.name}
                                        </span>
                                    </span>
                                    <span className="font-semibold text-primary-dark tabular-nums">
                                        {number.format(Number(item.amount))}{" "}
                                        {units[item.unit] ?? item.unit}
                                    </span>
                                </label>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted">
                        Chưa có danh sách nguyên liệu.
                    </p>
                )}
                {recipe.allergens.length > 0 && (
                    <p className="rounded-lg bg-canvas p-3 text-sm text-muted">
                        <strong className="text-ink">
                            Dị ứng đã ghi nhận:
                        </strong>{" "}
                        {recipe.allergens.join(", ")}
                    </p>
                )}
            </section>
            <section className="panel space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="panel-title">Cách chế biến</h2>
                    {recipe.cook_minutes != null && (
                        <span className="inline-flex items-center gap-1 text-sm text-muted">
                            <Clock3 size={15} aria-hidden="true" />{" "}
                            {recipe.prep_minutes + recipe.cook_minutes} phút
                            tổng cộng
                        </span>
                    )}
                </div>
                <ol className="space-y-3">
                    {steps.map((step, index) => (
                        <li
                            className="flex items-start gap-3 rounded-xl border border-line bg-canvas p-3 sm:p-4"
                            key={index}
                        >
                            <span
                                className="grid size-8 shrink-0 place-items-center rounded-full bg-mint text-sm font-semibold text-primary-dark"
                                aria-hidden="true"
                            >
                                {index + 1}
                            </span>
                            <p className="min-w-0 pt-1 text-sm leading-relaxed break-words sm:text-base">
                                {step}
                            </p>
                        </li>
                    ))}
                </ol>
            </section>
        </div>
    );
}

function FoodNutrition({
    food,
    portion,
}: {
    food: Detail;
    portion?: Portion | null;
}) {
    return (
        <section id="dinh-duong" className="panel scroll-mt-20 space-y-3">
            <h2 className="panel-title">
                Dinh dưỡng{" "}
                {portion
                    ? `mỗi phần ${number.format(portion.amount)} ${portion.unit}`
                    : `trên 100 ${food.basis}`}
            </h2>
            <dl className="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
                {nutrients.map(([key, label, unit]) => {
                    const amount = portion ? portion.nutrients[key] : food[key];
                    return (
                        <OverviewMetric
                            key={key}
                            label={label}
                            text={
                                amount == null
                                    ? "Chưa rõ"
                                    : `${number.format(Number(amount))} ${unit}`
                            }
                        />
                    );
                })}
            </dl>
            {food.source_url && /^https?:\/\//i.test(food.source_url) ? (
                <a className="text-link" href={food.source_url}>
                    Nguồn: {food.source_label ?? "Xem nguồn dữ liệu"}
                </a>
            ) : (
                food.source_label && (
                    <p className="text-sm text-muted">
                        Nguồn: {food.source_label}
                    </p>
                )
            )}
        </section>
    );
}

function FoodImage({
    image,
    name,
    large = false,
    slug,
}: {
    image?: string | null;
    name: string;
    large?: boolean;
    slug?: string;
}) {
    return (
        <FoodPhoto slug={slug ?? ""} source={image} name={name} large={large} />
    );
}

function FoodGrid({
    foods,
    favoritesOnly = false,
}: {
    foods: Listing[];
    favoritesOnly?: boolean;
}) {
    return (
        <ul className="grid grid-cols-2 gap-3 md:grid-cols-[repeat(auto-fill,minmax(13.5rem,1fr))] xl:gap-4 [&>li]:max-w-[20rem]">
            {foods.map((item) => (
                <FoodTile
                    key={`${item.slug}:${item.saved}`}
                    item={item}
                    favoritesOnly={favoritesOnly}
                />
            ))}
        </ul>
    );
}

function FoodTile({
    item,
    favoritesOnly,
}: {
    item: Listing;
    favoritesOnly: boolean;
}) {
    const [saved, setSaved] = useState(item.saved);
    const [pending, setPending] = useState(false);
    const [failed, setFailed] = useState(false);

    async function toggleFavorite() {
        setPending(true);
        setFailed(false);
        const previous = saved;
        setSaved(!saved);
        try {
            const response = await axios.put<{ saved: boolean }>(
                `/yeu-thich/${item.id}`,
                { saved: !saved },
                { headers: { Accept: "application/json" } },
            );
            setSaved(response.data.saved);
            if (favoritesOnly) {
                router.reload({ only: ["foods"] });
            }
        } catch {
            setSaved(previous);
            setFailed(true);
        } finally {
            setPending(false);
        }
    }

    return (
        <li className="relative min-w-0 overflow-hidden rounded-panel border border-line bg-surface shadow-panel transition hover:border-primary/40 hover:shadow-md focus-within:border-primary/50">
            <Link
                href={`/mon-an/${item.slug}`}
                className="group flex h-full flex-col p-2 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
            >
                <div className="meal-media">
                    <FoodImage
                        image={item.image}
                        name={item.name}
                        slug={item.slug}
                    />
                </div>
                <div className="flex flex-1 flex-col items-start gap-2 px-2 pt-3 pb-2.5 sm:px-2.5">
                    <h3 className="font-semibold break-words leading-snug group-hover:text-primary-dark sm:text-base">
                        {item.name}
                    </h3>
                    {item.energy != null && (
                        <p className="mt-auto inline-flex flex-wrap items-center gap-1 rounded-lg bg-canvas px-2 py-1 text-xs text-muted">
                            <Flame
                                size={13}
                                className="text-primary-dark"
                                aria-hidden="true"
                            />
                            <strong className="font-semibold text-primary-dark tabular-nums">
                                {number.format(Number(item.energy))} kcal
                            </strong>
                            <span>/ 100 {item.basis}</span>
                        </p>
                    )}
                </div>
            </Link>
            {item.id && typeof saved === "boolean" && (
                <button
                    type="button"
                    aria-label={`${saved ? "Bỏ yêu thích" : "Lưu yêu thích"} ${item.name}`}
                    aria-pressed={saved}
                    disabled={pending}
                    onClick={() => void toggleFavorite()}
                    className={`absolute right-4 top-4 grid size-11 place-items-center rounded-full shadow-md disabled:opacity-60 ${saved ? "bg-primary-dark text-white" : "bg-white text-forest hover:bg-mint"}`}
                >
                    <Heart
                        size={20}
                        fill={saved ? "currentColor" : "none"}
                        aria-hidden="true"
                    />
                </button>
            )}
            {failed && (
                <p role="alert" className="px-3 pb-3 text-xs text-danger">
                    Chưa cập nhật được món yêu thích. Hãy thử lại.
                </p>
            )}
            <span role="status" className="sr-only">
                {!pending && !failed && saved !== item.saved
                    ? saved
                        ? "Đã lưu món"
                        : "Đã bỏ lưu món"
                    : ""}
            </span>
        </li>
    );
}

function CatalogChoice({
    name,
    label,
    initial,
    options,
}: {
    name: string;
    label: string;
    initial: string;
    options: { value: string; label: string }[];
}) {
    const [value, setValue] = useState(initial);
    return (
        <div className="min-w-0">
            <input type="hidden" name={name} value={value} />
            <FilterDropdown
                label={label}
                value={value}
                options={options}
                onChange={setValue}
                fullWidth
            />
        </div>
    );
}
function CatalogFilters({
    path,
    q,
    filters,
    onApply,
}: {
    path: string;
    q: string;
    filters: Filters;
    onApply?: () => void;
}) {
    const formRef = useRef<HTMLFormElement>(null);
    const [minimum, setMinimum] = useState(filters.min_kcal ?? "");
    const [maximum, setMaximum] = useState(filters.max_kcal ?? "");
    return (
        <form
            ref={formRef}
            className="panel space-y-4"
            aria-label="Bộ lọc món ăn"
            onSubmit={(event) => {
                event.preventDefault();
                const form = new FormData(event.currentTarget);
                const min = form.get("min_kcal");
                const max = form.get("max_kcal");
                const maximum = event.currentTarget.elements.namedItem(
                    "max_kcal",
                ) as HTMLInputElement;
                if (min && max && Number(min) > Number(max)) {
                    maximum.setCustomValidity(
                        "Calo tối đa phải lớn hơn hoặc bằng calo tối thiểu.",
                    );
                    maximum.reportValidity();
                    return;
                }
                router.get(
                    path,
                    Object.fromEntries(
                        [...form].filter(
                            ([, value]) => String(value).trim() !== "",
                        ),
                    ),
                    { preserveScroll: true, onSuccess: onApply },
                );
            }}
        >
            <div className="flex items-center gap-2">
                <SlidersHorizontal
                    size={19}
                    aria-hidden="true"
                    className="text-primary-dark"
                />
                <h2 className="panel-title">Tìm và lọc món</h2>
            </div>
            <label className="block text-sm font-semibold">
                Tên món hoặc nguyên liệu
                <span className="relative block">
                    <Search
                        size={18}
                        aria-hidden="true"
                        className="pointer-events-none absolute left-3 top-3.5 text-muted"
                    />
                    <input
                        name="q"
                        type="search"
                        defaultValue={q}
                        maxLength={100}
                        placeholder="Ví dụ cơm gà"
                        className="field pl-10"
                    />
                </span>
            </label>
            <fieldset className="min-w-0 space-y-3 border-t border-line pt-3">
                <div>
                    <p className="text-sm font-semibold text-primary-dark">
                        Khoảng năng lượng
                    </p>
                    <p className="mt-1 text-xs text-muted">
                        Tính theo 100 g hoặc 100 ml.
                    </p>
                </div>
                <div
                    className="flex flex-wrap gap-1.5"
                    aria-label="Khoảng kcal nhanh"
                >
                    {[
                        ["", "150", "≤ 150"],
                        ["150", "250", "150–250"],
                        ["250", "", "≥ 250"],
                    ].map(([min, max, label]) => (
                        <button
                            key={label}
                            type="button"
                            aria-pressed={minimum === min && maximum === max}
                            className="min-h-11 rounded-full border border-line px-2.5 text-xs font-semibold text-primary-dark hover:bg-canvas aria-pressed:border-primary/40 aria-pressed:bg-mint"
                            onClick={() => {
                                setMinimum(min);
                                setMaximum(max);
                                const field =
                                    formRef.current?.elements.namedItem(
                                        "max_kcal",
                                    ) as HTMLInputElement | null;
                                field?.setCustomValidity("");
                            }}
                        >
                            {label}
                        </button>
                    ))}
                </div>
                <div className="grid grid-cols-2 gap-3">
                    <label className="text-sm font-semibold">
                        Từ (kcal)
                        <input
                            name="min_kcal"
                            type="number"
                            min="0"
                            max="10000"
                            step="any"
                            placeholder="0"
                            value={minimum}
                            className="field"
                            onChange={(event) => {
                                setMinimum(event.currentTarget.value);
                                const maximum =
                                    event.currentTarget.form?.elements.namedItem(
                                        "max_kcal",
                                    ) as HTMLInputElement | null;
                                maximum?.setCustomValidity("");
                            }}
                        />
                    </label>
                    <label className="text-sm font-semibold">
                        Đến (kcal)
                        <input
                            name="max_kcal"
                            type="number"
                            min="0"
                            max="10000"
                            step="any"
                            placeholder="—"
                            value={maximum}
                            className="field"
                            onChange={(event) => {
                                setMaximum(event.currentTarget.value);
                                event.currentTarget.setCustomValidity("");
                            }}
                        />
                    </label>
                    <div className="col-span-2 grid gap-2 sm:grid-cols-3 xl:grid-cols-1">
                        <CatalogChoice
                            name="basis"
                            label="Đơn vị tham chiếu"
                            initial={filters.basis ?? ""}
                            options={[
                                { value: "", label: "100 g hoặc 100 ml" },
                                { value: "g", label: "Trên 100 g" },
                                { value: "ml", label: "Trên 100 ml" },
                            ]}
                        />
                        <CatalogChoice
                            name="collection"
                            label="Đặc điểm"
                            initial={filters.collection ?? ""}
                            options={[
                                { value: "", label: "Tất cả đặc điểm" },
                                { value: "protein", label: "Nhiều đạm" },
                                { value: "fiber", label: "Nhiều chất xơ" },
                                { value: "quick", label: "Chuẩn bị ≤ 20 phút" },
                            ]}
                        />
                        <CatalogChoice
                            name="sort"
                            label="Sắp xếp"
                            initial={filters.sort ?? ""}
                            options={[
                                { value: "", label: "Theo tên" },
                                { value: "energy_asc", label: "Calo tăng dần" },
                                {
                                    value: "energy_desc",
                                    label: "Calo giảm dần",
                                },
                            ]}
                        />
                    </div>
                </div>
            </fieldset>
            <div className="flex flex-wrap items-center gap-3">
                <button type="submit" className="action">
                    Áp dụng bộ lọc
                </button>
                {(q || Object.keys(filters).length > 0) && (
                    <Link href={path} className="action-secondary">
                        Xóa bộ lọc
                    </Link>
                )}
            </div>
        </form>
    );
}

function DiscoveryFilters({
    path,
    q,
    filters,
}: {
    path: string;
    q: string;
    filters: Filters;
}) {
    const [mobile, setMobile] = useState(
        () => window.matchMedia("(max-width: 767px)").matches,
    );
    const dialog = useRef<HTMLDialogElement>(null);
    const active = Object.entries(filters);
    useEffect(() => {
        const media = window.matchMedia("(max-width: 767px)");
        const sync = () => {
            dialog.current?.close();
            setMobile(media.matches);
        };
        media.addEventListener("change", sync);
        return () => media.removeEventListener("change", sync);
    }, []);
    const names: Record<string, string> = {
        min_kcal: "Từ",
        max_kcal: "Đến",
        basis: "Đơn vị",
        collection: "Đặc điểm",
        sort: "Sắp xếp",
    };
    const values: Record<string, string> = {
        g: "100 g",
        ml: "100 ml",
        protein: "Nhiều đạm",
        fiber: "Nhiều xơ",
        quick: "Chuẩn bị nhanh",
        energy_asc: "Calo tăng dần",
        energy_desc: "Calo giảm dần",
    };

    return (
        <div className="min-w-0 space-y-3">
            {mobile ? (
                <>
                    <form
                        className="flex items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const term = String(
                                new FormData(event.currentTarget).get("q") ??
                                    "",
                            ).trim();
                            router.get(path, { ...filters, q: term });
                        }}
                    >
                        <label className="min-w-0 flex-1 text-sm font-semibold">
                            Tìm món hoặc nguyên liệu
                            <input
                                name="q"
                                type="search"
                                maxLength={100}
                                className="field"
                                defaultValue={q}
                            />
                        </label>
                        <button
                            type="submit"
                            className="action"
                            aria-label="Tìm kiếm"
                        >
                            <Search size={18} aria-hidden="true" />
                        </button>
                    </form>
                    <button
                        type="button"
                        className="action-secondary"
                        aria-haspopup="dialog"
                        onClick={() => dialog.current?.showModal()}
                    >
                        <SlidersHorizontal size={18} aria-hidden="true" /> Bộ
                        lọc {active.length > 0 ? "(" + active.length + ")" : ""}
                    </button>
                    <dialog
                        ref={dialog}
                        aria-labelledby="catalog-filter-title"
                        className="responsive-dialog max-h-[90dvh] overflow-y-auto"
                    >
                        <div className="mb-3 flex items-center justify-between gap-2">
                            <h2
                                id="catalog-filter-title"
                                className="panel-title"
                            >
                                Bộ lọc khám phá
                            </h2>
                            <button
                                type="button"
                                className="action-secondary"
                                onClick={() => dialog.current?.close()}
                            >
                                Đóng
                            </button>
                        </div>
                        <CatalogFilters
                            path={path}
                            q={q}
                            filters={filters}
                            onApply={() => dialog.current?.close()}
                        />
                    </dialog>
                </>
            ) : (
                <CatalogFilters path={path} q={q} filters={filters} />
            )}
            {active.length > 0 && (
                <ul
                    className="flex flex-wrap gap-2"
                    aria-label="Bộ lọc đang áp dụng"
                >
                    {active.map(([key, value]) => (
                        <li key={key}>
                            <Link
                                className="inline-flex min-h-11 items-center rounded-full bg-mint px-3 text-xs font-semibold text-primary-dark"
                                href={path}
                                data={{
                                    q,
                                    ...Object.fromEntries(
                                        active.filter(
                                            ([field]) => field !== key,
                                        ),
                                    ),
                                }}
                                aria-label={`Bỏ lọc ${names[key]}`}
                            >
                                {names[key]} {values[value] ?? value + " kcal"}{" "}
                                ×
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
