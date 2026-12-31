<?php
$page_title = "Payment";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
require_once 'payment_qr_helpers.php';

requireLogin();
requireUser();
eventoEnsureQrPaymentTable($pdo);

$user_id    = (int)($_SESSION['user_id'] ?? 0);
$booking_id = (int)($_GET['booking_id'] ?? 0);
$booking_ids_param = trim((string)($_GET['booking_ids'] ?? ''));

if ($booking_ids_param !== '') {
    $booking_ids = eventoNormalizeBookingIds(explode(',', $booking_ids_param));
} elseif ($booking_id > 0) {
    $booking_ids = [$booking_id];
} else {
    $booking_ids = [];
}

if (empty($booking_ids)) {
    header("Location: bookings.php");
    exit;
}

$ph = implode(',', array_fill(0, count($booking_ids), '?'));
$params = array_merge($booking_ids, [$user_id]);
$stmt = $pdo->prepare("
    SELECT b.booking_id, b.booking_status, b.booking_date, b.amount, b.notes,
           sp.service_type, sp.price, sp.provider_id,
           u.full_name AS provider_name, u.city AS provider_city,
           e.event_id, e.event_name, e.event_date, e.location AS event_location, e.guests,
           ec.category_name,
           p.payment_id, p.payment_status, p.amount AS paid_amount
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    JOIN event_categories ec ON e.category_id = ec.category_id
    JOIN service_providers sp ON b.provider_id = sp.provider_id
    JOIN users u ON sp.user_id = u.user_id
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    WHERE b.booking_id IN ($ph) AND e.user_id = ?
    ORDER BY b.booking_id
");
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($bookings) !== count($booking_ids)) {
    header("Location: bookings.php");
    exit;
}

$all_paid = true;
$payable_bookings = [];
$total_amount_value = 0.0;
foreach ($bookings as $row) {
    $line_amount = (float)($row['amount'] > 0 ? $row['amount'] : $row['price']);
    $total_amount_value += $line_amount;
    if (($row['payment_status'] ?? '') !== 'Paid') {
        $all_paid = false;
        $payable_bookings[] = $row;
    }
}

if ($all_paid) {
    if (count($booking_ids) === 1) {
        header("Location: payment_success.php?booking_id=" . $booking_ids[0]);
    } else {
        header("Location: payment_success.php?booking_ids=" . implode(',', $booking_ids));
    }
    exit;
}

$user_contact = $pdo->prepare("SELECT email, mobile FROM users WHERE user_id = ?");
$user_contact->execute([$user_id]);
$user_contact = $user_contact->fetch(PDO::FETCH_ASSOC) ?: ['email' => '', 'mobile' => ''];

$otp_session_key = 'payment_otp_' . md5($user_id . '|' . implode(',', $booking_ids));
$otp_state = $_SESSION[$otp_session_key] ?? null;
$otp_notice = '';
$otp_demo_code = is_array($otp_state) ? (string)($otp_state['code'] ?? '') : '';
$masked_mobile = $user_contact['mobile'] ? str_repeat('*', max(0, strlen($user_contact['mobile']) - 4)) . substr($user_contact['mobile'], -4) : '';
$masked_email = $user_contact['email'] ? preg_replace('/(^.).*(@.*$)/', '$1***$2', $user_contact['email']) : '';
$otp_target = $masked_mobile ?: ($masked_email ?: 'your registered contact');

$errors = [];
$submitted_otp = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'payment_form')) {
        $errors[] = "Your session expired. Please refresh and try again.";
    }

    $pay_method = $_POST['pay_method'] ?? '';
    $otp_action = trim((string)($_POST['otp_action'] ?? ''));

    if (empty($errors) && $pay_method === 'card') {
        $card_name   = trim($_POST['card_name'] ?? '');
        $card_number = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $card_expiry = trim($_POST['card_expiry'] ?? '');
        $card_cvv    = trim($_POST['card_cvv'] ?? '');

        if (!$card_name) {
            $errors[] = "Cardholder name is required.";
        }
        if (strlen($card_number) < 16) {
            $errors[] = "Enter a valid 16-digit card number.";
        }
        if (!preg_match('/^\d{2}\/\d{2}$/', $card_expiry)) {
            $errors[] = "Enter expiry as MM/YY.";
        } else {
            [$expiry_month, $expiry_year] = array_map('intval', explode('/', $card_expiry));
            $current_month = (int)date('n');
            $current_year = (int)date('y');

            if ($expiry_month < 1 || $expiry_month > 12) {
                $errors[] = "Enter a valid expiry month.";
            } elseif ($expiry_year < $current_year || ($expiry_year === $current_year && $expiry_month < $current_month)) {
                $errors[] = "Card expiry date cannot be in the past.";
            }
        }
        if (strlen($card_cvv) < 3) {
            $errors[] = "Enter a valid CVV.";
        }
    } elseif (empty($errors) && $pay_method === 'upi') {
        $upi_id = trim($_POST['upi_id'] ?? '');
        if (!preg_match('/^[\w.\-]+@[\w]+$/', $upi_id)) {
            $errors[] = "Enter a valid UPI ID (e.g. name@upi).";
        }
    } elseif (empty($errors) && $pay_method === 'qr') {
        $errors[] = "QR payments are completed on your phone after scanning the QR code.";
    } elseif (empty($errors)) {
        $errors[] = "Please select a payment method.";
    }

    if (empty($errors) && $pay_method !== 'qr') {
        $submitted_otp = trim((string)($_POST['payment_otp'] ?? ''));
        $should_issue_otp = false;

        if ($otp_action === 'resend') {
            $should_issue_otp = true;
        } elseif ($submitted_otp === '') {
            $should_issue_otp = true;
        }

        if (empty($errors) && $should_issue_otp) {
            $otp_code = (string)random_int(100000, 999999);
            $_SESSION[$otp_session_key] = [
                'code' => $otp_code,
                'expires_at' => time() + 300,
                'pay_method' => $pay_method,
            ];
            $otp_state = $_SESSION[$otp_session_key];
            if ($otp_action === 'resend') {
                $otp_notice = "A new OTP has been sent for payment verification. Enter the latest 6-digit OTP to complete payment.";
            } else {
                $otp_notice = "OTP sent for payment verification. Enter the 6-digit OTP to complete payment.";
            }
            $otp_demo_code = $otp_code;
            $submitted_otp = '';
        } elseif (empty($errors) && $submitted_otp !== '') {
            $otp_state = $_SESSION[$otp_session_key] ?? null;
            if (!$otp_state) {
                $errors[] = "Please request OTP first.";
            } elseif (($otp_state['expires_at'] ?? 0) < time()) {
                unset($_SESSION[$otp_session_key]);
                $otp_state = null;
                $errors[] = "OTP expired. Please request a new OTP.";
            } elseif (($otp_state['pay_method'] ?? '') !== $pay_method) {
                unset($_SESSION[$otp_session_key]);
                $otp_state = null;
                $errors[] = "Payment method changed. Please request OTP again.";
            } elseif (!hash_equals((string)$otp_state['code'], $submitted_otp)) {
                $errors[] = "Invalid OTP. Please check and try again.";
            }
        }
    }

    if (empty($errors) && !empty($submitted_otp)) {
        try {
            eventoFinalizeBookingPayments($pdo, $user_id, $booking_ids);
            unset($_SESSION[$otp_session_key]);
            if (count($booking_ids) === 1) {
                header("Location: payment_success.php?booking_id=" . $booking_ids[0]);
            } else {
                header("Location: payment_success.php?booking_ids=" . implode(',', $booking_ids));
            }
            exit;
        } catch (Throwable $e) {
            $errors[] = "Payment failed. Please try again.";
        }
    }
}

if ($otp_state && ($otp_state['expires_at'] ?? 0) < time()) {
    unset($_SESSION[$otp_session_key]);
    $otp_state = null;
}

$bk = $bookings[0];
$booking_id = (int)$bk['booking_id'];
$is_bulk = count($booking_ids) > 1;
$amount = number_format($total_amount_value, 2);
$selected_pay_method = 'card';
if (isset($_POST['pay_method']) && in_array($_POST['pay_method'], ['card', 'upi', 'qr'], true)) {
    $selected_pay_method = $_POST['pay_method'];
} elseif ($otp_state && in_array(($otp_state['pay_method'] ?? ''), ['card', 'upi', 'qr'], true)) {
    $selected_pay_method = (string)$otp_state['pay_method'];
}
$summary_sub = $is_bulk ? (count($booking_ids) . " provider bookings in one payment") : ("Booking #BK" . str_pad($booking_id, 5, '0', STR_PAD_LEFT));
$qr_reference = $is_bulk ? ('BULK-' . strtoupper(substr(md5(implode(',', $booking_ids)), 0, 8))) : ('BK' . str_pad($booking_id, 5, '0', STR_PAD_LEFT));
$qr_payment_session = eventoCreateOrReuseQrPaymentSession($pdo, $user_id, $booking_ids, $total_amount_value, $qr_reference);
$qr_payment_url = eventoQrPaymentUrl((string)$qr_payment_session['token']);
$qr_image_url = eventoQrServerImageUrl($qr_payment_url);
$qr_status_url = eventoQrStatusUrl((string)$qr_payment_session['token']);
$qr_public_base_url = eventoPublicBaseUrl();
$qr_requires_public_url_notice = eventoPublicUrlLooksLocal($qr_public_base_url);
$matching_otp_state = $otp_state && (($otp_state['pay_method'] ?? '') === $selected_pay_method);
$show_otp_box = $matching_otp_state && $selected_pay_method !== 'qr';
$show_submit_button = $selected_pay_method !== 'qr';
$primary_button_label = $matching_otp_state ? 'Verify OTP &amp; Pay Rs. ' . $amount : 'Request OTP for Rs. ' . $amount;
$svc_icons = [
    'Catering' => 'CT',
    'Decoration' => 'DE',
    'Photography' => 'PH',
    'Venue Booking' => 'VN',
    'Music & DJ' => 'DJ',
    'Makeup Artist' => 'MU',
    'Videography' => 'VI',
    'Transport' => 'TR',
    'Florist' => 'FL',
];
$icon = $svc_icons[$bk['service_type']] ?? 'SV';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<style>
.pay-shell { padding-top: 10px; }
.pay-grid { display:grid; grid-template-columns:minmax(0,1fr) 360px; gap:30px; align-items:start; }
.pay-panel { padding:32px; }
.pay-panel-head { margin-bottom:24px; }
.pay-panel-title {
  font-family: var(--ff-display);
  font-size: 2rem;
  font-weight: 300;
  color: var(--ev-ink);
  margin-bottom: 6px;
}
.pay-panel-sub {
  font-family: var(--ff-body);
  font-size: 14px;
  color: var(--ev-muted);
  line-height: 1.7;
}
.pay-methods {
  display:grid;
  grid-template-columns:repeat(3, minmax(0,1fr));
  gap:14px;
  margin-bottom:28px;
}
.pay-method-btn {
  border:1px solid var(--ev-border);
  background:#fff;
  padding:16px 18px;
  border-radius:4px;
  cursor:pointer;
  transition:all .25s ease;
  text-align:left;
}
.pay-method-btn:hover,
.pay-method-btn.active {
  border-color: var(--ev-violet);
  background: rgba(106,13,173,.04);
  box-shadow: 0 12px 28px rgba(106,13,173,.08);
}
.pay-method-icon {
  width:42px;
  height:42px;
  border-radius:4px;
  background:var(--ev-cream);
  border:1px solid var(--ev-border);
  display:flex;
  align-items:center;
  justify-content:center;
  color:var(--ev-violet);
  font-size:18px;
  margin-bottom:12px;
}
.pay-method-name {
  font-family: var(--ff-body);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--ev-ink);
  margin-bottom: 4px;
}
.pay-method-copy {
  font-family: var(--ff-body);
  font-size: 13px;
  color: var(--ev-muted);
}
.pay-section { display:none; }
.pay-section.show { display:block; }
.pay-inline-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px; }
.pay-icon-field { position:relative; }
.card-type-ico {
  position:absolute;
  right:16px;
  top:50%;
  transform:translateY(-50%);
  color:var(--ev-muted);
  font-size:12px;
  font-weight:700;
  letter-spacing:.08em;
}
.upi-logos {
  display:flex;
  flex-wrap:wrap;
  gap:10px;
  margin-bottom:20px;
}
.upi-logo {
  padding:10px 14px;
  border:1px solid var(--ev-border);
  border-radius:4px;
  background:#fff;
  color:var(--ev-muted);
  font-family:var(--ff-body);
  font-size:12px;
  font-weight:700;
  letter-spacing:.08em;
  text-transform:uppercase;
  cursor:pointer;
  transition:all .2s ease;
}
.upi-logo:hover {
  border-color: var(--ev-violet);
  color: var(--ev-violet);
}
.pay-qr-shell {
  display:flex;
  justify-content:center;
}
.pay-qr-card {
  width:min(100%, 320px);
  padding:16px;
  border:1px solid var(--ev-border);
  border-radius:16px;
  background:#fff;
  box-shadow:0 18px 36px rgba(13,11,26,.08);
}
.pay-qr-card img {
  width:100%;
  height:auto;
  display:block;
  border-radius:4px;
}
.pay-note-box,
.pay-error-box,
.pay-otp-box {
  border-radius:4px;
  padding:18px 20px;
  margin-bottom:24px;
}
.pay-error-box {
  background:#fef0f0;
  border:1px solid rgba(192,57,43,.2);
  color:#c0392b;
  font-family:var(--ff-body);
  font-size:13px;
}
.pay-error-box ul { margin:8px 0 0 18px; padding:0; }
.pay-note-box {
  background:#e6f9f0;
  border:1px solid rgba(10,122,69,.18);
  color:#0a7a45;
  font-family:var(--ff-body);
  font-size:13px;
}
.pay-otp-box {
  background:#faf7ff;
  border:1px solid var(--ev-border);
}
.pay-otp-demo {
  margin-top:14px;
  padding:12px 14px;
  border:1px dashed rgba(106,13,173,.28);
  border-radius:4px;
  background:#fff;
  font-family:var(--ff-body);
  font-size:13px;
  color:var(--ev-ink);
}
.pay-otp-actions {
  margin-top:14px;
  display:flex;
  justify-content:flex-end;
}
.pay-otp-resend {
  border:0;
  background:transparent;
  color:var(--ev-violet);
  font-family:var(--ff-body);
  font-size:13px;
  font-weight:600;
  cursor:pointer;
  padding:0;
}
.pay-otp-resend:hover {
  text-decoration:underline;
}
.pay-submit {
  width:100%;
  justify-content:center;
}
.pay-summary-top {
  padding:24px 26px;
  background:var(--grad-hero);
  position:relative;
  overflow:hidden;
}
.pay-summary-top::before {
  content:'';
  position:absolute;
  inset:0;
  background-image:radial-gradient(circle, rgba(255,255,255,.04) 1px, transparent 1px);
  background-size:28px 28px;
}
.pay-summary-top > * { position:relative; z-index:1; }
.pay-summary-title {
  font-family:var(--ff-display);
  font-size:1.8rem;
  font-weight:300;
  color:#fff;
  margin-bottom:6px;
}
.pay-summary-sub {
  font-family:var(--ff-body);
  font-size:12px;
  letter-spacing:.08em;
  text-transform:uppercase;
  color:rgba(255,255,255,.5);
}
.pay-summary-body { padding:26px; }
.pay-provider {
  display:flex;
  gap:16px;
  padding-bottom:20px;
  margin-bottom:20px;
  border-bottom:1px solid var(--ev-border);
}
.pay-provider-icon {
  width:54px;
  height:54px;
  border-radius:4px;
  border:1px solid var(--ev-border);
  background:var(--ev-cream);
  display:flex;
  align-items:center;
  justify-content:center;
  color:var(--ev-violet);
  font-size:16px;
  font-weight:700;
  letter-spacing:.08em;
  flex-shrink:0;
}
.pay-provider-type,
.pay-total-label {
  font-family:var(--ff-body);
  font-size:11px;
  font-weight:700;
  letter-spacing:.12em;
  text-transform:uppercase;
  color:var(--ev-muted);
}
.pay-provider-name {
  font-family:var(--ff-body);
  font-size:15px;
  font-weight:600;
  color:var(--ev-ink);
  margin:4px 0;
}
.pay-provider-city {
  font-family:var(--ff-body);
  font-size:13px;
  color:var(--ev-muted);
}
.pay-summary-list { display:flex; flex-direction:column; gap:14px; }
.pay-summary-row {
  display:flex;
  justify-content:space-between;
  gap:16px;
  align-items:flex-start;
}
.pay-summary-label,
.pay-summary-help,
.pay-security,
.pay-back-link {
  font-family:var(--ff-body);
  color:var(--ev-muted);
}
.pay-summary-label,
.pay-summary-help,
.pay-security,
.pay-back-link { font-size:13px; }
.pay-summary-value {
  font-family:var(--ff-body);
  font-size:13px;
  font-weight:600;
  color:var(--ev-ink);
  text-align:right;
}
.pay-summary-total {
  margin-top:22px;
  padding:20px 22px;
  background:var(--ev-cream);
  border:1px solid var(--ev-border);
  border-radius:4px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:20px;
}
.pay-total-amount {
  font-family:var(--ff-display);
  font-size:2.4rem;
  font-weight:300;
  color:var(--ev-violet);
  line-height:1;
}
.pay-security {
  margin-top:18px;
  text-align:center;
}
.pay-back-link {
  display:inline-block;
  margin-top:18px;
  transition:color .2s ease;
}
.pay-back-link:hover { color:var(--ev-violet); }
.processing-ov {
  display:none;
  position:fixed;
  inset:0;
  background:rgba(13,11,26,.72);
  z-index:9999;
  align-items:center;
  justify-content:center;
  flex-direction:column;
  gap:14px;
  backdrop-filter:blur(6px);
}
.processing-ov.show { display:flex; }
.processing-spinner {
  width:52px;
  height:52px;
  border-radius:50%;
  border:3px solid rgba(232,168,56,.2);
  border-top-color:var(--ev-gold);
  animation:spin 1s linear infinite;
}
@keyframes spin { to { transform:rotate(360deg); } }
.processing-text {
  font-family:var(--ff-display);
  font-size:1.6rem;
  font-weight:300;
  color:#fff;
}
.processing-sub {
  font-family:var(--ff-body);
  font-size:13px;
  color:rgba(255,255,255,.5);
}
@media (max-width: 991px) {
  .pay-grid { grid-template-columns:1fr; }
}
@media (max-width: 767px) {
  .pay-panel,
  .pay-summary-body,
  .pay-summary-top { padding:22px; }
  .pay-inline-grid,
  .pay-methods { grid-template-columns:1fr; }
  .pay-summary-row,
  .pay-summary-total {
    flex-direction:column;
    align-items:flex-start;
  }
  .pay-summary-value { text-align:left; }
}
</style>

<main>
<section class="ev-page-hero ev-grain" style="position:relative;">
  <div class="container" style="position:relative;z-index:2;">
    <div class="ev-breadcrumb ev-reveal mb-3">
      <a href="../dashboard.php">Dashboard</a> <span>/</span>
      <a href="bookings.php">My Bookings</a> <span>/</span>
      Payment
    </div>
    <h1 class="ev-page-hero-title ev-reveal ev-d1">Complete Your <em>Payment</em></h1>
    <p class="ev-lead ev-reveal ev-d2">
      <?= htmlspecialchars($is_bulk ? 'Secure one-step payment for all selected provider bookings.' : 'Review the booking details and complete your secure payment.') ?>
    </p>
  </div>
</section>

<section class="ev-section ev-section-cream pay-shell">
  <div class="container">
    <?php if (!empty($errors)): ?>
    <div class="pay-error-box ev-reveal">
      <strong>Please fix the following:</strong>
      <ul>
        <?php foreach ($errors as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($otp_notice): ?>
    <div class="pay-note-box ev-reveal">
      <?= htmlspecialchars($otp_notice) ?>
    </div>
    <?php endif; ?>

    <div class="pay-grid">
      <div class="ev-card ev-reveal">
        <div class="pay-panel">
          <div class="pay-panel-head">
            <span class="ev-section-label">Payment Details</span>
            <h2 class="pay-panel-title"><?= $is_bulk ? 'Combined Payment Flow' : 'Secure Booking Checkout' ?></h2>
            <p class="pay-panel-sub">
              <?= htmlspecialchars($is_bulk ? 'Complete all selected provider bookings using card, UPI, or phone-based QR payment.' : 'Choose card, UPI, or QR. Card and UPI verify here; QR opens a mobile dummy payment page and syncs back automatically.') ?>
            </p>
          </div>

          <div class="pay-methods">
            <button type="button" class="pay-method-btn <?= $selected_pay_method === 'card' ? 'active' : '' ?>" id="btn-card" onclick="switchMethod('card')">
              <span class="pay-method-icon">&#128179;</span>
              <div class="pay-method-name">Card</div>
              <div class="pay-method-copy">Debit or credit card payment</div>
            </button>
            <button type="button" class="pay-method-btn <?= $selected_pay_method === 'upi' ? 'active' : '' ?>" id="btn-upi" onclick="switchMethod('upi')">
              <span class="pay-method-icon">&#128241;</span>
              <div class="pay-method-name">UPI</div>
              <div class="pay-method-copy">Instant transfer from any UPI app</div>
            </button>
            <button type="button" class="pay-method-btn <?= $selected_pay_method === 'qr' ? 'active' : '' ?>" id="btn-qr" onclick="switchMethod('qr')">
              <span class="pay-method-icon">&#128247;</span>
              <div class="pay-method-name">QR</div>
              <div class="pay-method-copy">Scan a dummy QR for payment demo</div>
            </button>
          </div>

          <form method="POST" id="payForm" onsubmit="handleSubmit(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken('payment_form')) ?>">
            <input type="hidden" name="pay_method" id="pay_method_input" value="<?= htmlspecialchars($selected_pay_method) ?>">

            <div class="pay-section <?= $selected_pay_method === 'card' ? 'show' : '' ?>" id="section-card">
              <div class="ev-form-group">
                <label class="ev-label">Cardholder Name</label>
                <input type="text" name="card_name" class="ev-input" placeholder="Name on card" value="<?= htmlspecialchars($_POST['card_name'] ?? '') ?>">
              </div>

              <div class="ev-form-group">
                <label class="ev-label">Card Number</label>
                <div class="pay-icon-field">
                  <input type="text" name="card_number" id="cardNumber" class="ev-input" placeholder="1234 5678 9012 3456" maxlength="19" autocomplete="cc-number" value="<?= htmlspecialchars($_POST['card_number'] ?? '') ?>">
                  <span class="card-type-ico" id="cardTypeIco">CARD</span>
                </div>
              </div>

              <div class="pay-inline-grid">
                <div class="ev-form-group">
                  <label class="ev-label">Expiry Date</label>
                  <input type="text" name="card_expiry" id="cardExpiry" class="ev-input" placeholder="MM/YY" maxlength="5" autocomplete="cc-exp" value="<?= htmlspecialchars($_POST['card_expiry'] ?? '') ?>">
                </div>
                <div class="ev-form-group">
                  <label class="ev-label">CVV</label>
                  <input type="password" name="card_cvv" class="ev-input" placeholder="***" maxlength="4" value="<?= htmlspecialchars($_POST['card_cvv'] ?? '') ?>">
                </div>
              </div>
            </div>

            <div class="pay-section <?= $selected_pay_method === 'upi' ? 'show' : '' ?>" id="section-upi">
              <div class="upi-logos">
                <div class="upi-logo" onclick="fillUpi('gpay')">GPay</div>
                <div class="upi-logo" onclick="fillUpi('phonepe')">PhonePe</div>
                <div class="upi-logo" onclick="fillUpi('paytm')">Paytm</div>
                <div class="upi-logo" onclick="fillUpi('amazonpay')">AmazonPay</div>
              </div>

              <div class="ev-form-group">
                <label class="ev-label">UPI ID</label>
                <input type="text" name="upi_id" id="upiInput" class="ev-input" placeholder="yourname@upi" value="<?= htmlspecialchars($_POST['upi_id'] ?? '') ?>">
                <p class="pay-panel-sub" style="margin:10px 0 0;">Enter a valid UPI ID like `name@okaxis` or `name@ybl`.</p>
              </div>
            </div>

            <div class="pay-section <?= $selected_pay_method === 'qr' ? 'show' : '' ?>" id="section-qr">
              <div class="pay-qr-shell">
                <div class="pay-qr-card">
                  <img src="<?= htmlspecialchars($qr_image_url) ?>" alt="Scan this QR from your phone to open the dummy payment page">
                </div>
              </div>
            </div>

            <?php if ($show_otp_box): ?>
            <div class="pay-otp-box">
              <span class="ev-section-label" style="margin-bottom:10px;">OTP Verification</span>
              <p class="pay-panel-sub" style="margin-bottom:16px;">Enter the 6-digit OTP sent to <?= htmlspecialchars($otp_target) ?>. The OTP remains valid for 5 minutes.</p>
              <div class="ev-form-group" style="margin-bottom:0;">
                <label class="ev-label">Payment OTP</label>
                <input type="text" name="payment_otp" class="ev-input" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit OTP" value="<?= htmlspecialchars($_POST['payment_otp'] ?? '') ?>">
              </div>
              <?php if ($otp_demo_code): ?>
              <div class="pay-otp-demo">Demo OTP for local testing: <strong><?= htmlspecialchars($otp_demo_code) ?></strong></div>
              <?php endif; ?>
              <div class="pay-otp-actions">
                <button type="submit" name="otp_action" value="resend" class="pay-otp-resend">Resend OTP</button>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($show_submit_button): ?>
            <button type="submit" class="ev-btn ev-btn-solid pay-submit" id="payBtn">
              <span><?= $primary_button_label ?></span>
            </button>
            <?php endif; ?>
          </form>
        </div>
      </div>

      <div class="ev-card ev-reveal ev-d1" style="padding:0;overflow:hidden;">
        <div class="pay-summary-top">
          <div class="pay-summary-title">Order Summary</div>
          <div class="pay-summary-sub"><?= htmlspecialchars($summary_sub) ?></div>
        </div>
        <div class="pay-summary-body">
          <?php if ($is_bulk): ?>
          <div class="pay-summary-list" style="margin-bottom:20px;">
            <?php foreach ($bookings as $ob): ?>
            <div class="pay-summary-row">
              <span class="pay-summary-label"><?= htmlspecialchars($ob['service_type']) ?> - <?= htmlspecialchars($ob['provider_name']) ?></span>
              <span class="pay-summary-value">Rs. <?= number_format((float)($ob['amount'] > 0 ? $ob['amount'] : $ob['price']), 2) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="pay-provider">
            <div class="pay-provider-icon"><?= htmlspecialchars($icon) ?></div>
            <div>
              <div class="pay-provider-type"><?= htmlspecialchars($bk['service_type']) ?></div>
              <div class="pay-provider-name"><?= htmlspecialchars($bk['provider_name']) ?></div>
              <div class="pay-provider-city"><?= htmlspecialchars($bk['provider_city']) ?></div>
            </div>
          </div>
          <?php endif; ?>

          <div class="pay-summary-list">
            <div class="pay-summary-row">
              <span class="pay-summary-label">Event</span>
              <span class="pay-summary-value"><?= htmlspecialchars($bk['category_name']) ?></span>
            </div>
            <div class="pay-summary-row">
              <span class="pay-summary-label">Event Date</span>
              <span class="pay-summary-value"><?= date('d M Y', strtotime($bk['event_date'])) ?></span>
            </div>
            <div class="pay-summary-row">
              <span class="pay-summary-label">Location</span>
              <span class="pay-summary-value"><?= htmlspecialchars($bk['event_location']) ?></span>
            </div>
            <?php if ($bk['guests']): ?>
            <div class="pay-summary-row">
              <span class="pay-summary-label">Guests</span>
              <span class="pay-summary-value"><?= (int)$bk['guests'] ?></span>
            </div>
            <?php endif; ?>
            <div class="pay-summary-row">
              <span class="pay-summary-label">Booking Status</span>
              <span class="ev-badge ev-badge-success"><?= htmlspecialchars($is_bulk ? 'Selected' : $bk['booking_status']) ?></span>
            </div>
          </div>

          <div class="pay-summary-total">
            <div>
              <div class="pay-total-label">Total Amount</div>
              <div class="pay-summary-help">Inclusive of all charges</div>
            </div>
            <div class="pay-total-amount">Rs. <?= $amount ?></div>
          </div>

          <div class="pay-security">100% secure and encrypted payment process</div>
          <a href="bookings.php" class="pay-back-link">&larr; Back to Bookings</a>
        </div>
      </div>
    </div>
  </div>
</section>
</main>

<div class="processing-ov" id="processingOv">
  <div class="processing-spinner"></div>
  <div class="processing-text">Processing Payment...</div>
  <div class="processing-sub">Please do not close this window</div>
</div>

<script>
function switchMethod(method) {
  document.getElementById('pay_method_input').value = method;
  document.querySelectorAll('.pay-method-btn').forEach(function(button) {
    button.classList.remove('active');
  });
  document.getElementById('btn-' + method).classList.add('active');
  document.querySelectorAll('.pay-section').forEach(function(section) {
    section.classList.remove('show');
  });
  document.getElementById('section-' + method).classList.add('show');
}

function fillUpi(app) {
  var hints = {
    gpay: 'name@okicici',
    phonepe: 'name@ybl',
    paytm: 'name@paytm',
    amazonpay: 'name@apl'
  };
  var input = document.getElementById('upiInput');
  input.placeholder = hints[app] || 'yourname@upi';
  input.focus();
}

document.getElementById('cardNumber')?.addEventListener('input', function() {
  var value = this.value.replace(/\D/g, '').substring(0, 16);
  this.value = value.replace(/(.{4})/g, '$1 ').trim();
  var icon = document.getElementById('cardTypeIco');
  if (value.startsWith('4')) {
    icon.textContent = 'VISA';
  } else if (/^5[1-5]/.test(value)) {
    icon.textContent = 'MC';
  } else if (/^3[47]/.test(value)) {
    icon.textContent = 'AMEX';
  } else {
    icon.textContent = 'CARD';
  }
});

document.getElementById('cardExpiry')?.addEventListener('input', function() {
  var value = this.value.replace(/\D/g, '');
  if (value.length >= 2) {
    value = value.substring(0, 2) + '/' + value.substring(2, 4);
  }
  this.value = value;
});

function validateCardExpiryField() {
  var expiryInput = document.getElementById('cardExpiry');
  if (!expiryInput) {
    return true;
  }

  var value = expiryInput.value.trim();
  expiryInput.setCustomValidity('');

  if (value === '') {
    return true;
  }

  var match = value.match(/^(\d{2})\/(\d{2})$/);
  if (!match) {
    expiryInput.setCustomValidity('Enter expiry as MM/YY.');
    return false;
  }

  var month = parseInt(match[1], 10);
  var year = parseInt(match[2], 10);
  var now = new Date();
  var currentMonth = now.getMonth() + 1;
  var currentYear = now.getFullYear() % 100;

  if (month < 1 || month > 12) {
    expiryInput.setCustomValidity('Enter a valid expiry month.');
    return false;
  }

  if (year < currentYear || (year === currentYear && month < currentMonth)) {
    expiryInput.setCustomValidity('Card expiry date cannot be in the past.');
    return false;
  }

  return true;
}

document.getElementById('cardExpiry')?.addEventListener('blur', function() {
  validateCardExpiryField();
  this.reportValidity();
});

function handleSubmit(event) {
  var payMethod = document.getElementById('pay_method_input')?.value;
  if (payMethod === 'card' && !validateCardExpiryField()) {
    event.preventDefault();
    document.getElementById('cardExpiry')?.reportValidity();
    return;
  }

  var otpInput = document.querySelector('input[name="payment_otp"]');
  var isOtpVerification = otpInput && otpInput.value.trim().length > 0;
  var submitter = event && event.submitter ? event.submitter : null;
  var isResend = submitter && submitter.value === 'resend';
  if (!isResend) {
    document.getElementById('payBtn').disabled = true;
  }
  if (isOtpVerification && !isResend) {
    document.getElementById('processingOv').classList.add('show');
  }
}

var qrStatusUrl = '<?= htmlspecialchars($qr_status_url, ENT_QUOTES) ?>';
var qrSuccessUrl = '<?= htmlspecialchars(count($booking_ids) === 1 ? ('payment_success.php?booking_id=' . $booking_ids[0]) : ('payment_success.php?booking_ids=' . implode(',', $booking_ids)), ENT_QUOTES) ?>';

function pollQrStatus() {
  fetch(qrStatusUrl, { cache: 'no-store' })
    .then(function(response) { return response.json(); })
    .then(function(data) {
      if (!data || !data.ok) {
        return;
      }
      if (data.status === 'paid') {
        window.location.href = qrSuccessUrl;
      }
    });
}

pollQrStatus();
setInterval(pollQrStatus, 4000);

var observer = new IntersectionObserver(function(entries) {
  entries.forEach(function(entry) {
    if (entry.isIntersecting) {
      entry.target.classList.add('ev-visible');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.1 });

document.querySelectorAll('.ev-reveal').forEach(function(element) {
  observer.observe(element);
});
</script>

<?php require_once '../includes/footer.php'; ?>
