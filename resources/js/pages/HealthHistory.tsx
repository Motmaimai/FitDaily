import { Head, Link } from "@inertiajs/react";
import { Activity, ArrowUpRight, CalendarDays, Scale } from "lucide-react";
import { useState } from "react";

export type Entry = { date: string; weight: number; bmi: number | null };
const number = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 2 });
const dateLabel = new Intl.DateTimeFormat("vi-VN", {
    day: "2-digit",
    month: "2-digit",
    timeZone: "UTC",
});
const day = 86400000;

export default function HealthHistory({
    entries,
    today,
}: {
    entries: Entry[];
    today: string;
}) {
    const [period, setPeriod] = useState(30);
    const [metric, setMetric] = useState<"weight" | "bmi">("weight");
    const end = Date.parse(today);
    const visible = entries.filter(
        ({ date }) => Date.parse(date) >= end - (period - 1) * day,
    );
    const first = visible[0];
    const last = visible.at(-1);
    const change =
        first && last && visible.length > 1
            ? Math.round((last.weight - first.weight) * 100) / 100
            : null;
    const points = visible.flatMap((entry) =>
        entry[metric] === null
            ? []
            : [{ date: entry.date, value: entry[metric] }],
    );
    const unit = metric === "weight" ? "kg" : "kg/m²";

    return (
        <main className="public-layout space-y-5 py-6 sm:py-9">
            <Head title="Lịch sử thể trạng" />
            <header className="editorial-banner flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                        Lịch sử thể trạng
                    </h1>
                    <p className="mt-2 text-sm text-mint">
                        Theo dõi cân nặng và BMI từ các lần lưu hồ sơ.
                    </p>
                </div>
                <Link
                    href="/ho-so-suc-khoe"
                    className="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-forest"
                >
                    Cập nhật thể trạng{" "}
                    <ArrowUpRight size={16} aria-hidden="true" />
                </Link>
            </header>

            <div
                role="group"
                aria-label="Khoảng thời gian"
                className="flex flex-wrap gap-2"
            >
                {[7, 30, 90].map((days) => (
                    <button
                        key={days}
                        type="button"
                        aria-pressed={period === days}
                        onClick={() => setPeriod(days)}
                        className="action-secondary aria-pressed:border-primary aria-pressed:bg-mint"
                    >
                        {days} ngày
                    </button>
                ))}
            </div>

            <dl className="grid gap-3 sm:grid-cols-3">
                <div className="panel">
                    <dt className="flex items-center gap-2 text-sm text-muted">
                        <Scale size={17} aria-hidden="true" /> Cân nặng gần nhất
                    </dt>
                    <dd className="mt-2 text-2xl font-bold">
                        {last ? number.format(last.weight) + " kg" : "—"}
                    </dd>
                </div>
                <div className="panel">
                    <dt className="flex items-center gap-2 text-sm text-muted">
                        <Activity size={17} aria-hidden="true" /> Thay đổi cân
                        nặng
                    </dt>
                    <dd className="mt-2 text-2xl font-bold">
                        {change === null
                            ? "—"
                            : (change > 0 ? "+" : "") +
                              number.format(change) +
                              " kg"}
                    </dd>
                </div>
                <div className="panel">
                    <dt className="flex items-center gap-2 text-sm text-muted">
                        <CalendarDays size={17} aria-hidden="true" /> BMI gần
                        nhất
                    </dt>
                    <dd className="mt-2 text-2xl font-bold">
                        {last?.bmi == null ? "—" : number.format(last.bmi)}
                    </dd>
                </div>
            </dl>

            <section className="panel space-y-4" aria-labelledby="trend-title">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="trend-title" className="panel-title">
                        Xu hướng thể trạng
                    </h2>
                    <div
                        role="group"
                        aria-label="Chỉ số biểu đồ"
                        className="flex gap-2"
                    >
                        <button
                            type="button"
                            aria-pressed={metric === "weight"}
                            className="action-secondary aria-pressed:bg-mint"
                            onClick={() => setMetric("weight")}
                        >
                            Cân nặng
                        </button>
                        <button
                            type="button"
                            aria-pressed={metric === "bmi"}
                            className="action-secondary aria-pressed:bg-mint"
                            onClick={() => setMetric("bmi")}
                        >
                            BMI
                        </button>
                    </div>
                </div>
                {points.length > 0 ? (
                    <Trend points={points} unit={unit} />
                ) : (
                    <p className="rounded-xl bg-mint p-4 text-sm text-muted">
                        Chưa có số đo cho chỉ số này trong {period} ngày gần
                        đây.
                    </p>
                )}
                {points.length === 1 && (
                    <p className="text-sm text-muted">
                        Cần thêm một ngày có số đo để thấy xu hướng.
                    </p>
                )}
                {metric === "bmi" && (
                    <p className="text-sm text-muted">
                        BMI là chỉ số tham khảo, được tính từ cân nặng và chiều
                        cao đã lưu cùng ngày.
                    </p>
                )}
            </section>

            {visible.length > 0 && (
                <details className="panel">
                    <summary className="cursor-pointer font-semibold">
                        Số đo theo ngày ({visible.length})
                    </summary>
                    <table className="mt-3 w-full text-left text-sm">
                        <thead>
                            <tr className="text-muted">
                                <th scope="col" className="py-2">
                                    Ngày
                                </th>
                                <th scope="col">Cân nặng</th>
                                <th scope="col">BMI</th>
                            </tr>
                        </thead>
                        <tbody>
                            {[...visible].reverse().map((entry) => (
                                <tr
                                    key={entry.date}
                                    className="border-t border-line"
                                >
                                    <td className="py-2">
                                        <time dateTime={entry.date}>
                                            {dateLabel.format(
                                                new Date(entry.date),
                                            )}
                                        </time>
                                    </td>
                                    <td>{number.format(entry.weight)} kg</td>
                                    <td>
                                        {entry.bmi === null
                                            ? "—"
                                            : number.format(entry.bmi)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </details>
            )}
        </main>
    );
}

export function Trend({
    points,
    unit,
    compact = false,
}: {
    points: { date: string; value: number }[];
    unit: string;
    compact?: boolean;
}) {
    const values = points.map(({ value }) => value);
    const min = Math.min(...values);
    const max = Math.max(...values);
    const padding = Math.max((max - min) * 0.15, 0.25);
    const low = min - padding;
    const high = max + padding;
    const start = Date.parse(points[0].date);
    const end = Date.parse(points[points.length - 1].date);
    const coordinates = points.map(({ date, value }) => ({
        x:
            start === end
                ? 50
                : 3 + (94 * (Date.parse(date) - start)) / (end - start),
        y: 4 + (92 * (high - value)) / (high - low),
    }));

    return (
        <figure className="m-0 flex gap-2 rounded-xl bg-mint/50 p-3 sm:p-4">
            <div
                aria-hidden="true"
                className="flex shrink-0 flex-col justify-between pb-6 text-xs text-muted"
            >
                {[high, (high + low) / 2, low].map((tick) => (
                    <span key={tick}>
                        {number.format(tick)} {unit}
                    </span>
                ))}
            </div>
            <div className="min-w-0 flex-1">
                <svg
                    viewBox="0 0 100 100"
                    preserveAspectRatio="none"
                    role="img"
                    aria-label={`Biểu đồ ${unit}, ${points.length} ngày có số đo.`}
                    className={
                        compact
                            ? "h-20 w-full text-primary-dark"
                            : "h-44 w-full text-primary-dark sm:h-60"
                    }
                >
                    {[4, 50, 96].map((y) => (
                        <line
                            key={y}
                            x1="0"
                            x2="100"
                            y1={y}
                            y2={y}
                            stroke="currentColor"
                            opacity=".17"
                            vectorEffect="non-scaling-stroke"
                        />
                    ))}
                    <polyline
                        points={coordinates
                            .map(({ x, y }) => `${x},${y}`)
                            .join(" ")}
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.5"
                        strokeLinejoin="round"
                        vectorEffect="non-scaling-stroke"
                    />
                    {coordinates.map(({ x, y }, index) => (
                        <path
                            key={points[index].date}
                            d={`M ${x} ${y} h 0.001`}
                            stroke="currentColor"
                            strokeWidth="7"
                            strokeLinecap="round"
                            vectorEffect="non-scaling-stroke"
                        >
                            <title>
                                {dateLabel.format(new Date(points[index].date))}{" "}
                                · {number.format(points[index].value)} {unit}
                            </title>
                        </path>
                    ))}
                </svg>
                <figcaption
                    className={`flex text-xs text-muted ${start === end ? "justify-center" : "justify-between"}`}
                >
                    <time dateTime={points[0].date}>
                        {dateLabel.format(start)}
                    </time>
                    {end !== start && (
                        <time dateTime={points[points.length - 1].date}>
                            {dateLabel.format(end)}
                        </time>
                    )}
                </figcaption>
            </div>
        </figure>
    );
}
