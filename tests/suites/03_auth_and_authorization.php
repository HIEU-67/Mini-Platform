<?php

declare(strict_types=1);

return static function (TestRunner $runner, array $ctx): void {
    $baseUrl = $ctx['baseUrl'];
    $testPdo = $ctx['testPdo'];
    $runner->suite('3. Authentication, Authorization, IDOR & CSRF (E2E HTTP)');

    $runner->test('T3.1', 'Unauthenticated guest is redirected to /login for protected routes', static function () use ($baseUrl): void {
        $guest = new HttpClient($baseUrl);
        foreach (['/orders', '/orders/show?id=1', '/checkout/step-1', '/admin/orders', '/admin/orders/show?id=1'] as $path) {
            $res = $guest->get($path, false);
            TestRunner::assertSame(302, $res['status'], "Expected 302 redirect on {$path}");
            TestRunner::assertSame('/login', $res['location'], "Expected redirect to /login on {$path}");
        }
    });

    $runner->test('T3.2', 'Login rejects invalid password and stays unauthenticated', static function () use ($baseUrl): void {
        $client = new HttpClient($baseUrl);
        $csrf = $client->fetchCsrfToken('/login');
        $res = $client->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'WrongPassword999!',
        ], false);

        TestRunner::assertSame(302, $res['status']);
        TestRunner::assertSame('/login', $res['location']);

        $loginPage = $client->get('/login', true);
        TestRunner::assertContains('Email hoặc mật khẩu không chính xác', $loginPage['body']);

        $ordersCheck = $client->get('/orders', false);
        TestRunner::assertSame('/login', $ordersCheck['location'], 'Failed login must not grant access to /orders');
    });

    $runner->test('T3.3', 'Customer login succeeds and grants access to own orders', static function () use ($baseUrl): void {
        $customer = new HttpClient($baseUrl);
        $csrf = $customer->fetchCsrfToken('/login');
        $res = $customer->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        TestRunner::assertSame(302, $res['status']);
        TestRunner::assertSame('/', $res['location']);

        $ordersRes = $customer->get('/orders', false);
        TestRunner::assertSame(200, $ordersRes['status']);
        TestRunner::assertContains('ORD-20261215-0001', $ordersRes['body']);
    });

    $runner->test('T3.4', 'Customer is blocked from Admin routes and mutating Admin actions', static function () use ($baseUrl, $testPdo): void {
        $customer = new HttpClient($baseUrl);
        $csrf = $customer->fetchCsrfToken('/login');
        $customer->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        // GET /admin/orders must redirect to /
        $resAdmin = $customer->get('/admin/orders', false);
        TestRunner::assertSame(302, $resAdmin['status']);
        TestRunner::assertSame('/', $resAdmin['location'], 'Customer must be blocked from /admin/orders');

        // POST /admin/orders/advance must be blocked and leave order #1 unchanged
        $csrfAfter = $customer->fetchCsrfToken('/');
        $resAdv = $customer->post('/admin/orders/advance', [
            '_csrf_token' => $csrfAfter,
            'order_id'    => 1,
            'note'        => 'Unauthorized customer attempt',
        ], false);
        TestRunner::assertSame(302, $resAdv['status']);
        TestRunner::assertSame('/', $resAdv['location']);

        // POST /admin/orders/cancel must be blocked
        $resCancel = $customer->post('/admin/orders/cancel', [
            '_csrf_token' => $csrfAfter,
            'order_id'    => 1,
            'note'        => 'Unauthorized cancel attempt',
        ], false);
        TestRunner::assertSame(302, $resCancel['status']);
        TestRunner::assertSame('/', $resCancel['location']);

        $status = (string) $testPdo->query('SELECT status FROM orders WHERE id = 1')->fetchColumn();
        TestRunner::assertSame('packing', $status, 'Order #1 status must remain unchanged after unauthorized customer POST');
    });

    $runner->test('T3.5', 'New customer registration succeeds and IDOR check blocks viewing another user order', static function () use ($baseUrl, $testPdo): void {
        $customer2 = new HttpClient($baseUrl);
        $csrf = $customer2->fetchCsrfToken('/register');

        $res = $customer2->post('/register', [
            '_csrf_token'      => $csrf,
            'full_name'        => 'Trần Kiểm Thử',
            'email'            => 'e2e_customer2@miniplatform.local',
            'phone'            => '0911222333',
            'address'          => '99 Hai Bà Trưng, Quận 1, TP.HCM',
            'password'         => 'TestPass@123',
            'password_confirm' => 'TestPass@123',
        ], false);

        TestRunner::assertSame(302, $res['status']);
        TestRunner::assertSame('/', $res['location']);

        $created = $testPdo->query("SELECT id, role FROM users WHERE email = 'e2e_customer2@miniplatform.local'")->fetch();
        TestRunner::assertTrue($created !== false && $created['role'] === 'customer', 'Registered user must have customer role');

        // Try viewing Customer 1's order #1
        $idorRes = $customer2->get('/orders/show?id=1', false);
        TestRunner::assertSame(302, $idorRes['status'], 'Customer 2 must not view Customer 1 order');
        TestRunner::assertSame('/orders', $idorRes['location']);
    });

    $runner->test('T3.6', 'CSRF middleware rejects POST requests with missing or invalid tokens', static function () use ($baseUrl, $testPdo): void {
        $client = new HttpClient($baseUrl);
        $client->get('/login', false);

        // Missing token on /login
        $resLogin = $client->post('/login', [
            'email'    => 'admin@miniplatform.local',
            'password' => 'Admin@123',
        ], false);
        TestRunner::assertSame(302, $resLogin['status']);
        TestRunner::assertSame('/login', $resLogin['location']);
        TestRunner::assertSame('/login', $client->get('/admin/orders', false)['location'], 'Forged login without CSRF must fail');

        // Login legitimately as admin, then test forged CSRF on /admin/orders/advance
        $csrf = $client->fetchCsrfToken('/login');
        $client->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'admin@miniplatform.local',
            'password'    => 'Admin@123',
        ], false);

        $resForged = $client->post('/admin/orders/advance', [
            '_csrf_token' => 'forged-invalid-token-12345',
            'order_id'    => 1,
        ], false);
        TestRunner::assertSame(302, $resForged['status']);
        $status = (string) $testPdo->query('SELECT status FROM orders WHERE id = 1')->fetchColumn();
        TestRunner::assertSame('packing', $status, 'Invalid CSRF token must not mutate order status');
    });

    $runner->test('T3.7', 'Admin login succeeds and grants access to Admin order dashboard & detail', static function () use ($baseUrl): void {
        $admin = new HttpClient($baseUrl);
        $csrf = $admin->fetchCsrfToken('/login');
        $res = $admin->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'admin@miniplatform.local',
            'password'    => 'Admin@123',
        ], false);

        TestRunner::assertSame(302, $res['status']);
        TestRunner::assertSame('/admin/orders', $res['location']);

        $dash = $admin->get('/admin/orders', false);
        TestRunner::assertSame(200, $dash['status']);
        TestRunner::assertContains('Quản lý đơn hàng (Admin)', $dash['body']);

        $detail = $admin->get('/admin/orders/show?id=1', false);
        TestRunner::assertSame(200, $detail['status']);
        TestRunner::assertContains('ORD-20261215-0001', $detail['body']);
    });

    $runner->test('T3.8', 'Logout terminates authenticated session cleanly', static function () use ($baseUrl): void {
        $client = new HttpClient($baseUrl);
        $csrf = $client->fetchCsrfToken('/login');
        $client->post('/login', [
            '_csrf_token' => $csrf,
            'email'       => 'customer@miniplatform.local',
            'password'    => 'Customer@123',
        ], false);

        $home = $client->get('/', true);
        $logoutCsrf = $client->extractCsrfToken($home['body']) ?? $csrf;
        $logoutRes = $client->post('/logout', ['_csrf_token' => $logoutCsrf], false);

        TestRunner::assertSame(302, $logoutRes['status']);
        TestRunner::assertSame('/login', $logoutRes['location']);
        TestRunner::assertSame('/login', $client->get('/orders', false)['location'], 'Session must be cleared after logout');
    });

    $runner->test('T3.9', 'Security check: Session cookie sets HttpOnly and SameSite attributes', static function () use ($baseUrl): void {
        $fresh = new HttpClient($baseUrl);
        $res = $fresh->get('/login', false);
        $setCookies = $res['headers']['set-cookie'] ?? [];
        $sessionCookie = '';
        foreach ($setCookies as $cookie) {
            if (stripos($cookie, 'PHPSESSID=') !== false) {
                $sessionCookie = $cookie;
                break;
            }
        }

        TestRunner::assertTrue($sessionCookie !== '', 'Expected Set-Cookie header for PHPSESSID');
        TestRunner::assertTrue(
            stripos($sessionCookie, 'httponly') !== false && stripos($sessionCookie, 'samesite') !== false,
            "Session cookie missing HttpOnly/SameSite security flags (got: {$sessionCookie}). See public/index.php:5-7"
        );
    });
};
