<?php

declare(strict_types=1);

class Database
{
    private static ?PDO $connection = null;

    /**
     * Allow injecting a custom PDO connection (e.g. for automated tests).
     */
    public static function setConnection(?PDO $pdo): void
    {
        self::$connection = $pdo;
    }

    /**
     * Get the shared PDO connection to MySQL XAMPP.
     */
    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = [
            'host'     => '127.0.0.1',
            'port'     => 3306,
            'dbname'   => 'mini_ecommerce_db',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ];

        $localConfigPath = __DIR__ . '/database.local.php';
        if (is_file($localConfigPath)) {
            $localOverrides = require $localConfigPath;
            if (is_array($localOverrides)) {
                $config = array_merge($config, $localOverrides);
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int) $config['port'],
            $config['dbname'],
            $config['charset']
        );

        try {
            self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Không thể kết nối tới cơ sở dữ liệu MySQL. Vui lòng kiểm tra XAMPP MySQL và file config/database.php. Chi tiết: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        return self::$connection;
    }
}
