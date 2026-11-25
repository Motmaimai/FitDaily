# Bảo mật và quyền riêng tư

Web dùng CSRF, kiểm tra xác thực và phân quyền truy cập admin. Chỉ tài khoản đã xác thực email truy cập hồ sơ đã lưu. Hồ sơ được mã hóa, phản hồi hồ sơ và xuất dữ liệu dùng cache riêng tư và no-store. Xuất JSON chỉ dành cho tài khoản hiện tại. Xóa yêu cầu mật khẩu và dọn hồ sơ, token reset, phiên cơ sở dữ liệu.

Trước production, kiểm thử chuyển khóa mã hóa, sao lưu mã hóa, khôi phục, thời hạn lưu, xóa từ bản sao lưu và chính sách riêng tư. Không dùng mailer log cho email tài khoản thực. Cần đánh giá yêu cầu bảo vệ dữ liệu cá nhân tại Việt Nam với bộ phận có trách nhiệm trước khi tiếp nhận dữ liệu thực.

## Vận hành MySQL

- Dùng tài khoản vận hành tối thiểu cần thiết, thông tin truy cập qua secret manager hoặc `.env` giới hạn quyền. Môi trường web, worker và scheduler cần cùng khóa mã hóa. Chạy queue timeout 45 giây thấp hơn retry-after của database queue.
- Sao lưu bằng `mysqldump --single-transaction --no-tablespaces -u fitdaily_backup -p fitdaily`. Đưa bản dump vào bộ lưu trữ mã hóa và giới hạn quyền. Bảo quản khóa mã hóa ở kho bí mật riêng và ghi nhận phiên bản khóa cần cho từng bản sao.
- Định kỳ khôi phục bản sao vào một MySQL schema độc lập. Xác minh bảng, quan hệ, queue, cùng khả năng giải mã snapshot bằng khóa phù hợp. Đặt chính sách và kiểm tra thực tế về thời hạn giữ bản sao trước khi dùng dữ liệu thật.
- Service worker chỉ cache trang báo ngoại tuyến tĩnh. HTML tài khoản, dữ liệu Inertia và ảnh người dùng truy cập qua mạng. Các ảnh chờ phân tích bị loại khỏi cơ sở dữ liệu sau xử lý hoặc khi job quá hạn.

Chưa đo tải, chưa diễn tập phục hồi production và chưa thẩm định pháp lý.
