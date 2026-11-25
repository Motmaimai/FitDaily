# Bộ tính dinh dưỡng

## Hành trình `adult-conservative-v1`

Tái sử dụng BMI, Mifflin–St Jeor và TDEE của hồ sơ. Bản xem trước áp dụng mức tham chiếu duy trì, hoặc chênh lệch quy ước −200/+150 kcal cho mục tiêu giảm/tăng đã chọn, với giới hạn triển khai và kiểm tra hồ sơ cần hướng dẫn riêng. Chặn trường hợp BMI hiện tại hoặc mục tiêu dưới 18,5, mức tham chiếu vượt giới hạn, hoặc thời hạn tham khảo vượt 365 ngày. Thời hạn dùng mô hình tĩnh để chọn mốc rà lại. Nó không dự báo chính xác cân nặng hay cam kết ngày đạt đích. [NIDDK Body Weight Planner](https://www.niddk.nih.gov/health-information/weight-management/body-weight-planner) · [CDC Healthy Weight and Growth](https://www.cdc.gov/healthy-weight-growth/losing-weight/)

Mốc xếp hạng món dùng 20% năng lượng từ đạm, 50% từ carbohydrate, 30% từ fat và 14 g chất xơ trên 1.000 kcal. Đây là tham số thiết kế để xếp hạng công thức đã xác minh, không phải đơn dinh dưỡng cá nhân. Giá trị được ghi theo phiên bản và giữ trong snapshot. [USDA Dietary Reference Intakes](https://www.nal.usda.gov/human-nutrition-and-food-safety/dri-calculator) · [USDA FoodData Central](https://fdc.nal.usda.gov/faq/)

BMI = kg / m². BMR dùng phương trình Mifflin–St Jeor. Hệ số vận động trong brief lần lượt là 1,2 / 1,375 / 1,55 / 1,725 / 1,9. TDEE bằng BMR nhân hệ số này. [Nghiên cứu Mifflin–St Jeor](https://pubmed.ncbi.nlm.nih.gov/2305711/)

Nam 26 tuổi, 165 cm, 67,5 kg, ít vận động cho BMI khoảng 24,79, BMR 1.581,25 và TDEE 1.897,50 kcal/ngày. Từ 25/11/2026 đến 01/01/2027 có 37 ngày. Mức thay đổi theo mô hình tĩnh 7.700 kcal/kg vượt giới hạn nội bộ ±500 kcal/ngày và đưa năng lượng dưới BMR ước tính. Các giới hạn này là điều kiện chặn trong phần mềm, chưa phải quy tắc lâm sàng được duyệt.

Khi BMI ước tính tại cân nặng mục tiêu dưới 18,5, hệ thống chuyển sang hướng dẫn cá nhân. Cần thẩm định bộ ngưỡng và versioning trước khi đưa mục tiêu macro, chất xơ, nước hoặc phân loại BMI vào kế hoạch trưởng thành. Ngưỡng bổ sung cho châu Á cần phân biệt với phân loại BMI quốc tế. [WHO Expert Consultation](https://pubmed.ncbi.nlm.nih.gov/14726171/)
