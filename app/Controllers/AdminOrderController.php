<?php

declare(strict_types=1);

class AdminOrderController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        if ($statusFilter !== '' && !isset(ORDER_STATUS_META[$statusFilter])) {
            $statusFilter = '';
        }

        $orders = Order::findAll($statusFilter !== '' ? $statusFilter : null);
        $statusCounts = Order::getStatusCounts();

        View::render('admin/orders/index', [
            'orders'       => $orders,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
        ], 'Quản lý đơn hàng (Admin)');
    }

    public function show(?int $routeId = null): void
    {
        Auth::requireAdmin();

        $orderId = $routeId ?? (int) ($_GET['id'] ?? 0);
        $order = $orderId > 0 ? Order::findDetailById($orderId) : null;

        if (!$order) {
            Flash::set('error', 'Không tìm thấy đơn hàng.');
            View::redirect('/admin/orders');
        }

        View::render('admin/orders/show', [
            'order' => $order,
        ], 'Admin - Đơn hàng #' . $order['order_code']);
    }

    public function advance(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid('/admin/orders');

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));
        $redirectBack = (string) ($_POST['redirect_to'] ?? 'show');

        try {
            $nextStatus = Order::advanceStatus($orderId, (int) Auth::id(), $note);
            $label = ORDER_STATUS_META[$nextStatus]['label'] ?? $nextStatus;
            Flash::set('success', 'Đã chuyển đơn hàng sang trạng thái "' . $label . '" và ghi nhật ký thành công.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        if ($redirectBack === 'index') {
            View::redirect('/admin/orders');
        }

        View::redirect('/admin/orders/show?id=' . $orderId);
    }

    public function cancel(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid('/admin/orders');

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));
        $redirectBack = (string) ($_POST['redirect_to'] ?? 'show');

        try {
            Order::cancelOrder($orderId, (int) Auth::id(), $note);
            Flash::set('success', 'Đã hủy đơn hàng, ghi log và tự động hoàn lại tồn kho sản phẩm.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        if ($redirectBack === 'index') {
            View::redirect('/admin/orders');
        }

        View::redirect('/admin/orders/show?id=' . $orderId);
    }
}
