<?php

declare(strict_types=1);

/**
 * Automated End-to-End & Integration Test Runner
 * Project: Mini-Platform Thuong mai Don hang Da Buoc (PHP 8+ & MySQL XAMPP)
 *
 * Usage:
 *   php tests/run_all.php
 *
 * Safety:
 *   - Main database (`mini_ecommerce_db`) is ONLY queried read-only for schema verification.
 *   - All mutating tests run against an isolated ephemeral database (`mini_ecommerce_test_<rand>`)
 *     which is dropped automatically on shutdown.
 */

$rootDir = dirname(__DIR__);

require_once $rootDir . '/config/constants.php';
require_once $rootDir . '/config/database.php';
require_once $rootDir . '/app/Models/OrderStatusLog.php';
require_once $rootDir . '/app/Models/Order.php';
require_once $rootDir . '/app/Models/Product.php';
require_once $rootDir . '/app/Models/User.php';

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/DbHelper.php';
require_once __DIR__ . '/HttpClient.php';
require_once __DIR__ . '/ServerManager.php';

$runner = new TestRunner();
$dbConfig = DbHelper::getConfig();
$mainDbName = $dbConfig['dbname'];
$testDbName = 'mini_ecommerce_test_' . bin2hex(random_bytes(4));

$server = null;
$testDbCreated = false;

$cleanup = static function () use (&$server, &$testDbCreated, $testDbName): void {
    if ($server instanceof ServerManager) {
        $server->stop();
        $server = null;
    }
    if ($testDbCreated) {
        DbHelper::dropTestDatabase($testDbName);
        $testDbCreated = false;
        echo PHP_EOL . "[CLEANUP] Dropped isolated test database `{$testDbName}`." . PHP_EOL;
    }
};

register_shutdown_function($cleanup);

echo "========================================================================" . PHP_EOL;
echo "  Mini-Platform Automated E2E Test Suite (PHP " . PHP_VERSION . ")" . PHP_EOL;
echo "========================================================================" . PHP_EOL;

try {
    // 1. Connect read-only to main database & take pre-test snapshot
    $mainPdo = DbHelper::connectTo($mainDbName);
    $mainSnapshotBefore = DbHelper::snapshotMainDb($mainPdo);
    echo "[SETUP] Connected to main DB `{$mainDbName}` (read-only verification)." . PHP_EOL;

    // 2. Provision isolated ephemeral test database
    $testPdo = DbHelper::createIsolatedTestDatabase($testDbName);
    $testDbCreated = true;
    echo "[SETUP] Created isolated test DB `{$testDbName}` from schema.sql + seed.sql." . PHP_EOL;

    // 3. Start local PHP built-in test server bound to isolated test DB
    $server = new ServerManager($testDbName);
    $baseUrl = $server->getBaseUrl();
    echo "[SETUP] Started E2E test server at {$baseUrl}." . PHP_EOL;

    $ctx = [
        'rootDir'            => $rootDir,
        'mainDbName'         => $mainDbName,
        'mainPdo'            => $mainPdo,
        'mainSnapshotBefore' => $mainSnapshotBefore,
        'testDbName'         => $testDbName,
        'testPdo'            => $testPdo,
        'baseUrl'            => $baseUrl,
        'createdOrderId'     => null,
    ];

    $suiteFiles = [
        __DIR__ . '/suites/01_syntax_and_structure.php',
        __DIR__ . '/suites/02_database_and_schema.php',
        __DIR__ . '/suites/03_auth_and_authorization.php',
        __DIR__ . '/suites/04_cart_and_checkout_e2e.php',
        __DIR__ . '/suites/05_order_state_machine_and_cancel.php',
    ];

    foreach ($suiteFiles as $suiteFile) {
        $suiteFn = require $suiteFile;
        $suiteFn($runner, $ctx);
    }

    $exitCode = $runner->printSummary();
} catch (Throwable $e) {
    fwrite(STDERR, PHP_EOL . "[FATAL] Test harness error: {$e->getMessage()}" . PHP_EOL);
    $exitCode = 2;
} finally {
    $cleanup();
}

exit($exitCode);
