# Trung tâm quản trị Calo Mỗi Ngày

## Chức năng hiện có

- `/admin` dùng tài khoản hiện tại. Chỉ quản trị viên đã xác minh email và chưa bị khóa có quyền truy cập. Thay đổi vai trò, khóa tài khoản, thu hồi gói, cấu hình giá và đối soát thủ công yêu cầu xác thực lại. Quản trị viên thao tác trên tài khoản khác. Lệnh bootstrap chỉ cấp quyền quản trị đầu tiên.
- Quản trị viên có thể tìm người dùng, lọc trạng thái hoặc vai trò, khóa/mở khóa, cấp/thu hồi quyền quản trị và cấp/gia hạn/thu hồi gói. Bảng này chỉ hiển thị thông tin tài khoản và gói.
- Có thể tạo và chỉnh sửa gói, mô tả, giá VND, kỳ hạn, quyền CSV và hạn mức trợ lý AI trong Filament. Gói mới mặc định chưa mở bán. Trang gói khách hàng hiển thị mô tả, giá và quyền lợi của gói đang chào bán, cùng nút mua/gia hạn khi đã cấu hình thanh toán. Khi chỉnh quyền lợi, hệ thống giữ quyền của đơn đã tạo và gói đã cấp bằng snapshot. Gia hạn cùng loại cộng thời gian vào ngày hết hạn và giữ hạn mức cũ nếu cao hơn.
- Checkout tạo VietQR theo số tiền từ máy chủ và hiển thị trạng thái đơn. Webhook SePay xác thực bằng API Key. Chỉ giao dịch tiền vào, đúng tài khoản nhận, số tiền, mã và thời gian mới tự kích hoạt. Đơn hết hạn vẫn được chấp nhận tự động nếu giao dịch thực tế xảy ra trong thời hạn. Thông báo đến lần nữa không cộng ngày thêm. Đối soát thủ công chỉ dùng giao dịch đã tiếp nhận, khớp tiền và tài khoản, có lý do và mã chứng từ do quản trị viên kiểm tra.
- Dashboard có KPI thực thu theo giao dịch đã thanh toán, số tài khoản/gói, dữ liệu món cần bổ sung, thống kê truy cập kho món và biểu đồ doanh thu/đăng ký 30 ngày theo giờ Việt Nam. Trang tình trạng hệ thống kiểm tra DB, cache, thư mục ảnh và mức độ sẵn sàng của cấu hình thanh toán.
- Kho món, nguyên liệu dạng bản ghi trong kho món, danh mục, biên tập công thức và nhập món tiếp tục dùng các công cụ có sẵn. Kho món có bộ lọc thiếu ảnh, kcal hoặc nguồn. Bảng tiếp thị tổng hợp liên kết và lượt mở thực tế. Liên kết được chỉnh trong kho món và kiểm tra HTTPS/nền tảng.

## Thành phần triển khai

| Thành phần | Vị trí |
| --- | --- |
| MySQL | `2026_11_30_000014_add_admin_commerce` thêm giá, kỳ hạn, snapshot quyền lợi, đơn hàng, giao dịch ngân hàng, audit. `2026_11_30_000015_add_account_lock` thêm trạng thái khóa. |
| HTTP | `POST /thanh-toan`, `GET /thanh-toan/{reference}` cho khách hàng đang đăng nhập, `POST /webhooks/sepay` cho SePay. |
| Quản trị | `/admin/users`, `/admin/plans`, `/admin/payments`, `/admin/transfers`, `/admin/affiliates`, `/admin/audits`, `/admin/system-status`. |
| Nghiệp vụ | `PaymentService`, `PlanPricing`, `SubscriptionService`, `UserAdministration`. |
| Giao diện | Resource, trang và widget ở `app/Filament`. Màn checkout ở `resources/js/pages/Checkout.tsx`. |
| Lịch chạy | `fitdaily-expire-unpaid-orders` mỗi phút qua Laravel Scheduler. |
| Hàng đợi | Đối soát và kích hoạt thực hiện đồng bộ trong một giao dịch DB. Module này không cần worker riêng. |

## Cấu hình và phát hành

- Vào **Kinh doanh → Tài khoản nhận tiền** để thêm tài khoản VietQR và bật tài khoản muốn hiển thị. Mã ngân hàng dùng cho VietQR, còn tên gateway phải trùng trường `gateway` trong webhook. Gắn từng tài khoản với webhook tiền vào trong SePay. Khóa xác thực vẫn lấy từ môi trường. Khi chưa tạo bản ghi trong admin, hệ thống có thể dùng tài khoản cũ trong biến môi trường. Tắt tài khoản trong admin ngừng tạo đơn mới cho tài khoản đó, đơn đã tạo tiếp tục đối chiếu theo thông tin đã lưu.
- Gia hạn cùng gói cộng ngày vào thời hạn hiện tại. Khi gói có kỳ hạn còn hiệu lực, người dùng có thể nâng cấp lên gói có giá theo ngày cao hơn. Hệ thống thu giá niêm yết của gói mới, cộng thời gian còn lại vào kỳ mới và giữ hạn mức cũ nếu cao hơn. Hạ gói chỉ thực hiện sau khi hết hạn.
- Lịch sử trên trang Gói dịch vụ cho phép mở lại đơn đang chờ. Đơn có hiệu lực tối đa 15 phút. Laravel Scheduler cập nhật đơn chưa trả mỗi phút và trang/API ngừng hiển thị QR ngay khi chạm hạn. Tiền chuyển sau hạn được đưa vào đối soát và không thể dùng để kích hoạt đơn cũ. Webhook đến trễ vẫn xử lý được giao dịch có thời điểm chuyển trước hạn.
- Trong **Kinh doanh → Đơn thanh toán**, dùng **Duyệt thủ công** sau khi kiểm tra tiền vào trên sao kê. Nhập mã giao dịch ngân hàng, số tài khoản nhận, số tiền, thời điểm chuyển và lý do, rồi xác nhận bằng mật khẩu quản trị. Hệ thống tái sử dụng giao dịch đã nhận nếu khớp mã ngân hàng và tài khoản; giao dịch từ sao kê có thể lưu khi chưa có ID SePay. Cùng một giao dịch chỉ dùng cho một đơn.

1. Sao lưu MySQL, phát hành mã và assets, chạy `php artisan migrate --force`. Các migration bổ sung trường và bảng. Khi đã có đơn/giao dịch, ưu tiên sửa tiến và giữ bảng để đối soát doanh thu.
2. Nếu chưa có admin, tạo một tài khoản riêng, xác minh email rồi chạy `php artisan fitdaily:bootstrap-admin email-cua-quan-tri-vien`. Lệnh có bước xác nhận và ghi audit.
3. Thiết lập `SEPAY_WEBHOOK_KEY`, `SEPAY_BANK`, `SEPAY_ACCOUNT`, `SEPAY_ACCOUNT_HOLDER` trong môi trường phát hành. Giữ số tài khoản dưới dạng chuỗi để bảo toàn số 0 đầu. Đặt khóa trong kho bí mật của môi trường. Khi thay tài khoản nhận, đối chiếu các đơn cũ trước khi đổi.
4. Bật webhook JSON tại `https://<ten-mien>/webhooks/sepay`, chọn phương thức **API Key** và đặt khóa tương ứng. SePay gửi `Authorization: Apikey <key>`. Kiểm tra reverse proxy chuyển tiếp header này. Cấu hình webhook nhận giao dịch tiền vào của tài khoản đã chọn và kiểm tra nhận diện mã `SEVQR`. [Tài liệu webhook](https://docs.sepay.vn/tich-hop-webhooks.html)
5. Cấu hình scheduler chạy `php artisan schedule:run` mỗi phút. Kiểm tra URL và QR trong môi trường thử nghiệm bằng webhook mô phỏng, một giao dịch trùng và một giao dịch sai tiền. Xác nhận ngân hàng và cấu hình QR với SePay trên staging trước khi mở bán. [Tài liệu VietQR động](https://docs.sepay.vn/tao-qr-code-vietqr-dong.html)
6. Sau khi chủ dự án chốt giá, kỳ hạn và quyền lợi, vào **Gói dịch vụ** trong admin để cấu hình giá/kỳ hạn và mở bán. Gói mới qua migration mặc định chưa mở bán. Hạ giá hoặc đóng bán chỉ áp dụng cho đơn tạo sau đó.

## Phần còn lại

- Đăng ký MFA quản trị, lịch sử phiên và gửi email hỗ trợ từ trang người dùng.
- Quản lý toàn bộ vòng đời và quyền lợi gói tại admin, chi tiết subscription theo từng kỳ, hoàn tiền tự động, thông báo thanh toán, tải chứng từ và quy trình duyệt hai bước.
- Biên tập kho nguyên liệu chuyên sâu, collections, nhập/xuất có xem trước và báo cáo lỗi, audit đầy đủ cho chỉnh sửa kho món và affiliate.
- Analytics lưu lượng, nhân khẩu học hành vi, phễu nhiều bước, giữ chân, báo cáo doanh thu chi tiết, trung tâm thông báo, CMS/SEO, cài đặt động và giám sát scheduler/queue có heartbeat.
- Cần chủ dự án chốt giá/kỳ hạn, luồng đổi gói và xử lý hoàn tiền. Cần môi trường staging có SePay, tài khoản nhận và callback HTTPS để kiểm tra chuyển khoản thực tế.

## Kiểm chứng cục bộ

- MySQL `fitdaily` đã áp dụng hai migration. Bộ test chạy trên schema MySQL dành riêng cho kiểm thử, gồm phân quyền, khóa đăng nhập, giá do server quyết định, bảo vệ đơn theo chủ sở hữu, webhook sai khóa/sai tiền/trùng và đối soát thủ công.
- Pint, kiểm tra TypeScript, ESLint, build Vite, kiểm tra URL và lịch chạy đã thực hiện. Kiểm thử thanh toán dùng dữ liệu mô phỏng.
