<?php

declare(strict_types=1);

return static function (TestRunner $runner, array &$ctx): void {
    $baseUrl = $ctx['baseUrl'];
    $testPdo = $ctx['testPdo'];
    $mainPdo = $ctx['mainPdo'];
    $runner->suite('5. Order State Machine, Logs & Cancellation Stock Restore (E2E)');

    $loginAdmin = static function () use ($baseUrl): array {
        $admin = new HttpClient($baseUrl);
        $csrf = $admin->fetchCsrfToken('/login');
        $admin->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'admin@miniplatform.local',
            'password'    => 'Admin@123',
        ], false);
        $dash = $admin->get('/admin/orders', true);
        $adminCsrf = $admin->extractCsrfToken($dash['body']) ?? $csrf;
        return [$admin, $adminCsrf];
    };

    $createQuickOrder = static function (int $productId, int $qty) use ($testPdo): int {
        Database::setConnection($testPdo);
        $res = Order::createWithTransaction(
            2,
            [
                'customer_name'    => 'Khách Test State Machine',
                'customer_phone'   => '0909888777',
                'shipping_address' => '100 Điện Biên Phủ, TP.HCM',
                'note'             => 'Đơn kiểm thử tự động',
            ],
            'cod',
            [$productId => $qty]
        );
        return $res['id'];
    };

    $runner->test('T5.1', 'Admin advances order pending -> confirmed -> packing -> shipping -> completed with full logs', static function () use ($baseUrl, $testPdo, $loginAdmin, $createQuickOrder, &$ctx): void {
        $orderId = $ctx['createdOrderId'] ?? $createQuickOrder(4, 1);
        [$admin, $adminCsrf] = $loginAdmin();

        $customer = new HttpClient($baseUrl);
        $cCsrf = $customer->fetchCsrfToken('/login');
        $customer->post('/login', [
            '_csrf_token' => $cCsrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        $expectedTransitions = [
            ['from' => 'pending',   'to' => 'confirmed', 'note' => 'E2E xác nhận đơn'],
            ['from' => 'confirmed', 'to' => 'packing',   'note' => 'E2E đóng gói'],
            ['from' => 'packing',   'to' => 'shipping',  'note' => 'E2E giao đơn vị vận chuyển'],
            ['from' => 'shipping',  'to' => 'completed', 'note' => 'E2E giao thành công'],
        ];

        foreach ($expectedTransitions as $idx => $tr) {
            $res = $admin->post('/admin/orders/advance', [
                '_csrf_token' => $adminCsrf,
                'order_id'    => $orderId,
                'note'        => $tr['note'],
                'redirect_to' => 'show',
            ], false);
            TestRunner::assertSame(302, $res['status']);
            TestRunner::assertSame('/admin/orders/show?id=' . $orderId, $res['location']);

            $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
            TestRunner::assertSame($tr['to'], $status, "Step {$idx} failed to transition to {$tr['to']}");

            // Check Customer tracking stepper page renders cleanly
            $trackPage = $customer->get('/orders/show?id=' . $orderId, false);
            TestRunner::assertSame(200, $trackPage['status']);
            TestRunner::assertContains($tr['note'], $trackPage['body']);
        }

        // Verify all 5 logs recorded in exact chronological order
        $logs = $testPdo->query("SELECT from_status, to_status, changed_by, note FROM order_status_logs WHERE order_id = {$orderId} ORDER BY id ASC")->fetchAll();
        TestRunner::assertSame(5, count($logs), 'Expected 5 status logs for full lifecycle');
        TestRunner::assertSame([null, 'pending'], [$logs[0]['from_status'], $logs[0]['to_status']]);
        TestRunner::assertSame(['pending', 'confirmed'], [$logs[1]['from_status'], $logs[1]['to_status']]);
        TestRunner::assertSame(['confirmed', 'packing'], [$logs[2]['from_status'], $logs[2]['to_status']]);
        TestRunner::assertSame(['packing', 'shipping'], [$logs[3]['from_status'], $logs[3]['to_status']]);
        TestRunner::assertSame(['shipping', 'completed'], [$logs[4]['from_status'], $logs[4]['to_status']]);

        for ($i = 1; $i <= 4; $i++) {
            TestRunner::assertSame(1, (int) $logs[$i]['changed_by'], "Log #{$i} should be attributed to admin user #1");
        }
    });

    $runner->test('T5.2', 'Terminal state completed blocks further advance and cancel', static function () use ($testPdo, $loginAdmin, &$ctx): void {
        $orderId = (int) ($ctx['createdOrderId'] ?? 2);
        [$admin, $adminCsrf] = $loginAdmin();

        $logsBefore = (int) $testPdo->query("SELECT COUNT(*) FROM order_status_logs WHERE order_id = {$orderId}")->fetchColumn();
        $stock1Before = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();

        // Attempt advance on completed order
        $admin->post('/admin/orders/advance', [
            '_csrf_token' => $adminCsrf,
            'order_id'    => $orderId,
            'redirect_to' => 'show',
        ], false);
        $pageAfterAdv = $admin->get('/admin/orders/show?id=' . $orderId, true);
        TestRunner::assertContains('trạng thái cuối', $pageAfterAdv['body']);

        // Attempt cancel on completed order
        $admin->post('/admin/orders/cancel', [
            '_csrf_token' => $adminCsrf,
            'order_id'    => $orderId,
            'redirect_to' => 'show',
        ], false);
        $pageAfterCancel = $admin->get('/admin/orders/show?id=' . $orderId, true);
        TestRunner::assertContains('Chỉ có thể hủy đơn hàng trước bước Đang giao hàng', $pageAfterCancel['body']);

        $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
        $logsAfter = (int) $testPdo->query("SELECT COUNT(*) FROM order_status_logs WHERE order_id = {$orderId}")->fetchColumn();
        $stock1After = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();

        TestRunner::assertSame('completed', $status);
        TestRunner::assertSame($logsBefore, $logsAfter, 'No extra log should be inserted on rejected transitions');
        TestRunner::assertSame($stock1Before, $stock1After, 'Stock must NOT change when cancelling completed order');
    });

    $runner->test('T5.3', 'Tampered POST cannot skip steps (pending -> completed blocked, advances only to confirmed)', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        $orderId = $createQuickOrder(4, 1);
        [$admin, $adminCsrf] = $loginAdmin();

        $admin->post('/admin/orders/advance', [
            '_csrf_token'   => $adminCsrf,
            'order_id'      => $orderId,
            'target_status' => 'completed',
            'status'        => 'completed',
            'redirect_to'   => 'show',
        ], false);

        $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
        TestRunner::assertSame('confirmed', $status, 'Server must strictly advance pending -> confirmed and ignore tampered status');
    });

    $runner->test('T5.4', 'Cancel order from pending restores stock_qty and logs pending -> cancelled', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        $productId = 5;
        $qty = 3;
        $stockBefore = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();

        $orderId = $createQuickOrder($productId, $qty);
        $stockAfterOrder = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        TestRunner::assertSame($stockBefore - $qty, $stockAfterOrder);

        [$admin, $adminCsrf] = $loginAdmin();
        $admin->post('/admin/orders/cancel', [
            '_csrf_token' => $adminCsrf,
            'order_id'    => $orderId,
            'note'        => 'Khách yêu cầu hủy khi đang pending',
            'redirect_to' => 'show',
        ], false);

        $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
        $stockAfterCancel = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        $lastLog = $testPdo->query("SELECT from_status, to_status, note FROM order_status_logs WHERE order_id = {$orderId} ORDER BY id DESC LIMIT 1")->fetch();

        TestRunner::assertSame('cancelled', $status);
        TestRunner::assertSame($stockBefore, $stockAfterCancel, 'Stock must be fully restored after pending cancel');
        TestRunner::assertSame('pending', $lastLog['from_status']);
        TestRunner::assertSame('cancelled', $lastLog['to_status']);
        TestRunner::assertContains('Đã hoàn tồn kho tự động', (string) $lastLog['note']);
    });

    $runner->test('T5.5', 'Cancel order from confirmed and packing both restore stock_qty accurately', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        [$admin, $adminCsrf] = $loginAdmin();

        foreach (['confirmed' => 1, 'packing' => 2] as $targetStage => $advanceSteps) {
            $productId = 4;
            $qty = 2;
            $stockBefore = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
            $orderId = $createQuickOrder($productId, $qty);

            for ($i = 0; $i < $advanceSteps; $i++) {
                $admin->post('/admin/orders/advance', [
                    '_csrf_token' => $adminCsrf,
                    'order_id'    => $orderId,
                    'redirect_to' => 'show',
                ], false);
            }

            TestRunner::assertSame(
                $targetStage,
                (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn()
            );

            $admin->post('/admin/orders/cancel', [
                '_csrf_token' => $adminCsrf,
                'order_id'    => $orderId,
                'note'        => "Hủy tại bước {$targetStage}",
                'redirect_to' => 'show',
            ], false);

            $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
            $stockAfter = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
            $lastLog = $testPdo->query("SELECT from_status, to_status FROM order_status_logs WHERE order_id = {$orderId} ORDER BY id DESC LIMIT 1")->fetch();

            TestRunner::assertSame('cancelled', $status, "Order at {$targetStage} should be cancelled");
            TestRunner::assertSame($stockBefore, $stockAfter, "Stock must be restored when cancelling at {$targetStage}");
            TestRunner::assertSame($targetStage, $lastLog['from_status']);
            TestRunner::assertSame('cancelled', $lastLog['to_status']);
        }
    });

    $runner->test('T5.6', 'Double-cancel does NOT double-restore stock and cancelled order cannot advance', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        $productId = 3;
        $qty = 2;
        $stockBefore = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        $orderId = $createQuickOrder($productId, $qty);

        [$admin, $adminCsrf] = $loginAdmin();

        // First cancel
        $admin->post('/admin/orders/cancel', ['_csrf_token' => $adminCsrf, 'order_id' => $orderId, 'redirect_to' => 'show'], false);
        TestRunner::assertSame($stockBefore, (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn());

        // Second cancel attempt
        $admin->post('/admin/orders/cancel', ['_csrf_token' => $adminCsrf, 'order_id' => $orderId, 'redirect_to' => 'show'], false);
        TestRunner::assertSame($stockBefore, (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn(), 'Double-cancel must NOT restore stock twice');

        // Advance attempt on cancelled order
        $admin->post('/admin/orders/advance', ['_csrf_token' => $adminCsrf, 'order_id' => $orderId, 'redirect_to' => 'show'], false);
        TestRunner::assertSame('cancelled', (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn(), 'Cancelled order must not advance');
    });

    $runner->test('T5.7', 'Cancel at shipping step is blocked and stock_qty is NOT restored', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        $productId = 3;
        $qty = 1;
        $stockBefore = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        $orderId = $createQuickOrder($productId, $qty);

        [$admin, $adminCsrf] = $loginAdmin();

        // Advance pending -> confirmed -> packing -> shipping (3 steps)
        for ($i = 0; $i < 3; $i++) {
            $admin->post('/admin/orders/advance', [
                '_csrf_token' => $adminCsrf,
                'order_id'    => $orderId,
                'redirect_to' => 'show',
            ], false);
        }

        TestRunner::assertSame('shipping', (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn());
        $stockAtShipping = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        TestRunner::assertSame($stockBefore - $qty, $stockAtShipping);

        // Attempt cancel at shipping -> must be rejected
        $admin->post('/admin/orders/cancel', [
            '_csrf_token' => $adminCsrf,
            'order_id'    => $orderId,
            'note'        => 'Thử hủy khi đang giao',
            'redirect_to' => 'show',
        ], false);

        $statusAfter = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
        $stockAfter = (int) $testPdo->query("SELECT stock_qty FROM products WHERE id = {$productId}")->fetchColumn();
        TestRunner::assertSame('shipping', $statusAfter, 'Order in shipping must not be cancellable');
        TestRunner::assertSame($stockAtShipping, $stockAfter, 'Stock must not be restored when shipping cancel is rejected');
    });

    $runner->test('T5.8', 'Edge case: Cancel order with long Admin note (240 chars) handles VARCHAR(255) safely', static function () use ($testPdo, $loginAdmin, $createQuickOrder): void {
        $orderId = $createQuickOrder(5, 1);
        [$admin, $adminCsrf] = $loginAdmin();

        $longNote = str_repeat('A', 240);
        $admin->post('/admin/orders/cancel', [
            '_csrf_token' => $adminCsrf,
            'order_id'    => $orderId,
            'note'        => $longNote,
            'redirect_to' => 'show',
        ], false);

        $status = (string) $testPdo->query("SELECT status FROM orders WHERE id = {$orderId}")->fetchColumn();
        $detail = $admin->get('/admin/orders/show?id=' . $orderId, true);

        TestRunner::assertSame(
            'cancelled',
            $status,
            'BUG DETECTED: Long cancel note caused DB error / rollback (Order.php:267-269 appends 27 chars without VARCHAR(255) length guard). Flash excerpt: ' . (preg_match('/alert-error[^>]*>(.*?)<\/div>/s', $detail['body'], $m) ? trim(strip_tags($m[1])) : 'none')
        );
    });

    $runner->test('T5.9', 'Data safety: Main mini_ecommerce_db is 100% unmodified after entire test run', static function () use ($mainPdo, $ctx): void {
        $afterSnapshot = DbHelper::snapshotMainDb($mainPdo);
        TestRunner::assertSame(
            $ctx['mainSnapshotBefore'],
            $afterSnapshot,
            'Main database mini_ecommerce_db was unexpectedly modified during tests!'
        );
    });
};
