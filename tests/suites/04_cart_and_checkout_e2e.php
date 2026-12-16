<?php

declare(strict_types=1);

return static function (TestRunner $runner, array &$ctx): void {
    $baseUrl = $ctx['baseUrl'];
    $testPdo = $ctx['testPdo'];
    $runner->suite('4. Cart, Checkout Wizard 3 Steps & Stock Transaction (E2E)');

    $runner->test('T4.1', 'Product listing, keyword search, and detail routes (query & clean URL)', static function () use ($baseUrl): void {
        $client = new HttpClient($baseUrl);

        $home = $client->get('/', false);
        TestRunner::assertSame(200, $home['status']);
        TestRunner::assertContains('Bàn phím cơ KeyPro K75 Wireless', $home['body']);

        $search = $client->get('/?q=KeyPro', false);
        TestRunner::assertSame(200, $search['status']);
        TestRunner::assertContains('KeyPro K75', $search['body']);
        TestRunner::assertNotContains('StudioAir ANC', $search['body']);

        $detailQuery = $client->get('/products/show?id=1', false);
        TestRunner::assertSame(200, $detailQuery['status']);
        TestRunner::assertContains('KeyPro K75', $detailQuery['body']);

        $detailClean = $client->get('/products/1', false);
        TestRunner::assertSame(200, $detailClean['status']);
        TestRunner::assertContains('KeyPro K75', $detailClean['body']);
    });

    $runner->test('T4.2', 'Cart add, update, stock cap enforcement, and remove item', static function () use ($baseUrl, $testPdo): void {
        $client = new HttpClient($baseUrl);
        $csrf = $client->fetchCsrfToken('/');

        // Product #6 has stock_qty = 3 in seed
        $stock6 = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 6')->fetchColumn();
        TestRunner::assertSame(3, $stock6);

        // Add product #6 qty 1
        $resAdd = $client->post('/cart/add', [
            '_csrf_token' => $csrf,
            'product_id'  => 6,
            'quantity'    => 1,
        ], false);
        TestRunner::assertSame(302, $resAdd['status']);
        TestRunner::assertSame('/cart', $resAdd['location']);

        // Update product #6 to qty 99 -> should cap at stock_qty (3)
        $cartPage = $client->get('/cart', true);
        $cartCsrf = $client->extractCsrfToken($cartPage['body']) ?? $csrf;
        $client->post('/cart/update', [
            '_csrf_token' => $cartCsrf,
            'quantities'  => [6 => 99],
        ], false);

        $cartAfter = $client->get('/cart', true);
        TestRunner::assertContains('chỉ còn 3 sản phẩm trong kho', $cartAfter['body']);
        TestRunner::assertContains('value="3"', $cartAfter['body']);

        // Remove product #6
        $client->post('/cart/remove', [
            '_csrf_token' => $cartCsrf,
            'product_id'  => 6,
        ], false);

        $emptyCart = $client->get('/cart', true);
        TestRunner::assertContains('Giỏ hàng của bạn đang trống', $emptyCart['body']);
    });

    $runner->test('T4.3', 'Checkout Wizard blocks jumping to Step 2 or Step 3 before Step 1', static function () use ($baseUrl): void {
        $customer = new HttpClient($baseUrl);
        $csrf = $customer->fetchCsrfToken('/login');
        $customer->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        // Add item to cart so ensureCheckoutReady passes
        $csrf2 = $customer->fetchCsrfToken('/');
        $customer->post('/cart/add', [
            '_csrf_token' => $csrf2,
            'product_id'  => 1,
            'quantity'    => 1,
        ], false);

        $step2 = $customer->get('/checkout/step-2', false);
        TestRunner::assertSame(302, $step2['status']);
        TestRunner::assertSame('/checkout/step-1', $step2['location'], 'Step 2 must redirect to Step 1 when Step 1 incomplete');

        $step3 = $customer->get('/checkout/step-3', false);
        TestRunner::assertSame(302, $step3['status']);
        TestRunner::assertSame('/checkout/step-1', $step3['location'], 'Step 3 must redirect to Step 1 when Step 1 incomplete');
    });

    $runner->test('T4.4', 'Checkout Step 1 validation prevents bypassing into Step 2 with empty phone/address', static function () use ($baseUrl): void {
        $customer = new HttpClient($baseUrl);
        $csrf = $customer->fetchCsrfToken('/login');
        $customer->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        $csrf2 = $customer->fetchCsrfToken('/');
        $customer->post('/cart/add', [
            '_csrf_token' => $csrf2,
            'product_id'  => 1,
            'quantity'    => 1,
        ], false);

        $step1Csrf = $customer->fetchCsrfToken('/checkout/step-1');
        $resPost1 = $customer->post('/checkout/step-1', [
            '_csrf_token'      => $step1Csrf,
            'customer_name'    => 'Khách Thiếu Thông Tin',
            'customer_phone'   => '',
            'shipping_address' => '',
            'note'             => '',
        ], false);

        TestRunner::assertSame(302, $resPost1['status']);
        TestRunner::assertSame('/checkout/step-1', $resPost1['location']);

        // Now try accessing Step 2 directly after failed Step 1 submit
        $step2Bypass = $customer->get('/checkout/step-2', false);
        TestRunner::assertSame(
            '/checkout/step-1',
            $step2Bypass['location'],
            'BUG DETECTED: Incomplete Step 1 saved to session before validation; GET /checkout/step-2 allowed HTTP ' . $step2Bypass['status'] . ' (CheckoutController.php:62,75,111,137)'
        );
    });

    $runner->test('T4.5', 'Full Checkout Wizard 3-step order placement deducts stock & logs initial pending status', static function () use ($baseUrl, $testPdo, &$ctx): void {
        $customer = new HttpClient($baseUrl);
        $csrf = $customer->fetchCsrfToken('/login');
        $customer->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        $stock1Before = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();
        $stock2Before = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 2')->fetchColumn();

        $csrf2 = $customer->fetchCsrfToken('/');
        $customer->post('/cart/add', ['_csrf_token' => $csrf2, 'product_id' => 1, 'quantity' => 2], false);
        $customer->post('/cart/add', ['_csrf_token' => $csrf2, 'product_id' => 2, 'quantity' => 1], false);

        // Step 1
        $s1Csrf = $customer->fetchCsrfToken('/checkout/step-1');
        $r1 = $customer->post('/checkout/step-1', [
            '_csrf_token'      => $s1Csrf,
            'customer_name'    => 'Nguyễn Minh Anh',
            'customer_phone'   => '0909123456',
            'shipping_address' => '45 Lê Lợi, Quận 1, TP.HCM',
            'note'             => 'Đơn E2E tự động',
        ], false);
        TestRunner::assertSame(302, $r1['status']);
        TestRunner::assertSame('/checkout/step-2', $r1['location']);

        // Step 2
        $s2Page = $customer->get('/checkout/step-2', false);
        TestRunner::assertSame(200, $s2Page['status']);
        $s2Csrf = $customer->extractCsrfToken($s2Page['body']) ?? $s1Csrf;
        $r2 = $customer->post('/checkout/step-2', [
            '_csrf_token'    => $s2Csrf,
            'payment_method' => 'bank_transfer',
        ], false);
        TestRunner::assertSame(302, $r2['status']);
        TestRunner::assertSame('/checkout/step-3', $r2['location']);

        // Step 3 Review
        $s3Page = $customer->get('/checkout/step-3', false);
        TestRunner::assertSame(200, $s3Page['status']);
        TestRunner::assertContains('Nguyễn Minh Anh', $s3Page['body']);
        TestRunner::assertContains('Chuyển khoản ngân hàng', $s3Page['body']);
        TestRunner::assertContains('4.490.000', $s3Page['body']);

        // Place Order
        $s3Csrf = $customer->extractCsrfToken($s3Page['body']) ?? $s2Csrf;
        $r3 = $customer->post('/checkout/place-order', ['_csrf_token' => $s3Csrf], false);
        TestRunner::assertSame(302, $r3['status']);
        TestRunner::assertTrue(
            is_string($r3['location']) && preg_match('#^/orders/show\?id=(\d+)$#', $r3['location'], $m) === 1,
            'Expected redirect to /orders/show?id=<newId>, got ' . var_export($r3['location'], true)
        );

        $newOrderId = (int) $m[1];
        $ctx['createdOrderId'] = $newOrderId;

        // Verify DB order
        $order = $testPdo->query("SELECT * FROM orders WHERE id = {$newOrderId}")->fetch();
        TestRunner::assertTrue($order !== false, 'Created order row not found in DB');
        TestRunner::assertSame('pending', $order['status']);
        TestRunner::assertSame('bank_transfer', $order['payment_method']);
        TestRunner::assertEquals(4490000, (int) $order['total_amount']);

        // Verify order_items
        $items = $testPdo->query("SELECT * FROM order_items WHERE order_id = {$newOrderId} ORDER BY product_id ASC")->fetchAll();
        TestRunner::assertSame(2, count($items), 'Expected 2 order_items rows');
        TestRunner::assertSame(2, (int) $items[0]['quantity']);
        TestRunner::assertSame(1, (int) $items[1]['quantity']);

        // Verify stock deduction
        $stock1After = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();
        $stock2After = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 2')->fetchColumn();
        TestRunner::assertSame($stock1Before - 2, $stock1After, 'Product #1 stock_qty not deducted properly');
        TestRunner::assertSame($stock2Before - 1, $stock2After, 'Product #2 stock_qty not deducted properly');

        // Verify initial order_status_logs entry
        $logs = $testPdo->query("SELECT * FROM order_status_logs WHERE order_id = {$newOrderId} ORDER BY id ASC")->fetchAll();
        TestRunner::assertSame(1, count($logs), 'Expected exactly 1 initial status log');
        TestRunner::assertSame(null, $logs[0]['from_status']);
        TestRunner::assertSame('pending', $logs[0]['to_status']);
        TestRunner::assertSame(2, (int) $logs[0]['changed_by']);

        // Verify cart cleared
        $cartAfterOrder = $customer->get('/cart', true);
        TestRunner::assertContains('Giỏ hàng của bạn đang trống', $cartAfterOrder['body']);
    });

    $runner->test('T4.6', 'PDO Transaction rolls back completely when one item has insufficient stock', static function () use ($testPdo): void {
        Database::setConnection($testPdo);

        $ordersBefore = (int) $testPdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $itemsBefore = (int) $testPdo->query('SELECT COUNT(*) FROM order_items')->fetchColumn();
        $logsBefore = (int) $testPdo->query('SELECT COUNT(*) FROM order_status_logs')->fetchColumn();
        $stock1Before = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn();
        $stock6Before = (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 6')->fetchColumn();

        TestRunner::assertThrows(RuntimeException::class, static function () use ($stock6Before): void {
            Order::createWithTransaction(
                2,
                [
                    'customer_name'    => 'Rollback Test',
                    'customer_phone'   => '0909000111',
                    'shipping_address' => '123 Test Street',
                    'note'             => '',
                ],
                'cod',
                [
                    1 => 1,                  // Valid quantity
                    6 => $stock6Before + 5,  // Exceeds stock_qty -> must fail and rollback item #1 too
                ]
            );
        });

        TestRunner::assertSame($ordersBefore, (int) $testPdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(), 'orders count changed after rollback');
        TestRunner::assertSame($itemsBefore, (int) $testPdo->query('SELECT COUNT(*) FROM order_items')->fetchColumn(), 'order_items count changed after rollback');
        TestRunner::assertSame($logsBefore, (int) $testPdo->query('SELECT COUNT(*) FROM order_status_logs')->fetchColumn(), 'order_status_logs count changed after rollback');
        TestRunner::assertSame($stock1Before, (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 1')->fetchColumn(), 'Product #1 stock must be rolled back');
        TestRunner::assertSame($stock6Before, (int) $testPdo->query('SELECT stock_qty FROM products WHERE id = 6')->fetchColumn(), 'Product #6 stock must remain unchanged');
    });
};
