<?php

function ensureProviderPaymentViewsTable(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS provider_payment_views (
            provider_id INT NOT NULL,
            payment_id INT NOT NULL,
            seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (provider_id, payment_id),
            KEY idx_provider_payment_views_payment (payment_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $done = true;
}

function getProviderUnreadPaymentCount(PDO $pdo, int $providerId): int
{
    ensureProviderPaymentViewsTable($pdo);

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM payments p
        JOIN bookings b ON b.booking_id = p.booking_id
        LEFT JOIN provider_payment_views pv
            ON pv.payment_id = p.payment_id
           AND pv.provider_id = b.provider_id
        WHERE b.provider_id = ?
          AND p.payment_status = 'Paid'
          AND pv.payment_id IS NULL
    ");
    $stmt->execute([$providerId]);

    return (int)$stmt->fetchColumn();
}

function getProviderUnreadPaymentIds(PDO $pdo, int $providerId): array
{
    ensureProviderPaymentViewsTable($pdo);

    $stmt = $pdo->prepare("
        SELECT p.payment_id
        FROM payments p
        JOIN bookings b ON b.booking_id = p.booking_id
        LEFT JOIN provider_payment_views pv
            ON pv.payment_id = p.payment_id
           AND pv.provider_id = b.provider_id
        WHERE b.provider_id = ?
          AND p.payment_status = 'Paid'
          AND pv.payment_id IS NULL
    ");
    $stmt->execute([$providerId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

function markProviderPaymentsSeen(PDO $pdo, int $providerId, array $paymentIds): void
{
    ensureProviderPaymentViewsTable($pdo);

    $paymentIds = array_values(array_unique(array_filter(array_map('intval', $paymentIds))));
    if (empty($paymentIds)) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($paymentIds), '?'));
    $params = array_merge([$providerId], $paymentIds);

    $stmt = $pdo->prepare("
        INSERT INTO provider_payment_views (provider_id, payment_id, seen_at)
        SELECT ?, p.payment_id, NOW()
        FROM payments p
        JOIN bookings b ON b.booking_id = p.booking_id
        WHERE b.provider_id = ?
          AND p.payment_status = 'Paid'
          AND p.payment_id IN ($placeholders)
        ON DUPLICATE KEY UPDATE seen_at = VALUES(seen_at)
    ");
    $stmt->execute(array_merge([$providerId, $providerId], $paymentIds));
}
