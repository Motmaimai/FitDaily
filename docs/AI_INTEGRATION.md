# Tích hợp AI

> Tài liệu lịch sử nếu đề cập Food Scanner. V2 giữ trợ lý theo chủ đề và gỡ scanner khỏi ứng dụng. Trợ lý tiếp nhận chủ đề đã đồng ý, không tổng hợp hoặc gửi lịch sử ăn uống.

Scanner yêu cầu đồng ý cho từng ảnh. Backend kiểm tra MIME, kích thước, số pixel và tái mã hóa thành JPEG tối đa 1.280 px để bỏ metadata. Ảnh phục vụ queue được mã hóa. Job gửi ảnh cho adapter OpenAI Responses hoặc Gemini GenerateContent, kiểm tra JSON và khoảng trọng lượng từng món, so khớp tên với một bản ghi đã xác minh và tính lại tổng. Khi chưa có bản ghi phù hợp, kết quả vẫn là ước tính AI. Người dùng kiểm tra khẩu phần và xác nhận trước khi tạo snapshot nhật ký. [OpenAI Responses](https://platform.openai.com/docs/api-reference/responses/create) · [Google Gemini](https://ai.google.dev/api/generate-content)

Idempotency và quota gắn với tài khoản, theo cửa sổ trượt 24 giờ. Xóa kết quả quét không hoàn lại quota. Ảnh tạm bị xóa khi job hoàn thành, thất bại hoặc quá một giờ. Số token được lưu nếu provider trả về. Chưa có tính giá ước lượng và cache ảnh trùng theo nội dung. Provider chỉ nhận ảnh đã đồng ý và lời nhắc nhận diện. Cần model vision và key cấu hình qua biến môi trường để bật gửi ảnh.

Coach chọn nội dung từ thư viện gợi ý theo chủ đề. Khi người dùng Premium đồng ý dùng AI, adapter gửi chủ đề và các lựa chọn đã duyệt. Chỉ thêm số ngày nhật ký đã xác nhận trong 7 ngày nếu có đồng ý riêng. Backend lọc ID trả về và hiển thị nội dung có sẵn. Luồng thông thường và khi provider lỗi dùng gợi ý chung. Adapter đã kiểm thử bằng HTTP fake. Cần chạy kiểm tra live riêng với tài khoản provider và ảnh thử.
