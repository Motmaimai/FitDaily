import { Link, useForm } from "@inertiajs/react";
import {
    ArrowUpRight,
    Download,
    CreditCard,
    Heart,
    History,
    LogOut,
    UserRound,
} from "lucide-react";

export default function AccountActions() {
    const deletion = useForm({ password: "" });
    return (
        <section className="panel space-y-3">
            <h2 className="panel-title flex items-center gap-2">
                <UserRound
                    size={19}
                    className="text-primary-dark"
                    aria-hidden="true"
                />{" "}
                Tài khoản và dữ liệu
            </h2>
            <div className="divide-y divide-line">
                {(
                    [
                        ["/yeu-thich", "Món yêu thích", Heart],
                        ["/suc-khoe/lich-su", "Lịch sử thể trạng", History],
                        ["/goi-dich-vu", "Gói dịch vụ", CreditCard],
                    ] as const
                ).map(([href, label, Icon]) => (
                    <Link
                        key={href}
                        className="flex min-h-11 items-center gap-2 text-sm font-semibold text-primary-dark hover:underline"
                        href={href}
                    >
                        <Icon size={17} aria-hidden="true" /> {label}
                    </Link>
                ))}
                <a
                    className="flex min-h-11 items-center gap-2 text-sm font-semibold text-primary-dark hover:underline"
                    href="/tai-khoan/xuat-du-lieu"
                >
                    <Download size={17} aria-hidden="true" /> Tải dữ liệu cá
                    nhân
                    <ArrowUpRight
                        className="ml-auto"
                        size={15}
                        aria-hidden="true"
                    />
                </a>
                <Link
                    className="flex min-h-11 w-full items-center gap-2 text-sm font-semibold text-primary-dark hover:underline"
                    method="post"
                    as="button"
                    href="/logout"
                >
                    <LogOut size={17} aria-hidden="true" /> Đăng xuất
                </Link>
            </div>
            <details className="border-t border-line pt-2">
                <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-danger">
                    Xóa tài khoản
                </summary>
                <form
                    className="mt-3 max-w-sm space-y-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        deletion.delete("/tai-khoan", {
                            onFinish: () => deletion.reset("password"),
                        });
                    }}
                >
                    <label className="block">
                        Mật khẩu hiện tại
                        <input
                            className="field"
                            required
                            type="password"
                            autoComplete="current-password"
                            value={deletion.data.password}
                            onChange={(event) =>
                                deletion.setData("password", event.target.value)
                            }
                        />
                    </label>
                    {deletion.errors.password && (
                        <p role="alert" className="text-sm text-danger">
                            {deletion.errors.password}
                        </p>
                    )}
                    <button
                        className="action bg-danger"
                        disabled={deletion.processing}
                    >
                        Xác nhận xóa tài khoản và dữ liệu
                    </button>
                </form>
            </details>
        </section>
    );
}
