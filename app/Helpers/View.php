<?php

declare(strict_types=1);

class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Auto-detect base path so links/assets work in XAMPP subdirectories
     * (e.g. /Mini-Platform/public) as well as root/built-in server.
     */
    public static function baseUrl(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.') {
            return '';
        }

        return rtrim($dir, '/');
    }

    public static function url(string $path = '/'): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($path === '/' || $path === '') {
            $normalized = '/';
        }

        $base = self::baseUrl();
        if ($base === '') {
            return $normalized;
        }

        return $normalized === '/' ? $base . '/' : $base . $normalized;
    }

    public static function asset(string $path): string
    {
        return self::url($path);
    }

    public static function formatVnd(float|int|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function render(string $view, array $data = [], ?string $pageTitle = null): void
    {
        $viewFile = VIEW_PATH . '/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('View không tồn tại: ' . self::e($view));
        }

        if ($pageTitle !== null) {
            $data['pageTitle'] = $pageTitle;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require VIEW_PATH . '/layouts/header.php';
        echo $content;
        require VIEW_PATH . '/layouts/footer.php';
    }
}
