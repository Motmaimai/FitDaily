# Design system

Tailwind 4 ánh xạ token tại `resources/css/app.css`. Primary olive `#356B4F`, nút chính `#193C30`, nền nhấn `#E5EEE4`, màu ấm `#D7A45C`, nền ứng dụng `#F6F7F2`, thẻ trắng, chữ chính `#202923`, chữ phụ `#59665D` và viền `#E2E7DF`.

Desktop dùng sidebar 240–256 px, trạng thái hiện tại nền olive nhạt. Mobile dùng thanh điều hướng dưới và dialog native cho bộ lọc. Thẻ món có tỷ lệ ảnh nhất quán và lưới giới hạn chiều rộng của từng thẻ.

Be Vietnam Pro tự phục vụ các tập tiếng Việt và Latin, dùng bốn trọng lượng 400–700. Chỉ số dùng chữ số tabular. Panel có viền mảnh, bo 16 px, đổ bóng nhẹ. Khoảng cách theo bội số 4 px, vùng chạm điều hướng và hành động tối thiểu 44 px.

Các cặp màu đã kiểm tra gồm chữ chính trên nền ứng dụng 13,90:1, chữ phụ trên trắng 6,03:1, chữ trắng trên nút chính 12,14:1 và nhãn olive đậm trên nền nhấn 10,22:1. Chưa có đánh giá WCAG toàn trang.

Ứng dụng dùng `BrandLogo`, `AppLayout`, `DateNavigator`, `ResponsiveDialog`, `WeightChart` và các kiểu dùng chung cho nút, trường nhập, panel, liên kết. Dialog dùng phần tử native với Escape và focus trap. Màn hình rộng hiển thị dialog giữa màn hình. Mobile hiển thị sát đáy và dành khoảng trống safe area.
