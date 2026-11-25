# Kế hoạch triển khai

V2 là hướng hiện hành. Xem [tầm nhìn](PRODUCT_VISION_V2.md), [nghiệp vụ đã ngừng](DEPRECATED_FEATURES.md) và [bộ gợi ý](NUTRITION_RECOMMENDATION_ENGINE.md). Các phần bên dưới mô tả triển khai V1 trước khi ngừng theo dõi tiêu thụ.

## Chuyển đổi thành trợ lý dinh dưỡng

Đã nối luồng hành trình, thực đơn theo mục tiêu đã xác nhận, màn hình Hôm nay, xác nhận khẩu phần, check-in, đánh giá đa ngày và đề xuất thời hạn. Bổ sung xác minh lại thành phần khi công thức bị sửa. Chạy migration cộng thêm trên MySQL.

Backlog gồm onboarding bảy bước liền mạch, mẫu bữa đa thành phần, xem trước món đổi, học sở thích, danh sách món quen, scheduler điều chỉnh và giao diện quản trị phiên bản quy tắc.

| Phase | Trọng tâm | Điều kiện hoàn tất |
| --- | --- | --- |
| 0 | Nền Laravel, React, DB bản đầu, design system | Cài đặt lặp lại, tài liệu và test cơ sở |
| 1 | Đăng nhập, onboarding, hồ sơ, đánh giá, mục tiêu, admin | Quy tắc đã thẩm định, consent và cách ly dữ liệu |
| 2 | Catalog và nhật ký | Nguồn thực phẩm có quyền sử dụng, đơn vị và snapshot |
| 3 | Scanner | Consent, ảnh riêng tư, queue, schema, xác nhận, usage limit |
| 4 | Thực đơn | Lọc dị ứng, seed tái lập, swap và shopping list |
| 5 | Theo dõi | Check-in, nước, hoạt động, báo cáo, recovery và thông báo |
| 6 | Sẵn sàng vận hành | PWA, accessibility, bảo mật, tải, phục hồi và kiểm thử |
| 7 | Thương mại | Coach, quyền sử dụng theo gói, thanh toán và barcode |
