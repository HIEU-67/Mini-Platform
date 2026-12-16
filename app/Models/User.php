<?php

declare(strict_types=1);

class User
{
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, full_name, email, role, phone, address, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function createCustomer(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, phone, address)
             VALUES (:full_name, :email, :password_hash, :role, :phone, :address)'
        );
        $stmt->execute([
            ':full_name'     => trim($data['full_name']),
            ':email'         => strtolower(trim($data['email'])),
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role'          => 'customer',
            ':phone'         => trim($data['phone'] ?? ''),
            ':address'       => trim($data['address'] ?? ''),
        ]);

        return (int) $pdo->lastInsertId();
    }
}
