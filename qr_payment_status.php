<?php

declare(strict_types=1);

require_once '../config/db.php';
require_once 'payment_qr_helpers.php';

header('Content-Type: application/json');

$token = trim((string)($_GET['token'] ?? ''));
if ($token === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing token.']);
    exit;
}

$qrSession = eventoFindQrPaymentSessionByToken($pdo, $token);
if (!$qrSession) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'QR session not found.']);
    exit;
}

if (in_array($qrSession['status'], ['pending', 'otp_sent'], true) && strtotime((string)$qrSession['expires_at']) < time()) {
    $pdo->prepare("UPDATE qr_payment_sessions SET status='expired' WHERE qr_payment_id=?")->execute([$qrSession['qr_payment_id']]);
    $qrSession = eventoFindQrPaymentSessionByToken($pdo, $token);
}

$statusMessages = [
    'pending' => 'Waiting for phone scan and payment start.',
    'otp_sent' => 'OTP has been generated on phone. Waiting for verification.',
    'paid' => 'Payment completed successfully.',
    'expired' => 'QR session expired. Generate a fresh QR.',
];

echo json_encode([
    'ok' => true,
    'status' => $qrSession['status'],
    'message' => $statusMessages[$qrSession['status']] ?? 'Unknown status.',
    'amount' => $qrSession['amount'],
    'reference_code' => $qrSession['reference_code'],
    'completed_at' => $qrSession['completed_at'],
]);
