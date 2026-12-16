<?php

declare(strict_types=1);

/**
 * Built-in PHP server router used exclusively by the automated E2E test suite.
 * Injects the isolated test database connection via Database::setConnection()
 * so tests never modify the main mini_ecommerce_db or application source files.
 */

$rootDir = dirname(__DIR__);
$publicDir = $rootDir . '/public';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Serve existing static assets directly
$staticFile = realpath($publicDir . $requestPath);
if ($staticFile !== false && str_starts_with($staticFile, realpath($publicDir) ?: $publicDir) && is_file($staticFile)) {
    return false;
}

// Normalize SCRIPT_NAME so View::baseUrl() resolves to '' identically to direct public/ serving
$_SERVER['SCRIPT_NAME'] = '/index.php';

$testDbName = getenv('MINI_PLATFORM_TEST_DB') ?: '';
if ($testDbName !== '') {
    require_once $rootDir . '/config/database.php';
    require_once __DIR__ . '/DbHelper.php';
    Database::setConnection(DbHelper::connectTo($testDbName));
}

require $publicDir . '/index.php';
