# Kiến trúc

```mermaid
flowchart LR
    React["React / Inertia"] --> Web["Route và middleware Laravel"]
    Web --> Request["FormRequest"]
    Request --> Controller
    Controller --> Domain["Domain service / DTO"]
    Controller --> Eloquent
    Eloquent --> DB["SQLite cục bộ / MySQL hoặc MariaDB triển khai"]
    Admin["Filament /admin"] --> Access["Kiểm tra email và quyền quản trị"]
```

Calo Mỗi Ngày dùng Modular Monolith. Domain Nutrition chứa công thức độc lập framework. Identity dùng Fortify. Tính năng mới vào cùng ứng dụng Laravel, với queue cho tác vụ AI và báo cáo nặng khi triển khai. Chỉ mở module quản trị khi đã có ranh giới truy cập tương ứng.

Giao diện tiếng Việt dùng tông xanh emerald, nền trắng ngà, chữ slate, bố cục mobile-first, trạng thái gửi form và phản hồi validation. Các trang hiện hành dùng thành phần Tailwind chung cho input và nút chính.
