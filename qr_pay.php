<?php

declare(strict_types=1);

$page_title = 'Scan & Pay';
require_once '../config/db.php';
require_once 'payment_qr_helpers.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$errors = [];
$notice = '';
$demoOtp = '';

if ($token === '') {
    $errors[] = 'Missing payment token.';
}

$qrSession = $token !== '' ? eventoFindQrPaymentSessionByToken($pdo, $token) : null;
if (!$qrSession) {
    $errors[] = 'This payment link is invalid or no longer available.';
}

if ($qrSession && in_array($qrSession['status'], ['pending', 'otp_sent'], true) && strtotime((string)$qrSession['expires_at']) < time()) {
    $pdo->prepare("UPDATE qr_payment_sessions SET status='expired' WHERE qr_payment_id=?")->execute([$qrSession['qr_payment_id']]);
    $qrSession = eventoFindQrPaymentSessionByToken($pdo, $token);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $qrSession) {
    $action = trim((string)($_POST['action'] ?? ''));
    $submittedOtp = trim((string)($_POST['payment_otp'] ?? ''));

    if ($qrSession['status'] === 'paid') {
        $notice = 'Payment is already complete for this QR link.';
    } elseif ($qrSession['status'] === 'expired') {
        $errors[] = 'This QR payment session has expired. Please generate a new QR from desktop.';
    } elseif ($action === 'request_otp' || $action === 'resend_otp') {
        $demoOtp = eventoIssueQrPaymentOtp($pdo, (int)$qrSession['qr_payment_id']);
        $qrSession = eventoFindQrPaymentSessionByToken($pdo, $token);
        $notice = $action === 'resend_otp'
            ? 'A fresh demo OTP has been generated. Use the latest OTP shown below.'
            : 'Dummy OTP generated. Enter it below to simulate mobile payment confirmation.';
    } elseif ($action === 'verify_otp') {
        if ($submittedOtp === '') {
            $errors[] = 'Enter the OTP shown on this page.';
        } elseif (($qrSession['status'] ?? '') !== 'otp_sent') {
            $errors[] = 'Tap Pay Now first to generate OTP.';
        } elseif (empty($qrSession['otp_expires_at']) || strtotime((string)$qrSession['otp_expires_at']) < time()) {
            $errors[] = 'OTP expired. Please generate a fresh OTP.';
        } elseif (!hash_equals((string)($qrSession['otp_code'] ?? ''), $submittedOtp)) {
            $errors[] = 'Invalid OTP. Please try the latest OTP.';
        } else {
            try {
                eventoFinalizeBookingPayments($pdo, (int)$qrSession['user_id'], eventoBookingIdsFromCsv((string)$qrSession['booking_ids']));
                eventoMarkQrPaymentPaid($pdo, (int)$qrSession['qr_payment_id']);
                $qrSession = eventoFindQrPaymentSessionByToken($pdo, $token);
                $notice = 'Payment successful. You can now go back to the desktop screen.';
            } catch (Throwable $e) {
                $errors[] = 'Could not complete payment. Please try again.';
            }
        }
    }
}

$qrSession = $qrSession ?: [
    'amount' => '0.00',
    'reference_code' => 'NA',
    'status' => 'expired',
    'otp_code' => null,
    'expires_at' => date('Y-m-d H:i:s'),
];

$status = (string)$qrSession['status'];
$amount = number_format((float)$qrSession['amount'], 2);
$referenceCode = (string)$qrSession['reference_code'];
$timeLeft = max(0, strtotime((string)$qrSession['expires_at']) - time());
$minutesLeft = (int)floor($timeLeft / 60);
$secondsLeft = $timeLeft % 60;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($page_title) ?> - Evento</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --ink:#0d0b1a;--cream:#f7f4ff;--panel:#ffffff;--violet:#6a0dad;--navy:#1a1a6e;
            --gold:#e8a838;--muted:#7b768d;--border:rgba(106,13,173,.14);--ok:#0f9d58;--bad:#c0392b;
        }
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:linear-gradient(180deg,#f7f4ff,#ede8fb);font-family:'DM Sans',sans-serif;color:var(--ink)}
        .shell{max-width:440px;margin:0 auto;padding:26px 18px 48px}
        .hero{padding:18px 0 20px;text-align:center}
        .eyebrow{display:inline-block;padding:8px 12px;border-radius:999px;background:rgba(106,13,173,.08);color:var(--violet);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
        h1{font-family:'Cormorant Garamond',serif;font-size:2.3rem;font-weight:500;line-height:1;margin:14px 0 10px}
        .sub{font-size:14px;line-height:1.7;color:var(--muted);margin:0}
        .card{background:var(--panel);border:1px solid var(--border);border-radius:22px;padding:22px;box-shadow:0 18px 45px rgba(26,26,110,.08)}
        .status-chip{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;background:#f2eeff;color:var(--violet);font-size:12px;font-weight:700}
        .status-chip.ok{background:#e9fbf1;color:var(--ok)}
        .status-chip.bad{background:#fff1f0;color:var(--bad)}
        .amt{font-family:'Cormorant Garamond',serif;font-size:3rem;font-weight:600;margin:18px 0 4px}
        .meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:18px 0}
        .meta-box{padding:14px;border:1px solid var(--border);border-radius:14px;background:#fbfaff}
        .meta-label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
        .meta-value{font-size:14px;color:var(--ink);word-break:break-word}
        .note,.error,.demo-otp{border-radius:14px;padding:14px 16px;font-size:13px;line-height:1.7;margin:16px 0 0}
        .note{background:#eaf8ef;color:#127245;border:1px solid rgba(15,157,88,.18)}
        .error{background:#fff1f0;color:#b03a2e;border:1px solid rgba(192,57,43,.18)}
        .demo-otp{background:#f9f6ff;color:var(--ink);border:1px dashed rgba(106,13,173,.22);font-weight:700;letter-spacing:.12em;text-align:center}
        .section-title{font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:24px 0 12px}
        .otp-input{width:100%;padding:16px 18px;border-radius:14px;border:1px solid var(--border);background:#fff;font-size:18px;letter-spacing:.28em;text-align:center;outline:none}
        .btn{width:100%;border:0;border-radius:16px;padding:16px 18px;font-size:14px;font-weight:700;cursor:pointer}
        .btn-primary{background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;box-shadow:0 16px 36px rgba(106,13,173,.22)}
        .btn-secondary{background:#fff;color:var(--violet);border:1px solid var(--border);margin-top:10px}
        .helper{font-size:12px;color:var(--muted);margin-top:10px;text-align:center}
        .success-panel{margin-top:24px;padding:18px;border-radius:18px;background:linear-gradient(135deg,#e9fbf1,#f6fffa);border:1px solid rgba(15,157,88,.18);text-align:center}
        .success-mark{width:62px;height:62px;border-radius:50%;margin:0 auto 12px;background:linear-gradient(135deg,#0f9d58,#32c777);display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:700}
    </style>
</head>
<body>
    <div class="shell">
        <div class="hero">
            <span class="eyebrow">Evento Demo Pay</span>
            <h1>Scan, Review, Pay</h1>
            <p class="sub">This is a dummy mobile payment screen for your project demo. No real money is processed.</p>
        </div>

        <div class="card">
            <?php if ($status === 'paid'): ?>
                <div class="status-chip ok">Payment Successful</div>
            <?php elseif ($status === 'expired'): ?>
                <div class="status-chip bad">Session Expired</div>
            <?php else: ?>
                <div class="status-chip">Awaiting Confirmation</div>
            <?php endif; ?>

            <div class="amt">Rs. <?= htmlspecialchars($amount) ?></div>
            <div class="sub">Merchant: EVENTO Demo Payments</div>

            <div class="meta">
                <div class="meta-box">
                    <div class="meta-label">Reference</div>
                    <div class="meta-value"><?= htmlspecialchars($referenceCode) ?></div>
                </div>
                <div class="meta-box">
                    <div class="meta-label">Valid For</div>
                    <div class="meta-value"><?= sprintf('%02d:%02d', $minutesLeft, $secondsLeft) ?></div>
                </div>
            </div>

            <?php foreach ($errors as $error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>

            <?php if ($notice): ?>
                <div class="note"><?= htmlspecialchars($notice) ?></div>
            <?php endif; ?>

            <?php if ($demoOtp): ?>
                <div class="demo-otp">Demo OTP: <?= htmlspecialchars($demoOtp) ?></div>
            <?php elseif (($qrSession['status'] ?? '') === 'otp_sent' && !empty($qrSession['otp_code'])): ?>
                <div class="demo-otp">Demo OTP: <?= htmlspecialchars((string)$qrSession['otp_code']) ?></div>
            <?php endif; ?>

            <?php if ($status === 'paid'): ?>
                <div class="success-panel">
                    <div class="success-mark">✓</div>
                    <strong>Payment completed.</strong>
                    <div class="helper">Desktop payment page should update automatically. You can close this screen now.</div>
                </div>
            <?php elseif ($status !== 'expired'): ?>
                <?php if (($qrSession['status'] ?? '') !== 'otp_sent'): ?>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <input type="hidden" name="action" value="request_otp">
                        <button type="submit" class="btn btn-primary">Pay Now</button>
                    </form>
                    <div class="helper">Tap Pay Now to generate a dummy OTP and complete the mobile payment flow.</div>
                <?php else: ?>
                    <div class="section-title">Confirm with OTP</div>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <input type="hidden" name="action" value="verify_otp">
                        <input type="text" name="payment_otp" class="otp-input" maxlength="6" inputmode="numeric" placeholder="Enter OTP" value="<?= htmlspecialchars((string)($_POST['payment_otp'] ?? '')) ?>">
                        <button type="submit" class="btn btn-primary" style="margin-top:14px;">Verify OTP &amp; Pay</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <input type="hidden" name="action" value="resend_otp">
                        <button type="submit" class="btn btn-secondary">Resend OTP</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
