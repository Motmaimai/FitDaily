# Calo Mỗi Ngày

- Định hướng hiện hành là V2. Đọc `docs/PRODUCT_VISION_V2.md` và `docs/DEPRECATED_FEATURES.md`. Dashboard hỗ trợ xác nhận đã ăn một món từ thực đơn tuần. Không khôi phục luồng nhập món tự do, quét ảnh, check-in, nhắc ghi bữa hoặc theo dõi ngân sách calo tiêu thụ.

- Đọc `docs/PROGRESS.md` và tài liệu nghiệp vụ liên quan trước khi sửa mã. Ưu tiên Context Mode nếu khả dụng, nếu cần dùng `rg` và đọc theo phạm vi.
- Dùng Laravel 12, PHP 8.3+, Inertia, React, TypeScript và Tailwind. Giữ công thức xác định trong domain PHP và validation tại ranh giới HTTP.
- Lấy đối tượng riêng tư từ quan hệ của người dùng hiện tại hoặc kiểm tra Policy. Không ghi dữ liệu sức khỏe, ảnh riêng tư hoặc khóa API vào log.
- Lưu snapshot dinh dưỡng cho dữ liệu lịch sử. Giữ giá trị chưa biết là null. Gắn nguồn và trạng thái xác minh cho dữ liệu thực phẩm.
- Chạy test liên quan, Pint, lint, type checking và frontend build. Cập nhật `docs/PROGRESS.md` khi kết thúc mỗi phase.
- Đọc `docs/BRAND_GUIDELINES.md`, `docs/DESIGN_SYSTEM.md` và `docs/FRONTEND_ARCHITECTURE.md` trước khi đổi UI. Giữ nguyên URL đang dùng và dùng token ngữ nghĩa từ Tailwind 4.
- Khi sửa gợi ý, đọc `docs/USER_JOURNEY.md` và `docs/NUTRITION_RECOMMENDATION_ENGINE.md`. Tính lại theo hồ sơ mới nhất và bảo toàn quy tắc loại trừ.
- Dùng token olive và typography trong `resources/css/app.css`. Tái sử dụng `AppLayout`, `AuthLayout`, `FoodPhoto` và các kiểu trường nhập, nút, panel. Không dùng banner gradient lớn hoặc phóng to thẻ khi danh sách ít món.
- Desktop ưu tiên sidebar 240–256 px và nội dung phù hợp từng màn. Mobile ưu tiên menu dưới, vùng chạm tối thiểu 44 px, safe area và dialog native cho bộ lọc. Kiểm tra bàn phím, focus, lỗi ảnh và trạng thái rỗng.
- Giữ đúng đơn vị kcal theo khẩu phần, 100 g hoặc 100 ml. Dữ liệu seed demo chỉ phục vụ phát triển và kiểm thử. Chỉ hiển thị giá, ngày hết hạn và quyền lợi từ cấu hình hoặc dữ liệu hiện có.
