# Điều chỉnh hành trình

> Tài liệu lịch sử V1. V2 thích nghi dựa trên cập nhật hồ sơ. Các luồng check-in, theo dõi tiêu thụ và đề xuất theo mức tuân thủ đã ngừng. Xem [engine V2](NUTRITION_RECOMMENDATION_ENGINE.md).

Hai cửa sổ bảy ngày được so sánh bằng trung bình cân nặng theo ngày. Để đánh giá tiến độ, cần tối thiểu ba ngày có cân nặng trong mỗi cửa sổ, mười ngày nhật ký đã xác nhận có thông tin năng lượng đầy đủ và hành trình đã bắt đầu trước cửa sổ quan sát. Các ngưỡng là điều kiện triển khai của phiên bản quy tắc, cần chuyên gia thẩm định trước production.

Check-in nhiều lần báo mệt chuyển sang cần xem lại. Báo đói lặp lại hiển thị hướng dẫn xem lại khẩu phần và loại trừ đề xuất kéo dài tự động. Trạng thái cân thay đổi nhanh hướng người dùng xem lại dữ liệu và cân nhắc trao đổi với chuyên gia. Một lần cân không sinh đề xuất.

Thao tác xem xét điều chỉnh có thể tạo đề xuất kéo dài 14 ngày nếu xu hướng chậm và đủ dữ liệu. Hệ thống chống đề xuất lặp trong bảy ngày, lưu mốc trước/sau, lý do và dữ liệu hỗ trợ. Chấp nhận giữ mức ăn hiện tại và thay ngày kết thúc. Bỏ qua giữ nguyên lịch. Chưa có scheduler đánh giá định kỳ hoặc đề xuất đổi năng lượng.
