import { Head, useForm } from "@inertiajs/react";

type Reply = { tips: string[]; ai_selected: boolean };

export default function Coach({
    topics,
    enabled,
    response,
}: {
    topics: Record<string, string>;
    enabled: boolean;
    response: Reply | null;
}) {
    const form = useForm({
        topic: "habits",
        use_ai: false,
    });
    return (
        <main className="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
            <Head title="Trợ lý dinh dưỡng" />
            <header className="editorial-banner">
                <h1>Trợ lý dinh dưỡng</h1>
            </header>
            <form
                className="space-y-4 panel"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post("/tro-ly");
                }}
            >
                <p>
                    Chọn chủ đề để xem gợi ý chung. Calo Mỗi Ngày sẽ không thay
                    đổi kế hoạch của bạn.
                </p>
                <label className="block">
                    Chủ đề
                    <select
                        className="field"
                        value={form.data.topic}
                        onChange={(event) =>
                            form.setData("topic", event.target.value)
                        }
                    >
                        {Object.entries(topics).map(([id, title]) => (
                            <option key={id} value={id}>
                                {title}
                            </option>
                        ))}
                    </select>
                </label>
                {enabled && (
                    <label className="flex items-start gap-2">
                        <input
                            className="mt-1.5"
                            type="checkbox"
                            checked={form.data.use_ai}
                            onChange={(event) =>
                                form.setData("use_ai", event.target.checked)
                            }
                        />
                        Tôi đồng ý gửi chủ đề đến OpenAI để chọn gợi ý.
                    </label>
                )}

                <button className="action" disabled={form.processing}>
                    {form.processing ? "Đang xử lý…" : "Xem gợi ý"}
                </button>
            </form>
            {response && (
                <section
                    className="space-y-3 rounded-xl bg-mint p-6"
                    aria-live="polite"
                >
                    <h2 className="text-xl font-semibold">
                        {response.ai_selected
                            ? "Gợi ý được AI chọn"
                            : "Gợi ý chung"}
                    </h2>
                    <ul className="list-disc space-y-1 pl-5">
                        {response.tips.map((tip) => (
                            <li key={tip}>{tip}</li>
                        ))}
                    </ul>
                </section>
            )}
        </main>
    );
}
