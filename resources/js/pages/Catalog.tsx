import { Head, Link, router, usePage } from "@inertiajs/react";
import { ArrowUpRight, Heart, Search, SlidersHorizontal } from "lucide-react";

import axios from "axios";
import { useEffect, useRef, useState } from "react";
import FoodPhoto from "../components/FoodPhoto";
import BrandLogo from "../components/BrandLogo";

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

export default function Catalog({
    foods,
    q,
    filters = {},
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
    favorite?: { id: number; saved: boolean } | null;
    suggestion?: { grams: number; reason: string } | null;
    recipe?: Recipe | null;
    portion?: { amount: number; unit: string; nutrients: Nutrition } | null;
    products?: Product[];
    related?: Listing[];
}) {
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
                    <div className="grid gap-5 lg:grid-cols-[1.12fr_1fr]">
                        <FoodImage
                            image={food.image}
                            name={food.name}
                            slug={food.slug}
                            large
                        />
                        <section className="panel space-y-4">
                            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                                {title}
                            </h1>
                            {food.description && (
                                <p className="text-muted">{food.description}</p>
                            )}
                            {portion && (
                                <p className="rounded-lg bg-mint p-3 font-semibold">
                                    Mỗi phần tham khảo{" "}
                                    {number.format(portion.amount)}{" "}
                                    {portion.unit}
                                    {portion.nutrients.energy == null
                                        ? ""
                                        : ` · khoảng ${number.format(Number(portion.nutrients.energy))} kcal`}
                                </p>
                            )}
                            {recipe && (
                                <p className="text-sm text-muted">
                                    Chuẩn bị {recipe.prep_minutes} phút
                                    {recipe.cook_minutes != null &&
                                        ` · Nấu ${recipe.cook_minutes} phút`}
                                </p>
                            )}
                            {suggestion && (
                                <p className="text-sm text-muted">
                                    Khẩu phần gợi ý cho bạn: {suggestion.grams}{" "}
                                    g. {suggestion.reason}
                                </p>
                            )}
                            {favorite && (
                                <button
                                    type="button"
                                    aria-pressed={favorite.saved}
                                    className="action-secondary"
                                    onClick={() =>
                                        router.put(
                                            `/yeu-thich/${favorite.id}`,
                                            { saved: !favorite.saved },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Heart size={17} />
                                    {favorite.saved
                                        ? "Bỏ yêu thích"
                                        : "Lưu món yêu thích"}
                                </button>
                            )}
                        </section>
                    </div>
                    <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                        <section className="panel space-y-3">
                            <h2 className="panel-title">
                                Dinh dưỡng{" "}
                                {portion
                                    ? "mỗi phần"
                                    : `trên 100 ${food.basis}`}
                            </h2>
                            <dl className="grid grid-cols-2 gap-3">
                                {nutrients.map(([key, label, unit]) => {
                                    const value = portion
                                        ? portion.nutrients[key]
                                        : food[key];
                                    return (
                                        <div key={key}>
                                            <dt className="text-sm text-muted">
                                                {label}
                                            </dt>
                                            <dd className="font-semibold">
                                                {value == null
                                                    ? "Chưa rõ"
                                                    : number.format(
                                                          Number(value),
                                                      ) +
                                                      " " +
                                                      unit}
                                            </dd>
                                        </div>
                                    );
                                })}
                            </dl>
                            {food.source_url &&
                                /^https?:\/\//i.test(food.source_url) && (
                                    <a
                                        className="text-link"
                                        href={food.source_url}
                                    >
                                        Nguồn:{" "}
                                        {food.source_label ??
                                            "Xem nguồn dữ liệu"}
                                    </a>
                                )}
                        </section>
                        {recipe && (
                            <section className="panel space-y-3">
                                <h2 className="panel-title">Cách chế biến</h2>
                                {recipe.serves != null && (
                                    <p>Cho {recipe.serves} phần</p>
                                )}
                                <ul className="list-disc space-y-1 pl-5">
                                    {recipe.ingredients.map((item) => (
                                        <li key={item.id}>
                                            {item.name} · {item.amount}{" "}
                                            {item.unit}
                                        </li>
                                    ))}
                                </ul>
                                <p className="max-w-prose whitespace-pre-wrap leading-relaxed">
                                    {recipe.instructions}
                                </p>
                            </section>
                        )}
                    </div>
                    {products.length > 0 && (
                        <section className="panel space-y-4">
                            <h2 className="panel-title">
                                Mua nguyên liệu và dụng cụ
                            </h2>
                            <p className="text-sm text-muted">
                                Calo Mỗi Ngày có thể nhận hoa hồng từ các liên
                                kết tiếp thị bên dưới.
                            </p>
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {products.map((item) => (
                                    <article
                                        className="space-y-2 rounded-xl border border-line p-3"
                                        key={item.id}
                                    >
                                        {item.image && (
                                            <img
                                                src={item.image}
                                                alt={item.name}
                                                loading="lazy"
                                                className="aspect-video w-full rounded-lg object-cover"
                                            />
                                        )}
                                        <h3 className="font-semibold">
                                            {item.name}
                                        </h3>
                                        {item.ingredient && (
                                            <p className="text-sm text-muted">
                                                {item.ingredient}
                                            </p>
                                        )}
                                        {item.price != null && (
                                            <p className="text-sm">
                                                Giá tham khảo:{" "}
                                                {number.format(item.price)} ₫
                                            </p>
                                        )}
                                        <a
                                            className="action-secondary"
                                            href={`/mua-nguyen-lieu/${item.id}`}
                                            target="_blank"
                                            rel="sponsored noreferrer noopener"
                                            referrerPolicy="no-referrer"
                                        >
                                            Xem trên {item.platform}{" "}
                                            <ArrowUpRight size={15} />
                                        </a>
                                    </article>
                                ))}
                            </div>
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
                        <header className="space-y-3">
                            <h1 className="text-3xl font-bold">{title}</h1>
                            <p className="text-sm text-muted">
                                Sổ tay món ăn của bạn · {foods?.total ?? 0} món
                                khớp
                            </p>
                            <form
                                className="panel flex flex-wrap items-end gap-3"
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
                                <label className="min-w-0 flex-1 text-sm font-semibold">
                                    Tìm trong món đã lưu
                                    <input
                                        name="q"
                                        type="search"
                                        maxLength={100}
                                        defaultValue={q}
                                        className="field"
                                    />
                                </label>
                                <label className="text-sm font-semibold">
                                    Bữa ăn
                                    <select
                                        name="meal"
                                        defaultValue={savedMeal ?? ""}
                                        className="field"
                                    >
                                        <option value="">Tất cả</option>
                                        {Object.entries(slots).map(
                                            ([key, slot]) => (
                                                <option key={key} value={key}>
                                                    {slot.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </label>
                                <label className="text-sm font-semibold">
                                    Sắp xếp
                                    <select
                                        name="saved_sort"
                                        defaultValue={savedSort}
                                        className="field"
                                    >
                                        <option value="recent">
                                            Lưu gần đây
                                        </option>
                                        <option value="name">Theo tên</option>
                                    </select>
                                </label>
                                <button type="submit" className="action">
                                    Lọc món đã lưu
                                </button>
                            </form>
                            <Link href="/mon-an" className="text-link">
                                Khám phá món ăn
                            </Link>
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
                                        ? "Bạn chưa lưu món yêu thích nào."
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
        <ul className="grid grid-cols-2 gap-3 md:grid-cols-[repeat(auto-fill,minmax(13rem,1fr))] xl:gap-4 [&>li]:max-w-[20rem]">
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
        <li className="relative min-w-0 overflow-hidden rounded-panel border border-line bg-surface shadow-panel">
            <Link
                href={`/mon-an/${item.slug}`}
                className="group flex h-full flex-col p-2 hover:bg-mint/40"
            >
                <div className="meal-media">
                    <FoodImage
                        image={item.image}
                        name={item.name}
                        slug={item.slug}
                    />
                </div>
                <div className="px-2 py-3 sm:px-2.5">
                    <h3 className="font-semibold break-words sm:text-lg">
                        {item.name}
                    </h3>
                    {item.energy != null && (
                        <p className="mt-2 inline-block rounded-md bg-mint px-2 py-1 text-xs font-semibold text-primary-dark">
                            {number.format(Number(item.energy))} kcal / 100{" "}
                            {item.basis}
                        </p>
                    )}
                    {saved && (
                        <p className="mt-2 text-xs font-semibold text-primary-dark">
                            Đã lưu yêu thích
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
    return (
        <form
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
            <details open className="border-t border-line pt-2">
                <summary className="mb-2 flex min-h-11 items-center text-sm font-semibold text-primary-dark">
                    Bộ lọc nâng cao
                </summary>
                <div className="grid grid-cols-2 gap-3 lg:grid-cols-5 xl:grid-cols-1">
                    <label className="text-sm font-semibold">
                        Calo tối thiểu
                        <input
                            name="min_kcal"
                            type="number"
                            min="0"
                            max="10000"
                            step="any"
                            placeholder="0"
                            defaultValue={filters.min_kcal}
                            className="field"
                            onChange={(event) => {
                                const maximum =
                                    event.currentTarget.form?.elements.namedItem(
                                        "max_kcal",
                                    ) as HTMLInputElement | null;
                                maximum?.setCustomValidity("");
                            }}
                        />
                    </label>
                    <label className="text-sm font-semibold">
                        Calo tối đa
                        <input
                            name="max_kcal"
                            type="number"
                            min="0"
                            max="10000"
                            step="any"
                            placeholder="Không giới hạn"
                            defaultValue={filters.max_kcal}
                            className="field"
                            onChange={(event) =>
                                event.currentTarget.setCustomValidity("")
                            }
                        />
                    </label>
                    <label className="text-sm font-semibold">
                        Đơn vị
                        <select
                            name="basis"
                            className="field"
                            defaultValue={filters.basis ?? ""}
                        >
                            <option value="">100 g hoặc 100 ml</option>
                            <option value="g">Trên 100 g</option>
                            <option value="ml">Trên 100 ml</option>
                        </select>
                    </label>
                    <label className="text-sm font-semibold">
                        Đặc điểm
                        <select
                            name="collection"
                            className="field"
                            defaultValue={filters.collection ?? ""}
                        >
                            <option value="">Tất cả</option>
                            <option value="protein">Từ 10 g đạm / 100 g</option>
                            <option value="fiber">Từ 3 g xơ / 100 g</option>
                            <option value="quick">Chuẩn bị ≤ 20 phút</option>
                        </select>
                    </label>
                    <label className="col-span-2 text-sm font-semibold lg:col-span-1">
                        Sắp xếp
                        <select
                            name="sort"
                            className="field"
                            defaultValue={filters.sort ?? ""}
                        >
                            <option value="">Theo tên</option>
                            <option value="energy_asc">Calo tăng dần</option>
                            <option value="energy_desc">Calo giảm dần</option>
                        </select>
                    </label>
                </div>
            </details>
            <div className="flex flex-wrap items-center gap-3">
                <button type="submit" className="action">
                    Áp dụng bộ lọc
                </button>
                {(q || Object.keys(filters).length > 0) && (
                    <Link href={path} className="action-secondary">
                        Xóa bộ lọc
                    </Link>
                )}
                <p className="text-xs text-muted">
                    Khoảng calo tính trên 100 g hoặc 100 ml theo đơn vị của món.
                </p>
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
