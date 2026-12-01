import { FormEvent, useState } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import {
    Activity,
    ArrowLeft,
    ArrowUpRight,
    Calculator,
    ChevronDown,
    Flame,
    RefreshCw,
    Scale,
} from "lucide-react";
import FilterDropdown from "../components/FilterDropdown";
import FoodPhoto from "../components/FoodPhoto";

type Result = { bmi: number; bmr: number | null; tdee: number | null };
type GuestMeal = {
    slug: string;
    name: string;
    grams: number;
    energy: number;
    image: string | null;
};
const slots = [
    ["breakfast", "Bữa sáng"],
    ["lunch", "Bữa trưa"],
    ["dinner", "Bữa tối"],
] as const;
type GuestMeals = Partial<Record<(typeof slots)[number][0], GuestMeal[]>>;
const format = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 2 });
const activities = [
    { value: "sedentary", label: "Ít vận động" },
    { value: "light", label: "Vận động nhẹ" },
    { value: "moderate", label: "Vận động vừa" },
    { value: "very", label: "Vận động nhiều" },
    { value: "extra", label: "Vận động rất nhiều" },
];
const measurements = [
    { key: "weight", label: "Cân nặng", unit: "kg", min: 25, max: 400 },
    { key: "height", label: "Chiều cao", unit: "cm", min: 100, max: 250 },
    { key: "age", label: "Tuổi", unit: "", min: 18, max: 120 },
] as const;

export default function Energy({
    result,
    guestMeals,
}: {
    result: Result | null;
    guestMeals: GuestMeals | null;
}) {
    const [variant, setVariant] = useState(0);
    const form = useForm({
        weight: "",
        height: "",
        age: "",
        sex: "",
        activity: "sedentary",
        needs_guidance: false,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post("/cong-cu-nang-luong", {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults();
                setVariant(0);
            },
        });
    }

    return (
        <main className="public-layout space-y-6 py-6 sm:py-8">
            <Head title="Công cụ năng lượng" />
            <header className="space-y-3">
                <Link
                    href="/"
                    className="text-link inline-flex min-h-11 items-center gap-2"
                >
                    <ArrowLeft size={16} aria-hidden="true" /> Calo Mỗi Ngày
                </Link>
                <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                    Ước tính nhu cầu năng lượng
                </h1>
                <p className="max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                    Tính mức năng lượng tham khảo mỗi ngày theo thể trạng và mức
                    vận động. Công cụ dành cho người trưởng thành.
                </p>
            </header>
            <div className="grid items-start gap-4 min-[860px]:grid-cols-[minmax(0,1.12fr)_minmax(0,1fr)] lg:gap-5">
                <form className="panel min-w-0 space-y-5" onSubmit={submit}>
                    <h2 className="panel-title flex items-center gap-2">
                        <Scale
                            size={20}
                            className="text-primary"
                            aria-hidden="true"
                        />
                        Thông tin thể trạng
                    </h2>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        {measurements.map(({ key, label, unit, min, max }) => (
                            <div key={key} className="min-w-0">
                                <label
                                    htmlFor={`energy-${key}`}
                                    className="text-sm font-semibold"
                                >
                                    {label}{" "}
                                    {unit && (
                                        <span className="font-normal text-muted">
                                            ({unit})
                                        </span>
                                    )}
                                </label>
                                <input
                                    id={`energy-${key}`}
                                    className="field"
                                    type="number"
                                    min={min}
                                    max={max}
                                    inputMode={
                                        key === "age" ? "numeric" : "decimal"
                                    }
                                    step={key === "age" ? "1" : "any"}
                                    value={form.data[key]}
                                    onChange={(e) => {
                                        form.clearErrors(key);
                                        form.setData(key, e.target.value);
                                    }}
                                    aria-invalid={Boolean(form.errors[key])}
                                    aria-describedby={
                                        form.errors[key]
                                            ? `energy-${key}-error`
                                            : undefined
                                    }
                                    required
                                />
                                {form.errors[key] && (
                                    <p
                                        id={`energy-${key}-error`}
                                        role="alert"
                                        className="mt-1 text-sm text-danger"
                                    >
                                        {form.errors[key]}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                    <fieldset className="space-y-2">
                        <legend className="text-sm font-semibold">
                            Giới tính dùng trong công thức BMR
                        </legend>
                        <div className="grid grid-cols-2 gap-2">
                            {[
                                ["male", "Nam"],
                                ["female", "Nữ"],
                            ].map(([value, label]) => (
                                <label
                                    key={value}
                                    className="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm font-medium has-checked:border-primary has-checked:bg-mint has-checked:text-primary-dark"
                                >
                                    <input
                                        type="radio"
                                        name="energy-sex"
                                        value={value}
                                        className="size-4 accent-primary"
                                        checked={form.data.sex === value}
                                        onChange={() => {
                                            form.clearErrors("sex");
                                            form.setData("sex", value);
                                        }}
                                        required
                                    />
                                    {label}
                                </label>
                            ))}
                        </div>
                        {form.errors.sex && (
                            <p role="alert" className="text-sm text-danger">
                                {form.errors.sex}
                            </p>
                        )}
                    </fieldset>
                    <div>
                        <FilterDropdown
                            label="Mức vận động"
                            value={form.data.activity}
                            options={activities}
                            onChange={(value) => {
                                form.clearErrors("activity");
                                form.setData("activity", value);
                            }}
                            fullWidth
                        />
                        {form.errors.activity && (
                            <p
                                role="alert"
                                className="mt-1 text-sm text-danger"
                            >
                                {form.errors.activity}
                            </p>
                        )}
                    </div>
                    <label className="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl bg-canvas p-3 text-sm leading-relaxed">
                        <input
                            className="mt-1 size-4 shrink-0 accent-primary"
                            type="checkbox"
                            checked={form.data.needs_guidance}
                            onChange={(e) =>
                                form.setData("needs_guidance", e.target.checked)
                            }
                        />
                        Tôi đang mang thai, cho con bú hoặc cần hướng dẫn dinh
                        dưỡng cá nhân.
                    </label>
                    {form.errors.needs_guidance && (
                        <p role="alert" className="text-sm text-danger">
                            {form.errors.needs_guidance}
                        </p>
                    )}
                    <button
                        type="submit"
                        className="action w-full sm:w-auto"
                        disabled={form.processing}
                    >
                        <Calculator size={17} aria-hidden="true" />
                        {form.processing ? "Đang tính…" : "Tính năng lượng"}
                    </button>
                </form>
                <section
                    aria-live="polite"
                    aria-busy={form.processing}
                    className="panel min-w-0 space-y-4"
                >
                    <h2 className="panel-title flex items-center gap-2">
                        <Activity
                            size={20}
                            className="text-primary"
                            aria-hidden="true"
                        />
                        Kết quả ước tính
                    </h2>
                    {result ? (
                        <>
                            {form.isDirty && (
                                <p className="text-sm text-muted">
                                    Số liệu bên dưới thuộc lần tính gần nhất.
                                </p>
                            )}
                            {result.tdee !== null ? (
                                <div className="space-y-2 rounded-xl bg-mint p-4 text-primary-dark sm:p-5">
                                    <p className="flex items-center gap-2 text-sm font-semibold">
                                        <Flame size={17} aria-hidden="true" />{" "}
                                        Tổng tiêu hao hằng ngày (TDEE)
                                    </p>
                                    <p className="flex flex-wrap items-baseline gap-x-2">
                                        <strong className="text-3xl tracking-tight tabular-nums sm:text-4xl">
                                            {format.format(result.tdee)}
                                        </strong>
                                        <span className="text-sm">
                                            kcal/ngày
                                        </span>
                                    </p>
                                </div>
                            ) : (
                                <p className="rounded-xl bg-mint p-4 text-sm leading-relaxed text-primary-dark">
                                    Hãy trao đổi với chuyên gia dinh dưỡng để
                                    ước tính nhu cầu năng lượng phù hợp.
                                </p>
                            )}
                            <dl className="grid gap-2 sm:grid-cols-2">
                                <div className="rounded-xl border border-line px-3 py-2.5">
                                    <dt className="text-xs text-muted">
                                        Chỉ số khối cơ thể (BMI)
                                    </dt>
                                    <dd className="mt-1 font-semibold tabular-nums">
                                        {format.format(result.bmi)} kg/m²
                                    </dd>
                                </div>
                                {result.bmr !== null && (
                                    <div className="rounded-xl border border-line px-3 py-2.5">
                                        <dt className="text-xs text-muted">
                                            Năng lượng lúc nghỉ (BMR)
                                        </dt>
                                        <dd className="mt-1 font-semibold tabular-nums">
                                            {format.format(result.bmr)}{" "}
                                            kcal/ngày
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        </>
                    ) : (
                        <div className="flex items-start gap-3 rounded-xl bg-mint p-4 text-primary-dark sm:p-5">
                            <Calculator
                                size={22}
                                className="mt-0.5 shrink-0"
                                aria-hidden="true"
                            />
                            <p className="text-sm leading-relaxed">
                                Điền thông tin và chọn{" "}
                                <strong>Tính năng lượng</strong> để xem TDEE,
                                BMR và BMI.
                            </p>
                        </div>
                    )}
                    <details className="group rounded-xl border border-line bg-canvas text-sm">
                        <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-3 font-semibold [&::-webkit-details-marker]:hidden">
                            Ý nghĩa của các chỉ số
                            <ChevronDown
                                size={17}
                                className="shrink-0 text-muted group-open:rotate-180"
                                aria-hidden="true"
                            />
                        </summary>
                        <ul className="space-y-2 px-3 pb-3 leading-relaxed text-muted">
                            <li>
                                <strong>TDEE</strong> là năng lượng cơ thể ước
                                tính tiêu hao trong một ngày, gồm lúc nghỉ và
                                vận động.
                            </li>
                            <li>
                                <strong>BMR</strong> là năng lượng ước tính cơ
                                thể cần khi nghỉ.
                            </li>
                            <li>
                                <strong>BMI</strong> là chỉ số tham khảo dựa
                                trên cân nặng và chiều cao, có giới hạn khi đánh
                                giá thành phần cơ thể.
                            </li>
                        </ul>
                    </details>
                </section>
            </div>
            {guestMeals && (
                <section
                    className="panel space-y-4"
                    aria-labelledby="guest-menu-title"
                >
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div className="space-y-1">
                            <h2 id="guest-menu-title" className="panel-title">
                                Gợi ý món ăn theo bữa
                            </h2>
                            <p className="text-sm text-muted">
                                Khẩu phần tham khảo theo kết quả tính gần nhất.
                                Hãy xem thành phần nếu bạn có dị ứng.
                            </p>
                        </div>
                        {Object.values(guestMeals).some(
                            (items) => items.length > 1,
                        ) && (
                            <button
                                type="button"
                                className="action-secondary"
                                onClick={() =>
                                    setVariant((current) => current + 1)
                                }
                            >
                                <RefreshCw size={16} aria-hidden="true" /> Đổi
                                món
                            </button>
                        )}
                    </div>
                    <div
                        className="grid gap-3 md:grid-cols-3"
                        aria-live="polite"
                    >
                        {slots.map(([slot, label]) => {
                            const items = guestMeals[slot];
                            const item = items?.length
                                ? items[variant % items.length]
                                : null;

                            return (
                                <article
                                    key={slot}
                                    className="min-w-0 space-y-2 rounded-xl border border-line bg-canvas p-3"
                                >
                                    <h3 className="text-xs font-semibold text-primary-dark">
                                        {label}
                                    </h3>
                                    {item ? (
                                        <Link
                                            href={`/mon-an/${item.slug}`}
                                            className="group flex min-h-11 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-primary"
                                        >
                                            <div className="w-18 shrink-0 overflow-hidden rounded-lg">
                                                <FoodPhoto
                                                    slug={item.slug}
                                                    name={item.name}
                                                    source={item.image}
                                                    compact
                                                />
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <p className="font-semibold break-words group-hover:underline">
                                                    {item.name}
                                                </p>
                                                <p className="mt-1 text-xs text-muted">
                                                    {format.format(item.energy)}{" "}
                                                    kcal ·{" "}
                                                    {format.format(item.grams)}{" "}
                                                    g
                                                </p>
                                            </div>
                                            <ArrowUpRight
                                                size={16}
                                                className="shrink-0 text-primary"
                                                aria-hidden="true"
                                            />
                                        </Link>
                                    ) : (
                                        <p className="text-sm text-muted">
                                            Chưa có món phù hợp cho bữa này.
                                        </p>
                                    )}
                                </article>
                            );
                        })}
                    </div>
                </section>
            )}
        </main>
    );
}
