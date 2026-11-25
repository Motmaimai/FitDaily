import { useState } from "react";

type BarcodeDetector = new () => {
    detect(image: Blob): Promise<{ rawValue: string }[]>;
};
const Detector = (window as Window & { BarcodeDetector?: BarcodeDetector })
    .BarcodeDetector;

export default function BarcodeLookup({
    onCode,
}: {
    onCode: (code: string) => void;
}) {
    const [status, setStatus] = useState("");
    if (!Detector) return null;

    const scan = async (file: File) => {
        setStatus("Đang đọc mã vạch…");
        try {
            const result = await new Detector().detect(file);
            const code = result.find(({ rawValue }) =>
                /^\d{8,14}$/.test(rawValue),
            )?.rawValue;
            if (code) {
                onCode(code);
                setStatus("Đã đọc mã vạch. Chọn Tìm món để tra cứu.");
            } else {
                setStatus("Chưa đọc được mã. Thử chụp lại hoặc nhập bằng tay.");
            }
        } catch {
            setStatus(
                "Thiết bị không đọc được mã này. Bạn có thể nhập bằng tay.",
            );
        }
    };

    return (
        <div className="space-y-1">
            <label className="block text-sm font-semibold">
                Đọc mã vạch từ ảnh
                <input
                    className="field font-normal"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    capture="environment"
                    onChange={(e) => {
                        const image = e.target.files?.[0];
                        if (image) void scan(image);
                    }}
                />
            </label>
            <p role="status" className="text-sm text-slate-600">
                {status}
            </p>
        </div>
    );
}
