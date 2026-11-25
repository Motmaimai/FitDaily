import { Head, Link, useForm } from "@inertiajs/react";

type Value = string | boolean | null;
type Option = readonly [string, string];
type Field = {
    name: string;
    label: string;
    type?: string;
    required?: boolean;
    options?: Option[];
};

const stages: { title: string; fields: Field[] }[] = [
    {
        title: "Thông tin cá nhân",
        fields: [
            {
                name: "birth_date",
                label: "Ngày sinh",
                type: "date",
                required: true,
            },
            {
                name: "height",
                label: "Chiều cao (cm)",
                type: "number",
                required: true,
            },
            {
                name: "weight",
                label: "Cân nặng (kg)",
                type: "number",
                required: true,
            },
            {
                name: "sex",
                label: "Giới tính dùng trong công thức ước tính BMR",
                required: true,
                options: [
                    ["male", "Nam"],
                    ["female", "Nữ"],
                ],
            },
            { name: "timezone", label: "Múi giờ", required: true },
            {
                name: "consent",
                label: "Tôi đồng ý cho Calo Mỗi Ngày lưu và xử lý thông tin hồ sơ để cá nhân hóa các ước tính sức khỏe.",
                type: "checkbox",
                required: true,
            },
        ],
    },
    {
        title: "Nhịp sống",
        fields: [
            {
                name: "activity",
                label: "Mức vận động",
                required: true,
                options: [
                    ["sedentary", "Ít vận động"],
                    ["light", "Vận động nhẹ"],
                    ["moderate", "Vận động vừa"],
                    ["very", "Vận động nhiều"],
                    ["extra", "Vận động rất nhiều"],
                ],
            },
            { name: "occupation", label: "Nghề nghiệp" },
            {
                name: "work_hours",
                label: "Số giờ làm việc mỗi ngày",
                type: "number",
            },
            { name: "exercise_habit", label: "Thói quen tập luyện" },
            { name: "meal_count", label: "Số bữa mỗi ngày", type: "number" },
            { name: "coffee_habit", label: "Thói quen uống cà phê" },
            { name: "eating_out", label: "Thói quen ăn ngoài" },
            {
                name: "sleep_hours",
                label: "Số giờ ngủ mỗi ngày",
                type: "number",
            },
        ],
    },
    {
        title: "Sở thích ăn uống",
        fields: [
            {
                name: "diet",
                label: "Chế độ ăn",
                required: true,
                options: [
                    ["omnivore", "Ăn mặn"],
                    ["vegetarian", "Ăn chay"],
                ],
            },
            { name: "liked_foods", label: "Món yêu thích" },
            { name: "disliked_foods", label: "Món không thích" },
            { name: "allergies", label: "Dị ứng thực phẩm" },
            { name: "excluded_foods", label: "Thực phẩm cần tránh" },
            {
                name: "daily_budget",
                label: "Ngân sách ăn uống mỗi ngày (₫)",
                type: "number",
            },
            {
                name: "prep_minutes",
                label: "Thời gian chuẩn bị món ăn (phút)",
                type: "number",
            },
            { name: "region", label: "Khẩu vị vùng miền" },
        ],
    },
    {
        title: "Lưu ý sức khỏe",
        fields: [
            {
                name: "needs_guidance",
                label: "Tôi đang mang thai, cho con bú, gặp khó khăn liên quan đến ăn uống hoặc cần chuyên gia theo dõi chế độ ăn.",
                type: "checkbox",
            },
        ],
    },
    {
        title: "Mục tiêu cá nhân",
        fields: [
            {
                name: "goal",
                label: "Bạn muốn tập trung vào điều gì?",
                required: true,
                options: [
                    ["lose", "Giảm cân"],
                    ["gain", "Tăng cân"],
                    ["maintain", "Duy trì cân nặng"],
                    ["habits", "Cải thiện thói quen ăn uống"],
                    ["composition", "Cải thiện thành phần cơ thể"],
                ],
            },
        ],
    },
];

export default function Onboarding({
    step,
    metrics,
}: {
    step: number;
    metrics: Record<string, Value>;
}) {
    return <Stage key={step} step={step} metrics={metrics} />;
}

function Stage({
    step,
    metrics,
}: {
    step: number;
    metrics: Record<string, Value>;
}) {
    const { title, fields } = stages[step - 1];
    const form = useForm<Record<string, Value>>(
        Object.fromEntries(
            fields.map(({ name, type }) => [
                name,
                name === "consent"
                    ? false
                    : (metrics[name] ??
                      (type === "checkbox"
                          ? false
                          : name === "timezone"
                            ? Intl.DateTimeFormat().resolvedOptions()
                                  .timeZone || "Asia/Ho_Chi_Minh"
                            : "")),
            ]),
        ),
    );

    return (
        <main className="mx-auto max-w-lg px-4 py-6 sm:px-6 sm:py-8">
            <Head title={title} />
            <Link className="font-semibold text-primary-dark" href="/dashboard">
                ← Tổng quan
            </Link>
            <h1 className="mt-6 text-3xl font-semibold">{title}</h1>
            <p className="mt-3 text-muted">
                Bước {step} / {stages.length}
            </p>
            <progress
                className="mb-5 w-full accent-primary"
                value={step}
                max={stages.length}
                aria-label="Tiến độ thiết lập hồ sơ"
            />
            <form
                className="space-y-4 panel"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(`/bat-dau/${step}`);
                }}
            >
                {step === 4 && (
                    <p>
                        Bạn có thể bỏ qua câu hỏi này. Nếu cần hỗ trợ riêng, hãy
                        trao đổi với chuyên gia dinh dưỡng.
                    </p>
                )}
                {fields.map(({ name, label, type, required, options }) => (
                    <div key={name}>
                        <label
                            className={
                                type === "checkbox"
                                    ? "flex items-start gap-2"
                                    : "block"
                            }
                        >
                            {type === "checkbox" ? (
                                <>
                                    <input
                                        className="mt-1.5"
                                        type="checkbox"
                                        required={required}
                                        checked={Boolean(form.data[name])}
                                        onChange={(event) =>
                                            form.setData(
                                                name,
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    {label}
                                </>
                            ) : (
                                <>
                                    {label}
                                    {!required && " (không bắt buộc)"}
                                    {options ? (
                                        <select
                                            className="field"
                                            required={required}
                                            value={String(
                                                form.data[name] ?? "",
                                            )}
                                            onChange={(event) =>
                                                form.setData(
                                                    name,
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Chọn một mục
                                            </option>
                                            {options.map(([value, text]) => (
                                                <option
                                                    key={value}
                                                    value={value}
                                                >
                                                    {text}
                                                </option>
                                            ))}
                                        </select>
                                    ) : (
                                        <input
                                            className="field"
                                            type={type ?? "text"}
                                            step={
                                                type === "number"
                                                    ? "any"
                                                    : undefined
                                            }
                                            required={required}
                                            value={String(
                                                form.data[name] ?? "",
                                            )}
                                            onChange={(event) =>
                                                form.setData(
                                                    name,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    )}
                                </>
                            )}
                        </label>
                        {form.errors[name] && (
                            <p role="alert" className="mt-2 text-danger">
                                {form.errors[name]}
                            </p>
                        )}
                    </div>
                ))}
                <div className="flex items-center gap-4">
                    <button className="action" disabled={form.processing}>
                        {form.processing
                            ? "Đang lưu…"
                            : step === stages.length
                              ? "Hoàn tất"
                              : "Lưu và tiếp tục"}
                    </button>
                    {step > 1 && (
                        <Link
                            href={`/bat-dau?step=${step - 1}`}
                            className="font-semibold text-primary-dark"
                        >
                            Quay lại
                        </Link>
                    )}
                </div>
            </form>
        </main>
    );
}
