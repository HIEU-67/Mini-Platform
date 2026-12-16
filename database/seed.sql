-- ============================================================================
-- Seed Data: Mini-Platform Thuong mai Don hang Da Buoc
-- Import file nay SAU khi da chay database/schema.sql
-- ============================================================================

USE `mini_ecommerce_db`;
SET NAMES utf8mb4;

-- 1. Tai khoan mau (Mat khau ro duoc ghi trong README.md)
-- Admin:    admin@miniplatform.local    / Admin@123
-- Customer: customer@miniplatform.local / Customer@123
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `phone`, `address`) VALUES
(1, 'Quản trị viên Hệ thống', 'admin@miniplatform.local', '$2y$10$SkRAjpXOpGnUC7sULch1uuj3CDiJ6Yzh4VVihi5RFNHF8NXBFSTxa', 'admin', '0901000001', '123 Nguyễn Huệ, Quận 1, TP.HCM'),
(2, 'Nguyễn Minh Anh', 'customer@miniplatform.local', '$2y$10$uSecxWMLJcCihKgOsb14e.PoqlpwolN7XQlthrfoLB8iIX/8d9Mke', 'customer', '0909123456', '45 Lê Lợi, Quận 1, TP.HCM');

-- 2. 6 San pham mau
INSERT INTO `products` (`id`, `name`, `slug`, `description`, `price`, `stock_qty`, `image_path`, `is_active`) VALUES
(1, 'Bàn phím cơ KeyPro K75 Wireless', 'ban-phim-co-keypro-k75', 'Bàn phím cơ layout 75% gọn nhẹ, switch Linear êm ái, hỗ trợ 3 chế độ kết nối Bluetooth / 2.4GHz / USB-C, pin 4000mAh.', 1850000, 15, 'assets/images/product-1.svg', 1),
(2, 'Chuột công thái học ErgoPulse M2', 'chuot-cong-thai-hoc-ergopulse-m2', 'Chuột không dây thiết kế công thái học giảm mỏi cổ tay, cảm biến 4000 DPI, nút bấm silent phù hợp làm việc văn phòng.', 790000, 20, 'assets/images/product-2.svg', 1),
(3, 'Tai nghe chống ồn StudioAir ANC', 'tai-nghe-chong-on-studioair-anc', 'Tai nghe over-ear chống ồn chủ động ANC -42dB, màng loa 40mm Hi-Res Audio, thời lượng pin lên đến 45 giờ liên tục.', 2490000, 8, 'assets/images/product-3.svg', 1),
(4, 'Hub USB-C 7-in-1 TitanDock', 'hub-usb-c-7-in-1-titandock', 'Bộ chuyển đổi đa năng vỏ nhôm nguyên khối: HDMI 4K60Hz, 2x USB 3.2, khe đọc thẻ SD/TF và sạc nhanh PD 100W.', 650000, 25, 'assets/images/product-4.svg', 1),
(5, 'Giá đỡ Laptop Nhôm AeroStand', 'gia-do-laptop-nhom-aerostand', 'Giá đỡ hợp kim nhôm CNC chịu lực 10kg, tùy chỉnh 6 góc nghiêng giúp tản nhiệt tối ưu và bảo vệ cột sống.', 420000, 30, 'assets/images/product-5.svg', 1),
(6, 'Đèn màn hình bảo vệ mắt Lumina Bar', 'den-man-hinh-lumina-bar', 'Đèn treo màn hình chống chói lóa bất đối xứng, điều chỉnh nhiệt độ màu 3000K-6500K bằng núm xoay không dây.', 950000, 3, 'assets/images/product-6.svg', 1);

-- 3. Don hang mau de minh hoa Stepper & Quan ly Admin
INSERT INTO `orders` (`id`, `order_code`, `user_id`, `customer_name`, `customer_phone`, `shipping_address`, `note`, `payment_method`, `total_amount`, `status`, `created_at`) VALUES
(1, 'ORD-20261215-0001', 2, 'Nguyễn Minh Anh', '0909123456', '45 Lê Lợi, Quận 1, TP.HCM', 'Giao giờ hành chính giúp mình', 'cod', 2640000, 'packing', '2026-12-15 09:30:00'),
(2, 'ORD-20261214-0002', 2, 'Nguyễn Minh Anh', '0909123456', '45 Lê Lợi, Quận 1, TP.HCM', NULL, 'bank_transfer', 1070000, 'completed', '2026-12-14 14:15:00');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `subtotal`) VALUES
(1, 1, 'Bàn phím cơ KeyPro K75 Wireless', 1850000, 1, 1850000),
(1, 2, 'Chuột công thái học ErgoPulse M2', 790000, 1, 790000),
(2, 4, 'Hub USB-C 7-in-1 TitanDock', 650000, 1, 650000),
(2, 5, 'Giá đỡ Laptop Nhôm AeroStand', 420000, 1, 420000);

INSERT INTO `order_status_logs` (`order_id`, `from_status`, `to_status`, `changed_by`, `note`, `created_at`) VALUES
(1, NULL, 'pending', 2, 'Khách hàng đặt hàng thành công (COD)', '2026-12-15 09:30:00'),
(1, 'pending', 'confirmed', 1, 'Admin đã xác nhận đơn hàng và kiểm tra tồn kho', '2026-12-15 10:05:00'),
(1, 'confirmed', 'packing', 1, 'Kho đang đóng gói sản phẩm và dán mã vận đơn', '2026-12-15 13:20:00'),
(2, NULL, 'pending', 2, 'Khách hàng đặt hàng thành công (Chuyển khoản ngân hàng)', '2026-12-14 14:15:00'),
(2, 'pending', 'confirmed', 1, 'Đã nhận thanh toán chuyển khoản', '2026-12-14 14:40:00'),
(2, 'confirmed', 'packing', 1, 'Hoàn tất đóng gói', '2026-12-14 15:10:00'),
(2, 'packing', 'shipping', 1, 'Đã bàn giao cho đơn vị giao nhanh', '2026-12-14 16:00:00'),
(2, 'shipping', 'completed', 1, 'Khách hàng đã nhận hàng thành công', '2026-12-15 11:00:00');
