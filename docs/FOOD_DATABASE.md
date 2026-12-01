# Cơ sở dữ liệu món ăn

Kho dùng tình trạng xác minh, nguồn và khẩu phần chuẩn hóa theo gram hoặc ml. Dữ liệu thiếu được lưu null. CLI nhập CSV vào bản nháp để rà nguồn, đơn vị và giá trị. Tài khoản demo dùng dữ liệu ghi nhãn giả lập và seeder giới hạn môi trường.

Filament có xác minh thành phần riêng. Sửa công thức đưa nó về chờ xác minh, trong khi lịch sử nhật ký vẫn dựa vào snapshot ở ngày đã ghi. Cần rà bản quyền và độ phủ kho món trước triển khai. Mô hình mẫu bữa nhiều món, lịch sử duyệt nguồn và bảng điều khiển chất lượng chi tiết còn mở.

Kho món trong Filament có trang thêm và sửa riêng. Mỗi món theo gram có thể lưu một công thức cùng nguyên liệu ngay trên trang món. Có thể chuẩn bị công thức khi món còn ở bản nháp. Thao tác xác minh thành phần nằm trên trang chỉnh sửa của món đã xác minh. Đường dẫn quản lý công thức cũ chuyển về Kho món ăn.

Khi tạo từ Filament, máy chủ ghép tên món không dấu với hậu tố ngẫu nhiên 12 ký tự hex để tạo slug. Đổi tên sau khi lưu vẫn dùng đường dẫn công khai đã cấp.

Ảnh bìa hiện có tiếp tục dùng trong danh sách và gợi ý. Có thể tải thêm tối đa 8 ảnh và sắp xếp thứ tự xuất hiện trên trang chi tiết công khai. Đường dẫn ảnh bổ sung lưu trong `foods.gallery_paths` theo thứ tự, dùng thư mục `food-images` trên đĩa `public` cùng ảnh bìa.
