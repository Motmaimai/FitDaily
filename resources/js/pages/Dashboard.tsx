import { Head, Link } from "@inertiajs/react";
import { ArrowRight, Flame, RefreshCw, Scale } from "lucide-react";
import { useState } from "react";
import MealCalendar from "../components/MealCalendar";
import type { MenuDay, MealRecords } from "../components/MealCalendar";
import { Trend } from "./HealthHistory";
import type { Entry } from "./HealthHistory";

type Profile = {
    weight: number;
    height: number;
    goal: Goal;
    energy: number | null;
};
const goals = { lose: "Giảm cân", maintain: "Duy trì", gain: "Tăng cân" };
type Goal = keyof typeof goals;

const number = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 1 });
const notes: Record<string, string> = {
    profile_required: "Hoàn tất hồ sơ để nhận món phù hợp với bạn.",
    needs_review:
        "Hồ sơ hiện cần hướng dẫn riêng về năng lượng. Bạn có thể kiểm tra lại thông tin trong hồ sơ hoặc trao đổi với chuyên gia dinh dưỡng.",
    unsupported_allergy:
        "Chưa đối chiếu được dị ứng trong hồ sơ. Hãy kiểm tra khai báo trước khi nhận gợi ý.",
    limited: "Kho món chưa có đủ lựa chọn phù hợp cho tất cả các bữa.",
};

export default function Dashboard({
    result,
    profile,
    recommendations,
    week,
    today,
    healthEntries,
    mealCalendar,
    month,
    browseGroups,
    variant,
    profileUpdated,
}: {
    result: { bmi: number; bmr: number | null; tdee: number | null } | null;
    profile: Profile | null;
    recommendations: { status: string; foods: unknown[]; menus: unknown[] };
    week: MenuDay[];
    today: string;
    healthEntries: Entry[];
    mealCalendar: MealRecords;
    month: string;
    browseGroups: Record<string, unknown>;
    variant: number;
    profileUpdated: boolean;
}) {
    const [pending, setPending] = useState(false);
    const last = healthEntries.at(-1);
    return (
        <main className="public-layout space-y-7 py-6 sm:py-9">
            <Head title="Dành cho bạn" />
            <header className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight">
                        Hôm nay ăn gì cho khỏe?
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Khẩu phần và món ăn gợi ý theo thể trạng của bạn.
                    </p>
                </div>
                <Link href="/mon-an" className="action-secondary">
                    Khám phá món ăn <ArrowRight size={16} aria-hidden="true" />
                </Link>
            </header>
            {profileUpdated && (
                <p role="status" className="rounded-lg bg-mint p-3">
                    Đã cập nhật thể trạng và tính lại gợi ý.
                </p>
            )}
            <div className="grid gap-4 xl:grid-cols-3">
                <section className="panel space-y-3">
                    <div className="flex items-center gap-2">
                        <Scale
                            size={20}
                            className="text-primary-dark"
                            aria-hidden="true"
                        />
                        <h2 className="panel-title">Thể trạng của bạn</h2>
                    </div>
                    {profile && result ? (
                        <>
                            <dl className="flex flex-wrap gap-x-7 gap-y-3">
                                <div>
                                    <dt className="text-xs text-muted">
                                        Chiều cao
                                    </dt>
                                    <dd className="mt-1 text-lg font-bold">
                                        {profile.height} cm
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-muted">
                                        Cân nặng
                                    </dt>
                                    <dd className="mt-1 text-lg font-bold">
                                        {profile.weight} kg
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs text-muted">BMI</dt>
                                    <dd className="mt-1 text-lg font-bold">
                                        {number.format(result.bmi)}
                                    </dd>
                                </div>
                            </dl>
                            <p className="text-sm text-muted">
                                BMI là chỉ số tham khảo theo chiều cao và cân
                                nặng.
                            </p>
                        </>
                    ) : (
                        <p className="text-sm text-muted">
                            Thiết lập hồ sơ để xem năng lượng và khẩu phần phù
                            hợp.
                        </p>
                    )}
                    <Link
                        href={
                            profile
                                ? "/ho-so-suc-khoe?edit=1"
                                : "/ho-so-suc-khoe"
                        }
                        className="text-link"
                    >
                        {profile ? "Cập nhật thể trạng" : "Thiết lập hồ sơ"}{" "}
                        <ArrowRight size={16} />
                    </Link>
                </section>
                <section
                    aria-busy={pending}
                    className="rounded-panel border border-line bg-mint p-5 text-forest sm:p-6"
                >
                    <div className="flex items-center gap-2 text-primary-dark">
                        <Flame size={20} aria-hidden="true" />
                        <h2 className="font-semibold">Nhu cầu năng lượng</h2>
                    </div>
                    {profile?.energy != null ? (
                        <p className="my-2">
                            Cơ thể bạn cần khoảng{" "}
                            <strong className="text-3xl">
                                {number.format(profile.energy)} kcal
                            </strong>{" "}
                            mỗi ngày theo mục tiêu này.
                        </p>
                    ) : (
                        <p className="my-3 text-sm text-muted">
                            {result && result.bmr === null
                                ? "Chưa thể tính năng lượng tự động. Hãy kiểm tra tuổi và mục cần hướng dẫn dinh dưỡng cá nhân trong hồ sơ."
                                : "Chưa có mức tham khảo cho thể trạng và lựa chọn hiện tại."}
                        </p>
                    )}
                    {profile && (
                        <div
                            className="flex flex-wrap gap-1.5"
                            role="group"
                            aria-label="Mục tiêu dinh dưỡng"
                        >
                            {(Object.entries(goals) as [Goal, string][]).map(
                                ([key, label]) => (
                                    <Link
                                        href="/ho-so-suc-khoe/muc-tieu"
                                        method="patch"
                                        as="button"
                                        data={{ goal: key }}
                                        preserveScroll
                                        key={key}
                                        aria-pressed={profile.goal === key}
                                        disabled={pending}
                                        onStart={() => setPending(true)}
                                        onFinish={() => setPending(false)}
                                        className={
                                            "min-h-11 rounded-lg px-3 py-2 text-sm font-semibold " +
                                            (profile.goal === key
                                                ? "bg-primary-dark text-white"
                                                : "border border-primary/20 bg-white/70 text-forest hover:bg-white")
                                        }
                                    >
                                        {label}
                                    </Link>
                                ),
                            )}
                        </div>
                    )}
                    {result && (
                        <details className="mt-3 text-sm text-muted">
                            <summary>Xem cách tính</summary>
                            <p className="mt-1">
                                Năng lượng nghỉ (BMR):{" "}
                                {result.bmr == null
                                    ? "—"
                                    : number.format(result.bmr) + " kcal/ngày"}
                                . Tiêu hao hằng ngày (TDEE):{" "}
                                {result.tdee == null
                                    ? "—"
                                    : number.format(result.tdee) + " kcal/ngày"}
                                .
                            </p>
                        </details>
                    )}
                </section>
                <section
                    className="panel space-y-3"
                    aria-labelledby="dashboard-health"
                >
                    <h2 id="dashboard-health" className="panel-title">
                        Lịch sử thể trạng
                    </h2>
                    {last ? (
                        <>
                            <p className="text-sm text-muted">
                                <strong className="text-lg text-ink">
                                    {number.format(last.weight)} kg
                                </strong>{" "}
                                · {healthEntries.length} ngày có số đo trong 30
                                ngày gần đây
                            </p>
                            <Trend
                                points={healthEntries.map((entry) => ({
                                    date: entry.date,
                                    value: entry.weight,
                                }))}
                                unit="kg"
                                compact
                            />
                        </>
                    ) : (
                        <p className="text-sm text-muted">
                            Chưa có số đo đã lưu trong 30 ngày gần đây.
                        </p>
                    )}
                    <Link href="/suc-khoe/lich-su" className="text-link">
                        Xem lịch sử thể trạng{" "}
                        <ArrowRight size={16} aria-hidden="true" />
                    </Link>
                </section>
            </div>
            <section id="goi-y" className="space-y-4" aria-busy={pending}>
                <div className="panel-heading">
                    <h2 className="text-2xl font-bold tracking-tight">
                        {recommendations.status === "needs_review"
                            ? "Tham khảo món theo bữa"
                            : "Lịch bữa ăn"}
                    </h2>
                    {recommendations.foods.length >
                        recommendations.menus.length && (
                        <Link
                            href={`/dashboard?variant=${(variant + 1) % 30}`}
                            data={{ month }}
                            only={["week", "variant"]}
                            preserveState
                            preserveScroll
                            className="action-secondary"
                        >
                            <RefreshCw size={16} /> Gợi ý món khác
                        </Link>
                    )}
                </div>
                {notes[recommendations.status] && (
                    <p className="rounded-lg bg-mint p-3 text-sm">
                        {notes[recommendations.status]}
                    </p>
                )}
                {Object.keys(browseGroups).length > 0 && (
                    <p className="text-sm text-muted">
                        Calo tính theo khẩu phần của công thức trong kho.
                    </p>
                )}
                <MealCalendar
                    days={week}
                    records={mealCalendar}
                    today={today}
                    month={month}
                    variant={variant}
                />
            </section>
            <section className="space-y-3 border-t border-line pt-5">
                <div className="panel-heading">
                    <h2 className="text-2xl font-bold tracking-tight">
                        Khám phá món ăn
                    </h2>
                    <Link href="/mon-an" className="text-link">
                        Xem tất cả <ArrowRight size={16} aria-hidden="true" />
                    </Link>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Link href="/mon-an/bua-sang" className="action-secondary">
                        Bữa sáng
                    </Link>
                    <Link href="/mon-an/bua-trua" className="action-secondary">
                        Bữa trưa
                    </Link>
                    <Link href="/mon-an/bua-toi" className="action-secondary">
                        Bữa tối
                    </Link>
                    <Link href="/yeu-thich" className="action-secondary">
                        Món yêu thích
                    </Link>
                </div>
                <div className="grid gap-3 sm:grid-cols-3">
                    {[
                        [
                            "quick",
                            "Chuẩn bị nhanh",
                            "Tối đa 20 phút chuẩn bị",
                            "bg-mint",
                        ],
                        [
                            "protein",
                            "Nhiều chất đạm",
                            "Từ 10 g đạm trên 100 g",
                            "bg-orange-50",
                        ],
                        [
                            "fiber",
                            "Nhiều chất xơ",
                            "Từ 3 g chất xơ trên 100 g",
                            "bg-mint/60",
                        ],
                    ].map(([collection, title, description, color]) => (
                        <Link
                            href="/mon-an"
                            data={{ collection }}
                            key={collection}
                            className={`block rounded-xl p-4 hover:underline ${color}`}
                        >
                            <strong className="block text-sm text-forest">
                                {title}
                            </strong>
                            <span className="mt-1 block text-xs text-muted">
                                {description}
                            </span>
                        </Link>
                    ))}
                </div>
            </section>
        </main>
    );
}
