<?php

declare(strict_types=1);

class Product
{
    public static function allActive(string $search = ''): array
    {
        $pdo = Database::getConnection();
        $search = trim($search);

        if ($search !== '') {
            $stmt = $pdo->prepare(
                'SELECT * FROM products
                 WHERE is_active = 1 AND (name LIKE :q1 OR description LIKE :q2)
                 ORDER BY id ASC'
            );
            $like = '%' . $search . '%';
            $stmt->execute([':q1' => $like, ':q2' => $like]);
            return $stmt->fetchAll();
        }

        $stmt = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch();

        return $product ?: null;
    }

    /**
     * Fetch multiple active products keyed by ID.
     *
     * @param int[] $ids
     * @return array<int, array>
     */
    public static function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }

        $pdo = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 AND id IN ($placeholders)");
        $stmt->execute($cleanIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id']] = $row;
        }

        return $map;
    }
}
