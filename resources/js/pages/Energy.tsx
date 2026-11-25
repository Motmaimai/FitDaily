import { FormEvent } from "react";
import { Head, Link, useForm } from "@inertiajs/react";

type Result = { bmi: number; bmr: number | null; tdee: number | null };
const format = new Intl.NumberFormat("vi-VN", { maximumFractionDigits: 2 });
const levels = {
    sedentary: "Ít vận động",
    light: "Vận động nhẹ",
    moderate: "Vận động vừa",
    very: "Vận động nhiều",
    extra: "Vận động rất nhiều",
};

export default function Energy({ result }: { result: Result | null }) {
    const form = useForm({
        weight: "",
        height: "",
        age: "",
        sex: "",
        activity: "sedentary",
        needs_guidance: false,
    });
    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post("/cong-cu-nang-luong", {
            preserveScroll: true,
        });
    }

    return (
        <main className="mx-auto max-w-4xl px-4 py-6 sm:px-6 sm:py-8">
            <Head title={"Công cụ năng lượng"} />
            <Link href="/" className="font-semibold text-primary-dark">
                ← Calo Mỗi Ngày
            </Link>
            <h1 className="mt-8 text-3xl font-bold tracking-tight sm:text-4xl">
                Ước tính nhu cầu năng lượng
            </h1>
            <p className="mb-8 mt-3 text-muted">
                Công cụ dành cho người trưởng thành. BMI là một chỉ số tham khảo
                và có giới hạn khi đánh giá thành phần cơ thể.
            </p>
            <div className="grid gap-6 md:grid-cols-2">
                <form className="space-y-4 panel" onSubmit={submit}>
                    {(
                        [
                            ["weight", "Cân nặng (kg)"],
                            ["height", "Chiều cao (cm)"],
                            ["age", "Tuổi"],
                        ] as const
                    ).map(([key, label]) => (
                        <label className="block" key={key}>
                            {label}
                            <input
                                className="field"
                                type="number"
                                step={key === "age" ? "1" : "any"}
                                value={form.data[key] ?? ""}
                                onChange={(e) =>
                                    form.setData(key, e.target.value)
                                }
                                required
                            />
                        </label>
                    ))}
                    <label className="block">
                        Giới tính dùng trong công thức BMR
                        <select
                            className="field"
                            value={form.data.sex}
                            onChange={(e) =>
                                form.setData("sex", e.target.value)
                            }
                            required
                        >
                            <option value="">Chọn tham số</option>
                            <option value="male">Nam</option>
                            <option value="female">Nữ</option>
                        </select>
                    </label>
                    <label className="block">
                        Mức vận động
                        <select
                            className="field"
                            value={form.data.activity}
                            onChange={(e) =>
                                form.setData("activity", e.target.value)
                            }
                        >
                            {Object.entries(levels).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="flex items-start gap-2">
                        <input
                            className="mt-1.5"
                            type="checkbox"
                            checked={form.data.needs_guidance}
                            onChange={(e) =>
                                form.setData("needs_guidance", e.target.checked)
                            }
                        />
                        Tôi đang mang thai, cho con bú hoặc cần hướng dẫn dinh
                        dưỡng cá nhân.
                    </label>
                    {form.hasErrors && (
                        <ul role="alert" className="text-danger">
                            {Object.entries(form.errors).map(([key, error]) => (
                                <li key={key}>{error}</li>
                            ))}
                        </ul>
                    )}
                    <button className="action" disabled={form.processing}>
                        {form.processing ? "Đang xử lý…" : "Tính kết quả"}
                    </button>
                </form>
                <section
                    aria-live="polite"
                    className="self-start rounded-xl bg-mint p-6"
                >
                    <h2 className="text-xl font-semibold">Kết quả ước tính</h2>
                    {result ? (
                        <dl className="mt-4 space-y-3">
                            <div>
                                <dt>BMI</dt>
                                <dd className="text-2xl font-semibold">
                                    {format.format(result.bmi)} kg/m²
                                </dd>
                            </div>
                            {result.bmr !== null && result.tdee !== null ? (
                                <>
                                    <div>
                                        <dt>Năng lượng lúc nghỉ (BMR)</dt>
                                        <dd className="text-2xl font-semibold">
                                            {format.format(result.bmr)}{" "}
                                            kcal/ngày
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Tổng tiêu hao hằng ngày (TDEE)</dt>
                                        <dd className="text-2xl font-semibold">
                                            {format.format(result.tdee)}{" "}
                                            kcal/ngày
                                        </dd>
                                    </div>
                                </>
                            ) : (
                                <div>
                                    <dt>Hướng dẫn cá nhân</dt>
                                    <dd>
                                        Hãy trao đổi với chuyên gia dinh dưỡng
                                        để ước tính nhu cầu phù hợp.
                                    </dd>
                                </div>
                            )}
                        </dl>
                    ) : (
                        <p className="mt-3 text-muted">
                            Nhập thông tin và chọn Tính kết quả.
                        </p>
                    )}
                </section>
            </div>
        </main>
    );
}
