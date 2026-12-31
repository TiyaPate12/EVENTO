<?php
$page_title = "Payments";
$base = "../";

require_once '../config/db.php';
require_once '../config/auth.php';
require_once 'payment_helpers.php';

requireLogin();
requireProvider();

$user_id = (int)($_SESSION['user_id'] ?? 0);

function dbValPay(PDO $pdo, string $sql, array $params = [], $default = 0) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

$providerStmt = $pdo->prepare("SELECT provider_id, service_type FROM service_providers WHERE user_id = ? LIMIT 1");
$providerStmt->execute([$user_id]);
$provider = $providerStmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    header('Location: manage_services.php');
    exit;
}

$provider_id = (int)$provider['provider_id'];
$unread_before = getProviderUnreadPaymentCount($pdo, $provider_id);

$paymentsStmt = $pdo->prepare("
    SELECT
        p.payment_id,
        p.amount,
        p.payment_status,
        p.payment_date,
        b.booking_id,
        b.booking_status,
        b.booking_date,
        b.notes,
        e.event_id,
        e.event_name,
        e.event_date,
        e.location,
        ec.category_name,
        u.full_name AS client_name,
        u.mobile AS client_mobile
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    JOIN events e ON e.event_id = b.event_id
    JOIN event_categories ec ON ec.category_id = e.category_id
    JOIN users u ON u.user_id = e.user_id
    WHERE b.provider_id = ?
    ORDER BY p.payment_date DESC, p.payment_id DESC
");
$paymentsStmt->execute([$provider_id]);
$payments = $paymentsStmt->fetchAll(PDO::FETCH_ASSOC);

$paidIdsOnPage = [];
foreach ($payments as $payment) {
    if (($payment['payment_status'] ?? '') === 'Paid' && !empty($payment['payment_id'])) {
        $paidIdsOnPage[] = (int)$payment['payment_id'];
    }
}
markProviderPaymentsSeen($pdo, $provider_id, $paidIdsOnPage);

$stats_total_paid = dbValPay($pdo, "
    SELECT COALESCE(SUM(p.amount), 0)
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    WHERE b.provider_id = ? AND p.payment_status = 'Paid'
", [$provider_id], 0);

$stats_paid_count = dbValPay($pdo, "
    SELECT COUNT(*)
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    WHERE b.provider_id = ? AND p.payment_status = 'Paid'
", [$provider_id], 0);

$stats_unpaid_count = dbValPay($pdo, "
    SELECT COUNT(*)
    FROM bookings b
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    WHERE b.provider_id = ?
      AND (p.payment_id IS NULL OR p.payment_status <> 'Paid')
", [$provider_id], 0);

$stats_latest_paid = dbValPay($pdo, "
    SELECT MAX(p.payment_date)
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    WHERE b.provider_id = ? AND p.payment_status = 'Paid'
", [$provider_id], null);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400;1,500&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">

<style>
:root {
  --ink:#0D0B1A;
  --cream:#F4F2FF;
  --navy:#1a1a6e;
  --violet:#6a0dad;
  --pl:#3b0f8c;
  --gold:#E8A838;
  --gold2:#F5C76A;
  --muted:#8A8799;
  --border:rgba(106,13,173,.11);
  --ok:#059669;
  --ok-bg:#d1fae5;
  --warn:#b45309;
  --warn-bg:#fef3c7;
  --err:#dc2626;
  --err-bg:#fee2e2;
  --ff-d:'Cormorant Garamond',Georgia,serif;
  --ff-b:'DM Sans',sans-serif;
  --sh:0 2px 16px rgba(13,11,26,.06);
  --sh-lg:0 12px 40px rgba(106,13,173,.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b);}

/* ── HERO ─────────────────────────────────────────────────── */
.pay-hero {
  background: linear-gradient(110deg, var(--navy) 0%, #2D0E7A 55%, var(--pl) 100%);
  padding: 44px 0 0;
  position: relative;
  overflow: hidden;
}
.pay-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image: radial-gradient(circle, rgba(255,255,255,.035) 1px, transparent 1px);
  background-size: 24px 24px;
  pointer-events: none;
}
.pay-hero::after {
  content: 'PAYMENTS';
  position: absolute; right: -10px; bottom: -20px;
  font-family: var(--ff-d);
  font-size: 7rem; font-weight: 300;
  color: rgba(255,255,255,.04);
  letter-spacing: .12em;
  pointer-events: none; white-space: nowrap;
}
.pay-inner {
  max-width: 1200px; margin: 0 auto; padding: 0 32px;
  position: relative; z-index: 2;
}

/* Breadcrumb */
.pay-bc {
  display: flex; align-items: center; gap: 8px;
  font-size: 12px; color: rgba(255,255,255,.35);
  margin-bottom: 20px; font-family: var(--ff-b);
}
.pay-bc a { color: rgba(255,255,255,.35) !important; text-decoration: none !important; }
.pay-bc a:hover { color: var(--gold) !important; }
.pay-bc .sep { opacity: .3; }
.pay-bc .cur { color: var(--gold); }

/* Hero top row */
.pay-hero-top {
  display: flex; align-items: flex-end; justify-content: space-between;
  gap: 20px; flex-wrap: wrap; padding-bottom: 28px;
}
.pay-title {
  font-family: var(--ff-d);
  font-size: clamp(2rem, 4vw, 3rem);
  font-weight: 300; color: #fff; line-height: 1.1;
}
.pay-title em { font-style: italic; color: var(--gold2); }
.pay-sub {
  font-family: var(--ff-b); font-size: 13px; font-weight: 300;
  color: rgba(255,255,255,.4); margin-top: 8px;
}

/* New-payment pill */
.pay-new-pill {
  display: inline-flex; align-items: center; gap: 10px;
  padding: 10px 16px; border-radius: 999px;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.18);
  font-size: 12px; color: rgba(255,255,255,.7);
  font-family: var(--ff-b); font-weight: 500;
  white-space: nowrap;
}
.pay-new-pill strong {
  display: inline-flex; align-items: center; justify-content: center;
  width: 24px; height: 24px; border-radius: 50%;
  background: var(--gold); color: #1a1a6e;
  font-size: 12px; font-weight: 700;
}

/* Hero stat bar */
.pay-hstats {
  display: grid; grid-template-columns: repeat(4, 1fr);
  background: rgba(255,255,255,.06);
  border-top: 1px solid rgba(255,255,255,.08);
  border-radius: 10px 10px 0 0;
  overflow: hidden;
}
.pay-hstat {
  padding: 15px 20px;
  border-right: 1px solid rgba(255,255,255,.07);
  display: flex; align-items: center; gap: 12px;
}
.pay-hstat:last-child { border-right: none; }
.pay-hstat-ico {
  width: 36px; height: 36px; border-radius: 8px;
  background: rgba(255,255,255,.1);
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; flex-shrink: 0;
}
.pay-hstat-num {
  font-family: var(--ff-d); font-size: 1.6rem; font-weight: 300;
  color: #fff; line-height: 1;
}
.pay-hstat-lbl {
  font-size: 10px; text-transform: uppercase; letter-spacing: .1em;
  color: rgba(255,255,255,.4); margin-top: 4px;
}

/* ── BODY ─────────────────────────────────────────────────── */
.pay-body {
  max-width: 1200px; margin: 0 auto; padding: 28px 32px 70px;
}

/* Callout banner */
.pay-callout {
  margin-bottom: 20px; padding: 14px 18px;
  border-radius: 12px;
  background: var(--ok-bg);
  border: 1px solid rgba(5,150,105,.15);
  color: var(--ok);
  font-size: 13.5px; font-weight: 600;
  display: flex; align-items: center; gap: 10px;
}
.pay-callout::before { content: '💰'; font-size: 18px; }

/* Cards list */
.pay-list { display: flex; flex-direction: column; gap: 16px; }

.pay-card {
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 20px;
  box-shadow: var(--sh-lg);
  overflow: hidden;
  transition: box-shadow .2s, transform .2s;
}
.pay-card:hover {
  box-shadow: 0 18px 48px rgba(106,13,173,.14);
  transform: translateY(-2px);
}

/* Card head */
.pay-card-head {
  padding: 20px 22px;
  display: grid;
  grid-template-columns: 1fr auto auto;
  gap: 20px;
  align-items: center;
}

.pay-category {
  font-size: 10px; letter-spacing: .14em; text-transform: uppercase;
  font-weight: 700; color: var(--violet); margin-bottom: 5px;
}
.pay-client-name {
  font-size: 17px; font-weight: 700; color: var(--ink); line-height: 1.2;
}
.pay-meta {
  display: flex; gap: 14px; flex-wrap: wrap;
  margin-top: 8px; font-size: 12px; color: var(--muted);
}
.pay-meta span { display: flex; align-items: center; gap: 4px; }

/* Amount box */
.pay-amount-box { text-align: right; }
.pay-amount-num {
  font-family: var(--ff-d);
  font-size: 2.2rem; font-weight: 300; color: var(--violet); line-height: 1;
}
.pay-amount-lbl {
  font-size: 10px; text-transform: uppercase; letter-spacing: .1em;
  color: var(--muted); margin-top: 4px;
}

/* Status badge */
.pay-badge {
  display: inline-flex; align-items: center; justify-content: center;
  padding: 8px 16px; border-radius: 999px;
  font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
}
.pay-badge.paid   { background: var(--ok-bg);   color: var(--ok); }
.pay-badge.unpaid { background: var(--warn-bg);  color: var(--warn); }

/* Card footer */
.pay-card-foot {
  padding: 13px 22px;
  background: rgba(247,245,255,.8);
  border-top: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
  gap: 14px; flex-wrap: wrap;
}
.pay-foot-row {
  display: flex; gap: 18px; flex-wrap: wrap;
  font-size: 12px; color: var(--muted);
}
.pay-foot-row span { display: flex; align-items: center; gap: 4px; }
.pay-foot-row strong { color: var(--ink); font-weight: 600; }

/* Booking ID chip */
.pay-id-chip {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 5px 10px; border-radius: 8px;
  background: var(--cream); border: 1px solid var(--border);
  font-size: 11px; font-weight: 700; color: var(--violet);
  letter-spacing: .06em;
}

/* Empty state */
.pay-empty {
  background: #fff;
  border: 1px dashed rgba(106,13,173,.22);
  border-radius: 20px; text-align: center; padding: 70px 24px;
}
.pay-empty-ico { font-size: 3rem; margin-bottom: 16px; }
.pay-empty h3 {
  font-family: var(--ff-d);
  font-size: 2rem; font-weight: 300; color: var(--ink); margin-bottom: 8px;
}
.pay-empty p { color: var(--muted); font-size: 14px; }

/* Responsive */
@media (max-width: 960px) {
  .pay-hstats { grid-template-columns: repeat(2, 1fr); }
  .pay-card-head { grid-template-columns: 1fr; }
  .pay-amount-box { text-align: left; }
}
@media (max-width: 640px) {
  .pay-inner, .pay-body { padding-left: 16px; padding-right: 16px; }
  .pay-hstats { grid-template-columns: 1fr 1fr; }
}
</style>

<!-- ── HERO ─────────────────────────────────────────────────── -->
<div class="pay-hero">
  <div class="pay-inner">

    <div class="pay-bc">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">/</span>
      <span class="cur">Payments</span>
    </div>

    <div class="pay-hero-top">
      <div>
        <div class="pay-title">Received <em>Payments</em></div>
        <div class="pay-sub">View every paid booking with the amount, client, event, and received date in one place.</div>
      </div>
      <?php if ($unread_before > 0): ?>
      <div class="pay-new-pill">
        New payments
        <strong><?= $unread_before ?></strong>
      </div>
      <?php endif; ?>
    </div>

    <!-- Stats strip removed -->

  </div>
</div><!-- /hero -->

<!-- ── BODY ─────────────────────────────────────────────────── -->
<div class="pay-body">

  <?php if ($unread_before > 0): ?>
  <div class="pay-callout">
    <?= $unread_before ?> new payment<?= $unread_before > 1 ? 's have' : ' has' ?> been recorded for your bookings.
  </div>
  <?php endif; ?>

  <?php if (empty($payments)): ?>
    <div class="pay-empty">
      <div class="pay-empty-ico">💳</div>
      <h3>No Payments Yet</h3>
      <p>When a user completes a payment, the amount will appear here.</p>
    </div>

  <?php else: ?>
    <div class="pay-list">
      <?php foreach ($payments as $payment): ?>
        <article class="pay-card">

          <div class="pay-card-head">
            <!-- Left: Client info -->
            <div>
              <div class="pay-category"><?= htmlspecialchars($provider['service_type'] ?: $payment['category_name']) ?></div>
              <div class="pay-client-name"><?= htmlspecialchars($payment['client_name']) ?></div>
              <div class="pay-meta">
                <span>📍 <?= htmlspecialchars($payment['location']) ?></span>
                <span>🎪 <?= htmlspecialchars($payment['category_name']) ?></span>
                <span>📞 <?= $payment['client_mobile'] ? htmlspecialchars($payment['client_mobile']) : 'No phone' ?></span>
              </div>
            </div>

            <!-- Center: Amount -->
            <div class="pay-amount-box">
              <div class="pay-amount-num">₹<?= number_format((float)$payment['amount'], 2) ?></div>
              <div class="pay-amount-lbl">Amount Received</div>
            </div>

            <!-- Right: Badge -->
            <div>
              <span class="pay-badge <?= ($payment['payment_status'] === 'Paid') ? 'paid' : 'unpaid' ?>">
                <?= htmlspecialchars($payment['payment_status']) ?>
              </span>
            </div>
          </div>

          <div class="pay-card-foot">
            <div class="pay-foot-row">
              <span class="pay-id-chip">#BK<?= str_pad((string)$payment['booking_id'], 5, '0', STR_PAD_LEFT) ?></span>
              <span>Paid on <strong><?= $payment['payment_date'] ? date('d M Y, h:i A', strtotime($payment['payment_date'])) : '—' ?></strong></span>
              <span>Event date <strong><?= date('d M Y', strtotime($payment['event_date'])) ?></strong></span>
              <span>Booking <strong><?= htmlspecialchars($payment['booking_status']) ?></strong></span>
            </div>
            <div class="pay-foot-row">
              <span>🎉 <strong><?= htmlspecialchars($payment['event_name']) ?></strong></span>
            </div>
          </div>

        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div><!-- /body -->

<?php require_once '../includes/footer.php'; ?>
