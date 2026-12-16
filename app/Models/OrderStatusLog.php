<?php

declare(strict_types=1);

class OrderStatusLog
{
    public static function create(
        PDO $pdo,
        int $orderId,
        ?string $fromStatus,
        string $toStatus,
        ?int $changedBy,
        ?string $note = null
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO order_status_logs (order_id, from_status, to_status, changed_by, note)
             VALUES (:order_id, :from_status, :to_status, :changed_by, :note)'
        );
        $stmt->execute([
            ':order_id'    => $orderId,
            ':from_status' => $fromStatus,
            ':to_status'   => $toStatus,
            ':changed_by'  => $changedBy,
            ':note'        => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);
    }

    public static function getByOrderId(int $orderId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT l.*, u.full_name AS actor_name, u.role AS actor_role
             FROM order_status_logs l
             LEFT JOIN users u ON u.id = l.changed_by
             WHERE l.order_id = :order_id
             ORDER BY l.created_at ASC, l.id ASC'
        );
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll();
    }
}
