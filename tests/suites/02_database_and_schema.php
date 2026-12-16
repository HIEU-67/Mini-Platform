<?php

declare(strict_types=1);

return static function (TestRunner $runner, array $ctx): void {
    $mainPdo = $ctx['mainPdo'];
    $mainDbName = $ctx['mainDbName'];
    $runner->suite("2. Database Connection & Schema ({$mainDbName} - Read-Only)");

    $runner->test('T2.1', 'PDO connects to MySQL XAMPP and selects mini_ecommerce_db', static function () use ($mainPdo, $mainDbName): void {
        $currentDb = (string) $mainPdo->query('SELECT DATABASE()')->fetchColumn();
        TestRunner::assertSame($mainDbName, $currentDb, 'Connected to unexpected database');

        $version = (string) $mainPdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        TestRunner::assertTrue($version !== '', 'Server version should be non-empty');
    });

    $runner->test('T2.2', 'All 5 core tables exist with InnoDB engine and utf8mb4 collation', static function () use ($mainPdo, $mainDbName): void {
        $expectedTables = ['users', 'products', 'orders', 'order_items', 'order_status_logs'];

        $stmt = $mainPdo->prepare(
            'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :db'
        );
        $stmt->execute([':db' => $mainDbName]);
        $found = [];
        foreach ($stmt->fetchAll() as $row) {
            $found[$row['TABLE_NAME']] = $row;
        }

        foreach ($expectedTables as $table) {
            TestRunner::assertTrue(isset($found[$table]), "Missing table `{$table}` in {$mainDbName}");
            TestRunner::assertSame('InnoDB', $found[$table]['ENGINE'], "Table `{$table}` must use InnoDB for Transactions");
            TestRunner::assertContains('utf8mb4', (string) $found[$table]['TABLE_COLLATION'], "Table `{$table}` should use utf8mb4");
        }
    });

    $runner->test('T2.3', 'Core columns exist on users, products, orders, order_items, order_status_logs', static function () use ($mainPdo, $mainDbName): void {
        $requiredColumns = [
            'users'             => ['id', 'full_name', 'email', 'password_hash', 'role', 'phone', 'address', 'created_at'],
            'products'          => ['id', 'name', 'slug', 'description', 'price', 'stock_qty', 'image_path', 'is_active'],
            'orders'            => ['id', 'order_code', 'user_id', 'customer_name', 'customer_phone', 'shipping_address', 'payment_method', 'total_amount', 'status'],
            'order_items'       => ['id', 'order_id', 'product_id', 'product_name', 'unit_price', 'quantity', 'subtotal'],
            'order_status_logs' => ['id', 'order_id', 'from_status', 'to_status', 'changed_by', 'note', 'created_at'],
        ];

        $stmt = $mainPdo->prepare(
            'SELECT TABLE_NAME, COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :db'
        );
        $stmt->execute([':db' => $mainDbName]);
        $colsByTable = [];
        foreach ($stmt->fetchAll() as $row) {
            $colsByTable[$row['TABLE_NAME']][] = $row['COLUMN_NAME'];
        }

        foreach ($requiredColumns as $table => $cols) {
            $actual = $colsByTable[$table] ?? [];
            foreach ($cols as $col) {
                TestRunner::assertTrue(in_array($col, $actual, true), "Missing column `{$table}`.`{$col}`");
            }
        }
    });

    $runner->test('T2.4', 'Unique keys and Foreign Key constraints exist', static function () use ($mainPdo, $mainDbName): void {
        $stmt = $mainPdo->prepare(
            'SELECT CONSTRAINT_NAME, CONSTRAINT_TYPE
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = :db'
        );
        $stmt->execute([':db' => $mainDbName]);
        $constraints = [];
        foreach ($stmt->fetchAll() as $row) {
            $constraints[$row['CONSTRAINT_NAME']] = $row['CONSTRAINT_TYPE'];
        }

        foreach (['uq_users_email', 'uq_products_slug', 'uq_orders_code'] as $uq) {
            TestRunner::assertSame('UNIQUE', $constraints[$uq] ?? null, "Missing UNIQUE constraint {$uq}");
        }

        foreach (['fk_orders_user', 'fk_order_items_order', 'fk_order_items_product', 'fk_logs_order', 'fk_logs_user'] as $fk) {
            TestRunner::assertSame('FOREIGN KEY', $constraints[$fk] ?? null, "Missing FOREIGN KEY constraint {$fk}");
        }
    });

    $runner->test('T2.5', 'Seed accounts and baseline catalog exist in mini_ecommerce_db', static function () use ($mainPdo): void {
        $admin = $mainPdo->query("SELECT id, role FROM users WHERE email = 'admin@miniplatform.local' LIMIT 1")->fetch();
        $customer = $mainPdo->query("SELECT id, role FROM users WHERE email = 'customer@miniplatform.local' LIMIT 1")->fetch();
        $productCount = (int) $mainPdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();

        TestRunner::assertTrue($admin !== false && $admin['role'] === 'admin', 'Seed admin account missing or invalid role');
        TestRunner::assertTrue($customer !== false && $customer['role'] === 'customer', 'Seed customer account missing or invalid role');
        TestRunner::assertTrue($productCount >= 6, "Expected >= 6 active seed products, found {$productCount}");
    });
};
