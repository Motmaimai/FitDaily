# Ngừng nghiệp vụ ghi nhận tiêu thụ

Dashboard hiện có nút **Đã ăn** cho món trong thực đơn tuần và lịch sử các lượt xác nhận này. Luồng giới hạn theo món gợi ý và ngày đã đến. Các route ghi tự do và quét ảnh của V1 vẫn ngừng hoạt động.

Phân tích ảnh V2 là luồng VIP riêng tại `/phan-tich-bua-an`. Kết quả chỉ đưa vào lịch sử phân tích, không tạo bản ghi tiêu thụ.

- Route V1 của nhật ký, quét ảnh, xác nhận bữa, nước, check-in và đánh giá theo mức tuân thủ đã được gỡ. Scheduler nhắc ghi nhật ký đã được gỡ.
- Đã gỡ trang, controller và hành động chỉ phục vụ các route đó. Job quét ảnh V1 được giữ tên lớp để worker có thể nhận payload còn tồn mà không gửi ảnh hoặc ghi món.
- Giữ các bảng lịch sử, quan hệ xóa theo tài khoản, JSON xuất dữ liệu và CSV lưu trữ theo quyền cũ. Quyền lợi, thời hạn và giá gói đã tồn tại được bảo toàn. CSV dùng cho lịch sử.
- Các trang lộ trình, mốc cân nặng và tạo thực đơn theo lịch đã ngừng hoạt động. Ba lựa chọn mục tiêu trên trang chủ dùng thể trạng mới nhất. Hồ sơ và dữ liệu lịch sử đã lưu vẫn có thể xuất theo quyền hiện hành.
- Trước triển khai cần dừng worker V1, triển khai đồng bộ API và frontend, xóa route cache bằng `php artisan route:clear` và khởi động lại worker. Hành vi tiêu thụ lịch sử có thể phục hồi bằng cách chạy lại mã V1 với các bảng hiện tại sau khi rà queue và dữ liệu. Không rollback migration V2 nếu cần giữ những phiên bản hồ sơ và món yêu thích đã lưu.
