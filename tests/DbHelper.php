<?php

declare(strict_types=1);

class DbHelper
{
    public static function getConfig(): array
    {
        $config = [
            'host'     => '127.0.0.1',
            'port'     => 3306,
            'dbname'   => 'mini_ecommerce_db',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ];

        $localConfigPath = dirname(__DIR__) . '/config/database.local.php';
        if (is_file($localConfigPath)) {
            $overrides = require $localConfigPath;
            if (is_array($overrides)) {
                $config = array_merge($config, $overrides);
            }
        }

        return $config;
    }

    public static function connectServer(): PDO
    {
        $cfg = self::getConfig();
        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], (int) $cfg['port'], $cfg['charset']);
        return new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function connectTo(string $dbName): PDO
    {
        $cfg = self::getConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            (int) $cfg['port'],
            $dbName,
            $cfg['charset']
        );
        return new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    /**
     * Create an isolated ephemeral test database from schema.sql + seed.sql
     * without modifying the main database or any SQL file on disk.
     */
    public static function createIsolatedTestDatabase(string $testDbName): PDO
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $testDbName)) {
            throw new InvalidArgumentException('Invalid test database name.');
        }

        $rootDir = dirname(__DIR__);
        $schemaSql = file_get_contents($rootDir . '/database/schema.sql');
        $seedSql = file_get_contents($rootDir . '/database/seed.sql');
        if ($schemaSql === false || $seedSql === false) {
            throw new RuntimeException('Cannot read database/schema.sql or database/seed.sql.');
        }

        $serverPdo = self::connectServer();
        $serverPdo->exec("DROP DATABASE IF EXISTS `{$testDbName}`");

        $rewrittenSchema = str_replace('`mini_ecommerce_db`', "`{$testDbName}`", $schemaSql);
        $rewrittenSeed = str_replace('`mini_ecommerce_db`', "`{$testDbName}`", $seedSql);

        self::executeSqlScript($serverPdo, $rewrittenSchema);
        self::executeSqlScript($serverPdo, $rewrittenSeed);

        return self::connectTo($testDbName);
    }

    public static function dropTestDatabase(string $testDbName): void
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $testDbName)) {
            return;
        }
        try {
            $serverPdo = self::connectServer();
            $serverPdo->exec("DROP DATABASE IF EXISTS `{$testDbName}`");
        } catch (Throwable $e) {
            fwrite(STDERR, "[WARN] Failed to drop test database {$testDbName}: {$e->getMessage()}" . PHP_EOL);
        }
    }

    /**
     * Snapshot main database row counts & product stock quantities to prove zero mutation.
     */
    public static function snapshotMainDb(PDO $pdo): array
    {
        $tables = ['users', 'products', 'orders', 'order_items', 'order_status_logs'];
        $counts = [];
        foreach ($tables as $t) {
            $counts[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        }
        $stocks = $pdo->query('SELECT id, stock_qty FROM products ORDER BY id ASC')->fetchAll();
        $orderStatuses = $pdo->query('SELECT id, status FROM orders ORDER BY id ASC')->fetchAll();

        return [
            'counts'         => $counts,
            'stocks'         => $stocks,
            'order_statuses' => $orderStatuses,
        ];
    }

    private static function executeSqlScript(PDO $pdo, string $sql): void
    {
        // Strip single-line SQL comments starting with --
        $lines = preg_split('/\R/', $sql) ?: [];
        $cleaned = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*--/', $line)) {
                continue;
            }
            $cleaned[] = $line;
        }
        $script = implode("\n", $cleaned);

        // Split statements by semicolon followed by newline/end-of-file
        $statements = preg_split('/;\s*(?:\R|$)/', $script) ?: [];
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') {
                continue;
            }
            $pdo->exec($stmt);
        }
    }
}
