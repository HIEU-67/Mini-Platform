<?php

declare(strict_types=1);

class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
            'phone'     => $user['phone'] ?? '',
            'address'   => $user['address'] ?? '',
        ];

        if (($user['role'] ?? '') === 'admin') {
            unset($_SESSION['cart'], $_SESSION['checkout'], $_SESSION['_old_checkout_shipping']);
        }
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['checkout']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('warning', 'Vui lòng đăng nhập để tiếp tục.');
            View::redirect('/login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            Flash::set('error', 'Bạn không có quyền truy cập khu vực quản trị.');
            View::redirect('/');
        }
    }

    public static function forbidAdminForShopping(): void
    {
        if (self::isAdmin()) {
            Flash::set('error', 'Tài khoản quản trị (Admin) không sử dụng chức năng giỏ hàng và đặt đơn hàng.');
            View::redirect('/admin/orders');
        }
    }
}
