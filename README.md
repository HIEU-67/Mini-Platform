# Mini-Platform Thương mại Đơn hàng Đa Bước

Ứng dụng thương mại điện tử gọn nhẹ xây dựng bằng **PHP 8+ thuần (PDO)** và **MySQL (XAMPP)** theo mô hình **MVC**, tập trung vào quy trình đặt hàng đa bước an toàn Transaction và theo dõi trạng thái đơn hàng trực quan.

---

## Tính năng chính

- **Phân quyền cơ bản (`customer` / `admin`)**: Đăng nhập, đăng ký khách hàng, đăng xuất có bảo vệ CSRF & Session regeneration.
- **Sản phẩm & Giỏ hàng Session**: Duyệt danh sách sản phẩm, tìm kiếm theo từ khóa, xem chi tiết tồn kho và quản lý giỏ hàng trong `$_SESSION['cart']`.
- **Checkout Wizard 3 bước**:
  1. **Bước 1**: Nhập thông tin giao hàng (`customer_name`, `customer_phone`, `shipping_address`, `note`).
  2. **Bước 2**: Chọn phương thức thanh toán (`cod`, `bank_transfer`, `e_wallet`).
  3. **Bước 3**: Xem lại toàn bộ đơn & Đặt hàng — thực thi trong **PDO Transaction** (khóa dòng sản phẩm, kiểm tra tồn kho, trừ `stock_qty`, tạo `orders`, `order_items` và ghi log đầu tiên `pending` vào `order_status_logs`).
- **Theo dõi đơn hàng (Stepper trực quan)**: Hiển thị thanh tiến trình qua 5 mốc `pending` → `confirmed` → `packing` → `shipping` → `completed` (hoặc `cancelled`) kèm lịch sử chuyển bước chi tiết.
- **Quản trị đơn hàng (Admin)**: Lọc đơn theo trạng thái, chuyển bước kế tiếp hợp lệ, tự động ghi `order_status_logs`; **nếu hủy đơn trước bước `shipping` (`pending`, `confirmed`, `packing`) sẽ tự động hoàn lại `stock_qty` vào kho**.

---

## Cấu trúc thư mục

```text
Mini-Platform/
├── config/
│   ├── constants.php        # Trạng thái đơn hàng, stepper, phương thức thanh toán
│   └── database.php         # Kết nối PDO tới MySQL XAMPP
├── database/
│   ├── schema.sql           # Tạo CSDL mini_ecommerce_db và 5 bảng
│   └── seed.sql             # 1 Admin, 1 Customer, 6 sản phẩm, 2 đơn mẫu
├── app/
│   ├── Controllers/         # Auth, Product, Cart, Checkout, Order, AdminOrder
│   ├── Models/              # User, Product, Order, OrderStatusLog
│   └── Helpers/             # Auth, Csrf, Flash, View
├── views/                   # Giao diện layouts, auth, products, checkout, orders, admin
├── public/
│   ├── index.php            # Front Controller
│   ├── .htaccess            # Rewrite URL cho Apache XAMPP
│   └── assets/              # CSS, JS, SVG sản phẩm
├── tests/                   # Bộ test tự động E2E & Integration (32 test cases)
├── .gitignore
└── README.md
```

---

## Tài khoản mẫu (trong `database/seed.sql`)

| Vai trò | Email | Mật khẩu |
| :--- | :--- | :--- |
| **Admin** | `admin@miniplatform.local` | `Admin@123` |
| **Customer** | `customer@miniplatform.local` | `Customer@123` |

---

## Hướng dẫn cài đặt & chạy trên XAMPP

### Bước 1: Khởi động XAMPP
1. Mở **XAMPP Control Panel**.
2. Nhấn **Start** cho cả **Apache** và **MySQL**.

### Bước 2: Import cơ sở dữ liệu vào phpMyAdmin
1. Mở trình duyệt và truy cập: `http://localhost/phpmyadmin`
2. Chọn tab **Import** (Nhập) ở thanh menu trên cùng:
   - Import file **`database/schema.sql`** trước để tạo database `mini_ecommerce_db` cùng 5 bảng (`users`, `products`, `orders`, `order_items`, `order_status_logs`).
   - Sau đó import tiếp file **`database/seed.sql`** để nạp dữ liệu mẫu.

> **Lưu ý cấu hình DB**: Mặc định `config/database.php` dùng `host = 127.0.0.1`, `port = 3306`, `dbname = mini_ecommerce_db`, `username = root`, `password = ""`. Nếu MySQL của bạn có mật khẩu khác, hãy tạo file `config/database.local.php` (đã nằm trong `.gitignore`):
> ```php
> <?php
> return [
>     'username' => 'root',
>     'password' => 'mat_khau_cua_ban',
> ];
> ```

### Bước 3: Chạy dự án

**Cách A — Chạy qua Apache XAMPP (khuyên dùng):**
- Đặt hoặc copy thư mục `Mini-Platform` vào `C:\xampp\htdocs\Mini-Platform` (hoặc cấu hình VirtualHost trỏ tới `c:\DuAn\Mini-Platform\public`).
- Truy cập trình duyệt: `http://localhost/Mini-Platform/public/`

**Cách B — Chạy nhanh bằng PHP Built-in Server (từ thư mục `Mini-Platform`):**
```powershell
php -S localhost:8000 -t public
```
Sau đó mở trình duyệt tại: `http://localhost:8000`

---

## Kiểm thử tự động (Automated E2E Test Suite — nhánh `test/automated-e2e-suite`)

Dự án tích hợp bộ kiểm thử tự động thuần PHP 8+ (không cần cài Composer/PHPUnit) phủ 5 nhóm kịch bản (32 test cases): cú pháp & cấu trúc PHP, kết nối & schema `mini_ecommerce_db`, xác thực/phân quyền/IDOR/CSRF/Session cookie, giỏ hàng & Checkout Wizard 3 bước (PDO Transaction), và Order State Machine kèm hủy đơn hoàn kho.

### Điều kiện môi trường
- **PHP 8+ CLI** có sẵn các extension mặc định của XAMPP (`pdo_mysql`, `curl`, `mbstring`).
- Đã khởi động **Apache** và **MySQL** trên **XAMPP Control Panel**.
- Đã import `database/schema.sql` và `database/seed.sql` vào database `mini_ecommerce_db`.

### Lệnh chạy toàn bộ bộ test
Từ thư mục gốc của dự án (`Mini-Platform`), chạy:
```powershell
php tests/run_all.php
```

### Cơ chế cô lập & an toàn dữ liệu
- Database chính **`mini_ecommerce_db`** chỉ được truy vấn ở chế độ **chỉ đọc (read-only)** để xác minh kết nối/schema và chụp ảnh trạng thái trước–sau khi chạy test.
- Toàn bộ kịch bản E2E ghi dữ liệu tự động khởi tạo một **database tạm riêng biệt** (`mini_ecommerce_test_<random>`) từ `database/schema.sql` + `database/seed.sql` và chạy một PHP Built-in Server cục bộ sử dụng router `tests/e2e_router.php` (tiêm kết nối DB test qua `Database::setConnection()`).
- Khi kết thúc (kể cả khi có lỗi), hook dọn dẹp tự động tắt server tạm và thực thi `DROP DATABASE IF EXISTS mini_ecommerce_test_<random>`, đảm bảo **không làm hỏng hoặc thay đổi dữ liệu mẫu trong `mini_ecommerce_db`**.

---

## Quy trình Git cho nhánh `test/automated-e2e-suite`

Remote repository: `https://github.com/HIEU-67/Mini-Platform.git`

```powershell
# 1. Kiểm tra nhánh hiện tại và danh sách file thay đổi
git branch --show-current
git status

# 2. Thêm các file hợp lệ vào staging (tránh file tạm/nhạy cảm như config/database.local.php)
git add README.md public/index.php app/Controllers/CheckoutController.php tests/

# 3. Tạo commit trên nhánh test/automated-e2e-suite
git commit -m "test: add automated E2E test suite and fix session/checkout issues"

# 4. Đẩy nhánh mới lên remote origin (giữ nguyên nhánh main)
git push -u origin test/automated-e2e-suite
```
