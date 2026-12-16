<?php

declare(strict_types=1);

class OrderController
{
    public function index(): void
    {
        Auth::requireLogin();

        $orders = Order::findByUser((int) Auth::id());
        View::render('orders/index', [
            'orders' => $orders,
        ], 'Đơn hàng của tôi');
    }

    public function show(?int $routeId = null): void
    {
        Auth::requireLogin();

        $orderId = $routeId ?? (int) ($_GET['id'] ?? 0);
        $order = $orderId > 0 ? Order::findDetailById($orderId) : null;

        if (!$order) {
            Flash::set('error', 'Không tìm thấy đơn hàng.');
            View::redirect('/orders');
        }

        if ((int) $order['user_id'] !== Auth::id() && !Auth::isAdmin()) {
            Flash::set('error', 'Bạn không có quyền xem đơn hàng này.');
            View::redirect('/orders');
        }

        View::render('orders/show', [
            'order' => $order,
        ], 'Theo dõi đơn hàng #' . $order['order_code']);
    }
}
