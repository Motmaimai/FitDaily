import { Link } from "@inertiajs/react";

export type EnergyStatus =
    | "ready"
    | "underage"
    | "guidance"
    | "unsupported"
    | "goal_limited"
    | "incomplete";
const format = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 1 });
const reasons: Record<Exclude<EnergyStatus, "ready">, string> = {
    underage:
        "Ứng dụng tạm dừng ước tính năng lượng tự động cho hồ sơ dưới 18 tuổi.",
    guidance:
        "Hồ sơ đang bật mục Cần hướng dẫn dinh dưỡng cá nhân, nên ứng dụng tạm dừng ước tính BMR, TDEE và kcal mỗi ngày.",
    unsupported:
        "Thông tin hiện tại nằm ngoài phạm vi ước tính năng lượng tự động.",
    goal_limited:
        "Có thể ước tính BMR và TDEE. Mục tiêu đang chọn chưa có mức kcal tham khảo phù hợp.",
    incomplete: "Hoàn tất hồ sơ thể trạng để xem mức năng lượng tham khảo.",
};

export default function EnergySummary({
    bmr,
    tdee,
    energy,
    status,
}: {
    bmr: number | null;
    tdee: number | null;
    energy: number | null;
    status: EnergyStatus;
}) {
    return (
        <div className="my-3 space-y-3">
            <dl>
                <dt className="text-xs font-semibold text-muted">
                    Mức tham khảo mỗi ngày theo mục tiêu
                </dt>
                <dd
                    className={
                        energy === null
                            ? "mt-1 text-sm font-medium"
                            : "mt-1 text-2xl font-bold"
                    }
                >
                    {energy === null
                        ? "Chưa có ước tính"
                        : format.format(energy) + " kcal/ngày"}
                </dd>
            </dl>
            {(bmr !== null || tdee !== null) && (
                <dl className="grid grid-cols-1 gap-2 border-t border-line pt-2 min-[360px]:grid-cols-2">
                    {(
                        [
                            ["Năng lượng lúc nghỉ (BMR)", bmr],
                            ["Tổng tiêu hao (TDEE)", tdee],
                        ] as const
                    ).map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-xs text-muted">{label}</dt>
                            <dd className="mt-1 text-sm font-semibold">
                                {value === null
                                    ? "Chưa có ước tính"
                                    : format.format(value) + " kcal/ngày"}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
            {status !== "ready" && (
                <p className="text-sm text-muted">
                    {reasons[status]}{" "}
                    {status === "guidance" && (
                        <Link
                            href="/ho-so-suc-khoe?edit=1"
                            className="text-link"
                        >
                            Kiểm tra khai báo
                        </Link>
                    )}
                </p>
            )}
        </div>
    );
}
