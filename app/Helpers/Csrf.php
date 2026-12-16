<?php

declare(strict_types=1);

class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . View::e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $sessionToken = $_SESSION[self::SESSION_KEY] ?? '';
        if ($sessionToken === '' || $token === null || $token === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    public static function requireValid(string $fallbackPath = '/'): void
    {
        $submitted = $_POST['_csrf_token'] ?? null;
        if (!self::verify(is_string($submitted) ? $submitted : null)) {
            Flash::set('error', 'Phiên biểu mẫu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            View::redirect($fallbackPath);
        }
    }
}
