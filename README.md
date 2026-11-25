# Calo Mỗi Ngày

Hiểu cơ thể. Ăn ngon. Sống khỏe.

Nhận diện công khai dùng tên Calo Mỗi Ngày và tên miền chuẩn `https://calomoingay.com`. DB nội bộ vẫn dùng schema `fitdaily` với các tài khoản demo hiện có. Xem [hướng dẫn thương hiệu](docs/BRAND_GUIDELINES.md) và [tiến độ redesign](docs/UI_REDESIGN_PLAN.md).

Đăng ký theo ba bước và mở thẳng **Trang chủ** tại `/dashboard`. Tại đây bạn xem thể trạng, mức năng lượng tham khảo và gợi ý theo bữa, đồng thời có thể chuyển giữa giảm cân, duy trì và tăng cân.

V2 tập trung vào khám phá món Việt, thực đơn gợi ý, món yêu thích và lịch sử cập nhật thể trạng. Xem [luồng người dùng](docs/USER_JOURNEY.md), [nghiệp vụ đã ngừng](docs/DEPRECATED_FEATURES.md) và [tiến độ](docs/PROGRESS.md).

## Chạy cục bộ

Yêu cầu PHP 8.3 trở lên với PDO MySQL và Intl, Composer 2, Node 22, npm và MySQL. Tạo schema `fitdaily` với charset `utf8mb4` và cấu hình tài khoản MySQL tương ứng trong `.env`. Giữ lại dữ liệu SQLite nếu từng dùng để phát triển. Migration chỉ tạo schema đích, dữ liệu cũ không được chuyển tự động.

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan db:seed --class=FoodCategorySeeder
php artisan filament:assets
npm run build
php artisan serve
```

Dùng `Copy-Item .env.example .env` thay cho `cp` trên PowerShell. Ở môi trường cục bộ ứng dụng dùng mailer `log` mặc định của Laravel. Mở email xác thực trong log phát triển chứa liên kết có thời hạn. Có thể dùng hộp thư thử nghiệm qua SMTP để tránh ghi liên kết vào log.

`/admin` yêu cầu email đã xác thực và cờ `is_admin`. Chỉ cấp cờ qua tác vụ vận hành có kiểm soát. Form đăng ký công khai không nhận quyền quản trị.

Thành viên có thể sử dụng ứng dụng ngay sau đăng ký. Quản trị viên có thể thêm ảnh, các bữa phù hợp, khẩu phần, công thức và sản phẩm tiếp thị đã được đối tác cấp liên kết. Thống kê tiếp thị ghi nhận lượt mở liên kết theo sản phẩm. Thêm `--preview` vào lệnh nhập CSV để kiểm tra dữ liệu và trùng lặp trước khi ghi bản nháp.

Chạy `php artisan fitdaily:import-foods path/to/foods.csv` để nạp bản nháp từ nguồn được phép tái sử dụng. Các cột bắt buộc là `name,slug,kind,basis,source_label,source_url`. Có thể thêm `description,barcode,energy,protein,carbs,fat,fiber,sugar,added_sugar,sodium`. Giá trị dinh dưỡng tính trên 100 g hoặc 100 ml, ô trống giữ giá trị chưa biết. Biên tập viên xác minh tại `/admin/food` và tạo công thức ở `/admin/recipes`.

`NUTRITION_COACH_MODEL` bật AI tùy chọn cho trợ lý theo chủ đề. V2 hoạt động với hồ sơ và kho món đã xác minh khi chưa cấu hình AI. Xem [tích hợp AI](docs/AI_INTEGRATION.md).

Cấp gói Premium bằng CLI quản trị, ví dụ `php artisan fitdaily:grant-plan 123 premium --days=30`. Dùng ID tài khoản cần cấp.

## Kiểm tra

Để thử ứng dụng với 10 tài khoản mẫu trên MySQL cục bộ, chạy:

```sh
php artisan db:seed --class=DemoCustomersSeeder
```

Đăng nhập tại `/login` bằng email từ `demo01@fitdaily.example` đến `demo10@fitdaily.example` và mật khẩu chung `FitDaily-Demo-2026!`. Cả 10 tài khoản đã xác thực email và dùng quyền khách hàng. Các tài khoản 03, 06 và 09 có Premium, 04 và 08 ăn chay, 07 khai báo dị ứng đậu phộng và 10 cần hướng dẫn dinh dưỡng cá nhân.

Dữ liệu giả lập có 24 món chia đều ba bữa, danh mục, khẩu phần, công thức, chất gây dị ứng, món yêu thích và lịch sử hồ sơ. Dùng tài khoản 04 hoặc 08 để thử chế độ ăn chay, 07 để thử loại món có đậu phộng và 10 để xem kho món theo bữa khi hồ sơ cần hướng dẫn riêng. Seeder chạy ở `local` hoặc `testing`. Chạy lại sẽ bổ sung dữ liệu còn thiếu cho tài khoản demo nhận diện được, giữ số đo, lựa chọn mục tiêu và mật khẩu đã lưu. Lịch sử V1 được tạo cho tài khoản demo mới để kiểm thử quyền xuất và xóa.

```sh
vendor/bin/pest
vendor/bin/pint --test
npm run lint
npm run types
npm run format:check
npm run build
```

Để kiểm tra responsive ở năm viewport bắt buộc, chạy app với dữ liệu demo rồi dùng `npx playwright test`. Bộ kiểm tra mặc định dùng Edge và URL `http://127.0.0.1:8125`. Có thể đặt `CALO_BROWSER_URL` và `CALO_BROWSER_CHANNEL` theo môi trường. Đặt `CALO_CAPTURE=after` nếu cần lưu ảnh vào `docs/screenshots`.

Pest mặc định dùng SQLite trong bộ nhớ. Để thử MySQL, tạo **schema trống, dùng riêng cho kiểm thử** và đặt `FITDAILY_TEST_MYSQL_DATABASE=fitdaily_test` trước khi chạy Pest. Bộ kiểm thử chạy lại migration trên schema test. Dùng `$env:FITDAILY_TEST_MYSQL_DATABASE='fitdaily_test'` trong PowerShell.

## Triển khai

Cấu hình MySQL, SMTP, HTTPS, document root là `public/`, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` và lưu khóa ứng dụng an toàn. Build frontend và publish tài nguyên Filament trước khi mở lưu lượng. Dùng tài khoản MySQL riêng. Trên VPS, giám sát worker queue và chạy `php artisan schedule:run` mỗi phút. Trên cPanel, kiểm tra CLI PHP và quyền chạy worker trước khi bật máy quét. Quy trình sao lưu và các kiểm tra trước production nằm trong [docs/SECURITY.md](docs/SECURITY.md).

Xem sơ đồ luồng và ranh giới module trong [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).
