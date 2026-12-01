# Phân tích ảnh bữa ăn

## Cấu hình và triển khai

1. Sao lưu MySQL, triển khai ứng dụng và chạy `php artisan migrate --force`. Migration `2026_12_01_000020_extend_food_scan_analysis` bổ sung phiên bản, model, trạng thái kỹ thuật và số liệu chi phí. Bản ghi cũ mặc định là V1.
2. Bật PHP GD và hỗ trợ JPEG, PNG, WebP. Có thể bật EXIF để xoay đúng hướng ảnh JPEG trước khi tái mã hóa. Proxy và PHP cần hỗ trợ tải tệp lên tới 10 MB.
3. Mở **Quản lý AI → Nhà cung cấp AI** để thêm OpenAI hoặc Google Gemini. Chọn model hỗ trợ ảnh và Structured Outputs, nhập khóa API, bật cấu hình và đặt ưu tiên. Số nhỏ hơn được chọn trước. Khi chưa bật cấu hình admin, phân tích ảnh vẫn dùng OpenAI từ `.env` nếu đã khai báo. Khóa được mã hóa và chỉ dùng phía máy chủ. Có thể đặt `FOOD_SCAN_TIMEOUT` và `FOOD_SCAN_IMAGE_DAYS`. Yêu cầu OpenAI đặt `store: false`. [OpenAI Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs) · [Gemini Structured Outputs](https://ai.google.dev/gemini-api/docs/structured-output)
4. Cấu hình queue database hoặc Redis. Chạy `php artisan queue:work --queue=food-scan --timeout=60 --tries=1` với `retry_after` dài hơn 60 giây. Scheduler chạy mỗi phút. Tác vụ `fitdaily-release-scans` chạy mỗi 5 phút, giải phóng lượt treo trên 15 phút và dọn ảnh quá hạn.
5. Vào **Kinh doanh → Gói dịch vụ** và đặt số lượt tháng hoặc ngày, cùng quyền xem báo cáo. Hạn mức dương bật scanner, ưu tiên ngày nếu cả hai có giá trị. Lượt tính theo ngày hoặc tháng lịch giờ Việt Nam, không cộng dồn. Gói đã cấp và đơn đã tạo giữ snapshot cũ. Thiết lập giá và quyền lợi thật qua admin.
6. Tùy chọn lưu đơn giá đầu vào và đầu ra theo USD trên mỗi triệu token trong cấu hình AI. **Quản lý AI → Lịch sử xử lý ảnh** hiển thị token, tỷ lệ bao phủ số liệu và ước tính USD. Chi phí chỉ bao gồm phản hồi có token và đơn giá. [Giá API OpenAI](https://openai.com/api/pricing/) · [Giá Gemini API](https://ai.google.dev/gemini-api/docs/pricing)

## Kiến trúc và dữ liệu

- `MealScanController` phục vụ các route trong `/phan-tich-bua-an` cho tải ảnh, lịch sử, kết quả, ảnh riêng, phản hồi, xóa và báo cáo. Cần đăng nhập để xem. Tải ảnh còn yêu cầu email xác minh và quyền gói.
- `MealScans` khóa người dùng để giữ chỗ theo hạn mức. Khóa idempotency gắn với người dùng. Chỉ phân tích thành công mới trừ lượt. Xóa lịch sử xóa ảnh và kết quả, giữ bản ghi tối thiểu phục vụ quota và chi phí. Khi xóa tài khoản, DB xóa bản ghi liên quan theo cascade.
- `MealImage` xác thực loại ảnh và số pixel, tái mã hóa JPEG tại cạnh dài tối đa 1.280 px. Ảnh và kết quả nằm trong cột mã hóa của bảng `food_scans`, không nằm trong thư mục public. Job `AnalyzeMealPhoto` chỉ lưu ID trong payload.
- Bộ xử lý chỉ gửi ảnh đã xử lý và chỉ dẫn phân tích tới nhà cung cấp khách đã đồng ý. Job giữ cấu hình đã chọn lúc tải ảnh. Nếu cấu hình bị tắt hoặc thay model trong lúc chờ, job dừng xử lý. Chuẩn hóa kết quả theo schema và tính tổng ở server. Liên kết kho món dựa trên tên khớp duy nhất trong dữ liệu đã xác minh. `ScanReport` tính tổng và độ phủ dựa trên các ảnh còn trong lịch sử.

## Phần còn lại

- Chưa hỗ trợ HEIC, chu kỳ theo ngày mua gói, quota không giới hạn, cấp thêm lượt cá nhân, cảnh báo chi phí, giới hạn ngân sách tổng hoặc retry kỹ thuật đa lần.
- Giám sát có tổng số, trung bình thời gian và chi phí ước tính. Chưa có p95, biểu đồ vận hành theo model, điều chỉnh quota trong admin hoặc báo cáo chi phí đối chiếu hóa đơn.
- Cần chủ dự án chốt model, đơn giá, quyền gói và thời hạn lưu ảnh. Kiểm tra bằng ảnh thử và API thật trên staging trước khi bật bán; rà chính sách dữ liệu riêng tư trước phát hành.
