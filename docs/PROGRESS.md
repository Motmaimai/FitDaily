# Tiến độ

## Phase 0

- Repository ban đầu chỉ có metadata Git. Đã thêm Laravel 12, Inertia, Tailwind, React/TypeScript và bộ tài liệu.
- Phát triển dùng SQLite. Composer khóa dependency theo PHP 8.3. Môi trường thực thi đã kiểm tra dùng PHP 8.4 và Node 22. MySQL/MariaDB vẫn cần kiểm thử riêng.
- Context Mode có công cụ chẩn đoán nhưng phiên bản Node và độ tin cậy của hook chưa đáp ứng. Dùng tìm kiếm và đọc giới hạn.

## Phase 1 đang triển khai

- Fortify cho đăng ký, đăng nhập, đăng xuất, xác thực email và đặt lại mật khẩu. Có onboarding năm bước với bản nháp được mã hóa, tổng quan, sửa chỉ số cơ bản, xuất JSON, xóa tài khoản và khung Filament.
- `app/Domain/Nutrition` chứa BMI, BMR, TDEE và đánh giá sơ bộ tính khả thi của mục tiêu. Màn hình `/muc-tieu` dùng hồ sơ cá nhân để ước tính mức phù hợp của thời hạn. Bộ tính chặn mục tiêu quá gấp và chuyển sang hướng dẫn cá nhân khi không đủ điều kiện.
- Pest đã chạy 12 bài với 128 assertions. Đã kiểm tra xác thực, hồ sơ, bản nháp, cách ly dữ liệu, quyền admin, mã hóa, xóa tài khoản và ca công thức yêu cầu. Migration SQLite, Composer validation, Pint, ESLint, TypeScript, Prettier và Vite build đã chạy thành công.
- Trình duyệt trong ứng dụng báo timeout khi mở localhost. Chưa kiểm tra thao tác giao diện, console hoặc hiển thị trên thiết bị di động.
- Còn avatar và đơn vị ngoài hệ mét, quản lý tài khoản đầy đủ, vòng đời và lịch sử mục tiêu, macro, chuẩn BMI có thể cấu hình và bộ phân quyền quản trị chi tiết. Các giới hạn nội bộ của bộ ước tính mục tiêu cần được thẩm định trước production.

## Phase 2 · Kho món và nhật ký

- Kho món công khai, tìm theo tên tiếng Việt bỏ dấu và mã vạch. Filament hỗ trợ chỉnh sửa món và khẩu phần. Seeder tạo 18 nhóm món. CLI nhập CSV từ nguồn được phép tái sử dụng ở trạng thái bản nháp.
- Nhật ký thêm món thủ công hoặc từ catalog, sửa khẩu phần, sao chép ngày trước, xác nhận ngày và giữ dinh dưỡng lịch sử dưới dạng snapshot mã hóa.
- Còn bộ dữ liệu 100–200 món có quyền sử dụng, bí danh, món yêu thích và bộ lọc nâng cao. Danh mục FAO liệt kê Bảng thành phần thực phẩm Việt Nam. Cần xác minh điều khoản tái sử dụng bản dữ liệu trước khi nhập. [FAO/INFOODS](https://www.fao.org/food-composition/tables-and-databases/16/en)

## Phase 3 · AI Scanner

- Upload có xem trước, đồng ý gửi từng ảnh, chuẩn hóa ảnh, queue, OpenAI/Gemini adapters, kết quả nhiều món, đối chiếu catalog và xác nhận có thể chỉnh sửa. Khi gặp lỗi có đường dẫn nhập tay.
- Có idempotency, rate limit, quota theo gói và ghi token. Xóa dữ liệu ảnh tạm sau khi xử lý hoặc hết hạn. Đã kiểm tra qua HTTP fake, chưa xác minh với key và model thật. Còn theo dõi chi phí, cache ảnh theo nội dung và thống kê vận hành.

## Phase 4 · Thực đơn

- Tạo thực đơn 1–14 ngày theo nhu cầu duy trì, với phân bổ 1–4 bữa. Lọc công thức theo thông tin dị ứng, chế độ ăn và món loại trừ. Chặn tạo khi chưa biết cách xử lý dị ứng khai báo. Xếp hạng có seed, đổi từng món, xem công thức, ghi món vào nhật ký và gom nguyên liệu mua sắm.
- Cần kho công thức phù hợp để tạo thực đơn. Còn macro mục tiêu, khóa món, đổi toàn ngày, giao diện phản hồi và quy tắc chi phí/thời gian nâng cao.

## Phase 5 · Theo dõi, báo cáo và nhắc nhở

- Ghi cân nặng, vòng eo, vận động, nước và sự kiện phục hồi. Báo cáo 7/30 ngày dùng nhật ký đã xác nhận có đủ dữ liệu. Có biểu đồ cân nặng và nhắc nhật ký trong ứng dụng theo múi giờ, chống gửi trùng.
- Báo cáo 30 ngày xác định khi dữ liệu đủ dài để người dùng xem xét lại tiến độ. Còn lịch sử đề xuất + xác nhận điều chỉnh mục tiêu, thông báo email theo nhóm, quiet hours và báo cáo nâng cao.

## Phase 6 · PWA và vận hành

- Manifest, icon, service worker chỉ cache trang ngoại tuyến công khai và điều hướng di động. MySQL là DB mặc định. Schema `fitdaily` chạy MySQL 8.4.2. Giữ nguyên file SQLite cũ để bảo toàn dữ liệu.
- Đã có hướng dẫn queue, scheduler, sao lưu và phục hồi. Cần kiểm tra cài PWA/camera trên thiết bị thật, đánh giá accessibility và tải, diễn tập phục hồi và thẩm định quyền riêng tư trước production.

## Phase 7 · Mở rộng thương mại

- Gói Free/Premium có quyền và quota ở tầng máy chủ, cấp gói qua CLI. Có CSV theo quyền, đọc mã vạch từ ảnh trên thiết bị hỗ trợ và trợ lý dinh dưỡng theo chủ đề. AI Coach chỉ chọn từ nội dung đã duyệt, gửi số ngày đã xác nhận nhật ký nếu người dùng đồng ý riêng.
- Còn checkout VietQR, giao dịch thanh toán, tích hợp thiết bị sức khỏe/đồng bộ, PDF và trợ lý hội thoại tự do.

## Kiểm tra bản triển khai Phase 2–7

- Tất cả migration đã chạy trên `fitdaily` ở MySQL 8.4.2. Pest chạy 25 bài, 321 assertions trên schema kiểm thử MySQL độc lập và có cùng kết quả trên SQLite bộ nhớ.
- Đã chạy Pint, ESLint, TypeScript, Prettier, Vite build và kiểm tra cú pháp service worker. Smoke test HTTP trả 200 cho landing, kho món, đăng nhập, trang đăng nhập quản trị và tài nguyên PWA.
- Context Mode không cung cấp công cụ tìm kiếm hoặc batch trong phiên làm việc này. Đã dùng `rg` và đọc giới hạn theo module.

## Redesign · Calo Mỗi Ngày

- Đổi tên hiển thị, nhận diện SVG, PWA, trang lỗi, nội dung email mặc định, token Tailwind và typography tiếng Việt. Giữ schema, routes đang dùng, cookie phiên và tiền tố dữ liệu nội bộ. Các thay đổi chỉ giới hạn trong repository và cấu hình hiển thị của môi trường local.
- Dashboard dùng nhật ký, cân nặng, hoạt động, nước và thực đơn hiện có. Có thanh bên desktop thu gọn, menu mobile và thanh tab, bộ chọn kỳ cho biểu đồ, nhóm bữa ăn và dialog xác nhận xóa món.
- Trang chủ và xác thực có bố cục riêng, ảnh bún thịt nướng minh họa, công cụ công khai, FAQ và footer. Có canonical, noindex trang cá nhân, Open Graph, Twitter Card, sitemap và JSON-LD trang chủ.
- Đồng bộ layout và màu cho scanner, thực đơn, kho món, onboarding, hồ sơ, mục tiêu và báo cáo. Chưa có dữ liệu sẵn để vẽ tiến độ mục tiêu dự kiến so với thực tế, ảnh riêng cho mỗi món hoặc luồng xem trước món đổi.
- Playwright qua 1440×900, 1280×800, 768×1024, 390×844 và 360×800. Dashboard còn kiểm tra 320, 375, 414, 430, 1024 và 1920 px. Các kiểm tra có đăng nhập demo, kiểm tra tràn ngang, lỗi JavaScript, điều hướng và thao tác mở/đóng xác nhận xóa. Ảnh sau redesign đủ năm kích thước ở `docs/screenshots`. Lượt chụp trước redesign thiếu dashboard ở 1440 px do máy chủ cục bộ chạy quá thời gian.
- Pest đạt 27 bài với 356 assertions trên schema MySQL thử nghiệm riêng. Pint, TypeScript, ESLint, Prettier, Vite build và kiểm tra cú pháp service worker đạt.
- Chưa xác minh camera, bàn phím mobile và PWA trên thiết bị thật hoặc index trên tên miền production. Các luồng AI có sử dụng provider thật vẫn cần kiểm thử riêng.

## Chuyển đổi thành trợ lý dinh dưỡng

- Migration cộng thêm đã chạy trên MySQL để lưu hành trình, check-in và lịch sử điều chỉnh. Hành trình có snapshot mã hóa, quy tắc có phiên bản, xem trước và xác nhận trước khi có hiệu lực. Một tài khoản có tối đa một hành trình đang hoạt động.
- Bộ tạo thực đơn dùng mức tham chiếu của hành trình, xét chất dinh dưỡng đã biết khi xếp hạng, tránh lặp liên tiếp nếu có món thay thế và yêu cầu xác minh lại sau khi sửa công thức.
- **Hôm nay** ưu tiên món, khẩu phần thật và check-in. Chỉ số vẫn mở được ở phần chi tiết. Check-in không bắt buộc cân. Nửa phần hoặc số phần khác tạo bản ghi từ snapshot và chống ghi trùng.
- Mục điều chỉnh so sánh hai tuần dữ liệu, kiểm tra tình trạng thiếu dữ liệu, đói hay mệt, và lưu đề xuất thay đổi thời hạn để người dùng duyệt. Năng lượng hiện tại được duy trì khi kéo dài.
- Playwright trên Edge đã qua 5 viewport yêu cầu, đăng nhập demo, mở màn hình Hôm nay, Hành trình và kiểm tra mở/đóng hộp thoại check-in. Vite build, TypeScript, ESLint và Prettier đạt.
- Pest trên schema MySQL kiểm thử đạt 30 bài với 404 assertions. Pint đạt.
- Còn onboarding bảy bước liền mạch, công thức nhiều món trong một bữa, xem trước món thay thế, sở thích và món quen, scheduler đánh giá, điều chỉnh năng lượng, quản trị phiên bản quy tắc và thẩm định chuyên môn trước production.

## V2 · Gợi ý theo thể trạng

- Ngừng route và giao diện ghi tiêu thụ, xác nhận bữa, quét ảnh, nước và check-in. Đã ngừng lệnh nhắc ghi nhật ký. Job quét còn tồn không gửi ảnh. Giữ các bảng cũ và quyền xuất/xóa dữ liệu.
- Thêm phiên bản hồ sơ mã hóa, lịch sử thể trạng, chỉnh sở thích và dị ứng, món yêu thích và bộ sưu tập. Dashboard gợi ý món và bữa theo hồ sơ mới nhất. Khi chạm mốc cân nặng, gợi ý dùng mức duy trì tham khảo và để người dùng xác nhận mục tiêu.
- Gợi ý dùng catalogue, nguồn đã duyệt, công thức, thành phần và seed theo ngày. Cache thay khóa nếu hồ sơ, món yêu thích hoặc ứng viên thay đổi. Đã migrate trên MySQL cục bộ.
- Giữ đăng nhập, Filament, quyền lợi hiện có và CSV lưu trữ. Còn mẫu thực đơn nhiều món và theo ngữ cảnh, hạ tầng nhập ảnh món, chỉ số phân tích gợi ý, bộ nội dung SEO và chiến lược gói V2 sau khi rà các gói đã bán.
- Pest đạt 23 bài với 299 assertions trên MySQL riêng. Playwright Edge đạt 6 viewport gồm 1920×1080, 1440×900, 1280×800, 768×1024, 390×844 và 360×800. Pint, TypeScript, ESLint, kiểm tra format và Vite build đã chạy thành công.

## Đơn giản hóa sản phẩm

- Đăng ký ba bước và lưu hồ sơ trong cùng giao dịch MySQL, mở trang chủ ngay sau khi tạo tài khoản.
- Mục tiêu dinh dưỡng nằm ngay trên trang chủ. Giữ dữ liệu lộ trình và thực đơn cũ cho lưu trữ và quyền xuất hiện có.
- Kho món công khai hỗ trợ nhóm bữa, tìm theo nguyên liệu, ảnh, công thức, sản phẩm tiếp thị và SEO bằng Blade. Nhập hàng loạt bằng CSV có xem trước, sau đó duyệt bản nháp trên Filament.
- Thống kê lưu số đếm tổng hợp theo món hoặc sản phẩm. Tìm kiếm chỉ đếm khi khớp tên món đã xuất bản. Các truy vấn khác không được ghi vào bảng thống kê.
- Giữ giá, thời hạn, quyền trợ lý đang cấp và quyền xuất CSV cũ. Khi rà soát gói trong tương lai, có thể cân nhắc bộ sưu tập món nâng cao hoặc tùy chọn khẩu phần, sau khi đối chiếu cam kết của từng gói đã bán.
- Hai migration bổ sung đã chạy trên MySQL cục bộ. Pest đạt 25 bài và 376 assertions trên cả MySQL kiểm thử riêng và SQLite. Playwright Edge đạt 7 bài gồm 6 viewport và luồng đăng ký ba bước trên mobile.

## Dữ liệu demo và hồ sơ cần hướng dẫn riêng

- Trang chủ hiển thị món tham khảo theo bữa và khẩu phần chuẩn của công thức nếu hồ sơ chưa thể nhận mức năng lượng cá nhân. Chế độ ăn và dị ứng đã khai báo vẫn được áp dụng khi lọc các món tham khảo.
- MySQL cục bộ đã có 24 món và 10 hồ sơ demo, gồm các ca ăn chay, dị ứng đậu phộng, Premium và cần hướng dẫn riêng.

## Premium SaaS UI/UX

- Giao diện olive, sidebar gọn, thanh menu mobile có Món yêu thích và dialog lọc món. Trang chủ ưu tiên năng lượng, món thay thế có ảnh và kcal mỗi phần.
- Hồ sơ mở ở tổng quan, chỉnh sửa qua chế độ riêng. Món yêu thích hỗ trợ lọc và sắp xếp. Trang gói hiển thị gói thực tế và ngày hết hạn khi có dữ liệu.
- Kho xác minh trên production loại trừ slug demo. Chưa có trường giá, chu kỳ thanh toán hay lịch sử giao dịch để trình bày trong trang gói.
- Frontend chỉnh trực tiếp `AppLayout.tsx`, `FoodPhoto.tsx`, `AccountActions.tsx`, `Dashboard.tsx`, `Catalog.tsx`, `HealthProfile.tsx`, `Plans.tsx` và `app.css`. Trang công khai, xác thực, công cụ năng lượng và lịch sử nhận hệ màu và kiểu thành phần dùng chung.
- Laravel thay đổi phần chiếu dữ liệu tại `FoodCatalogController.php`, `HealthProfileController.php`, `SubscriptionController.php` và `HandleInertiaRequests.php`. `Food.php` chặn demo trong scope xuất bản production. Màu nhận diện cập nhật trong `AdminPanelProvider.php`, Blade, manifest và SVG.
- Kiểm thử cập nhật trong `responsive.spec.ts`, `DashboardPresentationTest.php` và `FoodPublicationTest.php`. Không có migration mới.
## Thực đơn tuần và lịch sử bữa ăn

- Dashboard có lịch thực đơn thứ Hai–Chủ nhật, lựa chọn xem từng ngày và bảng cả tuần. Thẻ món dùng ảnh nhỏ. Lịch sử thể trạng 30 ngày dùng cùng nguồn và biểu đồ với trang lịch sử chi tiết.
- Người dùng xác nhận hoặc bỏ xác nhận bữa đã qua và hôm nay trong tuần hiện tại. Mỗi ngày có tối đa một món xác nhận trên mỗi bữa. Dashboard hiển thị lịch sử theo tuần, tháng hoặc năm và phân trang.
- Tái sử dụng bảng MySQL và snapshot mã hóa hiện có. Dữ liệu xác nhận mới dùng tiền tố `weekly-confirm:` để phân biệt lịch sử V1. Không thêm migration.
