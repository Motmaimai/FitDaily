# Bộ gợi ý dinh dưỡng V2

RecommendationProfile đọc hồ sơ đã hoàn tất, mục tiêu giảm cân, duy trì hoặc tăng cân và món yêu thích. Hồ sơ mới và hồ sơ cũ chưa chọn mục tiêu dùng mức duy trì. Bộ tính hiện có tính lại theo số đo mới và tạm dừng mục tiêu năng lượng cá nhân khi hồ sơ cần hướng dẫn riêng.

FoodRecommendationService dùng chung bộ lọc công thức với trình tạo thực đơn. Công thức cần xác minh thành phần, món công khai, năng lượng dương và đủ đạm, tinh bột, chất béo. Lọc chế độ ăn, dị ứng đã khai báo và món cần tránh. Thiếu dữ liệu trả kết quả giới hạn hoặc rỗng. Khẩu phần dựa trên gợi ý cho từng bữa.

Seed theo tài khoản và ngày địa phương. Cache hai giờ khóa theo dấu vân tay của hồ sơ, món yêu thích, phiên bản quy tắc và tập ứng viên đã kiểm tra. Điều chỉnh hồ sơ, nguồn món hoặc quyền xác minh thay khóa ngay ở lần truy cập kế tiếp. Đọc tập ứng viên trước khi dùng cache giúp tránh dùng gợi ý cũ sau khi quản trị thay đổi dữ liệu.

Phân bổ năng lượng tham khảo là 25% bữa sáng, 40% bữa trưa và 35% bữa tối. Công thức món chính có thể gợi ý cho nhiều bữa nếu quản trị viên cấu hình. Khi có lựa chọn, món đứng đầu mỗi bữa được chọn khác nhau. Đổi gợi ý xoay danh sách đã sàng lọc.
