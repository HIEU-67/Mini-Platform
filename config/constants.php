<?php

declare(strict_types=1);

define('APP_NAME', 'Mini-Platform Thương Mại');
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// Order status constants
define('ORDER_STATUS_PENDING', 'pending');
define('ORDER_STATUS_CONFIRMED', 'confirmed');
define('ORDER_STATUS_PACKING', 'packing');
define('ORDER_STATUS_SHIPPING', 'shipping');
define('ORDER_STATUS_COMPLETED', 'completed');
define('ORDER_STATUS_CANCELLED', 'cancelled');

// Ordered stepper flow for customer & admin tracking
define('ORDER_FLOW_STEPS', [
    ORDER_STATUS_PENDING,
    ORDER_STATUS_CONFIRMED,
    ORDER_STATUS_PACKING,
    ORDER_STATUS_SHIPPING,
    ORDER_STATUS_COMPLETED,
]);

// Valid next-step transitions for Admin workflow
define('ORDER_NEXT_STATUS', [
    ORDER_STATUS_PENDING   => ORDER_STATUS_CONFIRMED,
    ORDER_STATUS_CONFIRMED => ORDER_STATUS_PACKING,
    ORDER_STATUS_PACKING   => ORDER_STATUS_SHIPPING,
    ORDER_STATUS_SHIPPING  => ORDER_STATUS_COMPLETED,
]);

// Statuses allowed to cancel (before shipping) with automatic stock restoration
define('ORDER_CANCELLABLE_STATUSES', [
    ORDER_STATUS_PENDING,
    ORDER_STATUS_CONFIRMED,
    ORDER_STATUS_PACKING,
]);

// Human-readable metadata for each status
define('ORDER_STATUS_META', [
    ORDER_STATUS_PENDING => [
        'label'       => 'Chờ xác nhận',
        'description' => 'Đơn hàng đã được tiếp nhận và đang chờ cửa hàng xác nhận.',
        'badge'       => 'badge-warning',
        'step'        => 1,
    ],
    ORDER_STATUS_CONFIRMED => [
        'label'       => 'Đã xác nhận',
        'description' => 'Đơn hàng đã được xác nhận thông tin và chuyển sang bộ phận kho.',
        'badge'       => 'badge-info',
        'step'        => 2,
    ],
    ORDER_STATUS_PACKING => [
        'label'       => 'Đang đóng gói',
        'description' => 'Sản phẩm đang được kiểm tra và đóng gói cẩn thận.',
        'badge'       => 'badge-primary',
        'step'        => 3,
    ],
    ORDER_STATUS_SHIPPING => [
        'label'       => 'Đang giao hàng',
        'description' => 'Đơn hàng đã bàn giao cho đơn vị vận chuyển.',
        'badge'       => 'badge-purple',
        'step'        => 4,
    ],
    ORDER_STATUS_COMPLETED => [
        'label'       => 'Hoàn tất',
        'description' => 'Đơn hàng đã giao thành công tới khách hàng.',
        'badge'       => 'badge-success',
        'step'        => 5,
    ],
    ORDER_STATUS_CANCELLED => [
        'label'       => 'Đã hủy',
        'description' => 'Đơn hàng đã bị hủy và tồn kho (nếu trước giao hàng) đã được hoàn lại.',
        'badge'       => 'badge-danger',
        'step'        => 0,
    ],
]);

// Supported payment methods for Checkout Step 2
define('PAYMENT_METHODS', [
    'cod' => [
        'label'       => 'Thanh toán khi nhận hàng (COD)',
        'description' => 'Thanh toán bằng tiền mặt hoặc chuyển khoản trực tiếp cho shipper khi nhận hàng.',
    ],
    'bank_transfer' => [
        'label'       => 'Chuyển khoản ngân hàng (VietQR / IBAN)',
        'description' => 'Chuyển khoản qua tài khoản ngân hàng với mã đơn hàng làm nội dung thanh toán.',
    ],
    'e_wallet' => [
        'label'       => 'Ví điện tử (MoMo / ZaloPay / VNPay)',
        'description' => 'Xác nhận thanh toán nhanh qua cổng ví điện tử đối tác.',
    ],
]);
