<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

require_once dirname(__DIR__) . '/config/constants.php';
require_once ROOT_PATH . '/config/database.php';

// Helpers
require_once APP_PATH . '/Helpers/View.php';
require_once APP_PATH . '/Helpers/Flash.php';
require_once APP_PATH . '/Helpers/Csrf.php';
require_once APP_PATH . '/Helpers/Auth.php';

// Models
require_once APP_PATH . '/Models/User.php';
require_once APP_PATH . '/Models/Product.php';
require_once APP_PATH . '/Models/OrderStatusLog.php';
require_once APP_PATH . '/Models/Order.php';

// Controllers
require_once APP_PATH . '/Controllers/AuthController.php';
require_once APP_PATH . '/Controllers/ProductController.php';
require_once APP_PATH . '/Controllers/CartController.php';
require_once APP_PATH . '/Controllers/CheckoutController.php';
require_once APP_PATH . '/Controllers/OrderController.php';
require_once APP_PATH . '/Controllers/AdminOrderController.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Resolve route path cleanly across XAMPP subdirectories, mod_rewrite, and ?route=...
if (!empty($_GET['route'])) {
    $path = '/' . ltrim((string) $_GET['route'], '/');
} else {
    $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $baseUrl = View::baseUrl();
    if ($baseUrl !== '' && str_starts_with($requestUri, $baseUrl)) {
        $requestUri = substr($requestUri, strlen($baseUrl));
    }
    if (str_starts_with($requestUri, '/index.php')) {
        $requestUri = substr($requestUri, strlen('/index.php'));
    }
    $path = '/' . ltrim((string) $requestUri, '/');
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }
}

$routes = [
    'GET' => [
        '/'                    => [ProductController::class, 'index'],
        '/products'            => [ProductController::class, 'index'],
        '/products/show'       => [ProductController::class, 'show'],
        '/login'               => [AuthController::class, 'showLogin'],
        '/register'            => [AuthController::class, 'showRegister'],
        '/cart'                => [CartController::class, 'index'],
        '/checkout/step-1'     => [CheckoutController::class, 'step1'],
        '/checkout/step-2'     => [CheckoutController::class, 'step2'],
        '/checkout/step-3'     => [CheckoutController::class, 'step3'],
        '/orders'              => [OrderController::class, 'index'],
        '/orders/show'         => [OrderController::class, 'show'],
        '/admin/orders'        => [AdminOrderController::class, 'index'],
        '/admin/orders/show'   => [AdminOrderController::class, 'show'],
    ],
    'POST' => [
        '/login'                => [AuthController::class, 'login'],
        '/register'             => [AuthController::class, 'register'],
        '/logout'               => [AuthController::class, 'logout'],
        '/cart/add'             => [CartController::class, 'add'],
        '/cart/update'          => [CartController::class, 'update'],
        '/cart/remove'          => [CartController::class, 'remove'],
        '/cart/clear'           => [CartController::class, 'clear'],
        '/checkout/step-1'      => [CheckoutController::class, 'postStep1'],
        '/checkout/step-2'      => [CheckoutController::class, 'postStep2'],
        '/checkout/place-order' => [CheckoutController::class, 'placeOrder'],
        '/admin/orders/advance' => [AdminOrderController::class, 'advance'],
        '/admin/orders/cancel'  => [AdminOrderController::class, 'cancel'],
    ],
];

if (isset($routes[$method][$path])) {
    [$controllerClass, $action] = $routes[$method][$path];
    (new $controllerClass())->$action();
    exit;
}

// Optional clean numeric routes: /products/1, /orders/1, /admin/orders/1
if ($method === 'GET') {
    if (preg_match('#^/products/(\d+)$#', $path, $m)) {
        (new ProductController())->show((int) $m[1]);
        exit;
    }
    if (preg_match('#^/orders/(\d+)$#', $path, $m)) {
        (new OrderController())->show((int) $m[1]);
        exit;
    }
    if (preg_match('#^/admin/orders/(\d+)$#', $path, $m)) {
        (new AdminOrderController())->show((int) $m[1]);
        exit;
    }
}

http_response_code(404);
View::render('errors/404', ['path' => $path], '404 - Không tìm thấy trang');
