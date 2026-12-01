# Kiến trúc frontend

> Mô tả dashboard ghi nhận bên dưới thuộc V1. Dashboard V2 dùng hồ sơ, catalogue và mục tiêu để hiển thị gợi ý. Xem [engine V2](NUTRITION_RECOMMENDATION_ENGINE.md).

Inertia tiếp tục tải từng page React bằng Vite. Layout xác thực hiển thị thanh bên từ 1024 px và thanh tab riêng trên mobile/tablet. Chỉ trạng thái thu gọn thanh bên được lưu vào localStorage. Dữ liệu sức khỏe vẫn dùng lịch sử Inertia mã hóa, chính sách cache riêng tư và không đi vào cache PWA.

Dashboard controller chiếu dữ liệu thuộc người dùng hiện tại từ nhật ký, báo cáo theo dõi, hồ sơ và thực đơn đã lưu. Nhu cầu duy trì là TDEE ước tính. Dashboard phân biệt dữ liệu thiếu, nhật ký xác nhận, kế hoạch đã lưu và xu hướng từ đo thực tế. Dữ liệu cân nặng làm mới theo kỳ bằng Inertia partial reload. Recharts tải riêng khi có ít nhất hai điểm.

Các alias `/tinh-calo`, `/tinh-bmi`, `/tinh-bmr`, `/tinh-tdee`, `/cong-cu` chuyển hướng 301 sang công cụ hiện tại. `/bang-calo` chuyển hướng 301 sang `/mon-an`. Trang chủ trả nội dung Blade cùng canonical, Open Graph, Twitter Card và JSON-LD trong HTML ban đầu. Inertia dùng cùng nội dung Blade khi điều hướng về trang chủ. Sitemap chỉ dẫn trang công khai và món xác minh ngoài dữ liệu demo.

Đổi tên hiển thị không đổi tiền tố cache, Redis hay cookie phiên hiện có. Các biến ghi đè của môi trường vẫn có hiệu lực.
