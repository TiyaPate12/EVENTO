<?php
$page_title = "Booking Requests";
$base = "../";

require_once '../config/db.php';
require_once '../config/auth.php';
require_once 'payment_helpers.php';

requireLogin();
requireProvider();

$user_id = (int)($_SESSION['user_id'] ?? 0);

function dbAllBooking(PDO $pdo, string $sql, array $params = []): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dbOneBooking(PDO $pdo, string $sql, array $params = []): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function dbValBooking(PDO $pdo, string $sql, array $params = [], $default = 0) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

$provider = dbOneBooking($pdo, "SELECT * FROM service_providers WHERE user_id = ?", [$user_id]);
if (!$provider) {
    header("Location: Manage_services.php");
    exit;
}
$provider_id = (int)$provider['provider_id'];

if (isset($_GET['action'], $_GET['id']) && is_numeric($_GET['id'])) {
    $booking_id = (int)$_GET['id'];
    $action = $_GET['action'];
    $owned = dbOneBooking($pdo, "SELECT booking_id FROM bookings WHERE booking_id = ? AND provider_id = ?", [$booking_id, $provider_id]);

    if ($owned && in_array($action, ['approve', 'reject'], true)) {
        $new_status = $action === 'approve' ? 'Approved' : 'Cancelled';
        $pdo->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?")->execute([$new_status, $booking_id]);
        header("Location: Booking_requests.php?msg=" . $action);
        exit;
    }
}

$filter_status = trim((string)($_GET['status'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));

$where = ["b.provider_id = ?"];
$params = [$provider_id];

if ($filter_status !== '') {
    $where[] = "b.booking_status = ?";
    $params[] = $filter_status;
}

if ($search !== '') {
    $where[] = "(u.full_name LIKE ? OR ec.category_name LIKE ? OR e.location LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$bookings = dbAllBooking($pdo, "
    SELECT
        b.booking_id,
        b.booking_status,
        b.created_at AS booking_date,
        b.notes,
        b.amount,
        u.full_name AS client_name,
        u.mobile AS client_mobile,
        u.city AS client_city,
        e.event_id,
        e.event_date,
        e.location,
        e.guests,
        ec.category_name,
        p.payment_id,
        p.payment_status,
        p.payment_date,
        p.amount AS paid_amount
    FROM bookings b
    JOIN events e ON e.event_id = b.event_id
    JOIN users u ON u.user_id = e.user_id
    JOIN event_categories ec ON ec.category_id = e.category_id
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY
        CASE b.booking_status WHEN 'Pending' THEN 0 WHEN 'Approved' THEN 1 ELSE 2 END,
        COALESCE(p.payment_date, b.booking_date) DESC
", $params);

$new_payment_count = getProviderUnreadPaymentCount($pdo, $provider_id);
$paid_ids_on_page = [];
foreach ($bookings as $booking) {
    if (($booking['payment_status'] ?? '') === 'Paid' && !empty($booking['payment_id'])) {
        $paid_ids_on_page[] = (int)$booking['payment_id'];
    }
}
markProviderPaymentsSeen($pdo, $provider_id, $paid_ids_on_page);

$total_req = dbValBooking($pdo, "SELECT COUNT(*) FROM bookings WHERE provider_id = ?", [$provider_id], 0);
$pending   = dbValBooking($pdo, "SELECT COUNT(*) FROM bookings WHERE provider_id = ? AND booking_status = 'Pending'",   [$provider_id], 0);
$approved  = dbValBooking($pdo, "SELECT COUNT(*) FROM bookings WHERE provider_id = ? AND booking_status = 'Approved'",  [$provider_id], 0);
$cancelled = dbValBooking($pdo, "SELECT COUNT(*) FROM bookings WHERE provider_id = ? AND booking_status = 'Cancelled'", [$provider_id], 0);
$paid_total = dbValBooking($pdo, "
    SELECT COALESCE(SUM(p.amount), 0)
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    WHERE b.provider_id = ?
      AND p.payment_status = 'Paid'
", [$provider_id], 0);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">

<style>
:root{
  --ink:#0D0B1A;--cream:#F4F2FF;--navy:#1a1a6e;--violet:#6a0dad;--pl:#3b0f8c;
  --gold:#E8A838;--gold2:#F5C76A;--muted:#8A8799;--border:rgba(106,13,173,.11);
  --ok:#059669;--ok-bg:#d1fae5;--warn:#b45309;--warn-bg:#fef3c7;--err:#dc2626;--err-bg:#fee2e2;
  --ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;
  --r:12px;--sh:0 2px 16px rgba(13,11,26,.06);--sh-lg:0 12px 40px rgba(106,13,173,.1);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b);color:var(--ink)}

.br-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.br-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.br-hero::after{content:'BOOKINGS';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:7rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.br-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.br-bc{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.br-bc a{color:rgba(255,255,255,.35)!important;text-decoration:none!important}
.br-bc a:hover{color:var(--gold)!important}
.br-bc .cur{color:var(--gold)}
.br-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.br-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.br-title em{font-style:italic;color:var(--gold2)}
.br-sub{font-size:13px;font-weight:300;color:rgba(255,255,255,.4);margin-top:8px;max-width:720px}
.br-hero-btn{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;background:#fff;color:var(--navy)!important;text-decoration:none!important;box-shadow:0 4px 18px rgba(0,0,0,.18);transition:all .2s;white-space:nowrap}
.br-hero-btn:hover{background:#eef1ff;transform:translateY(-2px)}

.br-body{max-width:1200px;margin:0 auto;padding:28px 32px 70px}
.br-banner{padding:14px 18px;border-radius:12px;margin-bottom:16px;font-size:13.5px;font-weight:600}
.br-banner.ok{background:var(--ok-bg);color:var(--ok);border:1px solid rgba(5,150,105,.15)}
.br-banner.warn{background:var(--warn-bg);color:var(--warn);border:1px solid rgba(180,83,9,.15)}
.br-card{background:#fff;border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);overflow:hidden;margin-bottom:18px}
.br-card-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;background:linear-gradient(180deg,#fff 0%,#fcfbff 100%)}
.br-card-title{font-family:var(--ff-d);font-size:1.3rem;font-weight:500;color:var(--navy)}
.br-card-title em{color:var(--violet);font-style:italic}
.br-card-badge{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.br-toolbar{padding:22px;display:flex;gap:12px;flex-wrap:wrap;align-items:center}
.br-search{flex:1;min-width:220px;padding:13px 14px;border:1px solid var(--border);border-radius:12px;background:#faf8ff;font-family:var(--ff-b);font-size:13px;color:var(--ink)}
.br-search:focus{outline:none;border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background:#fff}
.br-btn,.br-link-btn,.br-tab,.br-action{display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none!important;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.br-btn,.br-link-btn{padding:12px 18px;border-radius:12px}
.br-btn{border:none;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;cursor:pointer}
.br-link-btn{border:1px solid var(--border);background:#fff;color:var(--violet)!important}
.br-tabs{padding:0 22px 22px;display:flex;gap:8px;flex-wrap:wrap}
.br-tab{padding:9px 16px;border-radius:999px;background:#fff;border:1px solid var(--border);color:var(--muted)!important}
.br-tab.active{background:var(--violet);color:#fff!important;border-color:var(--violet)}
.br-list{display:flex;flex-direction:column;gap:14px;padding:0 22px 22px}
.br-item{background:#fff;border:1px solid var(--border);border-radius:18px;box-shadow:var(--sh-lg);overflow:hidden}
.br-item-head{padding:20px 22px;display:grid;grid-template-columns:1.2fr auto auto;gap:18px;align-items:center}
.br-service{font-size:10px;letter-spacing:.12em;text-transform:uppercase;color:var(--violet);font-weight:700;margin-bottom:6px}
.br-name{font-size:16px;font-weight:700;color:var(--ink)}
.br-meta{display:flex;flex-wrap:wrap;gap:14px;margin-top:8px;font-size:12px;color:var(--muted)}
.br-amount strong{display:block;font-family:var(--ff-d);font-size:2rem;font-weight:500;color:var(--violet);line-height:1}
.br-amount span{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em}
.br-status{display:flex;flex-direction:column;gap:8px;align-items:flex-end}
.br-badge,.br-pay-badge{display:inline-flex;align-items:center;justify-content:center;padding:8px 14px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.br-badge.pending{background:var(--warn-bg);color:var(--warn)}
.br-badge.approved{background:var(--ok-bg);color:var(--ok)}
.br-badge.cancelled{background:var(--err-bg);color:var(--err)}
.br-pay-badge.paid{background:var(--ok-bg);color:var(--ok)}
.br-pay-badge.unpaid{background:var(--warn-bg);color:var(--warn)}

/* Footer meta row */
.br-item-foot{padding:14px 22px 18px;background:rgba(247,245,255,.75);border-top:1px solid var(--border)}
.br-foot-meta{display:flex;flex-wrap:wrap;gap:16px;font-size:12px;color:var(--muted)}
.br-foot-meta strong{color:var(--ink);font-weight:600}
.br-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.br-action{padding:10px 14px;border-radius:10px}
.br-action.approve{background:var(--ok-bg);color:var(--ok)!important}
.br-action.reject{background:var(--err-bg);color:var(--err)!important}
.br-action.view{background:#fff;border:1px solid var(--border);color:var(--violet)!important}

/* Selected items section */
.br-items-section{margin-top:14px;padding-top:14px;border-top:1px solid var(--border)}
.br-items-label{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--violet);margin-bottom:10px}
.br-items-grid{display:flex;flex-wrap:wrap;gap:8px}
.br-item-pill{display:inline-flex;align-items:center;gap:7px;background:#f3f0ff;border:1px solid rgba(106,13,173,.15);border-radius:10px;padding:8px 14px;font-size:12.5px;font-weight:600;color:var(--navy);line-height:1.3}
.br-item-pill .pill-dot{width:6px;height:6px;border-radius:50%;background:var(--violet);flex-shrink:0}
.br-item-pill .pill-price{font-weight:400;color:var(--muted);margin-left:2px}
.br-plain-note{font-size:13px;color:var(--ink);line-height:1.6;background:#f9f8ff;border:1px solid var(--border);border-radius:10px;padding:10px 14px}

.br-empty{padding:56px 24px;text-align:center;color:var(--muted)}
.br-empty h3{font-family:var(--ff-d);font-size:1.9rem;font-weight:500;color:var(--ink);margin-bottom:8px}

@media(max-width:1080px){.br-item-head{grid-template-columns:1fr}.br-status{align-items:flex-start}}
@media(max-width:760px){.br-inner,.br-body{padding-left:16px;padding-right:16px}.br-tabs,.br-toolbar,.br-list{padding-left:16px;padding-right:16px}.br-card-head{padding:16px}.br-toolbar{padding-top:16px}.br-list{padding-bottom:16px}}
@media(max-width:520px){.br-item-pill{font-size:12px;padding:7px 11px}}
</style>

<div class="br-hero">
  <div class="br-inner">
    <div class="br-bc">
      <a href="../dashboard.php">Dashboard</a>
      <span>/</span>
      <span class="cur">Booking Requests</span>
    </div>
    <div class="br-hero-top">
      <div>
        <h1 class="br-title">Booking <em>Requests</em></h1>
        <p class="br-sub">Review incoming bookings, manage approvals, and track payment status in the same provider dashboard layout.</p>
      </div>
      <a href="payments.php" class="br-hero-btn">View Payments</a>
    </div>
  </div>
</div>

<main class="br-body">
  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'approve'): ?>
    <div class="br-banner ok">Booking approved successfully.</div>
  <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'reject'): ?>
    <div class="br-banner warn">Booking rejected.</div>
  <?php endif; ?>

  <?php if ($new_payment_count > 0): ?>
    <div class="br-banner ok">
      <?= $new_payment_count ?> new payment<?= $new_payment_count > 1 ? 's have' : ' has' ?> been received.
      <a href="payments.php" style="color:inherit;text-decoration:underline;font-weight:700">Open payments</a>
    </div>
  <?php endif; ?>

  <!-- Filters -->
  <section class="br-card">
    <div class="br-card-head">
      <div class="br-card-title">Request <em>Filters</em></div>
      <div class="br-card-badge">Search And Sort</div>
    </div>
    <form method="GET" class="br-toolbar">
      <input type="text" class="br-search" name="search" placeholder="Search client, category, location..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="br-btn">Filter</button>
      <a href="Booking_requests.php" class="br-link-btn">Reset</a>
    </form>

    <?php $suffix = $search !== '' ? '&search=' . urlencode($search) : ''; ?>
    <div class="br-tabs">
      <a class="br-tab <?= $filter_status === ''          ? 'active' : '' ?>" href="Booking_requests.php?<?= ltrim($suffix,'&') ?>">All</a>
      <a class="br-tab <?= $filter_status === 'Pending'   ? 'active' : '' ?>" href="Booking_requests.php?status=Pending<?= $suffix ?>">Pending</a>
      <a class="br-tab <?= $filter_status === 'Approved'  ? 'active' : '' ?>" href="Booking_requests.php?status=Approved<?= $suffix ?>">Approved</a>
      <a class="br-tab <?= $filter_status === 'Cancelled' ? 'active' : '' ?>" href="Booking_requests.php?status=Cancelled<?= $suffix ?>">Rejected</a>
    </div>
  </section>

  <!-- Booking list -->
  <section class="br-card">
    <div class="br-card-head">
      <div class="br-card-title">Request <em>List</em></div>
      <div class="br-card-badge"><?= $total_req ?> Total</div>
    </div>

    <?php if (empty($bookings)): ?>
      <div class="br-empty">
        <h3>No Requests Found</h3>
        <p><?= ($search || $filter_status) ? 'No booking matched your current filter.' : 'No booking requests have been received yet.' ?></p>
      </div>
    <?php else: ?>
      <div class="br-list">
        <?php foreach ($bookings as $booking):
          $status_class  = strtolower((string)$booking['booking_status']);
          $payment_paid  = (($booking['payment_status'] ?? '') === 'Paid');

          /* ── Parse notes into items ── */
          $notes_raw   = trim((string)($booking['notes'] ?? ''));
          $item_list   = [];   // array of ['name'=>..., 'qty'=>..., 'price'=>...]
          $plain_note  = '';

          if ($notes_raw !== '') {
              // Expected format from booking page:
              // "Selected Items: Item Name xQTY @ ₹PRICE, Item Name xQTY @ ₹PRICE\nExtra note..."
              if (preg_match('/Selected Items:\s*(.+?)(?:\n|$)/is', $notes_raw, $m)) {
                  $items_str = trim($m[1]);
                  $raw_items = array_filter(array_map('trim', explode(',', $items_str)));
                  foreach ($raw_items as $raw) {
                      // Pattern: "Aisle Candle Decor x1 @ ₹1,600"
                      if (preg_match('/^(.+?)\s+x(\d+)\s*@\s*[₹Rs.\s]*([\d,]+)/u', $raw, $im)) {
                          $item_list[] = [
                              'name'  => trim($im[1]),
                              'qty'   => (int)$im[2],
                              'price' => $im[3],
                          ];
                      } else {
                          // fallback — just show the raw text as a pill
                          $item_list[] = ['name' => $raw, 'qty' => 0, 'price' => ''];
                      }
                  }
                  // Anything after the items line = plain note
                  $after = trim(preg_replace('/Selected Items:\s*.+?(\n|$)/is', '', $notes_raw));
                  if ($after !== '') $plain_note = $after;
              } else {
                  // No "Selected Items:" prefix — show as plain note
                  $plain_note = $notes_raw;
              }
          }
        ?>
          <article class="br-item">

            <!-- Head -->
            <div class="br-item-head">
              <div>
                <div class="br-service"><?= htmlspecialchars($booking['category_name']) ?></div>
                <div class="br-name"><?= htmlspecialchars($booking['client_name']) ?></div>
                <div class="br-meta">
                  <span><?= htmlspecialchars($booking['location']) ?></span>
                  <span><?= $booking['client_mobile'] ? htmlspecialchars($booking['client_mobile']) : 'No phone' ?></span>
                  <span><?= $booking['guests'] ? (int)$booking['guests'] . ' guests' : 'Guests N/A' ?></span>
                  <span>Booking #BK<?= str_pad((string)$booking['booking_id'], 5, '0', STR_PAD_LEFT) ?></span>
                </div>
              </div>
              <div class="br-amount">
                <strong>Rs <?= number_format((float)$booking['amount'], 2) ?></strong>
                <span>Booking Amount</span>
              </div>
              <div class="br-status">
                <span class="br-badge <?= $status_class ?>"><?= htmlspecialchars($booking['booking_status']) ?></span>
                <span class="br-pay-badge <?= $payment_paid ? 'paid' : 'unpaid' ?>">
                  <?= $payment_paid ? 'Payment Received' : 'Payment Pending' ?>
                </span>
              </div>
            </div>

            <!-- Footer -->
            <div class="br-item-foot">

              <!-- Dates / payment info -->
              <div class="br-foot-meta">
                <span>Booking date <strong><?= date('d M Y', strtotime($booking['booking_date'])) ?></strong></span>
                <span>Event date <strong><?= date('d M Y', strtotime($booking['event_date'])) ?></strong></span>
                <?php if ($payment_paid): ?>
                  <span>Paid on <strong><?= $booking['payment_date'] ? date('d M Y, h:i A', strtotime($booking['payment_date'])) : '-' ?></strong></span>
                  <span>Received <strong>Rs <?= number_format((float)($booking['paid_amount'] ?? $booking['amount']), 2) ?></strong></span>
                <?php endif; ?>
              </div>

              <!-- Selected Items — pill list -->
              <?php if (!empty($item_list)): ?>
                <div class="br-items-section">
                  <div class="br-items-label">Selected Items (<?= count($item_list) ?>)</div>
                  <div class="br-items-grid">
                    <?php foreach ($item_list as $it): ?>
                      <span class="br-item-pill">
                        <span class="pill-dot"></span>
                        <?= htmlspecialchars($it['name']) ?>
                        <?php if ($it['qty'] > 0): ?>
                          <span class="pill-price">&times;<?= $it['qty'] ?></span>
                        <?php endif; ?>
                        <?php if ($it['price'] !== ''): ?>
                          <span class="pill-price">@ &#8377;<?= htmlspecialchars($it['price']) ?></span>
                        <?php endif; ?>
                      </span>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <!-- Plain note (extra text after items, or notes without "Selected Items:") -->
              <?php if ($plain_note !== ''): ?>
                <div class="br-items-section">
                  <div class="br-items-label">Note</div>
                  <div class="br-plain-note"><?= nl2br(htmlspecialchars($plain_note)) ?></div>
                </div>
              <?php endif; ?>

              <!-- Action buttons -->
              <div class="br-actions">
                <?php if ($booking['booking_status'] === 'Pending'): ?>
                  <a class="br-action approve" href="Booking_requests.php?action=approve&id=<?= $booking['booking_id'] ?>" onclick="return confirm('Approve this booking request?')">Approve</a>
                  <a class="br-action reject"  href="Booking_requests.php?action=reject&id=<?= $booking['booking_id'] ?>"  onclick="return confirm('Reject this booking request?')">Reject</a>
                <?php endif; ?>
                <?php if ($payment_paid): ?>
                  <a class="br-action view" href="payments.php">View Payment</a>
                <?php endif; ?>
              </div>

            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require_once '../includes/footer.php'; ?>