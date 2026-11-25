# Bộ tạo thực đơn

> Phần xác nhận bữa và ghi nhật ký bên dưới mô tả V1 đã ngừng. Xem [quy tắc gợi ý V2](NUTRITION_RECOMMENDATION_ENGINE.md).

Engine tiếp tục dùng catalogue đã xác minh và công thức đủ thành phần. Chế độ ăn, dị ứng và món loại trừ là bộ lọc bắt buộc. Dị ứng không ánh xạ được vào danh mục sẽ chặn tạo tự động. Sau khi thay đổi công thức trong Filament, quản trị viên phải xác minh lại thành phần và chất gây dị ứng bằng thao tác riêng.

Năng lượng tham chiếu lấy từ hành trình đã bắt đầu khi ngày thực đơn thuộc thời hạn đó. Khi chưa có hành trình phù hợp, dùng mức duy trì ước tính. Các bữa được phân bổ theo số bữa đã chọn và giới hạn hệ số khẩu phần 0,5–2. Bộ xếp hạng xét năng lượng, chất dinh dưỡng đã biết, sở thích, tần suất lặp, ngân sách và công sức chuẩn bị. Seed cho kết quả tái lập. Món vừa dùng cho cùng loại bữa ở ngày trước được hạ hạng nếu còn lựa chọn phù hợp.

Thực đơn lưu snapshot. Xác nhận bữa nhân giá trị có sẵn với số phần thực tế, giữ nguyên null cho chất chưa biết và dùng khóa của ngày/bữa/thực đơn để tránh ghi trùng.

Còn mẫu bữa nhiều món, nguồn thực phẩm quy mô lớn và giao diện xem trước món thay thế.
