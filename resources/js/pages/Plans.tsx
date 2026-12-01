import { Head, Link, router } from "@inertiajs/react";
import axios from "axios";
import { Check, X } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { PaymentDetails, type PaymentOrder, usePaymentClock } from "./Checkout";

type Purchase = "subscribe" | "renew" | "upgrade";
type Plan = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    is_for_sale: boolean;
    price_vnd: number | null;
    duration_days: number | null;
    purchase_action: Purchase | null;
    entitlements: { feature: string; limit_value: number }[];
};
type Receiver = { id: number; bank: string; account: string; holder: string };
type HistoryOrder = Pick<
    PaymentOrder,
    "reference" | "name" | "amount" | "status" | "expiresAt"
> & {
    createdAt: string;
    paidAt: string | null;
};
type OrderHistory = {
    data: HistoryOrder[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
const purchaseLabels = {
    subscribe: "Đăng ký gói",
    renew: "Gia hạn",
    upgrade: "Nâng cấp",
};
const money = new Intl.NumberFormat("vi-VN", {
    style: "currency",
    currency: "VND",
});
const date = new Intl.DateTimeFormat("vi-VN", {
    dateStyle: "long",
    timeZone: "Asia/Ho_Chi_Minh",
});

export default function Plans({
    current,
    currentName,
    currentDescription,
    currentCoachLimit,
    expiresAt,
    expired,
    checkoutAvailable,
    csvEnabled,
    coachAvailable,
    plans,
    paymentAccounts,
    paymentOrders,
}: {
    current: string;
    currentName: string;
    currentDescription: string | null;
    currentCoachLimit: number;
    expiresAt: string | null;
    expired: boolean;
    checkoutAvailable: boolean;
    csvEnabled: boolean;
    coachAvailable: boolean;
    plans: Plan[];
    paymentAccounts: Receiver[];
    paymentOrders: OrderHistory;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const pendingRequest = useRef<AbortController | null>(null);
    const [selectedPlan, setSelectedPlan] = useState<Plan | null>(null);
    const [receiver, setReceiver] = useState<number | undefined>(undefined);
    const [order, setOrder] = useState<PaymentOrder | null>(null);
    const [error, setError] = useState("");
    const [loading, setLoading] = useState(false);

    const orderReference = order?.reference;
    const orderStatus = order?.status;
    useEffect(() => {
        if (
            !orderReference ||
            (orderStatus !== "pending" && orderStatus !== "review")
        )
            return;
        const request = new AbortController();
        const timer = window.setInterval(
            async () => {
                if (document.visibilityState !== "visible") return;
                try {
                    const { data } = await axios.get<PaymentOrder>(
                        `/thanh-toan/${encodeURIComponent(orderReference)}`,
                        {
                            headers: { Accept: "application/json" },
                            signal: request.signal,
                        },
                    );
                    setOrder((previous) =>
                        previous?.reference === orderReference
                            ? data
                            : previous,
                    );
                    if (data.status === "paid") router.reload();
                    else if (data.status !== orderStatus)
                        router.reload({ only: ["paymentOrders"] });
                } catch {
                    // A transient request failure is retried on the next poll.
                }
            },
            orderStatus === "review" ? 30000 : 8000,
        );
        return () => {
            window.clearInterval(timer);
            request.abort();
        };
    }, [orderReference, orderStatus]);

    async function createOrder(plan: Plan, account: number | undefined) {
        if (!checkoutAvailable || pendingRequest.current) return;
        const request = new AbortController();
        pendingRequest.current = request;
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.post<PaymentOrder>(
                "/thanh-toan",
                { plan: plan.id, payment_account: account },
                {
                    headers: { Accept: "application/json" },
                    signal: request.signal,
                },
            );
            if (!request.signal.aborted) {
                setOrder(data);
                router.reload({ only: ["paymentOrders"] });
            }
        } catch (reason) {
            if (request.signal.aborted) return;
            const errors = axios.isAxiosError(reason)
                ? reason.response?.data?.errors
                : null;
            setError(
                errors?.payment_account?.[0] ??
                    errors?.plan?.[0] ??
                    "Chưa thể tạo mã thanh toán. Vui lòng thử lại.",
            );
        } finally {
            if (pendingRequest.current === request)
                pendingRequest.current = null;
            if (!request.signal.aborted) setLoading(false);
        }
    }

    function open(plan: Plan) {
        const account = paymentAccounts[0]?.id;
        setSelectedPlan(plan);
        setReceiver(account);
        dialog.current?.showModal();
    }

    async function resume(reference: string) {
        if (pendingRequest.current) return;
        const request = new AbortController();
        pendingRequest.current = request;
        setError("");
        setLoading(true);
        dialog.current?.showModal();
        try {
            const { data } = await axios.get<PaymentOrder>(
                `/thanh-toan/${encodeURIComponent(reference)}`,
                {
                    headers: { Accept: "application/json" },
                    signal: request.signal,
                },
            );
            if (!request.signal.aborted) setOrder(data);
        } catch {
            if (!request.signal.aborted)
                setError("Không tải được đơn thanh toán. Vui lòng thử lại.");
        } finally {
            if (pendingRequest.current === request)
                pendingRequest.current = null;
            if (!request.signal.aborted) setLoading(false);
        }
    }

    function close() {
        pendingRequest.current?.abort();
        pendingRequest.current = null;
        setSelectedPlan(null);
        setOrder(null);
        setError("");
        setLoading(false);
    }

    return (
        <main className="space-y-7">
            <Head title="Gói dịch vụ" />
            <header>
                <h1 className="text-3xl font-bold tracking-tight">
                    Gói dịch vụ
                </h1>
                <p className="mt-2 text-sm text-muted">
                    Xem quyền lợi đang dùng và chọn gói phù hợp.
                </p>
            </header>

            <section className="panel grid gap-5 border-primary/35 bg-mint/50 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <div>
                    <p className="text-sm font-semibold text-primary-dark">
                        Gói hiện tại
                    </p>
                    <h2 className="mt-1 text-2xl font-bold">{currentName}</h2>
                    <p className="mt-2 text-sm font-medium">
                        {expiresAt
                            ? `Hết hạn ngày ${date.format(new Date(expiresAt))}`
                            : "Không giới hạn thời hạn"}
                    </p>
                    {currentDescription && (
                        <p className="mt-3 break-words whitespace-pre-line text-muted">
                            {currentDescription}
                        </p>
                    )}
                    {expired && (
                        <p className="mt-2 text-sm text-muted">
                            Gói trả phí trước đó đã hết hạn.
                        </p>
                    )}
                </div>
                <div>
                    <h3 className="font-semibold">Quyền lợi đang có</h3>
                    <Benefits csv={csvEnabled} coach={currentCoachLimit} />
                </div>
            </section>

            <section aria-labelledby="available-plans">
                <h2 id="available-plans" className="mb-3 text-xl font-bold">
                    Các gói dịch vụ
                </h2>
                {!checkoutAvailable && (
                    <p className="mb-4 text-sm text-muted">
                        Thanh toán chuyển khoản hiện chưa mở.
                    </p>
                )}
                <div className="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    {plans.map((plan) => {
                        const isCurrent = plan.code === current;
                        const csv = plan.entitlements.some(
                            (item) =>
                                item.feature === "nutrition_csv" &&
                                item.limit_value > 0,
                        );
                        const coach =
                            plan.entitlements.find(
                                (item) => item.feature === "coach_24h",
                            )?.limit_value ?? 0;
                        return (
                            <article
                                key={plan.id}
                                className={`panel flex min-w-0 flex-col ${isCurrent ? "border-primary/45" : ""}`}
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="text-xl font-bold">
                                        {plan.name}
                                    </h3>
                                    {isCurrent && (
                                        <span className="rounded-full bg-mint px-2.5 py-1 text-xs font-semibold text-primary-dark">
                                            Đang sử dụng
                                        </span>
                                    )}
                                </div>
                                {plan.description && (
                                    <p className="mt-2 text-sm break-words whitespace-pre-line text-muted">
                                        {plan.description}
                                    </p>
                                )}
                                <div className="mt-4">
                                    {plan.is_for_sale &&
                                    plan.price_vnd &&
                                    plan.duration_days ? (
                                        <p>
                                            <strong className="text-2xl">
                                                {money.format(plan.price_vnd)}
                                            </strong>
                                            <span className="ml-2 text-sm text-muted">
                                                / {plan.duration_days} ngày
                                            </span>
                                        </p>
                                    ) : plan.code === "free" ? (
                                        <p className="text-lg font-semibold">
                                            Miễn phí
                                        </p>
                                    ) : null}
                                    <Benefits
                                        csv={csv}
                                        coach={coachAvailable ? coach : 0}
                                    />
                                    {(() => {
                                        const daily =
                                            plan.entitlements.find(
                                                (item) =>
                                                    item.feature ===
                                                    "scan_daily",
                                            )?.limit_value ?? 0;
                                        const monthly =
                                            plan.entitlements.find(
                                                (item) =>
                                                    item.feature ===
                                                    "scan_monthly",
                                            )?.limit_value ?? 0;
                                        if (!daily && !monthly) return null;
                                        return (
                                            <p className="mt-2 text-sm font-semibold text-primary-dark">
                                                {daily || monthly} lượt phân
                                                tích ảnh mỗi{" "}
                                                {daily ? "ngày" : "tháng"}
                                            </p>
                                        );
                                    })()}
                                </div>
                                {plan.purchase_action && (
                                    <div className="mt-auto pt-5">
                                        <button
                                            type="button"
                                            onClick={() => open(plan)}
                                            className="action w-full"
                                        >
                                            {current === "free" ||
                                            plan.purchase_action === "upgrade"
                                                ? `Nâng cấp lên ${plan.name}`
                                                : purchaseLabels[
                                                      plan.purchase_action
                                                  ]}
                                        </button>
                                    </div>
                                )}
                            </article>
                        );
                    })}
                </div>
            </section>

            <PaymentHistory
                history={paymentOrders}
                onResume={(reference) => void resume(reference)}
            />

            {csvEnabled && (
                <a className="text-link" href="/bao-cao/nhat-ky.csv">
                    Tải CSV dữ liệu V1 trong 30 ngày gần nhất
                </a>
            )}

            <dialog
                ref={dialog}
                onClose={close}
                aria-labelledby="payment-dialog-title"
                className="responsive-dialog payment-dialog max-h-[90dvh] overflow-y-auto"
            >
                <div className="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2
                            id="payment-dialog-title"
                            className="text-xl font-bold"
                        >
                            {selectedPlan && !order
                                ? "Xác nhận gói dịch vụ"
                                : "Thanh toán qua VietQR"}
                        </h2>
                        {(order || selectedPlan) && (
                            <p className="mt-1 text-sm text-muted">
                                {order?.name ?? selectedPlan?.name} ·{" "}
                                {money.format(
                                    order?.amount ??
                                        selectedPlan?.price_vnd ??
                                        0,
                                )}
                            </p>
                        )}
                    </div>
                    <button
                        type="button"
                        aria-label="Đóng"
                        className="action-secondary shrink-0"
                        onClick={() => dialog.current?.close()}
                    >
                        <X size={20} aria-hidden="true" />
                    </button>
                </div>
                {selectedPlan?.purchase_action === "upgrade" && !order && (
                    <p className="mb-4 rounded-lg bg-mint p-3 text-sm">
                        Gói mới có hiệu lực khi thanh toán được xác nhận. Thời
                        gian còn lại của gói hiện tại được cộng vào kỳ mới.
                    </p>
                )}
                {order ? (
                    <PaymentDetails key={order.reference} order={order} />
                ) : (
                    selectedPlan && (
                        <form
                            className="space-y-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                void createOrder(selectedPlan, receiver);
                            }}
                        >
                            <div className="rounded-xl border border-line bg-canvas p-4">
                                <dl className="space-y-3 text-sm">
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <dt className="text-muted">
                                            Gói đang dùng
                                        </dt>
                                        <dd className="font-semibold">
                                            {currentName}
                                        </dd>
                                    </div>
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <dt className="text-muted">
                                            Gói đã chọn
                                        </dt>
                                        <dd className="font-semibold">
                                            {selectedPlan.name} ·{" "}
                                            {selectedPlan.duration_days} ngày
                                        </dd>
                                    </div>
                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                                        <dt className="font-semibold">
                                            Cần thanh toán
                                        </dt>
                                        <dd className="text-xl font-bold">
                                            {money.format(
                                                selectedPlan.price_vnd ?? 0,
                                            )}
                                        </dd>
                                    </div>
                                </dl>
                                <p className="mt-3 text-sm text-muted">
                                    Chuyển khoản một lần. Gói được cập nhật sau
                                    khi giao dịch được xác nhận.
                                </p>
                            </div>
                            {paymentAccounts.length > 1 && (
                                <label className="block space-y-2 text-sm font-semibold">
                                    <span>Tài khoản nhận tiền</span>
                                    <select
                                        className="w-full rounded-lg border border-line bg-surface p-3"
                                        value={receiver}
                                        onChange={(event) =>
                                            setReceiver(
                                                Number(event.target.value),
                                            )
                                        }
                                        disabled={loading}
                                    >
                                        {paymentAccounts.map((account) => (
                                            <option
                                                key={account.id}
                                                value={account.id}
                                            >
                                                {account.bank} ·{" "}
                                                {account.account} ·{" "}
                                                {account.holder}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )}
                            {error && (
                                <p role="alert" className="text-sm text-danger">
                                    {error}
                                </p>
                            )}
                            {checkoutAvailable ? (
                                <button
                                    type="submit"
                                    className="action w-full"
                                    disabled={loading}
                                >
                                    {loading
                                        ? "Đang tạo mã…"
                                        : "Tiếp tục với VietQR"}
                                </button>
                            ) : (
                                <p
                                    role="status"
                                    className="rounded-lg bg-mint p-3 text-sm"
                                >
                                    Thanh toán VietQR hiện chưa sẵn sàng. Bạn có
                                    thể xem trước thông tin gói và quay lại sau.
                                </p>
                            )}
                        </form>
                    )
                )}
                {!order && !selectedPlan && loading && (
                    <p role="status">Đang tải thông tin đơn…</p>
                )}
                {!order && !selectedPlan && error && (
                    <p role="alert" className="text-sm text-danger">
                        {error}
                    </p>
                )}
            </dialog>
        </main>
    );
}

const paymentTime = new Intl.DateTimeFormat("vi-VN", {
    dateStyle: "short",
    timeStyle: "short",
    timeZone: "Asia/Ho_Chi_Minh",
});

function PaymentHistory({
    history,
    onResume,
}: {
    history: OrderHistory;
    onResume: (reference: string) => void;
}) {
    const now = usePaymentClock(
        history.data.some((item) => item.status === "pending"),
    );
    const labels: Record<string, { label: string; color: string }> = {
        pending: { label: "Chờ chuyển khoản", color: "bg-warm/25 text-ink" },
        expired: { label: "Đã hủy do hết hạn", color: "bg-canvas text-muted" },
        paid: { label: "Đã thanh toán", color: "bg-mint text-primary-dark" },
        review: { label: "Đang đối soát", color: "bg-warm/25 text-ink" },
        cancelled: { label: "Đã hủy", color: "bg-canvas text-muted" },
    };

    return (
        <section aria-labelledby="payment-history">
            <h2 id="payment-history" className="text-xl font-bold">
                Lịch sử đơn thanh toán
            </h2>
            <p className="mt-1 text-sm text-muted">
                Đơn có hiệu lực 15 phút kể từ lúc tạo.
            </p>
            {history.data.length === 0 ? (
                <p className="panel mt-3 text-sm text-muted">
                    Bạn chưa có đơn thanh toán nào trên trang này.
                </p>
            ) : (
                <ul className="panel mt-3 divide-y divide-line !py-0">
                    {history.data.map((item) => {
                        const deadline = Date.parse(item.expiresAt);
                        const status =
                            item.status === "pending" && now >= deadline
                                ? "expired"
                                : item.status;
                        const badge = labels[status] ?? {
                            label: "Đang cập nhật",
                            color: "bg-canvas text-muted",
                        };
                        return (
                            <li
                                key={item.reference}
                                className="grid gap-3 py-4 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center"
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold">{item.name}</p>
                                    <p className="mt-1 break-all text-xs text-muted">
                                        {item.reference}
                                    </p>
                                    <p className="mt-1 text-sm text-muted">
                                        Tạo lúc{" "}
                                        {paymentTime.format(
                                            new Date(item.createdAt),
                                        )}
                                        {status === "pending" &&
                                            ` · Hết hạn lúc ${paymentTime.format(new Date(item.expiresAt))}`}
                                        {status === "paid" &&
                                            item.paidAt &&
                                            ` · Đã trả lúc ${paymentTime.format(new Date(item.paidAt))}`}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                                    <strong className="tabular-nums">
                                        {money.format(item.amount)}
                                    </strong>
                                    <span
                                        className={`rounded-full px-2.5 py-1 text-xs font-semibold ${badge.color}`}
                                    >
                                        {badge.label}
                                    </span>
                                </div>
                                <div className="sm:min-w-40 sm:text-right">
                                    {status === "pending" && (
                                        <button
                                            type="button"
                                            className="action-secondary"
                                            onClick={() =>
                                                onResume(item.reference)
                                            }
                                        >
                                            Tiếp tục thanh toán
                                        </button>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
            {(history.prev_page_url || history.next_page_url) && (
                <nav
                    aria-label="Phân trang lịch sử thanh toán"
                    className="mt-3 flex flex-wrap gap-2"
                >
                    {history.prev_page_url && (
                        <Link
                            className="action-secondary"
                            href={history.prev_page_url}
                            only={["paymentOrders"]}
                            preserveScroll
                        >
                            Trang trước
                        </Link>
                    )}
                    {history.next_page_url && (
                        <Link
                            className="action-secondary"
                            href={history.next_page_url}
                            only={["paymentOrders"]}
                            preserveScroll
                        >
                            Trang tiếp
                        </Link>
                    )}
                </nav>
            )}
        </section>
    );
}

function Benefits({ csv, coach }: { csv: boolean; coach: number }) {
    const rights = [
        "Hồ sơ sức khỏe, kho món ăn và gợi ý thực đơn",
        ...(csv ? ["Tải CSV dữ liệu lưu trữ V1"] : []),
        ...(coach > 0 ? [`${coach} lượt trợ lý AI mỗi 24 giờ`] : []),
    ];
    return (
        <ul className="mt-3 space-y-2 text-sm">
            {rights.map((right) => (
                <li key={right} className="flex gap-2">
                    <Check
                        size={17}
                        className="shrink-0 text-primary-dark"
                        aria-hidden="true"
                    />
                    {right}
                </li>
            ))}
        </ul>
    );
}
