import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { CalendarDays, Camera, ImagePlus } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import FilterDropdown from "../components/FilterDropdown";

const base = "/phan-tich-bua-an";
const statusLabels: Record<string, string> = {
    pending: "Đang xếp hàng",
    processing: "Đang phân tích",
    complete: "Đã phân tích",
    failed: "Phân tích thất bại",
    non_food: "Không nhận diện được món",
};
const nutrientLabels = {
    energy: "Năng lượng",
    protein: "Chất đạm",
    carbs: "Tinh bột",
    fat: "Chất béo",
    fiber: "Chất xơ",
};
type Metric = keyof typeof nutrientLabels;
type Totals = Record<Metric, number | null>;
type Result = {
    meal: string;
    quality: "low" | "medium" | "high";
    limitations: string;
    totals: Totals & { energy_min: number | null; energy_max: number | null };
    dishes: (Totals & {
        name: string;
        grams: number | null;
        serving: string | null;
        catalog_slug: string | null;
    })[];
};
type Scan = {
    id: number;
    date: string;
    status: string;
    image: string | null;
    result: Result | null;
    target: number | null;
    feedback: string | null;
    demo: boolean;
};
type History = {
    data: {
        id: number;
        date: string;
        status: string;
        meal: string | null;
        energy: number | null;
        demo: boolean;
    }[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
type Report = {
    count: number;
    totals: Totals;
    coverage: Record<Metric, number>;
    days: { day: string; scans: number; energy: number | null }[];
    foods: Record<string, number>;
    demo: boolean;
};
type Quota = {
    remaining: number;
    limit: number;
    used: number;
    reserved: number;
    configured: boolean;
    provider: string;
    providerName: string;
    resetsAt: string;
    period: string;
};
type Props =
    | { mode: "upload"; quota: Quota }
    | { mode: "history"; history: History; status: string }
    | {
          mode: "report";
          report: Report | null;
          period: string;
          range: ReportRange;
      }
    | { mode: "result"; scan: Scan };

const number = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 1 });
type ReportRange = { from: string; to: string; today: string };
const date = new Intl.DateTimeFormat("vi-VN", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: "Asia/Ho_Chi_Minh",
});
const metrics = Object.entries(nutrientLabels) as [Metric, string][];
const value = (amount: number | null, unit: string) =>
    amount == null ? "Chưa xác định" : `${number.format(amount)} ${unit}`;

function scanKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, (byte) =>
        byte.toString(16).padStart(2, "0"),
    ).join("");
    return [
        hex.slice(0, 8),
        hex.slice(8, 12),
        hex.slice(12, 16),
        hex.slice(16, 20),
        hex.slice(20),
    ].join("-");
}

export default function MealScan(props: Props) {
    const title = {
        upload: "Phân tích ảnh bữa ăn",
        history: "Lịch sử phân tích",
        report: "Báo cáo từ ảnh",
        result: "Kết quả phân tích",
    }[props.mode];
    return (
        <main className="space-y-5 px-4 py-4 lg:px-0">
            <Head title={title} />
            <header className="space-y-3">
                <h1 className="text-3xl font-bold tracking-tight">{title}</h1>
                <nav
                    aria-label="Điều hướng phân tích"
                    className="flex flex-wrap gap-2"
                >
                    {[
                        ["upload", base, "Phân tích ảnh"],
                        ["history", base + "/lich-su", "Lịch sử"],
                        ["report", base + "/bao-cao", "Báo cáo"],
                    ].map(([mode, href, label]) => (
                        <Link
                            className={
                                props.mode === mode
                                    ? "action"
                                    : "action-secondary"
                            }
                            key={mode}
                            href={href}
                            aria-current={
                                props.mode === mode ? "page" : undefined
                            }
                        >
                            {label}
                        </Link>
                    ))}
                </nav>
            </header>
            {props.mode === "upload" && (
                <Upload key={props.quota.provider} quota={props.quota} />
            )}
            {props.mode === "history" && (
                <HistoryList history={props.history} status={props.status} />
            )}
            {props.mode === "result" && <Analysis scan={props.scan} />}
            {props.mode === "report" && (
                <NutritionReport
                    report={props.report}
                    period={props.period}
                    range={props.range}
                />
            )}
        </main>
    );
}

function Upload({ quota }: { quota: Quota }) {
    const { props } = usePage<{ account: { verified?: boolean } | null }>();
    const form = useForm<{ image: File | null; key: string; consent: boolean }>(
        { image: null, key: "", consent: false },
    );
    const [preview, setPreview] = useState<string | null>(null);
    const [selectionError, setSelectionError] = useState("");
    const camera = useRef<HTMLInputElement>(null);
    const file = useRef<HTMLInputElement>(null);
    const image = form.data.image;
    useEffect(() => {
        if (!image) return;
        const url = URL.createObjectURL(image);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [image]);

    function choose(next: File | undefined) {
        if (!next) return;
        if (
            !["image/jpeg", "image/png", "image/webp"].includes(next.type) ||
            next.size > 10 * 1024 * 1024
        ) {
            setSelectionError("Chọn ảnh JPEG, PNG hoặc WebP, tối đa 10 MB.");
            return;
        }
        setSelectionError("");
        form.clearErrors("image");
        form.setData({
            image: next,
            key: scanKey(),
            consent: form.data.consent,
        });
    }

    if (quota.limit < 1)
        return (
            <section className="panel space-y-3">
                <h2 className="panel-title">
                    Phân tích ảnh theo quyền lợi gói
                </h2>
                <p>
                    Chụp ảnh để ước tính thành phần và năng lượng của các món
                    nhìn thấy.
                </p>
                <Link href="/goi-dich-vu" className="action">
                    Xem gói dịch vụ
                </Link>
            </section>
        );

    const available =
        quota.configured &&
        quota.remaining > 0 &&
        props.account?.verified !== false;
    return (
        <div className="grid gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <form
                className="panel space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.transform((data) => ({
                        ...data,
                        provider: quota.provider,
                    }));
                    form.post(base, { forceFormData: true });
                }}
            >
                <h2 className="panel-title">Ảnh bữa ăn</h2>
                {available ? (
                    <div
                        className="rounded-xl border border-dashed border-primary/50 bg-canvas p-4"
                        onDragOver={(event) => event.preventDefault()}
                        onDrop={(event) => {
                            event.preventDefault();
                            choose(event.dataTransfer.files[0]);
                        }}
                    >
                        {image && preview ? (
                            <img
                                alt="Xem trước ảnh bữa ăn"
                                src={preview}
                                className="mx-auto mb-4 max-h-72 w-full rounded-lg object-contain"
                            />
                        ) : (
                            <p className="mb-3 text-sm text-muted">
                                Chọn hoặc kéo ảnh vào đây. JPEG, PNG hoặc WebP,
                                tối đa 10 MB.
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="button"
                                className="action-secondary"
                                onClick={() => camera.current?.click()}
                                disabled={form.processing}
                            >
                                <Camera size={18} aria-hidden="true" /> Chụp ảnh
                            </button>
                            <button
                                type="button"
                                className="action-secondary"
                                onClick={() => file.current?.click()}
                                disabled={form.processing}
                            >
                                <ImagePlus size={18} aria-hidden="true" /> Chọn
                                ảnh
                            </button>
                            {image && (
                                <button
                                    type="button"
                                    className="action-secondary"
                                    onClick={() => form.setData("image", null)}
                                    disabled={form.processing}
                                >
                                    Bỏ ảnh
                                </button>
                            )}
                        </div>
                        <input
                            ref={camera}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            capture="environment"
                            hidden
                            onChange={(event) => {
                                choose(event.currentTarget.files?.[0]);
                                event.currentTarget.value = "";
                            }}
                        />
                        <input
                            ref={file}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            hidden
                            onChange={(event) => {
                                choose(event.currentTarget.files?.[0]);
                                event.currentTarget.value = "";
                            }}
                        />
                    </div>
                ) : (
                    <p role="status">
                        {!quota.configured
                            ? "Dịch vụ phân tích ảnh chưa sẵn sàng."
                            : quota.remaining < 1
                              ? "Bạn đã hết lượt khả dụng trong kỳ này."
                              : "Vui lòng xác minh email trước khi phân tích."}
                    </p>
                )}
                {(selectionError ||
                    form.errors.image ||
                    form.errors.consent ||
                    form.errors.key) && (
                    <p role="alert" className="text-sm text-danger">
                        {selectionError ||
                            form.errors.image ||
                            form.errors.consent ||
                            form.errors.key}
                    </p>
                )}
                {available && (
                    <>
                        <label className="flex items-start gap-2 text-sm">
                            <input
                                className="mt-1"
                                type="checkbox"
                                checked={form.data.consent}
                                onChange={(event) =>
                                    form.setData(
                                        "consent",
                                        event.target.checked,
                                    )
                                }
                            />
                            Tôi đồng ý gửi ảnh đã xử lý cho {quota.providerName}{" "}
                            để ước tính dinh dưỡng.
                        </label>
                        <button
                            type="submit"
                            className="action"
                            disabled={
                                !image || !form.data.consent || form.processing
                            }
                        >
                            {form.processing
                                ? "Đang tải ảnh…"
                                : "Phân tích bữa ăn"}
                        </button>
                    </>
                )}
            </form>
            <aside className="panel self-start">
                <h2 className="panel-title">
                    Lượt phân tích{" "}
                    {quota.period === "daily" ? "trong ngày" : "trong tháng"}
                </h2>
                <p className="my-2 text-2xl font-bold">
                    {quota.remaining} / {quota.limit} lượt còn lại
                </p>
                <p className="text-sm text-muted">
                    {quota.used} thành công · {quota.reserved} đang xử lý
                </p>
                <p className="mt-2 text-sm text-muted">
                    Cấp lại lúc {date.format(new Date(quota.resetsAt))}
                </p>
            </aside>
        </div>
    );
}

function Analysis({ scan }: { scan: Scan }) {
    const [confirm, setConfirm] = useState(false);
    const feedback = useForm({ feedback: scan.feedback ?? "wrong_dish" });
    const pending = scan.status === "pending" || scan.status === "processing";
    useEffect(() => {
        if (!pending) return;
        const timer = window.setInterval(() => {
            if (document.visibilityState === "visible")
                router.reload({ only: ["scan"] });
        }, 3500);
        return () => window.clearInterval(timer);
    }, [pending]);
    const result = scan.result;
    return (
        <div className="space-y-4">
            <section className="panel grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                {scan.image && (
                    <img
                        src={scan.image}
                        alt="Ảnh bữa ăn đã tải lên"
                        className="w-full max-h-80 rounded-xl object-contain"
                    />
                )}
                <div className="space-y-3">
                    {scan.demo && (
                        <p className="inline-flex rounded-full bg-mint px-3 py-1 text-xs font-semibold text-primary-dark">
                            Dữ liệu minh họa
                        </p>
                    )}
                    <p
                        className="text-sm font-semibold text-primary-dark"
                        role="status"
                    >
                        {statusLabels[scan.status]}
                    </p>
                    <p className="text-sm text-muted">
                        {date.format(new Date(scan.date))}
                    </p>
                    {pending && (
                        <p>
                            Bạn có thể rời trang và mở lại kết quả từ lịch sử.
                        </p>
                    )}
                    {scan.status === "non_food" && (
                        <p>
                            Hãy thử ảnh rõ hơn có món ăn. Lần này không tính
                            lượt.
                        </p>
                    )}
                    {scan.status === "failed" && (
                        <p>
                            Lần này không tính lượt. Bạn có thể quay lại để thử
                            ảnh khác.
                        </p>
                    )}
                    {result && (
                        <>
                            <h2 className="text-2xl font-bold">
                                {result.meal}
                            </h2>
                            <p className="text-3xl font-bold tracking-tight text-primary-dark tabular-nums">
                                {value(result.totals.energy, "kcal")}
                            </p>
                            {result.totals.energy_min != null &&
                                result.totals.energy_max != null && (
                                    <p className="text-sm">
                                        Khoảng ước tính{" "}
                                        {number.format(
                                            result.totals.energy_min,
                                        )}
                                        –
                                        {number.format(
                                            result.totals.energy_max,
                                        )}{" "}
                                        kcal
                                    </p>
                                )}
                            <p className="text-sm text-muted">
                                Độ rõ của ước tính:{" "}
                                {
                                    { low: "thấp", medium: "vừa", high: "cao" }[
                                        result.quality
                                    ]
                                }
                            </p>
                            <p className="break-words text-sm text-muted">
                                {result.limitations}
                            </p>
                            {scan.target != null &&
                                scan.target > 0 &&
                                result.totals.energy != null && (
                                    <p className="rounded-lg bg-mint p-3 text-sm">
                                        Ảnh này tương đương khoảng{" "}
                                        {number.format(
                                            Math.round(
                                                (result.totals.energy * 100) /
                                                    scan.target,
                                            ),
                                        )}
                                        % mức tham khảo{" "}
                                        {number.format(scan.target)} kcal/ngày
                                        của bạn.
                                    </p>
                                )}
                        </>
                    )}
                </div>
            </section>
            {result && (
                <section className="panel space-y-3">
                    <h2 className="panel-title">Thành phần toàn bữa</h2>
                    <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {metrics
                            .filter(([key]) => key !== "energy")
                            .map(([key, label]) => (
                                <div
                                    key={key}
                                    className="rounded-lg border border-line bg-canvas p-3"
                                >
                                    <dt className="text-sm text-muted">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 text-lg font-semibold tabular-nums">
                                        {value(result.totals[key], "g")}
                                    </dd>
                                </div>
                            ))}
                    </dl>
                </section>
            )}
            {result && (
                <section className="panel space-y-4">
                    <h2 className="panel-title">Các món nhận diện được</h2>
                    <div className="grid gap-3 lg:grid-cols-2">
                        {result.dishes.map((dish, index) => (
                            <article
                                key={index}
                                className="rounded-xl border border-line p-4"
                            >
                                <h3 className="font-semibold break-words">
                                    {dish.name}
                                </h3>
                                <p className="mb-2 text-sm text-muted">
                                    {[
                                        dish.serving,
                                        dish.grams != null
                                            ? value(dish.grams, "g")
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(" · ") ||
                                        "Chưa xác định khẩu phần"}
                                </p>
                                <dl className="space-y-1 text-sm">
                                    {metrics.map(([key, label]) => (
                                        <div
                                            key={key}
                                            className="flex justify-between gap-2"
                                        >
                                            <dt>{label}</dt>
                                            <dd>
                                                {value(
                                                    dish[key],
                                                    key === "energy"
                                                        ? "kcal"
                                                        : "g",
                                                )}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                                {dish.catalog_slug && (
                                    <Link
                                        className="mt-2 inline-block text-link"
                                        href={`/mon-an/${dish.catalog_slug}`}
                                    >
                                        Tra cứu trong kho món
                                    </Link>
                                )}
                            </article>
                        ))}
                    </div>
                </section>
            )}
            {result && (
                <form
                    className="panel flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        feedback.post(`${base}/${scan.id}/phan-hoi`, {
                            preserveScroll: true,
                        });
                    }}
                >
                    <FilterDropdown
                        label="Lý do phản hồi"
                        value={feedback.data.feedback}
                        onChange={(value) =>
                            feedback.setData("feedback", value)
                        }
                        options={[
                            { value: "wrong_dish", label: "Nhận diện sai món" },
                            {
                                value: "wrong_portion",
                                label: "Ước tính sai khẩu phần",
                            },
                            { value: "other", label: "Lý do khác" },
                        ]}
                    />
                    <button
                        type="submit"
                        className="action-secondary"
                        disabled={feedback.processing}
                    >
                        Gửi phản hồi
                    </button>
                    {scan.feedback && (
                        <p className="text-sm text-muted" role="status">
                            Đã ghi nhận phản hồi.
                        </p>
                    )}
                </form>
            )}
            {confirm ? (
                <div
                    role="group"
                    aria-label="Xác nhận xóa"
                    className="panel flex flex-wrap items-center gap-2"
                >
                    <p className="mr-2 text-sm">
                        Xóa ảnh và kết quả phân tích này?
                    </p>
                    <button
                        type="button"
                        className="action-secondary"
                        onClick={() => setConfirm(false)}
                    >
                        Giữ lại
                    </button>
                    <button
                        type="button"
                        className="action-secondary text-danger"
                        onClick={() => router.delete(`${base}/${scan.id}`)}
                    >
                        Xóa ảnh và kết quả
                    </button>
                </div>
            ) : (
                <button
                    type="button"
                    className="action-secondary text-danger"
                    onClick={() => setConfirm(true)}
                >
                    Xóa phân tích
                </button>
            )}
        </div>
    );
}

function HistoryList({
    history,
    status,
}: {
    history: History;
    status: string;
}) {
    return (
        <section className="panel space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                <FilterDropdown
                    label="Trạng thái"
                    value={status}
                    options={[
                        { value: "", label: "Tất cả trạng thái" },
                        ...Object.entries(statusLabels).map(
                            ([value, label]) => ({ value, label }),
                        ),
                    ]}
                    onChange={(value) =>
                        router.get(
                            base + "/lich-su",
                            value ? { status: value } : {},
                            { preserveScroll: true },
                        )
                    }
                />
            </div>
            {!history.data.length && (
                <p className="text-muted">
                    Chưa có phân tích trong danh sách này.
                </p>
            )}
            <ul className="divide-y divide-line">
                {history.data.map((item) => (
                    <li key={item.id}>
                        <Link
                            className="flex flex-wrap justify-between gap-2 py-3"
                            href={`${base}/${item.id}`}
                        >
                            <div>
                                <p className="font-semibold">
                                    {item.meal ?? statusLabels[item.status]}
                                </p>
                                <p className="text-sm text-muted">
                                    {date.format(new Date(item.date))}
                                    {item.demo && " · Minh họa"}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {item.energy != null && (
                                    <span className="text-sm font-semibold tabular-nums">
                                        {value(item.energy, "kcal")}
                                    </span>
                                )}
                                <span
                                    className={`rounded-full px-2.5 py-1 text-xs font-semibold ${item.status === "complete" ? "bg-mint text-primary-dark" : "bg-canvas text-muted"}`}
                                >
                                    {statusLabels[item.status]}
                                </span>
                            </div>
                        </Link>
                    </li>
                ))}
            </ul>
            <div className="flex gap-2">
                {history.prev_page_url && (
                    <Link
                        className="action-secondary"
                        href={history.prev_page_url}
                    >
                        Trang trước
                    </Link>
                )}
                {history.next_page_url && (
                    <Link
                        className="action-secondary"
                        href={history.next_page_url}
                    >
                        Trang tiếp
                    </Link>
                )}
            </div>
        </section>
    );
}

function NutritionReport({
    report,
    period,
    range,
}: {
    report: Report | null;
    period: string;
    range: ReportRange;
}) {
    const { props } = usePage<{ errors: { from?: string; to?: string } }>();
    const [custom, setCustom] = useState(period === "custom");
    const formatDay = (day: string) => day.split("-").reverse().join("/");
    if (!report)
        return (
            <section className="panel space-y-3">
                <p>Quyền xem báo cáo chưa có trong gói hiện tại.</p>
                <Link className="action" href="/goi-dich-vu">
                    Xem gói dịch vụ
                </Link>
            </section>
        );
    const maxEnergy = Math.max(1, ...report.days.map((day) => day.energy ?? 0));
    return (
        <div className="space-y-4">
            {report.demo && (
                <p className="inline-flex rounded-full bg-mint px-3 py-1 text-xs font-semibold text-primary-dark">
                    Báo cáo minh họa
                </p>
            )}
            <section
                aria-labelledby="report-filter-title"
                className="panel border-primary/20"
            >
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="grid size-11 shrink-0 place-items-center rounded-xl bg-mint text-primary-dark">
                            <CalendarDays size={21} aria-hidden="true" />
                        </div>
                        <div>
                            <h2
                                id="report-filter-title"
                                className="panel-title"
                            >
                                Kỳ báo cáo
                            </h2>
                            <p className="mt-0.5 text-sm text-muted tabular-nums">
                                {formatDay(range.from)}
                                {range.from !== range.to &&
                                    " – " + formatDay(range.to)}
                            </p>
                        </div>
                    </div>
                    <FilterDropdown
                        label="Khoảng thời gian"
                        value={custom ? "custom" : period}
                        options={[
                            { value: "today", label: "Hôm nay" },
                            { value: "week", label: "7 ngày gần nhất" },
                            { value: "30", label: "30 ngày gần nhất" },
                            { value: "month", label: "Tháng này" },
                            { value: "custom", label: "Chọn khoảng ngày" },
                        ]}
                        onChange={(value) => {
                            setCustom(value === "custom");
                            if (value !== "custom")
                                router.get(
                                    base + "/bao-cao",
                                    { period: value },
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                );
                        }}
                    />
                </div>
                {custom && (
                    <form
                        className="mt-4 grid items-end gap-3 border-t border-line pt-4 sm:grid-cols-[1fr_1fr_auto]"
                        key={range.from + "/" + range.to}
                        onSubmit={(event) => {
                            event.preventDefault();
                            const fields = new FormData(event.currentTarget);
                            router.get(
                                base + "/bao-cao",
                                {
                                    period: "custom",
                                    from: String(fields.get("from")),
                                    to: String(fields.get("to")),
                                },
                                { preserveScroll: true, preserveState: true },
                            );
                        }}
                    >
                        <label className="grid gap-1.5 text-sm font-semibold">
                            Từ ngày
                            <input
                                className="min-h-11 w-full min-w-0 rounded-xl border border-line bg-canvas px-3 text-sm focus-visible:outline-2 focus-visible:outline-primary"
                                type="date"
                                name="from"
                                defaultValue={range.from}
                                max={range.today}
                                required
                            />
                        </label>
                        <label className="grid gap-1.5 text-sm font-semibold">
                            Đến ngày
                            <input
                                className="min-h-11 w-full min-w-0 rounded-xl border border-line bg-canvas px-3 text-sm focus-visible:outline-2 focus-visible:outline-primary"
                                type="date"
                                name="to"
                                defaultValue={range.to}
                                max={range.today}
                                required
                            />
                        </label>
                        <button type="submit" className="action">
                            Áp dụng
                        </button>
                    </form>
                )}
                {(props.errors.from || props.errors.to) && (
                    <p role="alert" className="mt-3 text-sm text-danger">
                        {props.errors.from || props.errors.to}
                    </p>
                )}
            </section>
            <p className="text-sm text-muted">
                Báo cáo tổng hợp từ ảnh đã phân tích. Các số liệu không phản ánh
                đầy đủ lượng thực phẩm đã tiêu thụ.
            </p>
            <section className="panel">
                <h2 className="panel-title">
                    {report.count} ảnh phân tích thành công
                </h2>
                <dl className="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-3">
                    {metrics.map(([key, label]) => (
                        <div
                            key={key}
                            className="rounded-xl border border-line bg-canvas p-3"
                        >
                            <dt className="text-sm text-muted">
                                {label} · {report.coverage[key]}/{report.count}{" "}
                                ảnh
                            </dt>
                            <dd className="mt-1 text-lg font-semibold tabular-nums">
                                {value(
                                    report.totals[key],
                                    key === "energy" ? "kcal" : "g",
                                )}
                            </dd>
                        </div>
                    ))}
                    <div className="rounded-xl border border-line bg-canvas p-3">
                        <dt className="text-sm text-muted">
                            Năng lượng trung bình mỗi ảnh có ước tính
                        </dt>
                        <dd className="mt-1 text-lg font-semibold tabular-nums">
                            {value(
                                report.totals.energy == null
                                    ? null
                                    : report.totals.energy /
                                          report.coverage.energy,
                                "kcal",
                            )}
                        </dd>
                    </div>
                </dl>
            </section>
            {report.days.length > 0 && (
                <section className="panel space-y-3">
                    <h2 className="panel-title">Ước tính theo ngày</h2>
                    <ul className="space-y-3">
                        {report.days.map((day) => (
                            <li key={day.day} className="text-sm">
                                <div className="flex flex-wrap justify-between gap-2">
                                    <span>
                                        {day.day.split("-").reverse().join("/")}{" "}
                                        · {day.scans} ảnh
                                    </span>
                                    <span>{value(day.energy, "kcal")}</span>
                                </div>
                                {day.energy != null && (
                                    <div
                                        className="mt-2 h-2 overflow-hidden rounded-full bg-mint"
                                        aria-hidden="true"
                                    >
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{
                                                width: `${(day.energy / maxEnergy) * 100}%`,
                                            }}
                                        />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}
            {Object.keys(report.foods).length > 0 && (
                <section className="panel">
                    <h2 className="panel-title">Món thường gặp trong ảnh</h2>
                    <ul className="mt-3 space-y-2">
                        {Object.entries(report.foods).map(([name, count]) => (
                            <li
                                key={name}
                                className="flex justify-between gap-2"
                            >
                                <span>{name}</span>
                                <span>{count} lượt</span>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
