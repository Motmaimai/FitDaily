# Cơ sở dữ liệu

Schema đã có gồm các bảng Laravel cho users, reset token, phiên, cache và queue. `health_profiles.user_id` là khóa ngoại duy nhất, xóa theo tài khoản. `metrics` được mã hóa bằng Laravel Encrypter, gồm dữ liệu đã lưu của từng bước và bước tiếp theo khi bảng hỏi còn dang dở. Phiên bản đồng ý và thời điểm đồng ý là metadata riêng. `users.is_admin` mặc định false.

MySQL là cấu hình mặc định. Kho món có nhóm, dữ liệu trên 100 đơn vị với giá trị decimal nullable, cặp nguồn và trạng thái xác minh, khẩu phần theo món và mã vạch. Nhật ký dùng khóa ghép người dùng và ngày địa phương. Các món có snapshot mã hóa và liên kết catalog tùy chọn. Quét ảnh dùng bảng riêng cho ảnh tạm mã hóa, kết quả, idempotency và token.

Công thức tách nguyên liệu và cờ kiểm tra chất gây dị ứng. Thực đơn lưu seed và snapshot mã hóa. Dữ liệu theo dõi nằm ở `wellness_entries` với ngày địa phương, loại và chi tiết mã hóa. Thông báo nội bộ, cấu hình nhắc, gói, entitlement và usage records có quan hệ tài khoản. Khóa ngoại xóa theo tài khoản. Timestamp hệ thống lưu UTC.
