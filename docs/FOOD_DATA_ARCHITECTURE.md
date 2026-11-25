# Dữ liệu món ăn V2

Món ăn, nhóm, khẩu phần, công thức, nguồn và trạng thái kiểm duyệt do admin quản lý. Người dùng chỉ xem, tìm, lưu món yêu thích và yêu cầu bộ gợi ý. Bảng `food_favorites` giới hạn một liên kết mỗi tài khoản và món.

Bộ sưu tập nguồn đạm và chất xơ dùng bộ lọc định lượng hiển thị trong ứng dụng. Món chế biến nhanh dựa trên công thức đã xác minh tối đa 20 phút. Chúng là bộ lọc khám phá, không phải tuyên bố nhãn dinh dưỡng. Tag theo vùng, ngữ cảnh sử dụng, giá và điều kiện pháp lý về nhãn cần tiếp tục hoàn thiện.

`health_profile_versions` lưu snapshot mã hóa theo phiên bản và tài khoản. Lần sửa đầu tiên trên hồ sơ cũ thêm bản gốc trước khi ghi phiên bản mới. Lịch sử tiêu thụ vẫn thuộc các bảng V1 và được xuất dữ liệu có xác thực.
