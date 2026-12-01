import { Head, Link, useForm, usePage } from "@inertiajs/react";
import {
    Activity,
    Check,
    ChevronDown,
    Flame,
    PencilLine,
    ShieldCheck,
    Utensils,
} from "lucide-react";
import { useState } from "react";
import EnergySummary, { type EnergyStatus } from "../components/EnergySummary";
import AccountActions from "../components/AccountActions";
import FilterDropdown from "../components/FilterDropdown";

const activityLabels = {
    sedentary: "Ít vận động",
    light: "Vận động nhẹ",
    moderate: "Vận động vừa",
    very: "Vận động nhiều",
    extra: "Vận động rất nhiều",
};

const defaults = {
    weight: "",
    height: "",
    age: "",
    sex: "",
    activity: "sedentary",
    needs_guidance: false,
    diet: "omnivore",
    allergies: "",
    liked_foods: "",
    disliked_foods: "",
    excluded_foods: "",
    daily_budget: "",
    prep_minutes: "",
    consent: false,
};
type Field = Exclude<keyof typeof defaults, "needs_guidance" | "consent">;
type Profile = Partial<Record<Field, string | number | null>> & {
    needs_guidance?: boolean;
};

const optionalFields = [
    ["liked_foods", "Món bạn thích", "Ví dụ Cơm gà, bún nấm"],
    ["disliked_foods", "Món bạn không thích", "Ví dụ Cháo cá"],
    ["excluded_foods", "Món hoặc nguyên liệu cần tránh", "Ví dụ Hành tây"],
] as const;

type Summary = {
    age: number;
    bmi: number | null;
    goal: "lose" | "maintain" | "gain";
    energy: number | null;
    bmr: number | null;
    tdee: number | null;
    energy_status: EnergyStatus;
};
const format = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 1 });
const goals = { lose: "Giảm cân", maintain: "Duy trì", gain: "Tăng cân" };

export default function HealthProfile({
    profile,
    summary,
    edit,
}: {
    profile: Profile;
    summary: Summary;
    edit: boolean;
}) {
    const account = usePage<{
        account: { name: string; plan: string } | null;
    }>().props.account;
    const form = useForm({ ...defaults, ...profile, consent: false });
    const [preferencesOpen, setPreferencesOpen] = useState(false);

    function field(
        key: Field,
        label: string,
        options?: { min: number; max: number; step?: string },
        placeholder?: string,
    ) {
        const error = form.errors[key];
        return (
            <label key={key} className="block min-w-0 text-sm font-semibold">
                {label}
                <input
                    type={options ? "number" : "text"}
                    className="field"
                    min={options?.min}
                    max={options?.max}
                    step={options?.step}
                    maxLength={options ? undefined : 500}
                    required={
                        key === "height" || key === "weight" || key === "age"
                    }
                    placeholder={placeholder}
                    value={form.data[key] ?? ""}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? key + "-error" : undefined}
                    onChange={(event) => form.setData(key, event.target.value)}
                />
                {error && (
                    <span
                        id={key + "-error"}
                        className="mt-1 block text-danger"
                    >
                        {error}
                    </span>
                )}
            </label>
        );
    }

    return (
        <main className="w-full min-w-0 px-4 py-6 sm:px-6 lg:px-0">
            <Head title="Hồ sơ sức khỏe" />
            <header className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight">
                        Hồ sơ sức khỏe
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Thể trạng và thông tin dùng để cá nhân hóa gợi ý món ăn.
                    </p>
                </div>
                <Link
                    className={edit ? "action-secondary" : "action"}
                    href={edit ? "/ho-so-suc-khoe" : "/ho-so-suc-khoe?edit=1"}
                >
                    {!edit && <PencilLine size={17} aria-hidden="true" />}
                    {edit ? "Về tổng quan" : "Chỉnh sửa hồ sơ"}
                </Link>
            </header>
            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_clamp(17rem,21vw,21rem)]">
                {!edit ? (
                    <div className="space-y-4">
                        <div className="grid gap-4 2xl:grid-cols-[minmax(0,1.18fr)_minmax(0,1fr)]">
                            <section className="panel min-w-0">
                                <div className="flex items-center gap-3">
                                    <span
                                        className="grid size-12 shrink-0 place-items-center rounded-full bg-mint font-bold text-primary-dark"
                                        aria-hidden="true"
                                    >
                                        {account?.name
                                            ?.trim()
                                            .slice(0, 1)
                                            .toUpperCase()}
                                    </span>
                                    <div className="min-w-0">
                                        <h2 className="panel-title break-words">
                                            {account?.name}
                                        </h2>
                                        <p className="text-sm text-muted">
                                            {account?.plan}
                                        </p>
                                    </div>
                                </div>
                                <dl className="mt-5 grid grid-cols-2 gap-2 border-t border-line pt-4 sm:grid-cols-3">
                                    {[
                                        [
                                            "Cân nặng",
                                            profile.weight == null
                                                ? "—"
                                                : format.format(
                                                      Number(profile.weight),
                                                  ) + " kg",
                                        ],
                                        [
                                            "Chiều cao",
                                            profile.height == null
                                                ? "—"
                                                : format.format(
                                                      Number(profile.height),
                                                  ) + " cm",
                                        ],
                                        ["Tuổi", summary.age],
                                        [
                                            "BMI tham khảo",
                                            summary.bmi == null
                                                ? "—"
                                                : format.format(summary.bmi),
                                        ],
                                        ["Mục tiêu", goals[summary.goal]],
                                    ].map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="min-w-0 rounded-xl border border-line bg-canvas p-3"
                                        >
                                            <dt className="text-xs text-muted">
                                                {label}
                                            </dt>
                                            <dd className="mt-1 font-semibold tabular-nums">
                                                {value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </section>
                            <section
                                className="panel min-w-0 border-primary/25 bg-mint/55"
                                aria-label="Nhu cầu năng lượng"
                            >
                                <h2 className="panel-title flex items-center gap-2">
                                    <Flame
                                        size={20}
                                        className="text-primary-dark"
                                        aria-hidden="true"
                                    />
                                    Nhu cầu năng lượng
                                </h2>
                                <EnergySummary
                                    bmr={summary.bmr}
                                    tdee={summary.tdee}
                                    energy={summary.energy}
                                    status={summary.energy_status}
                                />
                            </section>
                        </div>
                        <section className="panel">
                            <h2 className="panel-title flex items-center gap-2">
                                <Utensils
                                    size={19}
                                    className="text-primary-dark"
                                    aria-hidden="true"
                                />{" "}
                                Vận động và ăn uống
                            </h2>
                            <dl className="mt-4 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                                {[
                                    [
                                        "Mức vận động",
                                        activityLabels[
                                            profile.activity as keyof typeof activityLabels
                                        ],
                                    ],
                                    [
                                        "Chế độ ăn",
                                        profile.diet === "vegetarian"
                                            ? "Ăn chay"
                                            : "Ăn đa dạng",
                                    ],
                                    ["Dị ứng", profile.allergies],
                                    ["Món cần tránh", profile.excluded_foods],
                                    [
                                        "Món yêu thích theo hồ sơ",
                                        profile.liked_foods,
                                    ],
                                    ["Món không thích", profile.disliked_foods],
                                    [
                                        "Ngân sách mỗi ngày",
                                        profile.daily_budget == null ||
                                        profile.daily_budget === ""
                                            ? null
                                            : format.format(
                                                  Number(profile.daily_budget),
                                              ) + " ₫",
                                    ],
                                    [
                                        "Thời gian nấu",
                                        profile.prep_minutes == null ||
                                        profile.prep_minutes === ""
                                            ? null
                                            : format.format(
                                                  Number(profile.prep_minutes),
                                              ) + " phút",
                                    ],
                                ].map(([label, value]) => (
                                    <div
                                        key={label}
                                        className="min-w-0 rounded-xl border border-line bg-canvas p-3"
                                    >
                                        <dt className="text-xs text-muted">
                                            {label}
                                        </dt>
                                        <dd className="mt-1 break-words text-sm font-medium">
                                            {value || "Chưa khai báo"}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    </div>
                ) : (
                    <form
                        aria-label="Cập nhật hồ sơ sức khỏe"
                        className="min-w-0 space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.post("/ho-so-suc-khoe", {
                                onError: (errors) => {
                                    if (
                                        [
                                            "daily_budget",
                                            "prep_minutes",
                                            ...optionalFields.map(
                                                ([key]) => key,
                                            ),
                                        ].some((key) => key in errors)
                                    ) {
                                        setPreferencesOpen(true);
                                    }
                                    window.requestAnimationFrame(() =>
                                        document
                                            .getElementById("profile-errors")
                                            ?.focus(),
                                    );
                                },
                            });
                        }}
                    >
                        {form.hasErrors && (
                            <div
                                id="profile-errors"
                                tabIndex={-1}
                                role="alert"
                                className="panel text-sm text-danger"
                            >
                                <p className="font-semibold">
                                    Kiểm tra lại các thông tin sau
                                </p>
                                <ul className="mt-1 list-disc pl-5">
                                    {Object.entries(form.errors).map(
                                        ([key, message]) => (
                                            <li key={key}>{message}</li>
                                        ),
                                    )}
                                </ul>
                            </div>
                        )}
                        <section
                            className="panel space-y-4"
                            aria-labelledby="body-heading"
                        >
                            <h2
                                id="body-heading"
                                className="panel-title flex items-center gap-2"
                            >
                                <Activity
                                    size={20}
                                    aria-hidden="true"
                                    className="text-primary-dark"
                                />{" "}
                                Thể trạng
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                                {field("weight", "Cân nặng (kg)", {
                                    min: 25,
                                    max: 400,
                                    step: "any",
                                })}
                                {field("height", "Chiều cao (cm)", {
                                    min: 100,
                                    max: 250,
                                    step: "any",
                                })}
                                {profile.age !== null &&
                                    field("age", "Tuổi", { min: 1, max: 120 })}
                                <FilterDropdown
                                    label="Giới tính dùng trong công thức BMR"
                                    value={String(form.data.sex ?? "")}
                                    onChange={(value) =>
                                        form.setData("sex", value)
                                    }
                                    options={[
                                        { value: "", label: "Chọn" },
                                        { value: "male", label: "Nam" },
                                        { value: "female", label: "Nữ" },
                                    ]}
                                    fullWidth
                                />
                                <FilterDropdown
                                    label="Mức vận động"
                                    value={String(
                                        form.data.activity ?? "sedentary",
                                    )}
                                    onChange={(value) =>
                                        form.setData("activity", value)
                                    }
                                    options={Object.entries(activityLabels).map(
                                        ([value, label]) => ({ value, label }),
                                    )}
                                    fullWidth
                                />
                            </div>
                            <label className="flex cursor-pointer items-start gap-3 rounded-xl bg-mint p-4 text-sm">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 size-4 shrink-0 accent-primary"
                                    checked={form.data.needs_guidance}
                                    onChange={(event) =>
                                        form.setData(
                                            "needs_guidance",
                                            event.target.checked,
                                        )
                                    }
                                />
                                <span>
                                    <span className="block font-semibold text-forest">
                                        Cần hướng dẫn dinh dưỡng cá nhân
                                    </span>
                                    <span className="mt-1 block text-muted">
                                        Chọn nếu bạn đang mang thai, cho con bú
                                        hoặc cần tư vấn riêng. Khi bật, ứng dụng
                                        sẽ hiển thị món tham khảo theo bữa.
                                    </span>
                                </span>
                            </label>
                        </section>

                        <section
                            className="panel space-y-4"
                            aria-labelledby="food-heading"
                        >
                            <h2
                                id="food-heading"
                                className="panel-title flex items-center gap-2"
                            >
                                <Utensils
                                    size={20}
                                    aria-hidden="true"
                                    className="text-primary-dark"
                                />{" "}
                                Ăn uống
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FilterDropdown
                                    label="Chế độ ăn"
                                    value={String(form.data.diet ?? "omnivore")}
                                    onChange={(value) =>
                                        form.setData("diet", value)
                                    }
                                    options={[
                                        {
                                            value: "omnivore",
                                            label: "Ăn đa dạng",
                                        },
                                        {
                                            value: "vegetarian",
                                            label: "Ăn chay",
                                        },
                                    ]}
                                    fullWidth
                                />
                                {field(
                                    "allergies",
                                    "Dị ứng",
                                    undefined,
                                    "Ví dụ Đậu phộng, tôm",
                                )}
                            </div>
                            <details
                                className="group border-t border-line pt-3"
                                open={preferencesOpen}
                                onToggle={(event) =>
                                    setPreferencesOpen(event.currentTarget.open)
                                }
                            >
                                <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg text-sm font-semibold text-primary-dark [&::-webkit-details-marker]:hidden">
                                    Thêm sở thích, món cần tránh và ngân sách
                                    <ChevronDown
                                        size={18}
                                        aria-hidden="true"
                                        className="shrink-0 group-open:rotate-180"
                                    />
                                </summary>
                                <p className="mb-3 text-sm text-muted">
                                    Phân cách các món hoặc nguyên liệu bằng dấu
                                    phẩy.
                                </p>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {optionalFields.map(
                                        ([key, label, placeholder]) =>
                                            field(
                                                key,
                                                label,
                                                undefined,
                                                placeholder,
                                            ),
                                    )}
                                    {field(
                                        "daily_budget",
                                        "Ngân sách mỗi ngày (₫)",
                                        { min: 0, max: 10000000 },
                                    )}
                                    {field(
                                        "prep_minutes",
                                        "Thời gian nấu (phút)",
                                        {
                                            min: 0,
                                            max: 720,
                                        },
                                    )}
                                </div>
                            </details>
                        </section>

                        <div className="panel flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <label className="flex cursor-pointer items-start gap-3 text-sm text-muted">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 size-4 shrink-0 accent-primary"
                                    required
                                    checked={form.data.consent}
                                    onChange={(event) =>
                                        form.setData(
                                            "consent",
                                            event.target.checked,
                                        )
                                    }
                                />
                                Tôi đồng ý để Calo Mỗi Ngày lưu và sử dụng thông
                                tin này để ước tính năng lượng và cá nhân hóa
                                gợi ý.
                            </label>
                            <button
                                className="action shrink-0 justify-center"
                                disabled={form.processing}
                            >
                                <Check size={17} aria-hidden="true" />{" "}
                                {form.processing ? "Đang lưu…" : "Lưu hồ sơ"}
                            </button>
                        </div>
                    </form>
                )}

                <aside className="min-w-0 space-y-4">
                    <AccountActions />
                    <div className="flex gap-2 px-1 text-sm text-muted">
                        <ShieldCheck
                            className="mt-0.5 shrink-0 text-primary-dark"
                            size={17}
                            aria-hidden="true"
                        />
                        <p>
                            Hồ sơ được lưu riêng trong tài khoản. Bạn có thể tải
                            dữ liệu bất cứ lúc nào.
                        </p>
                    </div>
                </aside>
            </div>
        </main>
    );
}
