# Báo Cáo Đánh Giá Mã Nguồn: Mini-Platform Thương Mại Đơn Hàng Đa Bước

> [!NOTE]
> Báo cáo này đã được **đối chiếu và cập nhật lại** theo mã nguồn thực tế trên nhánh **`main`** tại commit **`ab1c6e2`** (sau khi merge **PR #1 `test/automated-e2e-suite`** và **PR #2 `vanhieu`**). Quá trình cập nhật này không chỉnh sửa bất kỳ file mã nguồn ứng dụng nào.

---

## Tổng Quan Lịch Sử Merge Trên `main` & Đánh Giá Nhanh

### Các nhánh/commit đã được merge vào `main`
| Commit trên `main` | Nguồn merge | Nội dung chính đã tích hợp |
| :--- | :--- | :--- |
| `95963b3` | `main` (Initial) | Phiên bản gốc MVC PHP 8+ thuần + MySQL XAMPP (5 bảng, Checkout 3 bước, State Machine, PDO Transaction). |
| `4e61d82` (từ `ba6d6b9`) | **PR #1** `test/automated-e2e-suite` | Thêm bộ test tự động E2E & Integration (`tests/`, 32 test cases cô lập DB tạm); vá lỗi bảo mật Session Cookie (`HttpOnly`, `SameSite=Lax`, `Secure`, `use_strict_mode`); vá lỗi bypass validation Checkout Bước 1; cập nhật [README.md](README.md). |
| `ab1c6e2` (từ `b043261`) | **PR #2** `vanhieu` | Chặn triệt để role `admin` sử dụng giỏ hàng và đặt đơn hàng ở cả tầng giao diện (Views) lẫn tầng xử lý (Controllers + `Auth`); bổ sung 2 test case E2E (`T3.10`, `T3.11`), nâng tổng số test lên **34 test cases (34/34 PASS)**. |

### Đánh giá tổng thể hiện tại
Dự án có nền tảng **vững, sạch và đã được kiểm chứng bằng bộ test tự động 34/34 PASS**: áp dụng đồng nhất `declare(strict_types=1)`, dùng Prepared Statements nguyên bản (`ATTR_EMULATE_PREPARES => false`), có bảo vệ CSRF trên toàn bộ route `POST`, cờ bảo mật Session cookie an toàn, `PDO Transaction` kèm `SELECT ... FOR UPDATE` theo thứ tự khóa xác định (`ksort`), phân quyền chặt chẽ hai chiều (chặn `customer` vào khu vực quản trị và chặn `admin` dùng giỏ hàng/checkout).

Sau 2 lần merge, số lượng vấn đề mức độ **Cao** đã giảm từ **6 xuống còn 4 mục tồn đọng** (lỗi Routing 404 từ `/Mini-Platform/`, rò rỉ thông báo lỗi DB/SQL & thiếu Global Exception Handler, race condition double-advance ở Admin, và chặn truy cập trực tiếp thư mục nội bộ dưới `htdocs`).

---

## Bảng Tổng Hợp Các Vấn Đề Đã Khắc Phục (Resolved)

| Hạng mục / Lỗi trước đây | Trạng thái | Nhánh / Commit | Vị trí & Cách xử lý hiện tại trên `main` |
| :--- | :---: | :--- | :--- |
| **Bypass validation Checkout Bước 1** (lưu session trước khi validate, bỏ sót SĐT & địa chỉ) | **Đã khắc phục (Resolved)** | PR #1 (`4e61d82` / `ba6d6b9`) | [CheckoutController.php](app/Controllers/CheckoutController.php#L32-L162): Thêm `hasValidShipping(?array)`, chỉ ghi `$_SESSION['checkout']['shipping']` sau khi kiểm tra đủ `customer_name`, `customer_phone`, `shipping_address`; lưu tạm dữ liệu lỗi vào `$_SESSION['_old_checkout_shipping']` và `unset($_SESSION['checkout']['shipping'])` nếu không hợp lệ; kiểm tra đủ 3 trường ở `step2()`, `step3()`, `placeOrder()`. Đã khóa regression bằng test `T4.4`. |
| **Session Cookie thiếu cờ bảo mật** (`HttpOnly`, `SameSite`, `Secure`, `use_strict_mode`) | **Đã khắc phục (Resolved)** | PR #1 (`4e61d82` / `ba6d6b9`) | [public/index.php](public/index.php#L5-L22): Bật `session.use_strict_mode = 1`, `session.use_only_cookies = 1` và cấu hình `session_set_cookie_params` với `httponly => true`, `samesite => 'Lax'`, `secure => $isHttps` trước `session_start()`. Đã xác minh bằng test `T3.9`. |
| **Phân quyền chặn `admin` dùng Giỏ hàng & Đặt hàng** (UI & Controller) | **Đã triển khai (Resolved)** | PR #2 (`ab1c6e2` / `b043261`) | UI: [header.php](views/layouts/header.php#L1-L54), [products/index.php](views/products/index.php#L1-L77), [products/show.php](views/products/show.php#L5-L56) ẩn giỏ hàng, đơn của tôi và form mua hàng cho `admin`. Backend: [Auth.php](app/Helpers/Auth.php#L44-L80), [CartController.php](app/Controllers/CartController.php#L75-L192), [CheckoutController.php](app/Controllers/CheckoutController.php#L7-L154) chặn toàn bộ `GET`/`POST` qua `Auth::forbidAdminForShopping()`, xóa giỏ hàng tồn dư khi admin đăng nhập và redirect `/admin/orders`. Đã xác minh bằng test `T3.10`, `T3.11`. |
| **Đề xuất Bộ Kiểm Thử Tự Động (Automated Test Suite)** | **Đã triển khai (Resolved)** | PR #1 (`4e61d82`) & PR #2 (`ab1c6e2`) | Thư mục [tests/](tests/run_all.php) (11 file thuần PHP, 5 nhóm test, **34 test cases PASS**), chạy cô lập trên DB tạm `mini_ecommerce_test_<random>` và tự động `DROP DATABASE`, bảo toàn 100% `mini_ecommerce_db`. |

---

## 1. Kiến Trúc & Cấu Trúc Thư Mục

### 1.1. Mức độ tổ chức giữa các lớp
Cấu trúc thư mục MVC gọn gàng, nay đã bổ sung hoàn chỉnh lớp kiểm thử tự động `tests/` tách biệt với mã nguồn ứng dụng:

| Lớp | Thư mục / File tiêu biểu | Đánh giá |
| :--- | :--- | :--- |
| **Cấu hình** | [constants.php](config/constants.php), [database.php](config/database.php) | Tốt. Tách hằng số trạng thái/thanh toán khỏi kết nối DB; có cơ chế override `config/database.local.php` (trong [.gitignore](.gitignore)) và `Database::setConnection(?PDO)` đã được tận dụng hiệu quả trong bộ test E2E. |
| **CSDL** | [schema.sql](database/schema.sql), [seed.sql](database/seed.sql) | Rõ ràng, tách riêng DDL và dữ liệu mẫu. |
| **Controllers** | [app/Controllers/](app/Controllers/) (6 file) | Phân chia đúng miền nghiệp vụ (`Auth`, `Product`, `Cart`, `Checkout`, `Order`, `AdminOrder`), có lớp bảo vệ vai trò đồng bộ. |
| **Models** | [app/Models/](app/Models/) (4 file) | Đóng gói truy vấn SQL và logic Transaction sạch sẽ; toàn bộ dùng phương thức `static`. |
| **Helpers** | [app/Helpers/](app/Helpers/) (`Auth`, `Csrf`, `Flash`, `View`) | Nhỏ gọn, đơn nhiệm; [Auth.php](app/Helpers/Auth.php) bổ sung `forbidAdminForShopping()` dùng chung cho Cart & Checkout. |
| **Views & Public** | [views/](views/), [public/](public/) | Tách layout, partial dùng chung ([_wizard_steps.php](views/checkout/_wizard_steps.php), [_stepper_and_logs.php](views/orders/_stepper_and_logs.php)) và tách biệt giao diện hiển thị theo role `admin` vs `customer`/khách. |
| **Kiểm thử tự động** | [tests/run_all.php](tests/run_all.php) + 5 suite trong `tests/suites/` | **Mới (PR #1 & #2).** Tự động dựng server thử nghiệm cục bộ (`ServerManager`, `e2e_router.php`) và DB tạm (`DbHelper`), không phụ thuộc thư viện ngoài. |

### 1.2. Luồng Routing từ Front Controller & Tách biệt Logic – Giao diện

```mermaid
flowchart LR
    Req["HTTP Request"] --> RootHT[".htaccess (root)"]
    RootHT -->|"Rewrite vào public/"| PubHT["public/.htaccess"]
    PubHT -->|"Không phải file/folder tĩnh"| FC["public/index.php<br/>(Session hardened + Router)"]
    FC -->|"Match static $routes (GET/POST)<br/>hoặc regex numeric GET"| Ctrl["Controller Action<br/>(Auth / Role Guards)"]
    Ctrl --> Model["Model (PDO / MySQL)"]
    Ctrl --> View["View::render()"]
    View --> Layout["header.php + view + footer.php"]
```

**Các điểm kiến trúc vẫn còn tồn đọng:**
1. **Lỗi 404 khi truy cập qua URL gốc `/Mini-Platform/...` thay vì `/Mini-Platform/public/...`**:
   - File [.htaccess](.htaccess#L1-L5) ở thư mục gốc rewrite nội bộ vào `public/`, khiến `View::baseUrl()` ([View.php](app/Helpers/View.php#L16-L25)) trả về `/Mini-Platform/public`, không khớp đầu chuỗi `REQUEST_URI = /Mini-Platform/...` tại [public/index.php](public/index.php#L53-L64) -> trả về 404.
2. **Trộn lẫn trách nhiệm giữa `CartController`, `CheckoutController` và `View`**:
   - [views/layouts/header.php](views/layouts/header.php#L4) và [CheckoutController.php](app/Controllers/CheckoutController.php#L12) vẫn gọi trực tiếp static methods của [CartController.php](app/Controllers/CartController.php#L7-L73). Nên tách thành `CartService` hoặc `app/Helpers/Cart.php`.
3. **Nạp file thủ công & chưa có Namespace**:
   - [public/index.php](public/index.php#L24-L45) nạp cứng 16 file `require_once` cho mọi request, chưa dùng `spl_autoload_register` và PHP `namespace`.
4. **Route sạch chưa được sử dụng đồng bộ & thiếu HTTP 405**:
   - [public/index.php](public/index.php#L105-L119) hỗ trợ `/products/1`, `/orders/1`, `/admin/orders/1`, nhưng các View và Redirect vẫn dùng query string `/products/show?id=1`; gửi sai phương thức HTTP trả `404` thay vì `405`.
5. **Thiếu Global Exception Handler**:
   - Chưa có `set_exception_handler` hay `try/catch` cấp cao ở [public/index.php](public/index.php).

---

## 2. Cơ Sở Dữ Liệu & Tính Toàn Vẹn Giao Dịch

### 2.1. Đánh giá Schema & Dữ liệu mẫu
- **Schema ([schema.sql](database/schema.sql))**: 5 bảng `InnoDB` / `utf8mb4_unicode_ci` với khóa ngoại và snapshot đơn hàng (`order_items`) hợp lý; đã được xác minh tự động qua suite `T2.1`–`T2.5`.
- **Điểm tồn đọng trong Schema**:
  - `order_status_logs.from_status` và `to_status` ([schema.sql](database/schema.sql#L102-L103)) vẫn dùng `VARCHAR(32)` thay vì `ENUM(...)`.
  - Thiếu `CHECK` constraints (`price >= 0`, `total_amount >= 0`, `unit_price >= 0`, `subtotal >= 0`, `quantity > 0`).
  - Thiếu **Composite Index** (`(user_id, created_at, id)` và `(status, created_at, id)`) trên bảng `orders`.
  - Các lệnh `DROP TABLE IF EXISTS` đầu [schema.sql](database/schema.sql#L16-L20) cần thận trọng nếu import nhầm vào môi trường có dữ liệu thật.

### 2.2. Đánh giá `PDO Transaction` (Đặt hàng & Hủy đơn hoàn kho)
- **Điểm mạnh đã được kiểm chứng E2E**:
  - `Order::createWithTransaction` ([Order.php](app/Models/Order.php#L18-L168)): khóa dòng `SELECT ... FOR UPDATE` theo thứ tự `ksort` chống deadlock, trừ kho 2 lớp kèm `rowCount() === 1`, rollback nguyên tử khi thiếu hàng (đã kiểm chứng bằng `T4.5`, `T4.6`).
  - `Order::cancelOrder` ([Order.php](app/Models/Order.php#L229-L287)): khóa dòng đơn hàng `FOR UPDATE`, hoàn kho theo `ORDER BY product_id ASC`, chặn double-cancel và chặn hủy từ bước `shipping` (đã kiểm chứng bằng `T5.4`–`T5.7`).
- **Rủi ro tồn đọng trong Transaction**:
  1. **Nguy cơ lỗi `VARCHAR(255)` khi hủy đơn kèm ghi chú dài trên MySQL Strict Mode**: [Order.php](app/Models/Order.php#L267-L269) nối thêm 27 ký tự `' (Đã hoàn tồn kho tự động)'` mà chưa cắt an toàn `$note`. Trên MariaDB 10.4.32 XAMPP (non-strict mặc định), test `T5.8` pass nhờ cắt ngầm, nhưng sẽ rollback trên MySQL 8+ bật `STRICT_TRANS_TABLES`.
  2. **Dùng `float` tính tiền VND**: [Order.php](app/Models/Order.php#L56-L86) nên chuyển sang `int` (PHP 64-bit) hoặc `bcmath`.
  3. **Chưa có cơ chế retry nếu trùng `order_code`** ([Order.php](app/Models/Order.php#L89)) và chưa kiểm tra `rowCount() === 1` ở vòng lặp hoàn kho ([Order.php](app/Models/Order.php#L260-L265)).

---

## 3. Luồng Đơn Hàng Đa Bước (Order State Machine)

```mermaid
stateDiagram-v2
    [*] --> pending : Customer đặt hàng (Trừ kho)
    pending --> confirmed : Admin xác nhận
    confirmed --> packing : Admin đóng gói
    packing --> shipping : Admin giao vận chuyển
    shipping --> completed : Admin hoàn tất

    pending --> cancelled : Admin hủy (Hoàn kho)
    confirmed --> cancelled : Admin hủy (Hoàn kho)
    packing --> cancelled : Admin hủy (Hoàn kho)

    completed --> [*]
    cancelled --> [*]
```

### 3.1. Phía Khách hàng: Checkout Wizard 3 bước & Tracking Stepper
- **Checkout Wizard ([CheckoutController.php](app/Controllers/CheckoutController.php))**:
  - **[Đã khắc phục — PR #1 `4e61d82`]**: Lỗi nhảy cóc Bước 1 để tạo đơn thiếu SĐT/địa chỉ đã được chặn triệt để bằng `hasValidShipping()` và không ghi dữ liệu chưa hợp lệ vào `$_SESSION['checkout']['shipping']` (đã xác minh qua `T4.3`, `T4.4`, `T4.5`).
  - **[Đã triển khai — PR #2 `ab1c6e2`]**: Tài khoản `admin` bị chặn hoàn toàn khỏi giỏ hàng và toàn bộ 3 bước Checkout.
  - **Còn tồn đọng**: Chưa validate định dạng số điện thoại & độ dài tối đa input; chưa cảnh báo nếu giá sản phẩm thay đổi giữa lúc xem Bước 3 và lúc đặt hàng.
- **Trang Tracking Stepper ([_stepper_and_logs.php](views/orders/_stepper_and_logs.php))**:
  - **Bug UI nhỏ tồn đọng**: Khi đơn bị hủy ở `pending`/`confirmed`/`packing`, đường nối CSS `.stepper-item.is-done:not(:last-child)::after` ([style.css](public/assets/css/style.css#L948-L950)) vẫn tô xanh lá sang bước tiếp theo chưa hề đạt tới.
  - Khách hàng hiện chưa có chức năng tự hủy đơn khi đơn còn ở trạng thái `pending`.

### 3.2. Phía Admin & Tính toàn vẹn State Machine
- **Chặn nhảy cóc / quay ngược & Ghi log 100%**: Đạt chuẩn tốt, đã kiểm chứng tự động qua `T5.1`–`T5.7`.
- **Còn tồn đọng**:
  - **Race Condition nghiệp vụ (Double-Advance)**: `POST /admin/orders/advance` chưa truyền `expected_status`, nên nếu 2 Admin cùng bấm xác nhận một đơn `pending` đồng thời, đơn có thể bị đẩy 2 bước liên tiếp (`pending -> confirmed -> packing`).
  - **Mất bộ lọc trạng thái khi thao tác nhanh**: Trên [views/admin/orders/index.php](views/admin/orders/index.php#L74-L85), thao tác nhanh luôn redirect về `/admin/orders` mà không giữ `?status=...`.

---

## 4. Bảo Mật, Phân Quyền & Độ Phủ Kiểm Thử

| Hạng mục | Trạng thái | Phân tích chi tiết trên `main` (`ab1c6e2`) |
| :--- | :---: | :--- |
| **SQL Injection** | An toàn | 100% truy vấn dùng Prepared Statements (`PDO::ATTR_EMULATE_PREPARES => false`). *Lưu ý nhỏ*: ký tự `%`/`_` trong từ khóa `LIKE` ([Product.php](app/Models/Product.php#L18)) chưa được escape. |
| **XSS (Output Escaping)** | An toàn | Toàn bộ view thoát ký tự qua `View::e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) hoặc ép `(int)`. Còn thiếu HTTP Security Headers (`X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy`, `Referrer-Policy`). |
| **CSRF** | Tốt | 12/12 route `POST` bảo vệ bằng `Csrf::requireValid()` (`random_bytes(32)` + `hash_equals()`), đã kiểm chứng ở `T3.6`. *Cải thiện*: nên xoay vòng CSRF token khi đăng nhập/đăng xuất. |
| **Phân quyền (RBAC & IDOR)** | **Rất tốt (Đã nâng cấp PR #2)** | Bảo vệ chặt chẽ hai chiều:<br>1. `AdminOrderController` gọi `Auth::requireAdmin()` trên mọi action (test `T3.4`).<br>2. `OrderController::show()` kiểm tra ownership chống IDOR (test `T3.5`).<br>3. **Mới (PR #2 `ab1c6e2`)**: `CartController` (5 action) & `CheckoutController` (6 action) chặn toàn bộ `GET`/`POST` từ `admin` qua `Auth::forbidAdminForShopping()`, kết hợp ẩn hoàn toàn UI mua hàng ở `header.php`, `products/index.php`, `products/show.php` và xóa giỏ hàng tồn dư khi admin đăng nhập (test `T3.10`, `T3.11`). |
| **Session & Xác thực** | **Cải thiện đáng kể (Còn 1 phần tồn đọng)** | **Đã khắc phục (PR #1)**: Cookie `PHPSESSID` đã bật `HttpOnly`, `SameSite=Lax`, `Secure` (khi HTTPS), `session.use_strict_mode = 1`, `session.use_only_cookies = 1` ([public/index.php](public/index.php#L5-L22), test `T3.9`).<br>**Còn tồn đọng**: (1) [Auth.php](app/Helpers/Auth.php#L7-L27) chưa đồng bộ lại `role`/trạng thái user từ DB; (2) `Auth::logout()` chưa xóa `$_SESSION['cart']` cho `customer`; (3) chưa có Rate Limiting ở `/login`; (4) [views/auth/login.php](views/auth/login.php#L40-L46) hiển thị công khai tài khoản demo không phụ thuộc cờ môi trường; (5) [AuthController::register()](app/Controllers/AuthController.php#L103) chưa bắt `PDOException` race condition trùng email. |
| **Xử lý lỗi MySQL XAMPP & Rò rỉ thông tin** | **Cần khắc phục** | 1. [database.php](config/database.php#L59) in thẳng `$e->getMessage()` và thiếu `Content-Type: text/html; charset=UTF-8`.<br>2. [CheckoutController.php](app/Controllers/CheckoutController.php#L178) và [AdminOrderController.php](app/Controllers/AdminOrderController.php#L57) bắt chung `Throwable` và hiện nguyên `$e->getMessage()` lên Flash message (có thể lộ lỗi SQL thô).<br>3. Thiếu Global Exception Handler ở [public/index.php](public/index.php). |
| **Lỗi tiềm ẩn khác** | **Cần khắc phục** | 1. **Unvalidated Redirect (`back_path`)**: [CartController::add()](app/Controllers/CartController.php#L121-L123) redirect theo `$_POST['back_path']` chưa whitelist.<br>2. **Lộ file nội bộ dưới XAMPP `htdocs`**: Chưa có `.htaccess` chặn truy cập trực tiếp vào `config/`, `database/`, `app/`, `views/`, `tests/` nếu `mod_rewrite` tắt. |
| **Kiểm thử tự động (`tests/`)** | **Tốt (Mới — PR #1 & #2)** | 5 suite / **34 test cases PASS (100%)** chạy trong ~6 giây: cú pháp PHP (`T1.1`–`T1.3`), kết nối & schema DB (`T2.1`–`T2.5`), Auth/RBAC/IDOR/CSRF/Session/Admin-no-shopping (`T3.1`–`T3.11`), Cart/Checkout/Transaction rollback (`T4.1`–`T4.6`), State Machine/Hủy hoàn kho/Bảo toàn `mini_ecommerce_db` (`T5.1`–`T5.9`). |

---

## 5. Danh Sách Tồn Đọng & Bước Tiếp Theo (Cập Nhật Sau Merge)

### 5.1. Các vấn đề còn tồn đọng trên `main` theo mức độ ưu tiên

#### Mức độ CAO (4 mục còn lại)
1. **Sửa lỗi Routing 404 khi truy cập từ thư mục gốc `/Mini-Platform/`**: Điều chỉnh logic tách `$baseUrl` trong [public/index.php](public/index.php#L53-L64) và [View.php](app/Helpers/View.php#L16-L25) để hoạt động đồng nhất ở cả `/Mini-Platform/` và `/Mini-Platform/public/`.
2. **Chặn rò rỉ lỗi DB/SQL & thêm Global Exception Handler**:
   - Tách ngoại lệ nghiệp vụ (`DomainException`) hiển thị cho user khỏi `PDOException`/`Throwable` (chỉ ghi `error_log(...)` và trả thông báo thân thiện).
   - Bổ sung `header('Content-Type: text/html; charset=UTF-8')` và trang lỗi 500 thân thiện tại [database.php](config/database.php#L57-L60) và [public/index.php](public/index.php).
3. **Chống Double-Advance ở Admin State Machine**: Truyền `expected_status` trong form `/admin/orders/advance` và xác minh `$order['status'] === $expectedStatus` bên trong [Order::advanceStatus()](app/Models/Order.php#L173-L224) sau khi khóa `FOR UPDATE`.
4. **Chặn truy cập trực tiếp thư mục nội bộ (`config/`, `database/`, `app/`, `views/`, `tests/`)**: Thêm `.htaccess` với `Require all denied` (Apache 2.4) hoặc quy tắc chặn tập trung tại root [.htaccess](.htaccess).

#### Mức độ TRUNG BÌNH (7 mục)
1. **Hoàn thiện bảo mật Session & Auth còn lại**: Đồng bộ lại `role`/trạng thái user từ DB trong `Auth::requireAdmin()`, xoay vòng CSRF token khi login/logout, xóa `$_SESSION['cart']` trong `Auth::logout()`, bổ sung Rate Limiting chống brute-force cho `/login`, và chỉ hiển thị hộp tài khoản demo khi bật cờ `APP_DEBUG`.
2. **Validate độ dài input, định dạng SĐT & xử lý `note` khi hủy đơn**: Giới hạn `mb_strlen` cho các trường form, kiểm tra định dạng SĐT ở Checkout Bước 1, và cắt an toàn chuỗi `$note` trước khi nối `' (Đã hoàn tồn kho tự động)'` tại [Order.php](app/Models/Order.php#L267-L269) để tương thích MySQL 8+ Strict Mode.
3. **Validate `back_path` trong `CartController::add()`**: Chỉ cho phép đường dẫn nội bộ hợp lệ bắt đầu bằng `/` và không chứa ký tự điều khiển tại [CartController.php](app/Controllers/CartController.php#L121-L123).
4. **Bắt lỗi trùng email khi đăng ký & cơ chế retry `order_code`**: Bọc `User::createCustomer()` bắt `SQLSTATE 23000` tại [AuthController.php](app/Controllers/AuthController.php#L103), và thêm retry (3–5 lần) nếu trùng `order_code` trong [Order::createWithTransaction()](app/Models/Order.php#L89).
5. **Sửa CSS đường nối Stepper khi đơn bị hủy**: Không tô xanh đoạn nối từ bước cuối cùng đã đi qua sang bước bị hủy bỏ (`is-cancelled-skip`) tại [_stepper_and_logs.php](views/orders/_stepper_and_logs.php#L41-L42) và [style.css](public/assets/css/style.css#L948).
6. **Tách `CartService` khỏi `CartController` & dùng số nguyên cho VND**: Loại bỏ phụ thuộc View -> Controller ở [header.php](views/layouts/header.php#L4), thay `(float)` bằng `int` cho tính toán VND.
7. **Giữ bộ lọc trạng thái khi Admin thao tác nhanh & thêm HTTP Security Headers**: Truyền lại `status` filter khi redirect tại [AdminOrderController.php](app/Controllers/AdminOrderController.php), bổ sung `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.

#### Mức độ THẤP (4 mục)
1. **Dùng `spl_autoload_register` & PHP Namespaces** thay cho 16 lệnh `require_once` trong [public/index.php](public/index.php#L24-L45).
2. **Bổ sung ràng buộc & Composite Indexes DB**: Chuyển `order_status_logs.from_status/to_status` sang `ENUM`, thêm `CHECK` constraints và composite indexes cho bảng `orders` trong [schema.sql](database/schema.sql).
3. **Đồng bộ hóa URL sạch** (`/products/{id}`, `/orders/{id}`, `/admin/orders/{id}`) trên toàn bộ View và trả `405 Method Not Allowed` cho sai HTTP method.
4. **Escape wildcard `%` / `_` trong tìm kiếm `LIKE`** tại [Product.php](app/Models/Product.php#L18).

---

### 5.2. Đề xuất 4 Nâng Cấp / Tính Năng Giá Trị Nhất Tiếp Theo

*(Hạng mục "Bộ Kiểm Thử Tự Động" từ báo cáo đầu tiên đã hoàn thành và merge vào `main` ở PR #1 & PR #2.)*

1. **Khách hàng tự hủy đơn ở trạng thái `pending` (Hoàn kho tức thì)**
   - Tận dụng `Order::cancelOrder()` đã có Transaction an toàn; thêm route `POST /orders/cancel`, kiểm tra ownership `user_id`, chỉ cho hủy ở `pending` kèm lý do hủy và ghi nhận vai trò `customer` trong `order_status_logs`.
2. **Module Quản lý Sản phẩm & Tồn kho cho Admin (Product CRUD + Stock Alerts)**
   - Cho phép Admin thêm/sửa/ẩn sản phẩm (`is_active`), nhập/điều chỉnh `stock_qty`, hiển thị cảnh báo sắp hết hàng (`stock_qty <= 5`) và nhật ký biến động tồn kho (`stock_movements`).
3. **Tìm kiếm, Lọc nâng cao, Phân trang & Dashboard Doanh thu cho Admin**
   - Tìm đơn theo `order_code`, SĐT, tên khách; lọc theo ngày và phương thức thanh toán; phân trang danh sách sản phẩm & đơn hàng; thẻ thống kê doanh thu đơn `completed` và tỷ lệ hủy.
4. **Tách biệt Trạng thái Thanh toán (`payment_status`) & Mô phỏng VietQR**
   - Bổ sung `payment_status` (`unpaid` / `paid` / `refunded`) độc lập với trạng thái giao hàng `status`; tự sinh mã VietQR kèm `order_code` cho đơn `bank_transfer` để Admin xác nhận đã nhận tiền trước khi chuyển sang `confirmed`.
