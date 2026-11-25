import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowRight, Eye, EyeOff } from "lucide-react";
import { useState } from "react";
import type { FormEvent } from "react";
import AuthLayout from "../components/AuthLayout";

const modes = {
    login: {
        url: "/login",
        title: "Đăng nhập",
        description: "Mở hồ sơ và xem gợi ý món ăn dành cho bạn.",
        action: "Đăng nhập",
    },
    forgot: {
        url: "/forgot-password",
        title: "Quên mật khẩu",
        description: "Nhập email tài khoản để nhận liên kết đặt lại mật khẩu.",
        action: "Gửi liên kết",
    },
    reset: {
        url: "/reset-password",
        title: "Đặt lại mật khẩu",
        description: "Chọn mật khẩu mới có ít nhất 12 ký tự.",
        action: "Lưu mật khẩu mới",
    },
    verify: {
        url: "/email/verification-notification",
        title: "Xác thực email",
        description: "Mở liên kết xác thực trong email để tiếp tục.",
        action: "Gửi lại liên kết",
    },
} as const;

export default function Auth({
    mode,
    email = "",
    token = "",
    status,
}: {
    mode: keyof typeof modes;
    email?: string;
    token?: string;
    status?: string;
}) {
    const form = useForm({
        email,
        token,
        password: "",
        password_confirmation: "",
    });
    const [showPassword, setShowPassword] = useState(false);
    const { url, title, description, action } = modes[mode];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(url, {
            onFinish: () => {
                form.reset("password", "password_confirmation");
                setShowPassword(false);
            },
        });
    }

    return (
        <AuthLayout
            navigation={
                mode === "login" ? (
                    <Link href="/register" className="text-link">
                        Tạo tài khoản
                    </Link>
                ) : mode === "verify" ? (
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="text-link"
                    >
                        Đăng xuất
                    </Link>
                ) : (
                    <Link href="/login" className="text-link">
                        Quay lại đăng nhập
                    </Link>
                )
            }
        >
            <Head title={title} />
            <div className="mb-5 space-y-1.5">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                    {title}
                </h1>
                <p className="text-sm leading-relaxed text-muted">
                    {description}
                </p>
            </div>
            <form className="space-y-4" onSubmit={submit}>
                {mode !== "verify" && (
                    <label className="block text-sm font-semibold">
                        Email
                        <input
                            name="email"
                            className="field"
                            type="email"
                            autoComplete="email"
                            required
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData("email", event.target.value)
                            }
                        />
                    </label>
                )}
                {(mode === "login" || mode === "reset") && (
                    <div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <label
                                htmlFor="auth-password"
                                className="text-sm font-semibold"
                            >
                                Mật khẩu
                            </label>
                            {mode === "login" && (
                                <Link
                                    href="/forgot-password"
                                    className="text-link"
                                >
                                    Quên mật khẩu?
                                </Link>
                            )}
                        </div>
                        <div className="relative">
                            <input
                                id="auth-password"
                                name="password"
                                className="field pr-12"
                                type={showPassword ? "text" : "password"}
                                autoComplete={
                                    mode === "reset"
                                        ? "new-password"
                                        : "current-password"
                                }
                                minLength={mode === "reset" ? 12 : undefined}
                                required
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData("password", event.target.value)
                                }
                            />
                            <button
                                type="button"
                                className="icon-button absolute inset-y-0 right-0"
                                aria-label={
                                    showPassword
                                        ? "Ẩn mật khẩu"
                                        : "Hiện mật khẩu"
                                }
                                onClick={() => setShowPassword(!showPassword)}
                            >
                                {showPassword ? (
                                    <EyeOff size={19} aria-hidden="true" />
                                ) : (
                                    <Eye size={19} aria-hidden="true" />
                                )}
                            </button>
                        </div>
                    </div>
                )}
                {mode === "reset" && (
                    <label className="block text-sm font-semibold">
                        Xác nhận mật khẩu
                        <input
                            name="password_confirmation"
                            className="field"
                            type="password"
                            autoComplete="new-password"
                            minLength={12}
                            required
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    "password_confirmation",
                                    event.target.value,
                                )
                            }
                        />
                    </label>
                )}
                {status && (
                    <p
                        role="status"
                        className="rounded-xl bg-mint p-3 text-sm font-medium text-forest"
                    >
                        {mode === "verify"
                            ? "Đã gửi lại liên kết xác thực."
                            : "Đã gửi liên kết đặt lại mật khẩu."}
                    </p>
                )}
                {form.hasErrors && (
                    <ul
                        role="alert"
                        className="space-y-1 rounded-xl bg-red-50 p-3 text-sm text-danger"
                    >
                        {Object.entries(form.errors).map(([key, error]) => (
                            <li key={key}>{error}</li>
                        ))}
                    </ul>
                )}
                <div className="border-t border-line pt-4">
                    <button
                        className="action min-h-12 w-full"
                        disabled={form.processing}
                    >
                        {form.processing ? "Đang gửi…" : action}
                        {!form.processing && (
                            <ArrowRight size={17} aria-hidden="true" />
                        )}
                    </button>
                </div>
            </form>
        </AuthLayout>
    );
}
