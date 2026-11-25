import { Head, Link, useForm } from "@inertiajs/react";
import { useEffect, useRef, useState } from "react";
import {
    ArrowLeft,
    ArrowRight,
    Check,
    Eye,
    EyeOff,
    LockKeyhole,
} from "lucide-react";
import AuthLayout from "../components/AuthLayout";

const activities = {
    sedentary: "Chủ yếu ngồi làm việc, ít vận động",
    light: "Đi lại nhẹ nhàng",
    moderate: "Thường xuyên vận động",
    very: "Làm việc thể lực",
    extra: "Vận động cường độ cao",
};

const steps = [
    {
        label: "Tài khoản",
        title: "Tạo tài khoản",
        description:
            "Dùng email của bạn để đăng nhập và lấy lại mật khẩu khi cần.",
    },
    {
        label: "Thể trạng",
        title: "Thể trạng hiện tại",
        description:
            "Thông tin này giúp tính nhu cầu năng lượng và khẩu phần tham khảo.",
    },
    {
        label: "Xác nhận",
        title: "Kiểm tra thông tin",
        description: "Xem lại thông tin trước khi tạo tài khoản.",
    },
] as const;

export default function Registration() {
    const [step, setStep] = useState(1);
    const [showPassword, setShowPassword] = useState(false);
    const heading = useRef<HTMLHeadingElement>(null);
    const previousStep = useRef(step);
    useEffect(() => {
        if (previousStep.current !== step) {
            heading.current?.focus();
            previousStep.current = step;
        }
    }, [step]);
    const form = useForm({
        name: "",
        email: "",
        password: "",
        password_confirmation: "",
        age: "",
        sex: "",
        height: "",
        weight: "",
        activity: "sedentary",
        needs_guidance: false,
        consent: false,
        timezone:
            Intl.DateTimeFormat().resolvedOptions().timeZone ||
            "Asia/Ho_Chi_Minh",
    });
    const { title, description } = steps[step - 1];

    return (
        <AuthLayout
            navigation={
                <Link href="/login" className="text-link">
                    Đăng nhập
                </Link>
            }
            footer={
                <p className="mt-4 flex items-center justify-center gap-2 text-xs leading-relaxed text-muted">
                    <LockKeyhole
                        size={14}
                        className="shrink-0"
                        aria-hidden="true"
                    />{" "}
                    Thông tin thể trạng được lưu riêng trong tài khoản.
                </p>
            }
        >
            <Head title="Tạo tài khoản" />
            <ol
                aria-label="Tiến độ đăng ký"
                className="mb-6 grid grid-cols-3 gap-2 border-b border-line pb-5"
            >
                {steps.map(({ label }, index) => {
                    const current = index + 1 === step;
                    const complete = index + 1 < step;
                    return (
                        <li
                            key={label}
                            aria-current={current ? "step" : undefined}
                            className={`flex min-w-0 flex-col items-center gap-1.5 text-center text-xs font-semibold sm:flex-row sm:text-left ${current || complete ? "text-primary-dark" : "text-muted"}`}
                        >
                            <span
                                className={`grid size-7 shrink-0 place-items-center rounded-full ${current ? "bg-primary-dark text-white" : complete ? "bg-mint" : "border border-line bg-canvas"}`}
                                aria-hidden="true"
                            >
                                {complete ? <Check size={15} /> : index + 1}
                            </span>
                            {label}
                            {complete && (
                                <span className="sr-only"> đã hoàn tất</span>
                            )}
                        </li>
                    );
                })}
            </ol>
            <div className="mb-5 space-y-1.5">
                <h1
                    ref={heading}
                    tabIndex={-1}
                    className="text-2xl font-bold tracking-tight focus:outline-none sm:text-3xl"
                >
                    {title}
                </h1>
                <p className="text-sm leading-relaxed text-muted">
                    {description}
                </p>
            </div>
            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (step < 3) {
                        if (
                            step === 1 &&
                            form.data.password !==
                                form.data.password_confirmation
                        ) {
                            form.setError(
                                "password_confirmation",
                                "Hai mật khẩu chưa khớp.",
                            );
                            return;
                        }
                        form.clearErrors();
                        setStep(step + 1);
                    } else {
                        form.post("/register", {
                            onError: (errors) => {
                                if (
                                    [
                                        "name",
                                        "email",
                                        "password",
                                        "password_confirmation",
                                    ].some((field) => field in errors)
                                ) {
                                    setStep(1);
                                } else if (
                                    [
                                        "age",
                                        "height",
                                        "weight",
                                        "sex",
                                        "activity",
                                        "needs_guidance",
                                    ].some((field) => field in errors)
                                ) {
                                    setStep(2);
                                }
                            },
                        });
                    }
                }}
            >
                {step === 1 && (
                    <>
                        <label className="block text-sm font-semibold">
                            Họ và tên
                            <input
                                className="field"
                                autoComplete="name"
                                required
                                maxLength={255}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData("name", e.target.value)
                                }
                            />
                        </label>
                        <label className="block text-sm font-semibold">
                            Email
                            <input
                                className="field"
                                type="email"
                                autoComplete="email"
                                required
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData("email", e.target.value)
                                }
                            />
                        </label>
                        <div>
                            <label
                                htmlFor="registration-password"
                                className="block text-sm font-semibold"
                            >
                                Mật khẩu
                            </label>
                            <div className="relative">
                                <input
                                    id="registration-password"
                                    className="field pr-12"
                                    type={showPassword ? "text" : "password"}
                                    autoComplete="new-password"
                                    minLength={12}
                                    required
                                    value={form.data.password}
                                    aria-describedby="registration-password-hint"
                                    onChange={(event) =>
                                        form.setData(
                                            "password",
                                            event.target.value,
                                        )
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
                                    onClick={() =>
                                        setShowPassword(!showPassword)
                                    }
                                >
                                    {showPassword ? (
                                        <EyeOff size={19} aria-hidden="true" />
                                    ) : (
                                        <Eye size={19} aria-hidden="true" />
                                    )}
                                </button>
                            </div>
                            <p
                                id="registration-password-hint"
                                className="mt-1.5 text-xs text-muted"
                            >
                                Ít nhất 12 ký tự.
                            </p>
                        </div>
                        <label className="block text-sm font-semibold">
                            Xác nhận mật khẩu
                            <input
                                className="field"
                                type="password"
                                autoComplete="new-password"
                                minLength={12}
                                required
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        "password_confirmation",
                                        e.target.value,
                                    )
                                }
                            />
                        </label>
                    </>
                )}
                {step === 2 && (
                    <>
                        <div className="grid grid-cols-2 gap-3">
                            {(
                                [
                                    ["age", "Tuổi", 1, 120],
                                    ["height", "Chiều cao (cm)", 100, 250],
                                    ["weight", "Cân nặng (kg)", 25, 400],
                                ] as const
                            ).map(([key, label, min, max]) => (
                                <label
                                    key={key}
                                    className="min-w-0 text-sm font-semibold"
                                >
                                    {label}
                                    <input
                                        className="field"
                                        type="number"
                                        step={key === "age" ? "1" : "any"}
                                        min={min}
                                        max={max}
                                        required
                                        value={form.data[key]}
                                        onChange={(e) =>
                                            form.setData(key, e.target.value)
                                        }
                                    />
                                </label>
                            ))}
                            <label className="col-span-2 block text-sm font-semibold">
                                Giới tính dùng trong công thức
                                <select
                                    className="field"
                                    required
                                    value={form.data.sex}
                                    onChange={(e) =>
                                        form.setData("sex", e.target.value)
                                    }
                                >
                                    <option value="">Chọn</option>
                                    <option value="female">Nữ</option>
                                    <option value="male">Nam</option>
                                </select>
                            </label>
                        </div>
                        <label className="block text-sm font-semibold">
                            Mức vận động
                            <select
                                className="field"
                                value={form.data.activity}
                                onChange={(e) =>
                                    form.setData("activity", e.target.value)
                                }
                            >
                                {Object.entries(activities).map(
                                    ([key, label]) => (
                                        <option key={key} value={key}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                        </label>
                        <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-mint/50 p-3 text-sm leading-relaxed">
                            <input
                                className="mt-1 size-4 shrink-0 accent-primary"
                                type="checkbox"
                                checked={form.data.needs_guidance}
                                onChange={(e) =>
                                    form.setData(
                                        "needs_guidance",
                                        e.target.checked,
                                    )
                                }
                            />
                            Tôi đang mang thai, cho con bú, gặp khó khăn liên
                            quan đến ăn uống hoặc cần chuyên gia theo dõi chế độ
                            ăn.
                        </label>
                    </>
                )}
                {step === 3 && (
                    <>
                        <dl className="divide-y divide-line overflow-hidden rounded-xl border border-line bg-canvas text-sm">
                            <div className="px-4 py-3">
                                <dt className="font-semibold text-muted">
                                    Tài khoản
                                </dt>
                                <dd className="mt-1 [overflow-wrap:anywhere] font-medium">
                                    {form.data.name} · {form.data.email}
                                </dd>
                            </div>
                            <div className="px-4 py-3">
                                <dt className="font-semibold text-muted">
                                    Thể trạng
                                </dt>
                                <dd className="mt-1 [overflow-wrap:anywhere] font-medium">
                                    {form.data.age} tuổi ·{" "}
                                    {form.data.sex === "female" ? "Nữ" : "Nam"}{" "}
                                    · {form.data.height} cm · {form.data.weight}{" "}
                                    kg
                                </dd>
                            </div>
                            <div className="px-4 py-3">
                                <dt className="font-semibold text-muted">
                                    Vận động
                                </dt>
                                <dd className="mt-1 [overflow-wrap:anywhere] font-medium">
                                    {
                                        activities[
                                            form.data
                                                .activity as keyof typeof activities
                                        ]
                                    }
                                </dd>
                            </div>
                        </dl>
                        <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-mint/50 p-3 text-sm leading-relaxed">
                            <input
                                className="mt-1 size-4 shrink-0 accent-primary"
                                type="checkbox"
                                required
                                checked={form.data.consent}
                                onChange={(e) =>
                                    form.setData("consent", e.target.checked)
                                }
                            />
                            Tôi đồng ý lưu thông tin thể trạng để tính năng
                            lượng và cá nhân hóa gợi ý.
                        </label>
                    </>
                )}
                {Object.values(form.errors).map((error, index) => (
                    <p key={index} role="alert" className="text-sm text-danger">
                        {error}
                    </p>
                ))}
                <div className="flex gap-2 border-t border-line pt-4">
                    {step > 1 && (
                        <button
                            type="button"
                            className="action-secondary"
                            disabled={form.processing}
                            onClick={() => setStep(step - 1)}
                        >
                            <ArrowLeft size={16} aria-hidden="true" /> Quay lại
                        </button>
                    )}
                    <button
                        className="action min-h-12 flex-1"
                        disabled={form.processing}
                    >
                        {form.processing
                            ? "Đang tạo tài khoản…"
                            : step === 3
                              ? "Bắt đầu khám phá món ăn"
                              : "Tiếp tục"}
                        {!form.processing && (
                            <ArrowRight
                                size={17}
                                className="shrink-0"
                                aria-hidden="true"
                            />
                        )}
                    </button>
                </div>
            </form>
        </AuthLayout>
    );
}
