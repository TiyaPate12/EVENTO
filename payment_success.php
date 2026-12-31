<?php
$page_title = "Payment Successful";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireUser();

$user_id           = (int)($_SESSION['user_id'] ?? 0);
$booking_id        = (int)($_GET['booking_id'] ?? 0);
$booking_ids_param = trim((string)($_GET['booking_ids'] ?? ''));

if ($booking_ids_param !== '') {
    $booking_ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $booking_ids_param)))));
} elseif ($booking_id > 0) {
    $booking_ids = [$booking_id];
} else {
    $booking_ids = [];
}

if (empty($booking_ids)) { header("Location: bookings.php"); exit; }

$ph     = implode(',', array_fill(0, count($booking_ids), '?'));
$params = array_merge($booking_ids, [$user_id]);
$stmt   = $pdo->prepare("
    SELECT b.booking_id, b.booking_status, b.booking_date, b.amount, b.notes,
           sp.service_type, sp.provider_id,
           u.full_name AS provider_name, u.city AS provider_city,
           e.event_id, e.event_name, e.event_date, e.location AS event_location, e.guests,
           ec.category_name,
           p.payment_id, p.payment_status, p.amount AS paid_amount, p.payment_date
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

if (empty($bookings)) { header("Location: bookings.php"); exit; }

$bk          = $bookings[0];
$is_bulk     = count($bookings) > 1;
$total_paid  = 0.0;
foreach ($bookings as $bki) {
    $total_paid += (float)($bki['paid_amount'] ?? $bki['amount'] ?? 0);
}

$receipt_seed = implode('-', $booking_ids) . '-' . ($bk['payment_id'] ?? '0');
$receipt_no   = 'EVT-' . strtoupper(substr(md5($receipt_seed), 0, 8));

// Parse notes to get items per booking
function parseItemsFromNotes(string $notes): array {
    $items = [];
    if (strpos($notes, 'Selected Items:') !== false) {
        $start = strpos($notes, 'Selected Items:') + strlen('Selected Items:');
        $end   = strpos($notes, "\n\n", $start);
        $block = $end !== false ? substr($notes, $start, $end - $start) : substr($notes, $start);
        foreach (explode("\n", trim($block)) as $line) {
            $line = trim($line);
            if ($line) $items[] = $line;
        }
    }
    return $items;
}

$svc_icons = [
    'Catering Services'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷',
    'Venue Booking'=>'🏛️','Music & DJ'=>'🎵','Makeup Artist'=>'💄',
    'Videography'=>'🎬','Transport'=>'🚗','Florist'=>'💐',
];

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{
  --ink:#0D0B1A;--cream:#F4F2FF;--gold:#E8A838;--gold2:#F5C76A;
  --navy:#1a1a6e;--violet:#6a0dad;--muted:#8A8799;
  --border:rgba(106,13,173,.11);--ok:#059669;--ok-bg:#d1fae5;
  --ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b);min-height:100vh}

.wrap{max-width:680px;margin:0 auto;padding:40px 24px 80px}

/* Success icon */
.success-top{text-align:center;margin-bottom:32px}
.success-circle{width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--ok),#10b981);margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-size:40px;box-shadow:0 8px 32px rgba(5,150,105,.3);animation:popIn .5s cubic-bezier(.16,1,.3,1)}
@keyframes popIn{from{opacity:0;transform:scale(.6)}to{opacity:1;transform:scale(1)}}
.success-title{font-family:var(--ff-d);font-size:2.4rem;font-weight:300;color:var(--ink)}
.success-title em{color:var(--ok);font-style:italic}
.success-sub{font-size:14px;color:var(--muted);margin-top:8px;line-height:1.7}

/* Bill card */
.bill-card{background:#fff;border:1px solid var(--border);border-radius:16px;overflow:hidden;box-shadow:0 8px 32px rgba(106,13,173,.1);animation:fadeUp .5s .2s both;margin-bottom:20px}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}

/* Bill header */
.bill-header{background:linear-gradient(110deg,var(--navy),var(--violet));padding:24px 28px;display:flex;align-items:flex-start;justify-content:space-between;gap:16px}
.bill-header-left{}
.bill-label{font-size:9px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-bottom:4px}
.bill-no{font-family:var(--ff-d);font-size:1.4rem;font-weight:300;color:var(--gold2)}
.bill-date{font-size:11.5px;color:rgba(255,255,255,.4);margin-top:3px}
.bill-paid-badge{background:var(--ok);color:#fff;font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:6px 16px;border-radius:20px;display:flex;align-items:center;gap:6px;white-space:nowrap}

/* Event info strip */
.event-strip{padding:14px 28px;background:rgba(247,245,255,.6);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:20px;flex-wrap:wrap;font-size:12.5px;color:var(--muted)}
.event-strip strong{color:var(--ink)}

/* Provider sections */
.provider-section{border-bottom:1px solid var(--border)}
.provider-section:last-of-type{border-bottom:none}
.provider-section-head{padding:16px 28px;display:flex;align-items:center;gap:14px;background:rgba(247,245,255,.4)}
.prov-ico{width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,var(--navy),var(--violet));display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.prov-type-lbl{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--violet);margin-bottom:2px}
.prov-name-lbl{font-size:14px;font-weight:700;color:var(--ink)}
.prov-city-lbl{font-size:11.5px;color:var(--muted)}
.prov-amt-lbl{margin-left:auto;font-family:var(--ff-d);font-size:1.5rem;font-weight:300;color:var(--violet)}

/* Items list */
.items-list{padding:12px 28px 16px}
.items-list-title{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:8px}
.item-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px dashed rgba(106,13,173,.08);font-size:13px}
.item-row:last-child{border-bottom:none}
.item-name{color:var(--ink)}
.item-subtotal{font-weight:600;color:var(--violet)}

/* Grand total */
.grand-total-row{padding:20px 28px;background:linear-gradient(135deg,rgba(26,26,110,.05),rgba(106,13,173,.04));border-top:2px solid rgba(106,13,173,.1);display:flex;justify-content:space-between;align-items:center}
.gt-lbl{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.gt-sub{font-size:12px;color:var(--muted);margin-top:3px}
.gt-amt{font-family:var(--ff-d);font-size:2.4rem;font-weight:300;color:var(--violet)}

/* Booking details */
.details-section{padding:16px 28px;border-top:1px solid var(--border)}
.details-row{display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:7px 0;border-bottom:1px solid rgba(106,13,173,.06)}
.details-row:last-child{border-bottom:none}
.details-lbl{color:var(--muted)}
.details-val{color:var(--ink);font-weight:500}

/* Actions */
.actions{display:flex;gap:12px;margin-top:20px;flex-wrap:wrap;animation:fadeUp .5s .3s both}
.s-btn{flex:1;min-width:140px;padding:13px 20px;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;border-radius:10px;text-decoration:none!important;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .2s;border:none;cursor:pointer}
.s-btn.primary{background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff!important;box-shadow:0 4px 16px rgba(106,13,173,.25)}
.s-btn.primary:hover{transform:translateY(-2px)}
.s-btn.secondary{background:#fff;border:1.5px solid var(--border);color:var(--violet)!important}
.s-btn.secondary:hover{border-color:var(--violet);background:#f5f0ff}
.s-btn.gold{background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--ink)!important}

/* Confetti */
.confetti-wrap{position:fixed;inset:0;pointer-events:none;z-index:9999;overflow:hidden}
.confetti-piece{position:absolute;width:8px;height:8px;border-radius:2px;animation:confettiFall linear forwards}
@keyframes confettiFall{0%{transform:translateY(-20px) rotate(0deg);opacity:1}100%{transform:translateY(100vh) rotate(720deg);opacity:0}}

@media(max-width:600px){.wrap{padding:24px 16px 60px}.bill-header{flex-direction:column;gap:10px}.actions{flex-direction:column}}
</style>

<div class="confetti-wrap" id="confetti"></div>

<div class="wrap">

  <div class="success-top">
    <div class="success-circle">✓</div>
    <h1 class="success-title">Payment <em>Successful!</em></h1>
    <p class="success-sub">
      Your payment has been recorded successfully.<br>
      <?= $is_bulk ? count($bookings) . ' provider bookings were included in this payment.' : 'Your booking is confirmed and ready for follow-up.' ?>
    </p>
  </div>

  <!-- BILL CARD -->
  <div class="bill-card">

    <!-- Header -->
    <div class="bill-header">
      <div class="bill-header-left">
        <div class="bill-label">Receipt Number</div>
        <div class="bill-no"><?= $receipt_no ?></div>
        <div class="bill-date">
          <?= $bk['payment_date'] ? date('d M Y, h:i A', strtotime($bk['payment_date'])) : date('d M Y, h:i A') ?>
        </div>
      </div>
      <div class="bill-paid-badge">✓ &nbsp;Paid</div>
    </div>

    <!-- Event strip -->
    <div class="event-strip">
      <span>🎪 <strong><?= htmlspecialchars($bk['category_name']) ?></strong></span>
      <span>📅 <strong><?= date('d M Y', strtotime($bk['event_date'])) ?></strong></span>
      <span>📍 <strong><?= htmlspecialchars($bk['event_location']) ?></strong></span>
      <?php if(!empty($bk['guests'])): ?>
      <span>👥 <strong><?= (int)$bk['guests'] ?> Guests</strong></span>
      <?php endif; ?>
    </div>

    <!-- Per-provider breakdown -->
    <?php foreach($bookings as $bki):
      $icon      = $svc_icons[$bki['service_type']] ?? '🎯';
      $bk_amount = (float)($bki['paid_amount'] ?? $bki['amount'] ?? 0);
      $items     = parseItemsFromNotes($bki['notes'] ?? '');
    ?>
    <div class="provider-section">
      <div class="provider-section-head">
        <div class="prov-ico"><?= $icon ?></div>
        <div>
          <div class="prov-type-lbl"><?= htmlspecialchars($bki['service_type']) ?></div>
          <div class="prov-name-lbl"><?= htmlspecialchars($bki['provider_name']) ?></div>
          <div class="prov-city-lbl">📍 <?= htmlspecialchars($bki['provider_city']) ?> &nbsp;·&nbsp; Booking #<?= str_pad($bki['booking_id'],5,'0',STR_PAD_LEFT) ?></div>
        </div>
        <div class="prov-amt-lbl">₹<?= number_format($bk_amount, 2) ?></div>
      </div>

      <?php if(!empty($items)): ?>
      <div class="items-list">
        <div class="items-list-title">Selected Items</div>
        <?php foreach($items as $item_line): ?>
        <div class="item-row">
          <span class="item-name"><?= htmlspecialchars($item_line) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Booking details -->
    <div class="details-section">
      <div class="details-row">
        <span class="details-lbl">Payment Method</span>
        <span class="details-val">💳 Secure Payment</span>
      </div>
      <div class="details-row">
        <span class="details-lbl">Total Bookings</span>
        <span class="details-val"><?= count($bookings) ?> provider<?= count($bookings)>1?'s':'' ?></span>
      </div>
      <div class="details-row">
        <span class="details-lbl">Status</span>
        <span class="details-val" style="color:var(--ok);font-weight:700">✓ Confirmed</span>
      </div>
    </div>

    <!-- Grand Total -->
    <div class="grand-total-row">
      <div>
        <div class="gt-lbl">Total Amount Paid</div>
        <div class="gt-sub"><?= count($bookings) ?> provider<?= count($bookings)>1?'s':'' ?> · All charges included</div>
      </div>
      <div class="gt-amt">₹<?= number_format($total_paid, 2) ?></div>
    </div>

  </div><!-- /bill-card -->

  <!-- Actions -->
  <div class="actions">
    <a href="bookings.php" class="s-btn primary">My Bookings</a>
    <a href="event_details.php?id=<?= $bk['event_id'] ?>" class="s-btn secondary">View Event</a>
    <a href="search_services.php?event_id=<?= $bk['event_id'] ?>" class="s-btn gold">Add More Services</a>
  </div>

</div>

<script>
(function() {
  const colors = ['#E8A838','#6a0dad','#059669','#3b82f6','#f59e0b','#ec4899'];
  const wrap   = document.getElementById('confetti');
  for (let i = 0; i < 70; i++) {
    const el = document.createElement('div');
    el.className = 'confetti-piece';
    el.style.cssText = `
      left:${Math.random()*100}%;
      background:${colors[Math.floor(Math.random()*colors.length)]};
      width:${6+Math.random()*6}px;
      height:${6+Math.random()*6}px;
      border-radius:${Math.random()>.5?'50%':'2px'};
      animation-duration:${2+Math.random()*2}s;
      animation-delay:${Math.random()*.8}s;
    `;
    wrap.appendChild(el);
  }
  setTimeout(() => wrap.remove(), 4500);
})();
</script>

<?php require_once '../includes/footer.php'; ?>
