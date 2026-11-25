import { Head } from "@inertiajs/react";

type Plan = {
    id: number;
    code: string;
    name: string;
    entitlements: { feature: string; limit_value: number }[];
};

export default function Plans({
    current,
    currentName,
    expiresAt,
    expired,
    plans,
}: {
    current: string;
    currentName: string;
    expiresAt: string | null;
    expired: boolean;
    plans: Plan[];
}) {
    const enabled = plans
        .find((plan) => plan.code === current)
        ?.entitlements.find(
            (entitlement) => entitlement.feature === "nutrition_csv",
        )?.limit_value;
    return (
        <main className="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
            <Head title="Gói dịch vụ" />
            <header>
                <h1 className="text-3xl font-bold tracking-tight">
                    Gói dịch vụ
                </h1>
                <p className="mt-2 text-sm text-muted">
                    Kiểm tra quyền truy cập và quyền lợi của từng gói.
                </p>
            </header>
            <section className="panel flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="panel-title">
                        Gói hiện tại · {currentName}
                    </h2>
                    {expiresAt && (
                        <p className="mt-1 text-sm text-muted">
                            Hết hạn vào{" "}
                            {new Date(expiresAt).toLocaleDateString("vi-VN", {
                                timeZone: "Asia/Ho_Chi_Minh",
                            })}
                        </p>
                    )}
                    {expired && (
                        <p className="mt-1 text-sm text-muted">
                            Gói trước đã hết hạn.
                        </p>
                    )}
                </div>
                <span className="rounded-full bg-mint px-3 py-1 text-sm font-medium text-primary-dark">
                    Đang sử dụng
                </span>
            </section>
            <div className="grid gap-5 sm:grid-cols-2">
                {plans.map((plan) => (
                    <section
                        key={plan.id}
                        className={`panel ${plan.code === current ? "border-primary/45 bg-mint/40" : ""}`}
                    >
                        <h2 className="text-xl font-semibold">{plan.name}</h2>
                        {plan.code === current && (
                            <p className="font-semibold text-primary-dark">
                                Gói đang sử dụng
                            </p>
                        )}
                        <ul className="mt-4 space-y-2">
                            <li>
                                Hồ sơ sức khỏe, khám phá món ăn và gợi ý thực
                                đơn
                            </li>

                            {!!plan.entitlements.find(
                                (entitlement) =>
                                    entitlement.feature === "nutrition_csv",
                            )?.limit_value && (
                                <li>Quyền tải CSV lưu trữ cho dữ liệu V1</li>
                            )}
                        </ul>
                    </section>
                ))}
            </div>
            {!!enabled && (
                <a className="action" href="/bao-cao/nhat-ky.csv">
                    Tải CSV dữ liệu V1 trong 30 ngày gần nhất
                </a>
            )}
        </main>
    );
}
