<?php

declare(strict_types=1);

class Order
{
    private static function lockSuffix(PDO $pdo): string
    {
        return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    /**
     * Create order, deduct stock_qty, insert order_items, and record initial status log inside one PDO transaction.
     *
     * @param array<int, int> $cartItems Map of product_id => quantity
     * @return array{id:int, order_code:string, total_amount:float}
     */
    public static function createWithTransaction(
        int $userId,
        array $shippingData,
        string $paymentMethod,
        array $cartItems
    ): array {
        if ($cartItems === []) {
            throw new InvalidArgumentException('Giỏ hàng của bạn đang trống.');
        }

        if (!isset(PAYMENT_METHODS[$paymentMethod])) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }

        // Normalize and sort product IDs ascending to lock rows in a deterministic order.
        $normalizedCart = [];
        foreach ($cartItems as $productId => $qty) {
            $pid = (int) $productId;
            $q = (int) $qty;
            if ($pid > 0 && $q > 0) {
                $normalizedCart[$pid] = $q;
            }
        }
        if ($normalizedCart === []) {
            throw new InvalidArgumentException('Không có sản phẩm hợp lệ trong giỏ hàng.');
        }
        ksort($normalizedCart);

        $pdo = Database::getConnection();
        $lockSql = self::lockSuffix($pdo);

        $pdo->beginTransaction();
        try {
            $selectProductStmt = $pdo->prepare(
                "SELECT id, name, price, stock_qty, is_active FROM products WHERE id = :id LIMIT 1{$lockSql}"
            );

            $lineItems = [];
            $totalAmount = 0.0;

            foreach ($normalizedCart as $productId => $qty) {
                $selectProductStmt->execute([':id' => $productId]);
                $product = $selectProductStmt->fetch();

                if (!$product || (int) $product['is_active'] !== 1) {
                    throw new RuntimeException('Một sản phẩm trong giỏ hàng không còn tồn tại hoặc đã ngừng bán.');
                }

                $availableStock = (int) $product['stock_qty'];
                if ($availableStock < $qty) {
                    throw new RuntimeException(sprintf(
                        'Sản phẩm "%s" chỉ còn %d sản phẩm trong kho (bạn đặt %d).',
                        $product['name'],
                        $availableStock,
                        $qty
                    ));
                }

                $unitPrice = (float) $product['price'];
                $subtotal = $unitPrice * $qty;
                $totalAmount += $subtotal;

                $lineItems[] = [
                    'product_id'   => (int) $product['id'],
                    'product_name' => $product['name'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => $qty,
                    'subtotal'     => $subtotal,
                ];
            }

            $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $insertOrderStmt = $pdo->prepare(
                'INSERT INTO orders (
                    order_code, user_id, customer_name, customer_phone,
                    shipping_address, note, payment_method, total_amount, status
                 ) VALUES (
                    :order_code, :user_id, :customer_name, :customer_phone,
                    :shipping_address, :note, :payment_method, :total_amount, :status
                 )'
            );
            $insertOrderStmt->execute([
                ':order_code'       => $orderCode,
                ':user_id'          => $userId,
                ':customer_name'    => trim($shippingData['customer_name']),
                ':customer_phone'   => trim($shippingData['customer_phone']),
                ':shipping_address' => trim($shippingData['shipping_address']),
                ':note'             => trim($shippingData['note'] ?? '') !== '' ? trim($shippingData['note']) : null,
                ':payment_method'   => $paymentMethod,
                ':total_amount'     => $totalAmount,
                ':status'           => ORDER_STATUS_PENDING,
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $insertItemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :subtotal)'
            );
            $deductStockStmt = $pdo->prepare(
                'UPDATE products
                 SET stock_qty = stock_qty - :deduct_qty
                 WHERE id = :id AND stock_qty >= :min_qty'
            );

            foreach ($lineItems as $item) {
                $insertItemStmt->execute([
                    ':order_id'     => $orderId,
                    ':product_id'   => $item['product_id'],
                    ':product_name' => $item['product_name'],
                    ':unit_price'   => $item['unit_price'],
                    ':quantity'     => $item['quantity'],
                    ':subtotal'     => $item['subtotal'],
                ]);

                $deductStockStmt->execute([
                    ':deduct_qty' => $item['quantity'],
                    ':id'         => $item['product_id'],
                    ':min_qty'    => $item['quantity'],
                ]);

                if ($deductStockStmt->rowCount() !== 1) {
                    throw new RuntimeException('Không thể trừ tồn kho cho sản phẩm "' . $item['product_name'] . '".');
                }
            }

            $paymentLabel = PAYMENT_METHODS[$paymentMethod]['label'];
            OrderStatusLog::create(
                $pdo,
                $orderId,
                null,
                ORDER_STATUS_PENDING,
                $userId,
                'Khách hàng đặt hàng thành công (' . $paymentLabel . ')'
            );

            $pdo->commit();

            return [
                'id'           => $orderId,
                'order_code'   => $orderCode,
                'total_amount' => $totalAmount,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Advance order to the next valid step and write status log atomically.
     */
    public static function advanceStatus(int $orderId, int $adminId, string $note = ''): string
    {
        $pdo = Database::getConnection();
        $lockSql = self::lockSuffix($pdo);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = :id LIMIT 1{$lockSql}");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }

            $currentStatus = $order['status'];
            if (!isset(ORDER_NEXT_STATUS[$currentStatus])) {
                throw new RuntimeException('Đơn hàng hiện ở trạng thái cuối, không thể chuyển bước tiếp theo.');
            }

            $nextStatus = ORDER_NEXT_STATUS[$currentStatus];

            $updateStmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $updateStmt->execute([
                ':status' => $nextStatus,
                ':id'     => $orderId,
            ]);

            $defaultNote = sprintf(
                'Admin chuyển trạng thái từ "%s" sang "%s"',
                ORDER_STATUS_META[$currentStatus]['label'] ?? $currentStatus,
                ORDER_STATUS_META[$nextStatus]['label'] ?? $nextStatus
            );

            OrderStatusLog::create(
                $pdo,
                $orderId,
                $currentStatus,
                $nextStatus,
                $adminId,
                trim($note) !== '' ? trim($note) : $defaultNote
            );

            $pdo->commit();
            return $nextStatus;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cancel an order before the shipping step and restore product stock_qty atomically.
     */
    public static function cancelOrder(int $orderId, int $actorId, string $note = ''): void
    {
        $pdo = Database::getConnection();
        $lockSql = self::lockSuffix($pdo);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = :id LIMIT 1{$lockSql}");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }

            $currentStatus = $order['status'];
            if (!in_array($currentStatus, ORDER_CANCELLABLE_STATUSES, true)) {
                throw new RuntimeException('Chỉ có thể hủy đơn hàng trước bước Đang giao hàng (pending, confirmed, packing).');
            }

            $updateOrderStmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $updateOrderStmt->execute([
                ':status' => ORDER_STATUS_CANCELLED,
                ':id'     => $orderId,
            ]);

            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id ORDER BY product_id ASC');
            $itemsStmt->execute([':order_id' => $orderId]);
            $items = $itemsStmt->fetchAll();

            $restoreStockStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :id');
            foreach ($items as $item) {
                $restoreStockStmt->execute([
                    ':qty' => (int) $item['quantity'],
                    ':id'  => (int) $item['product_id'],
                ]);
            }

            $logNote = trim($note) !== ''
                ? trim($note) . ' (Đã hoàn tồn kho tự động)'
                : 'Hủy đơn trước bước giao hàng — đã hoàn lại tồn kho tự động';

            OrderStatusLog::create(
                $pdo,
                $orderId,
                $currentStatus,
                ORDER_STATUS_CANCELLED,
                $actorId,
                $logNote
            );

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function findByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT o.*,
                    (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
             FROM orders o
             WHERE o.user_id = :user_id
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public static function findAll(?string $statusFilter = null): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT o.*, u.full_name AS account_name, u.email AS account_email,
                       (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id';
        $params = [];

        if ($statusFilter !== null && $statusFilter !== '' && isset(ORDER_STATUS_META[$statusFilter])) {
            $sql .= ' WHERE o.status = :status';
            $params[':status'] = $statusFilter;
        }

        $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function getStatusCounts(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
        $counts = [];
        foreach (array_keys(ORDER_STATUS_META) as $status) {
            $counts[$status] = 0;
        }
        $totalAll = 0;
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
            $totalAll += (int) $row['total'];
        }
        $counts['all'] = $totalAll;

        return $counts;
    }

    public static function findDetailById(int $orderId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT o.*, u.full_name AS account_name, u.email AS account_email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        $itemsStmt = $pdo->prepare(
            'SELECT oi.*, p.image_path
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $itemsStmt->execute([':order_id' => $orderId]);
        $order['items'] = $itemsStmt->fetchAll();
        $order['logs'] = OrderStatusLog::getByOrderId($orderId);

        return $order;
    }
}
