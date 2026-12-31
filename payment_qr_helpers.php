<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';

function eventoNormalizeBookingIds(array $bookingIds): array
{
    $bookingIds = array_values(array_unique(array_filter(array_map('intval', $bookingIds))));
    sort($bookingIds);
    return $bookingIds;
}

function eventoBookingIdsCsv(array $bookingIds): string
{
    return implode(',', eventoNormalizeBookingIds($bookingIds));
}

function eventoBookingIdsFromCsv(string $csv): array
{
    return eventoNormalizeBookingIds(explode(',', $csv));
}

function eventoEnsureQrPaymentTable(PDO $pdo): void
{
    static $created = false;
    if ($created) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS qr_payment_sessions (
            qr_payment_id INT AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(64) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            booking_ids VARCHAR(255) NOT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            reference_code VARCHAR(64) NOT NULL,
            status ENUM('pending','otp_sent','paid','expired') NOT NULL DEFAULT 'pending',
            otp_code VARCHAR(10) DEFAULT NULL,
            otp_expires_at DATETIME DEFAULT NULL,
            expires_at DATETIME NOT NULL,
            completed_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_qr_payment_lookup (user_id, status, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    eventoExpireQrPaymentSessions($pdo);
    $created = true;
}

function eventoExpireQrPaymentSessions(PDO $pdo): void
{
    $pdo->exec("
        UPDATE qr_payment_sessions
        SET status = 'expired'
        WHERE status IN ('pending','otp_sent')
          AND expires_at < NOW()
    ");
}

function eventoFindReusableQrPaymentSession(PDO $pdo, int $userId, string $bookingIdsCsv): ?array
{
    eventoEnsureQrPaymentTable($pdo);

    $stmt = $pdo->prepare("
        SELECT *
        FROM qr_payment_sessions
        WHERE user_id = ?
          AND booking_ids = ?
          AND status IN ('pending','otp_sent')
          AND expires_at >= NOW()
        ORDER BY qr_payment_id DESC
        LIMIT 1
    ");
    $stmt->execute([$userId, $bookingIdsCsv]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function eventoCreateOrReuseQrPaymentSession(PDO $pdo, int $userId, array $bookingIds, float $amount, string $referenceCode): array
{
    $bookingIds = eventoNormalizeBookingIds($bookingIds);
    $bookingIdsCsv = eventoBookingIdsCsv($bookingIds);

    $existing = eventoFindReusableQrPaymentSession($pdo, $userId, $bookingIdsCsv);
    if ($existing) {
        $pdo->prepare("
            UPDATE qr_payment_sessions
            SET amount = ?, reference_code = ?
            WHERE qr_payment_id = ?
        ")->execute([number_format($amount, 2, '.', ''), $referenceCode, $existing['qr_payment_id']]);

        $existing['amount'] = number_format($amount, 2, '.', '');
        $existing['reference_code'] = $referenceCode;
        return $existing;
    }

    $token = bin2hex(random_bytes(24));
    $pdo->prepare("
        INSERT INTO qr_payment_sessions (token, user_id, booking_ids, amount, reference_code, expires_at)
        VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 20 MINUTE))
    ")->execute([
        $token,
        $userId,
        $bookingIdsCsv,
        number_format($amount, 2, '.', ''),
        $referenceCode,
    ]);

    $stmt = $pdo->prepare("SELECT * FROM qr_payment_sessions WHERE token = ? LIMIT 1");
    $stmt->execute([$token]);
    return (array)$stmt->fetch(PDO::FETCH_ASSOC);
}

function eventoFindQrPaymentSessionByToken(PDO $pdo, string $token): ?array
{
    eventoEnsureQrPaymentTable($pdo);
    $stmt = $pdo->prepare("SELECT * FROM qr_payment_sessions WHERE token = ? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function eventoIssueQrPaymentOtp(PDO $pdo, int $qrPaymentId): string
{
    $otpCode = (string)random_int(100000, 999999);
    $pdo->prepare("
        UPDATE qr_payment_sessions
        SET status = 'otp_sent',
            otp_code = ?,
            otp_expires_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE),
            expires_at = DATE_ADD(NOW(), INTERVAL 20 MINUTE)
        WHERE qr_payment_id = ?
    ")->execute([$otpCode, $qrPaymentId]);

    return $otpCode;
}

function eventoMarkQrPaymentPaid(PDO $pdo, int $qrPaymentId): void
{
    $pdo->prepare("
        UPDATE qr_payment_sessions
        SET status = 'paid',
            otp_code = NULL,
            otp_expires_at = NULL,
            completed_at = NOW()
        WHERE qr_payment_id = ?
    ")->execute([$qrPaymentId]);
}

function eventoPublicBaseUrl(): string
{
    $envBase = trim((string)(getenv('EVENTO_PUBLIC_BASE_URL') ?: ''));
    if ($envBase !== '') {
        return rtrim($envBase, '/') . '/';
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if ($host !== '' && !in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
        return $scheme . '://' . $host . '/EVENTO/';
    }

    if (defined('BASE_URL')) {
        return rtrim((string)BASE_URL, '/') . '/';
    }

    return $scheme . '://' . $host . '/EVENTO/';
}

function eventoPublicUrlLooksLocal(string $url): bool
{
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) {
        return true;
    }

    return in_array(strtolower($host), ['localhost', '127.0.0.1'], true);
}

function eventoQrPaymentUrl(string $token): string
{
    return eventoPublicBaseUrl() . 'user/qr_pay.php?token=' . urlencode($token);
}

function eventoQrStatusUrl(string $token): string
{
    return 'qr_payment_status.php?token=' . urlencode($token);
}

function eventoQrServerImageUrl(string $targetUrl): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=16&data=' . rawurlencode($targetUrl);
}

function eventoFetchPayableBookings(PDO $pdo, int $userId, array $bookingIds): array
{
    $bookingIds = eventoNormalizeBookingIds($bookingIds);
    if (!$bookingIds) {
        return [];
    }

    $ph = implode(',', array_fill(0, count($bookingIds), '?'));
    $params = array_merge($bookingIds, [$userId]);
    $stmt = $pdo->prepare("
        SELECT b.booking_id, b.amount, sp.price, p.payment_id, p.payment_status
        FROM bookings b
        JOIN events e ON b.event_id = e.event_id
        JOIN service_providers sp ON b.provider_id = sp.provider_id
        LEFT JOIN payments p ON p.booking_id = b.booking_id
        WHERE b.booking_id IN ($ph) AND e.user_id = ?
        ORDER BY b.booking_id
    ");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function eventoFinalizeBookingPayments(PDO $pdo, int $userId, array $bookingIds): void
{
    $bookingIds = eventoNormalizeBookingIds($bookingIds);
    $rows = eventoFetchPayableBookings($pdo, $userId, $bookingIds);

    if (count($rows) !== count($bookingIds)) {
        throw new RuntimeException('Some bookings were not found for payment.');
    }

    $pdo->beginTransaction();
    try {
        foreach ($rows as $row) {
            $lineAmount = (float)($row['amount'] > 0 ? $row['amount'] : $row['price']);

            if (($row['payment_status'] ?? '') === 'Paid') {
                continue;
            }

            if (!empty($row['payment_id'])) {
                $pdo->prepare("UPDATE payments SET payment_status='Paid', amount=?, payment_date=NOW() WHERE payment_id=?")
                    ->execute([$lineAmount, $row['payment_id']]);
            } else {
                $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_status, payment_date) VALUES (?,?,'Paid',NOW())")
                    ->execute([$row['booking_id'], $lineAmount]);
            }

            $pdo->prepare("UPDATE bookings SET amount=? WHERE booking_id=?")
                ->execute([$lineAmount, $row['booking_id']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
