import { Link, router } from "@inertiajs/react";
import { Check, ChevronLeft, ChevronRight, RefreshCw } from "lucide-react";
import { useState } from "react";
import FoodPhoto from "./FoodPhoto";
import MealMonthPicker from "./MealMonthPicker";

const labels = { breakfast: "Bữa sáng", lunch: "Bữa trưa", dinner: "Bữa tối" };
const meals = Object.keys(labels) as (keyof typeof labels)[];
type Meal = keyof typeof labels;
type MenuFood = {
    id: number;
    name: string;
    slug: string;
    grams: number;
    image: string | null;
    nutrition: { energy: number | null };
};
type Recorded = {
    name: string;
    foodId: number | null;
    energy: number | null;
    grams: number | null;
};
export type MenuDay = {
    date: string;
    groups: Partial<Record<Meal, MenuFood[]>>;
};
export type MealRecords = Record<string, Partial<Record<Meal, Recorded>>>;
const monthLabel = new Intl.DateTimeFormat("vi-VN", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
});
const dateLabel = new Intl.DateTimeFormat("vi-VN", {
    weekday: "long",
    day: "numeric",
    month: "numeric",
    timeZone: "UTC",
});
const number = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 0 });
const kcal = (energy: number | null) =>
    energy === null ? "Chưa có calo" : number.format(energy) + " kcal";

function calorieTotal(values: (number | null)[]) {
    const known = values.filter((value) => value !== null);
    if (known.length === 0) return null;
    return (
        (known.length < values.length ? "≥ " : "") +
        kcal(known.reduce((sum, value) => sum + value, 0))
    );
}
const dayMs = 86400000;
const iso = (date: Date) => date.toISOString().slice(0, 10);

export default function MealCalendar({
    days,
    records,
    today,
    month,
    variant,
    onRefresh,
    refreshing = false,
    refreshDisabled = false,
}: {
    days: MenuDay[];
    records: MealRecords;
    today: string;
    month: string;
    variant: number;
    onRefresh?: () => void;
    refreshing?: boolean;
    refreshDisabled?: boolean;
}) {
    const [selected, setSelected] = useState(today);
    const [busy, setBusy] = useState<Meal | "month" | null>(null);
    const [message, setMessage] = useState("");
    const first = new Date(month + "-01T00:00:00Z");
    const last = new Date(first);
    last.setUTCMonth(first.getUTCMonth() + 1, 0);
    const offset = (first.getUTCDay() + 6) % 7;
    const cellCount = Math.ceil((offset + last.getUTCDate()) / 7) * 7;
    const calendar = Array.from({ length: cellCount }, (_, index) =>
        iso(new Date(+first + (index - offset) * dayMs)),
    );
    const date =
        calendar.includes(selected) && selected.startsWith(month)
            ? selected
            : today.startsWith(month)
              ? today
              : month + "-01";
    const weekly = Object.fromEntries(
        days.map((day) => [day.date, day.groups]),
    );
    const groups = weekly[date];
    const confirmed = records[date] ?? {};
    const editable = Boolean(groups) && date <= today;
    const lastVisibleMonth = (days.at(-1)?.date ?? today).slice(0, 7);
    const headerDate = dateLabel.format(new Date(date));

    function goMonth(value: string) {
        if (!value || value === month || value > lastVisibleMonth || busy)
            return;
        setBusy("month");
        setMessage("");
        router.get(
            "/dashboard",
            { month: value, variant },
            {
                only: ["month", "mealCalendar"],
                preserveScroll: true,
                preserveState: true,
                onError: () =>
                    setMessage("Không mở được tháng này. Hãy thử lại."),
                onFinish: () => setBusy(null),
            },
        );
    }

    function stepMonth(direction: number) {
        const target = new Date(first);
        target.setUTCMonth(target.getUTCMonth() + direction);
        goMonth(iso(target).slice(0, 7));
    }

    function confirm(meal: Meal, food: number | null) {
        if (!editable || busy) return;
        setBusy(meal);
        setMessage("");
        router.put(
            "/bua-an/xac-nhan",
            { date, meal, food },
            {
                preserveScroll: true,
                onSuccess: () =>
                    setMessage(
                        food === null
                            ? "Đã bỏ xác nhận bữa ăn."
                            : "Đã ghi nhận bữa ăn.",
                    ),
                onError: (errors) =>
                    setMessage(
                        errors.meal ?? "Chưa lưu được bữa ăn. Hãy thử lại.",
                    ),
                onFinish: () => setBusy(null),
            },
        );
    }

    return (
        <div className="panel !p-3 sm:!p-5">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex max-w-full items-center gap-0.5 rounded-xl border border-line bg-canvas p-0.5">
                    <button
                        type="button"
                        className="icon-button"
                        aria-label="Tháng trước"
                        disabled={busy !== null || month <= "1000-01"}
                        onClick={() => stepMonth(-1)}
                    >
                        <ChevronLeft size={21} aria-hidden="true" />
                    </button>
                    <h3 className="sr-only" aria-live="polite">
                        {monthLabel.format(first)}
                    </h3>
                    <MealMonthPicker
                        month={month}
                        max={lastVisibleMonth}
                        disabled={busy !== null || refreshing}
                        onChange={goMonth}
                    />
                    <button
                        type="button"
                        className="icon-button"
                        aria-label="Tháng sau"
                        disabled={busy !== null || month >= lastVisibleMonth}
                        onClick={() => stepMonth(1)}
                    >
                        <ChevronRight size={21} aria-hidden="true" />
                    </button>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        className="action-secondary"
                        disabled={busy !== null}
                        onClick={() => {
                            setSelected(today);
                            goMonth(today.slice(0, 7));
                        }}
                    >
                        Hôm nay
                    </button>
                </div>
            </div>
            <div className="mb-3 flex flex-wrap gap-3 text-xs text-muted">
                <span className="inline-flex items-center gap-1">
                    <Check
                        size={14}
                        className="text-primary-dark"
                        aria-hidden="true"
                    />{" "}
                    Đã xác nhận
                </span>
                <span className="inline-flex items-center gap-1">
                    <span
                        className="size-2 rounded-full bg-accent"
                        aria-hidden="true"
                    />{" "}
                    Món gợi ý tuần này
                </span>
            </div>
            <div
                className="grid grid-cols-7 rounded-xl border border-line bg-line gap-px overflow-hidden"
                role="group"
                aria-label="Lịch bữa ăn theo tháng"
            >
                {["T2", "T3", "T4", "T5", "T6", "T7", "CN"].map((label) => (
                    <span
                        key={label}
                        aria-hidden="true"
                        className="bg-canvas py-2 text-center text-xs font-semibold text-muted"
                    >
                        {label}
                    </span>
                ))}
                {calendar.map((day) => {
                    const currentMonth = day.startsWith(month);
                    const chosen = Object.values(records[day] ?? {}).length;
                    const proposed = meals.some(
                        (meal) =>
                            !records[day]?.[meal] &&
                            weekly[day]?.[meal]?.length,
                    );
                    const savedTotal = calorieTotal(
                        Object.values(records[day] ?? {}).map(
                            (item) => item.energy,
                        ),
                    );
                    const plannedTotal = calorieTotal(
                        meals.flatMap((meal) => {
                            const planned = weekly[day]?.[meal]?.[0];
                            return !records[day]?.[meal] && planned
                                ? [planned.nutrition.energy]
                                : [];
                        }),
                    );
                    return (
                        <button
                            type="button"
                            key={day}
                            disabled={!currentMonth || busy !== null}
                            aria-current={day === today ? "date" : undefined}
                            aria-pressed={day === date}
                            aria-label={`${dateLabel.format(new Date(day))}${chosen ? ", " + chosen + " bữa đã xác nhận" : ""}${proposed ? ", có món gợi ý" : ""}${savedTotal ? ", đã ăn " + savedTotal : ""}${plannedTotal ? ", gợi ý còn lại " + plannedTotal : ""}`}
                            onClick={() => {
                                setSelected(day);
                                setMessage("");
                            }}
                            className={`relative flex min-h-11 min-w-0 flex-col px-0.5 py-1.5 text-center focus-visible:z-10 focus-visible:outline-offset-[-3px] sm:min-h-16 lg:min-h-17 lg:px-2 lg:text-left ${day === date ? "bg-mint ring-1 ring-inset ring-primary" : currentMonth ? "bg-surface hover:bg-mint/50" : "bg-canvas text-muted opacity-60"}`}
                        >
                            <span
                                className={`mx-auto grid size-6 place-items-center rounded-full text-xs font-semibold lg:mx-0 ${day === today ? "bg-primary-dark text-white" : ""}`}
                            >
                                {Number(day.slice(-2))}
                            </span>
                            <span
                                className="mt-0.5 flex h-3 items-center justify-center gap-1 lg:hidden"
                                aria-hidden="true"
                            >
                                {chosen > 0 && (
                                    <Check
                                        size={12}
                                        className="text-primary-dark"
                                    />
                                )}
                                {proposed && (
                                    <span className="size-1.5 rounded-full bg-accent" />
                                )}
                            </span>
                            <span
                                className="mt-1 hidden space-y-0.5 lg:block"
                                aria-hidden="true"
                            >
                                {meals.map((meal) => {
                                    const saved = records[day]?.[meal];
                                    const planned = weekly[day]?.[meal]?.[0];
                                    if (!saved && !planned) return null;
                                    return (
                                        <span
                                            key={meal}
                                            className={`flex min-w-0 items-center gap-1 rounded px-1 py-0.5 text-[11px] ${saved ? "bg-mint font-medium text-primary-dark" : "bg-canvas text-muted"}`}
                                        >
                                            {saved ? (
                                                <Check
                                                    size={12}
                                                    className="shrink-0"
                                                />
                                            ) : (
                                                <span className="size-1.5 shrink-0 rounded-full bg-accent" />
                                            )}
                                            <span className="min-w-0 flex-1 truncate">
                                                {saved?.name ?? planned?.name}
                                            </span>
                                            <span className="shrink-0 whitespace-nowrap tabular-nums">
                                                {kcal(
                                                    saved
                                                        ? saved.energy
                                                        : (planned?.nutrition
                                                              .energy ?? null),
                                                )}
                                            </span>
                                        </span>
                                    );
                                })}
                            </span>
                            {(savedTotal || plannedTotal) && (
                                <span
                                    aria-hidden="true"
                                    className="mt-1 grid gap-0.5 border-t border-line pt-1 text-[10px] font-semibold tabular-nums lg:text-xs"
                                >
                                    {savedTotal && (
                                        <span className="text-primary-dark">
                                            <span className="lg:hidden">
                                                ✓{" "}
                                            </span>
                                            <span className="hidden lg:inline">
                                                Đã ăn ·{" "}
                                            </span>
                                            {savedTotal}
                                        </span>
                                    )}
                                    {plannedTotal && (
                                        <span className="text-muted">
                                            <span className="lg:hidden">
                                                •{" "}
                                            </span>
                                            <span className="hidden lg:inline">
                                                {savedTotal
                                                    ? "Gợi ý còn lại · "
                                                    : "Gợi ý · "}
                                            </span>
                                            {plannedTotal}
                                        </span>
                                    )}
                                </span>
                            )}
                        </button>
                    );
                })}
            </div>
            <div
                className="mt-4 rounded-xl border border-line bg-canvas p-3 sm:p-4"
                aria-label={`Chi tiết ${headerDate}`}
            >
                <div className="flex items-center justify-between gap-3">
                    <h3 className="font-semibold capitalize">{headerDate}</h3>
                    {groups && onRefresh && (
                        <button
                            type="button"
                            onClick={onRefresh}
                            disabled={
                                busy !== null || refreshing || refreshDisabled
                            }
                            aria-label="Gợi ý món khác cho thực đơn"
                            aria-busy={refreshing}
                            title="Gợi ý món khác"
                            className="icon-button shrink-0 disabled:opacity-60"
                        >
                            <RefreshCw
                                size={18}
                                aria-hidden="true"
                                className={
                                    refreshing
                                        ? "motion-safe:animate-spin"
                                        : undefined
                                }
                            />
                        </button>
                    )}
                </div>
                <div className="mt-3 grid gap-3 lg:grid-cols-3">
                    {meals.map((meal) => {
                        const foods = groups?.[meal] ?? [];
                        const saved = confirmed[meal];
                        const removedFromSuggestions =
                            saved &&
                            !foods.some((food) => food.id === saved.foodId);
                        return (
                            <section
                                key={meal}
                                aria-label={labels[meal]}
                                className="min-w-0 rounded-lg border border-line bg-surface p-2.5"
                            >
                                <h4 className="mb-2 text-sm font-semibold">
                                    {labels[meal]}
                                </h4>
                                {removedFromSuggestions && (
                                    <div className="mb-2 flex items-center gap-2 rounded-lg bg-mint p-2 text-sm">
                                        <span className="min-w-0 flex-1 break-words">
                                            {saved.name}
                                            <small className="block text-muted">
                                                {kcal(saved.energy)}
                                            </small>
                                        </span>
                                        {editable ? (
                                            <button
                                                type="button"
                                                className="icon-button shrink-0 bg-primary-dark !text-white"
                                                aria-label={`Bỏ xác nhận ${saved.name}`}
                                                aria-pressed="true"
                                                disabled={busy !== null}
                                                onClick={() =>
                                                    confirm(meal, null)
                                                }
                                            >
                                                <Check
                                                    size={19}
                                                    aria-hidden="true"
                                                />
                                            </button>
                                        ) : (
                                            <Check
                                                size={17}
                                                aria-hidden="true"
                                            />
                                        )}
                                    </div>
                                )}
                                {foods.map((food) => {
                                    const checked = saved?.foodId === food.id;
                                    const energy = checked
                                        ? saved.energy
                                        : food.nutrition.energy;
                                    const grams = checked
                                        ? saved.grams
                                        : food.grams;
                                    return (
                                        <div
                                            key={food.id}
                                            className={`mb-1 flex items-center gap-2 rounded-lg p-1 ${checked ? "bg-mint" : ""}`}
                                        >
                                            <Link
                                                href={`/mon-an/${food.slug}`}
                                                className="flex min-w-0 flex-1 items-center gap-2 hover:underline"
                                            >
                                                <div className="meal-media w-12 shrink-0">
                                                    <FoodPhoto
                                                        slug={food.slug}
                                                        source={food.image}
                                                        compact
                                                    />
                                                </div>
                                                <span className="min-w-0 break-words text-sm font-medium">
                                                    {food.name}
                                                    <small className="block text-muted">
                                                        {kcal(energy)}
                                                        {grams === null
                                                            ? ""
                                                            : ` · ${number.format(grams)} g`}
                                                    </small>
                                                </span>
                                            </Link>
                                            {editable && (
                                                <button
                                                    type="button"
                                                    className={`icon-button shrink-0 rounded-lg border border-line ${checked ? "bg-primary-dark !text-white" : ""}`}
                                                    aria-label={`${checked ? "Bỏ xác nhận" : "Xác nhận đã ăn"} ${food.name}`}
                                                    aria-pressed={checked}
                                                    disabled={busy !== null}
                                                    onClick={() =>
                                                        confirm(
                                                            meal,
                                                            checked
                                                                ? null
                                                                : food.id,
                                                        )
                                                    }
                                                >
                                                    <Check
                                                        size={19}
                                                        aria-hidden="true"
                                                    />
                                                </button>
                                            )}
                                        </div>
                                    );
                                })}
                                {!foods.length && !saved && (
                                    <p className="text-xs text-muted">
                                        Chưa có món cho bữa này.
                                    </p>
                                )}
                            </section>
                        );
                    })}
                </div>
                {date > today && (
                    <p className="mt-3 text-xs text-muted">
                        Đây là thực đơn dự kiến. Dấu tích sẽ xuất hiện vào ngày
                        ăn.
                    </p>
                )}
                <p
                    className="mt-2 text-sm text-primary-dark empty:hidden"
                    role="status"
                >
                    {message}
                </p>
            </div>
        </div>
    );
}
