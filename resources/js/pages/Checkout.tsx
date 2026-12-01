import { Head, Link, router } from "@inertiajs/react";
import { useEffect, useState } from "react";

export type PaymentOrder = {
    reference: string;
    amount: number;
    name: string;
    status: string;
    expiresAt: string;
    account: string;
    bank: string;
    holder: string;
    qr: string | null;
};
const money = new Intl.NumberFormat("vi-VN", {
    style: "currency",
    currency: "VND",
});

export default function Checkout({ order }: { order: PaymentOrder }) {
    const pending = order.status === "pending";
    const inReview = order.status === "review";
    useEffect(() => {
        if (!pending && !inReview) return;
        const timer = window.setInterval(
            () => {
                if (document.visibilityState === "visible")
                    router.reload({ only: ["order"] });
            },
            inReview ? 30000 : 10000,
        );
        return () => clearInterval(timer);
    }, [inReview, pending]);

    return (
        <main className="public-layout space-y-5 py-6">
            <Head title="Thanh toán chuyển khoản" />
            <Link href="/goi-dich-vu" className="text-link">
                Về gói dịch vụ
            </Link>
            <h1 className="text-3xl font-bold">Thanh toán gói {order.name}</h1>
            <PaymentDetails order={order} />
        </main>
    );
}

export function PaymentDetails({ order }: { order: PaymentOrder }) {
    const [message, setMessage] = useState("");
    const [qrFailed, setQrFailed] = useState(false);
    const now = usePaymentClock(order.status === "pending");
    const seconds = Math.max(
        0,
        Math.ceil((Date.parse(order.expiresAt) - now) / 1000),
    );
    const canPay = order.status === "pending" && seconds > 0;
    async function copy(value: string) {
        try {
            await navigator.clipboard.writeText(value);
            setMessage("Đã sao chép.");
        } catch {
            setMessage(
                "Không sao chép được. Bạn có thể chọn và sao chép nội dung.",
            );
        }
    }

    return (
        <>
            {canPay ? (
                <div className="grid items-start gap-6 sm:grid-cols-[12rem_minmax(0,1fr)]">
                    {qrFailed || !order.qr ? (
                        <p className="rounded-lg bg-mint p-3 text-sm">
                            Không tải được mã QR. Bạn có thể chuyển khoản bằng
                            thông tin bên dưới.
                        </p>
                    ) : (
                        <img
                            src={order.qr}
                            alt="Mã VietQR cho đơn thanh toán"
                            referrerPolicy="no-referrer"
                            className="mx-auto aspect-square w-full max-w-48 rounded-lg bg-white object-contain"
                            onError={() => setQrFailed(true)}
                        />
                    )}
                    <div className="space-y-3">
                        <p className="text-sm font-semibold">
                            Đang chờ ngân hàng xác nhận
                        </p>
                        <p className="text-sm font-semibold tabular-nums">
                            Còn {Math.floor(seconds / 60)}:
                            {String(seconds % 60).padStart(2, "0")}
                        </p>
                        <p className="text-sm text-muted">
                            Đơn hết hạn lúc{" "}
                            {new Date(order.expiresAt).toLocaleString("vi-VN", {
                                timeZone: "Asia/Ho_Chi_Minh",
                            })}
                            .
                        </p>
                        <dl className="divide-y divide-line">
                            {[
                                ["Ngân hàng", order.bank],
                                ["Chủ tài khoản", order.holder],
                                ["Số tài khoản", order.account, order.account],
                                [
                                    "Số tiền",
                                    money.format(order.amount),
                                    String(order.amount),
                                ],
                                [
                                    "Nội dung chuyển khoản",
                                    order.reference,
                                    order.reference,
                                ],
                            ].map(([label, value, raw]) => (
                                <div
                                    className="flex items-center justify-between gap-3 py-2"
                                    key={label}
                                >
                                    <div>
                                        <dt className="text-sm text-muted">
                                            {label}
                                        </dt>
                                        <dd className="break-all font-semibold">
                                            {value}
                                        </dd>
                                    </div>
                                    {raw && (
                                        <button
                                            type="button"
                                            onClick={() => void copy(raw)}
                                            aria-label={
                                                "Sao chép " +
                                                label.toLowerCase()
                                            }
                                            className="action-secondary shrink-0"
                                        >
                                            Sao chép
                                        </button>
                                    )}
                                </div>
                            ))}
                        </dl>
                        <p role="status" className="text-sm text-muted">
                            {message}
                        </p>
                    </div>
                </div>
            ) : (
                <div className="panel text-sm" role="status">
                    {order.status === "paid"
                        ? "Đã nhận thanh toán. Quyền lợi gói đã được cập nhật."
                        : order.status === "review"
                          ? "Giao dịch đang chờ đối soát. Vui lòng giữ chứng từ chuyển khoản."
                          : order.status === "cancelled"
                            ? "Đơn đã bị hủy. Vui lòng tạo đơn mới để thanh toán."
                            : "Đơn đã hết hạn. Vui lòng tạo đơn mới để thanh toán."}
                </div>
            )}
        </>
    );
}

export function usePaymentClock(active: boolean) {
    const [now, setNow] = useState(Date.now);
    useEffect(() => {
        if (!active) return;
        const timer = window.setInterval(() => setNow(Date.now()), 1000);
        return () => window.clearInterval(timer);
    }, [active]);
    return now;
}
