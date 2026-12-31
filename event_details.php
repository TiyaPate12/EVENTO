<?php
$page_title = "Event Details";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/budget_helpers.php';

requireLogin();
requireUser();

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$event_id = (int)($_GET['id'] ?? 0);

// ── Helpers ──────────────────────────────────────────────
function dbAll(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll();
}
function dbOne(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetch() ?: [];
}
function dbVal(PDO $pdo, string $sql, array $p = [], $d = 0) {
    $s = $pdo->prepare($sql); $s->execute($p);
    $v = $s->fetchColumn(); return $v !== false ? $v : $d;
}

// ── Event — must belong to this user ─────────────────────
$event = dbOne($pdo, "
    SELECT ev.*, ec.category_name
    FROM events ev
    JOIN event_categories ec ON ev.category_id = ec.category_id
    WHERE ev.event_id = ? AND ev.user_id = ?
", [$event_id, $user_id]);

if (!$event) {
    header("Location: my_events.php");
    exit;
}

// ── Bookings for this event ──────────────────────────────
$bookings = dbAll($pdo, "
    SELECT b.booking_id, b.provider_id, b.booking_status, b.booking_date, b.amount,
           sp.service_type, sp.price, sp.experience,
           u.full_name AS provider_name, u.mobile AS provider_mobile,
           u.city AS provider_city,
           p.payment_status, p.amount AS paid_amount
    FROM bookings b
    JOIN service_providers sp ON b.provider_id = sp.provider_id
    JOIN users u ON sp.user_id = u.user_id
    LEFT JOIN payments p ON p.booking_id = b.booking_id
    WHERE b.event_id = ?
    ORDER BY b.booking_date DESC
", [$event_id]);

// ── Budget ───────────────────────────────────────────────
$budget_summary = getEventBudgetSummary($pdo, $event_id);
$budget_id      = (int)$budget_summary['budget_id'];
$total_budget   = $budget_summary['total_budget'];
$used_budget    = $budget_summary['total_spent'];
$remaining      = $budget_summary['remaining'];
$bpct           = $budget_summary['budget_pct'];

// ── Expenses ─────────────────────────────────────────────
$expenses = [];
if ($budget_id) {
    $expenses = dbAll($pdo,"
        SELECT * FROM expenses WHERE budget_id = ?
        ORDER BY expense_date DESC
    ", [$budget_id]);
}

// ── Feedback for providers in this event ─────────────────
$feedback_given = dbAll($pdo,"
    SELECT f.provider_id FROM feedback f
    WHERE f.user_id = ?
", [$user_id]);
$feedback_ids = array_column($feedback_given, 'provider_id');

// ── Stats ────────────────────────────────────────────────
$total_bookings   = count($bookings);
$approved_count   = count(array_filter($bookings, fn($b) => $b['booking_status'] === 'Approved'));
$pending_count    = count(array_filter($bookings, fn($b) => $b['booking_status'] === 'Pending'));
$cancelled_count  = count(array_filter($bookings, fn($b) => $b['booking_status'] === 'Cancelled'));

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════
   EVENTO — EVENT DETAILS PAGE
═══════════════════════════════════════════════ */
:root {
  --ink:#0D0B1A; --cream:#F4F2FF; --white:#fff;
  --gold:#E8A838; --gold2:#F5C76A; --gold-dim:rgba(232,168,56,.13);
  --navy:#1a1a6e; --violet:#6a0dad; --pl:#3b0f8c;
  --muted:#8A8799; --border:rgba(106,13,173,.11);
  --ok:#059669; --ok-bg:#d1fae5;
  --warn:#b45309; --warn-bg:#fef3c7;
  --err:#dc2626; --err-bg:#fee2e2;
  --ff-d:'Cormorant Garamond',Georgia,serif;
  --ff-b:'DM Sans',sans-serif;
  --r:10px; --sh:0 2px 16px rgba(13,11,26,.06);
  --sh-lg:0 12px 40px rgba(106,13,173,.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b)}

/* ── HERO ── */
.ed-hero {
  background: linear-gradient(110deg, var(--navy) 0%, #2D0E7A 55%, var(--pl) 100%);
  padding: 44px 0 0; position: relative; overflow: hidden;
}
.ed-hero::before {
  content:''; position:absolute; inset:0;
  background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
  background-size:24px 24px; pointer-events:none;
}
.ed-hero::after {
  content: attr(data-cat);
  position:absolute; right:-10px; bottom:-15px;
  font-family:var(--ff-d); font-size:8rem; font-weight:300;
  color:rgba(255,255,255,.04); letter-spacing:.12em;
  pointer-events:none; white-space:nowrap; text-transform:uppercase;
}
.ed-inner { max-width:1200px; margin:0 auto; padding:0 32px; position:relative; z-index:2 }

.ed-breadcrumb {
  display:flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; color:rgba(255,255,255,.35);
  margin-bottom:22px;
}
.ed-breadcrumb a { color:rgba(255,255,255,.35)!important; text-decoration:none!important; transition:color .2s }
.ed-breadcrumb a:hover { color:var(--gold)!important }
.ed-breadcrumb .sep { opacity:.3 }
.ed-breadcrumb .cur { color:var(--gold) }

.ed-hero-top {
  display:flex; align-items:flex-start; justify-content:space-between;
  gap:20px; flex-wrap:wrap; padding-bottom:30px;
}
.ed-hero-left { flex:1 }
.ed-cat-label {
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.18em; text-transform:uppercase;
  color:var(--gold); margin-bottom:10px;
  display:flex; align-items:center; gap:8px;
}
.ed-cat-label::before { content:'✦'; font-size:8px }
.ed-title {
  font-family:var(--ff-d); font-size:clamp(2rem,4vw,3.2rem);
  font-weight:300; color:#fff; line-height:1.1; margin-bottom:12px;
}
.ed-title em { font-style:italic; color:var(--gold2) }
.ed-meta-row {
  display:flex; align-items:center; gap:18px; flex-wrap:wrap;
  font-family:var(--ff-b); font-size:13px; color:rgba(255,255,255,.45);
}
.ed-meta-row span { display:flex; align-items:center; gap:6px }
.ed-status-pill {
  display:inline-flex; align-items:center; gap:6px;
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase;
  padding:6px 14px; border-radius:20px;
}
.ed-status-pill::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor }
.sp-planned   { background:rgba(106,13,173,.25); color:#c4b5fd; border:1px solid rgba(196,181,253,.2) }
.sp-completed { background:rgba(16,185,129,.2);  color:#6ee7b7; border:1px solid rgba(110,231,183,.2) }

/* Hero actions */
.ed-hero-actions { display:flex; gap:10px; flex-shrink:0; flex-wrap:wrap; align-items:flex-start }
.ed-btn {
  font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:11px 20px; border-radius:8px; cursor:pointer;
  text-decoration:none!important; border:none;
  display:inline-flex; align-items:center; gap:7px; transition:all .2s;
}
.ed-btn-gold {
  background:linear-gradient(135deg,var(--gold),var(--gold2));
  color:var(--ink)!important;
  box-shadow:0 4px 16px rgba(232,168,56,.3);
}
.ed-btn-gold:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(232,168,56,.4) }
.ed-btn-outline {
  background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);
  color:rgba(255,255,255,.75)!important;
}
.ed-btn-outline:hover { background:rgba(255,255,255,.14); color:#fff!important }

/* Stats strip in hero */
.ed-stats-strip {
  display:grid; grid-template-columns:repeat(4,1fr);
  background:rgba(255,255,255,.06);
  border-top:1px solid rgba(255,255,255,.08);
  border-radius:var(--r) var(--r) 0 0; overflow:hidden;
}
.ed-hstat {
  padding:16px 22px; border-right:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; gap:13px;
}
.ed-hstat:last-child { border-right:none }
.ed-hstat-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:rgba(255,255,255,.08);
}
.ed-hstat-num {
  font-family:var(--ff-d); font-size:1.7rem; font-weight:300;
  color:#fff; line-height:1;
}
.ed-hstat-lbl {
  font-family:var(--ff-b); font-size:10px; font-weight:600;
  letter-spacing:.1em; text-transform:uppercase;
  color:rgba(255,255,255,.3); margin-top:2px;
}

/* ── BODY ── */
.ed-body { max-width:1200px; margin:0 auto; padding:32px 32px 60px }
.ed-layout { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:22px }

/* ── CARD ── */
.ed-card {
  background:#fff; border-radius:var(--r);
  border:1px solid var(--border); overflow:hidden;
  box-shadow:var(--sh); margin-bottom:20px;
}
.ed-card-head {
  padding:15px 22px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
  background:linear-gradient(90deg,rgba(247,245,255,.7),#fff);
}
.ed-card-title {
  font-family:var(--ff-d); font-size:1.15rem; font-weight:300;
  color:var(--ink); display:flex; align-items:center; gap:8px;
}
.ed-card-title em { font-style:italic; color:var(--violet) }
.ed-card-title .dot { width:6px; height:6px; border-radius:50%; background:var(--violet); opacity:.45 }
.ed-card-action {
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.09em; text-transform:uppercase;
  color:var(--violet)!important; text-decoration:none!important;
  padding:5px 12px; border-radius:6px; border:1px solid var(--border);
  transition:all .2s;
}
.ed-card-action:hover { background:var(--violet); color:#fff!important; border-color:var(--violet) }

/* ── INFO GRID ── */
.ed-info-grid {
  display:grid; grid-template-columns:1fr 1fr; gap:0;
  padding:4px 0;
}
.ed-info-item {
  display:flex; align-items:flex-start; gap:13px;
  padding:16px 22px; border-bottom:1px solid var(--border);
}
.ed-info-item:nth-child(odd)  { border-right:1px solid var(--border) }
.ed-info-item:nth-last-child(-n+2) { border-bottom:none }
.ed-info-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:var(--cream);
}
.ed-info-lbl {
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase;
  color:var(--muted); margin-bottom:4px;
}
.ed-info-val {
  font-family:var(--ff-b); font-size:14px; font-weight:500;
  color:var(--ink); line-height:1.3;
}

/* ── BOOKING CARDS ── */
.ed-booking-list { padding:8px 16px 16px }
.ed-bk-card {
  border:1px solid var(--border); border-radius:9px;
  padding:16px 18px; margin-bottom:10px;
  display:flex; align-items:center; gap:16px;
  transition:all .2s; position:relative; overflow:hidden;
}
.ed-bk-card::before {
  content:''; position:absolute; left:0; top:0; bottom:0; width:3px;
  background:var(--violet);
}
.ed-bk-card.approved::before { background:var(--ok) }
.ed-bk-card.cancelled::before { background:var(--err) }
.ed-bk-card:hover { box-shadow:var(--sh-lg); transform:translateX(2px) }
.ed-bk-ico {
  width:44px; height:44px; border-radius:10px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:20px;
  background:var(--cream);
}
.ed-bk-info { flex:1; min-width:0 }
.ed-bk-type {
  font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.12em; text-transform:uppercase;
  color:var(--violet); margin-bottom:3px;
}
.ed-bk-name {
  font-family:var(--ff-b); font-size:14px; font-weight:600;
  color:var(--ink); margin-bottom:2px;
}
.ed-bk-meta {
  font-family:var(--ff-b); font-size:12px; color:var(--muted);
  display:flex; gap:12px; flex-wrap:wrap;
}
.ed-bk-right { display:flex; flex-direction:column; align-items:flex-end; gap:8px }
.ed-badge {
  display:inline-flex; align-items:center; gap:5px;
  font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.06em; text-transform:uppercase;
  padding:3px 10px; border-radius:20px;
}
.ed-badge::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor }
.b-ok  { background:var(--ok-bg);  color:var(--ok)  }
.b-wn  { background:var(--warn-bg);color:var(--warn) }
.b-er  { background:var(--err-bg); color:var(--err)  }
.b-in  { background:#ede9ff;       color:var(--violet) }
.ed-bk-price {
  font-family:var(--ff-d); font-size:1.25rem; font-weight:300;
  color:var(--violet);
}
.ed-bk-feedback {
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:4px 11px; border-radius:6px;
  background:var(--gold-dim); color:var(--gold);
  text-decoration:none!important; border:1px solid rgba(232,168,56,.2);
  transition:all .2s;
}
.ed-bk-feedback:hover { background:var(--gold); color:var(--ink)!important }
.ed-bk-feedback.done { background:var(--ok-bg); color:var(--ok); border-color:rgba(5,150,105,.2); pointer-events:none }

/* ── BUDGET SECTION ── */
.ed-budget-wrap { padding:20px 22px }
.ed-budget-ring-row { display:flex; align-items:center; gap:20px; margin-bottom:20px }
.ed-ring-label .pct {
  font-family:var(--ff-d); font-size:2rem; font-weight:300;
  color:var(--violet); line-height:1;
}
.ed-ring-label .sub {
  font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase; color:var(--muted); margin-top:3px;
}
.ed-brow {
  display:flex; justify-content:space-between; align-items:center;
  padding:9px 0; border-bottom:1px solid var(--border);
  font-family:var(--ff-b); font-size:13px;
}
.ed-brow:last-child { border-bottom:none }
.ed-brow .bl { color:var(--muted); display:flex; align-items:center; gap:7px }
.ed-brow .bl span { width:8px; height:8px; border-radius:2px; display:inline-block }
.ed-brow .bv { font-family:var(--ff-d); font-size:1.2rem; font-weight:300; color:var(--ink) }

.ed-no-budget {
  padding:32px 22px; text-align:center;
}
.ed-no-budget .ico { font-size:38px; margin-bottom:10px; opacity:.3 }
.ed-no-budget p { font-family:var(--ff-b); font-size:13px; color:var(--muted); margin-bottom:16px }

/* ── EXPENSES LIST ── */
.ed-exp-list { padding:0 16px 16px }
.ed-exp-item {
  display:flex; align-items:center; gap:14px;
  padding:12px 14px; border-radius:8px;
  background:var(--cream); margin-bottom:8px;
  border:1px solid var(--border);
}
.ed-exp-item:last-child { margin-bottom:0 }
.ed-exp-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:#fff; border:1px solid var(--border);
}
.ed-exp-name { font-family:var(--ff-b); font-size:13.5px; font-weight:600; color:var(--ink) }
.ed-exp-date { font-family:var(--ff-b); font-size:11.5px; color:var(--muted); margin-top:2px }
.ed-exp-amt  {
  margin-left:auto; font-family:var(--ff-d); font-size:1.2rem;
  font-weight:300; color:var(--violet); white-space:nowrap;
}

/* ── EMPTY ── */
.ed-empty { padding:32px 22px; text-align:center }
.ed-empty .ico { font-size:36px; margin-bottom:8px; opacity:.3 }
.ed-empty p { font-family:var(--ff-b); font-size:13px; color:var(--muted); line-height:1.6 }
.ed-empty a { color:var(--violet)!important; font-weight:600; text-decoration:none!important }

/* ── QUICK ACTIONS SIDE ── */
.ed-qa { display:grid; grid-template-columns:1fr 1fr; gap:9px; padding:14px 16px }
.ed-qa-btn {
  display:flex; flex-direction:column; align-items:center; gap:7px;
  padding:14px 10px; border-radius:9px;
  background:var(--cream); border:1px solid var(--border);
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.06em; text-transform:uppercase;
  color:var(--violet)!important; text-decoration:none!important;
  transition:all .2s;
}
.ed-qa-btn:hover { background:var(--violet); color:#fff!important; transform:translateY(-2px); box-shadow:0 6px 18px rgba(106,13,173,.2) }
.ed-qa-btn .ai { font-size:20px }

/* ── RESPONSIVE ── */
@media(max-width:1024px){ .ed-layout{grid-template-columns:1fr} }
@media(max-width:700px){
  .ed-inner{padding:0 16px}
  .ed-body{padding:18px 16px 50px}
  .ed-stats-strip{grid-template-columns:1fr 1fr}
  .ed-hstat:nth-child(2){border-right:none}
  .ed-hstat:nth-child(3){border-top:1px solid rgba(255,255,255,.07)}
  .ed-hstat:nth-child(4){border-top:1px solid rgba(255,255,255,.07);border-right:none}
  .ed-info-grid{grid-template-columns:1fr}
  .ed-info-item:nth-child(odd){border-right:none}
  .ed-info-item:nth-last-child(-n+2){border-bottom:1px solid var(--border)}
  .ed-info-item:last-child{border-bottom:none}
  .ed-bk-card{flex-wrap:wrap}
}
</style>

<!-- ── HERO ── -->
<div class="ed-hero" data-cat="<?= htmlspecialchars($event['category_name']) ?>">
  <div class="ed-inner">

    <div class="ed-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <a href="my_events.php">My Events</a>
      <span class="sep">›</span>
      <span class="cur"><?= htmlspecialchars($event['category_name']) ?></span>
    </div>

    <div class="ed-hero-top">
      <div class="ed-hero-left">
        <div class="ed-cat-label"><?= htmlspecialchars($event['category_name']) ?></div>
        <h1 class="ed-title">
          <?= htmlspecialchars($event['category_name']) ?> —
          <em><?= htmlspecialchars($event['location']) ?></em>
        </h1>
        <div class="ed-meta-row">
          <span>📅 <?= date('d M Y', strtotime($event['event_date'])) ?></span>
          <span>📍 <?= htmlspecialchars($event['location']) ?></span>
          <?php if($event['guests']): ?>
          <span>👥 <?= number_format($event['guests']) ?> Guests</span>
          <?php endif; ?>
          <span class="ed-status-pill <?= $event['status']==='Completed'?'sp-completed':'sp-planned' ?>">
            <?= $event['status'] ?>
          </span>
        </div>
      </div>
      <div class="ed-hero-actions">
        <a href="create_event.php?edit=<?= $event_id ?>" class="ed-btn ed-btn-gold">✏️ &nbsp;Edit Event</a>
        <a href="search_services.php?event_id=<?= $event_id ?>" class="ed-btn ed-btn-outline">Choose Providers</a>
      </div>
    </div>

    <!-- Stats strip -->
    

  </div>
</div>

<!-- ── BODY ── -->
<div class="ed-body">
  <div class="ed-layout">

    <!-- ══ LEFT COLUMN ══ -->
    <div>

      <!-- Event Info -->
      <div class="ed-card">
        <div class="ed-card-head">
          <div class="ed-card-title"><span class="dot"></span>Event <em>Information</em></div>
          <a href="create_event.php?edit=<?= $event_id ?>" class="ed-card-action">Edit ✏️</a>
        </div>
        <div class="ed-info-grid">
          <div class="ed-info-item">
            <div class="ed-info-ico">🎪</div>
            <div>
              <div class="ed-info-lbl">Event Type</div>
              <div class="ed-info-val"><?= htmlspecialchars($event['category_name']) ?></div>
            </div>
          </div>
          <div class="ed-info-item">
            <div class="ed-info-ico">📅</div>
            <div>
              <div class="ed-info-lbl">Event Date</div>
              <div class="ed-info-val"><?= date('d M Y', strtotime($event['event_date'])) ?></div>
            </div>
          </div>
          <div class="ed-info-item">
            <div class="ed-info-ico">📍</div>
            <div>
              <div class="ed-info-lbl">Location</div>
              <div class="ed-info-val"><?= htmlspecialchars($event['location']) ?></div>
            </div>
          </div>
          <div class="ed-info-item">
            <div class="ed-info-ico">👥</div>
            <div>
              <div class="ed-info-lbl">Number of Guests</div>
              <div class="ed-info-val"><?= $event['guests'] ? number_format($event['guests']) : 'Not specified' ?></div>
            </div>
          </div>
          <div class="ed-info-item">
            <div class="ed-info-ico">🏷️</div>
            <div>
              <div class="ed-info-lbl">Event Status</div>
              <div class="ed-info-val">
                <span class="ed-badge <?= $event['status']==='Completed'?'b-ok':'b-in' ?>">
                  <?= $event['status'] ?>
                </span>
              </div>
            </div>
          </div>
          <div class="ed-info-item">
            <div class="ed-info-ico">🆔</div>
            <div>
              <div class="ed-info-lbl">Event ID</div>
              <div class="ed-info-val" style="color:var(--muted);font-size:13px">#<?= $event['event_id'] ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Bookings -->
      <div class="ed-card">
        <div class="ed-card-head">
          <div class="ed-card-title"><span class="dot"></span>Service <em>Bookings</em></div>
          <a href="search_services.php?event_id=<?= $event_id ?>" class="ed-card-action">Choose Services</a>
        </div>

        <?php if(empty($bookings)): ?>
        <div class="ed-empty">
          <div class="ico">📭</div>
          <p>No services booked yet for this event.<br>
             <a href="search_services.php?event_id=<?= $event_id ?>">Choose providers for this event →</a>
          </p>
        </div>
        <?php else: ?>
        <div class="ed-booking-list">
          <?php
          $svc_icons = [
            'Catering Services' => '🍽️',
            'Decoration'        => '🎊',
            'Photography'       => '📷',
            'Venue Booking'     => '🏛️',
            'Music & DJ'        => '🎵',
            'Makeup Artist'     => '💄',
          ];
          foreach($bookings as $bk):
            $icon = $svc_icons[$bk['service_type']] ?? '🎯';
            $bk_class = strtolower($bk['booking_status']);
            $already_reviewed = in_array(
              dbVal($pdo,"SELECT sp.provider_id FROM service_providers sp JOIN bookings b ON b.provider_id=sp.provider_id WHERE b.booking_id=?",[$bk['booking_id']],0),
              $feedback_ids
            );
          ?>
          <div class="ed-bk-card <?= $bk_class ?>">
            <div class="ed-bk-ico"><?= $icon ?></div>
            <div class="ed-bk-info">
              <div class="ed-bk-type"><?= htmlspecialchars($bk['service_type']) ?></div>
              <div class="ed-bk-name"><?= htmlspecialchars($bk['provider_name']) ?></div>
              <div class="ed-bk-meta">
                <span>📍 <?= htmlspecialchars($bk['provider_city']) ?></span>
                <span>📅 <?= date('d M Y', strtotime($bk['booking_date'])) ?></span>
                <?php if($bk['experience']): ?>
                <span>💼 <?= $bk['experience'] ?> yrs exp</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="ed-bk-right">
              <?php
              $sc = ['Approved'=>'b-ok','Pending'=>'b-wn','Cancelled'=>'b-er'];
              echo '<span class="ed-badge '.($sc[$bk['booking_status']]??'b-in').'">'.$bk['booking_status'].'</span>';
              ?>
              <div class="ed-bk-price">₹<?= number_format($bk['amount'] ?? $bk['price'] ?? 0, 0) ?></div>
              <?php if($bk['booking_status']==='Approved' && $event['status']==='Completed'): ?>
                <?php if($already_reviewed): ?>
                  <span class="ed-bk-feedback done">⭐ Reviewed</span>
                <?php else: ?>
                  <a href="Feedback.php?provider_id=<?= $bk['provider_id'] ?>&event_id=<?= $event_id ?>"
                     class="ed-bk-feedback">⭐ Give Feedback</a>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ══ RIGHT COLUMN ══ -->
    <div>

      <!-- Budget Card -->
      <div class="ed-card">
        <div class="ed-card-head">
          <div class="ed-card-title"><span class="dot"></span>Budget <em>Overview</em></div>
          <?php if($budget_id): ?>
            <a href="view_budget.php?event_id=<?= $event_id ?>" class="ed-card-action">Full View →</a>
          <?php else: ?>
            <a href="set_budget.php?event_id=<?= $event_id ?>" class="ed-card-action">Set Budget</a>
          <?php endif; ?>
        </div>

        <?php if($budget_id): ?>
        <?php
          $r = 48; $circ = round(2*M_PI*$r, 2);
          $dash = round($circ * ($bpct / 100), 2);
          $ring_stroke = $bpct>=90 ? 'stroke:#ef4444' : ($bpct>=70 ? 'stroke:#f59e0b' : 'stroke:url(#rg2)');
        ?>
        <div class="ed-budget-wrap">
          <div class="ed-budget-ring-row">
            <svg width="110" height="110" viewBox="0 0 110 110" style="flex-shrink:0">
              <defs>
                <linearGradient id="rg2" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0%" stop-color="#1a1a6e"/>
                  <stop offset="100%" stop-color="#6a0dad"/>
                </linearGradient>
              </defs>
              <circle fill="none" stroke="rgba(106,13,173,.1)" stroke-width="10" cx="55" cy="55" r="<?= $r ?>"/>
              <circle fill="none" stroke-width="10" stroke-linecap="round"
                style="<?= $ring_stroke ?>"
                cx="55" cy="55" r="<?= $r ?>"
                stroke-dasharray="<?= $dash ?> <?= $circ ?>"
                stroke-dashoffset="<?= round($circ/4,2) ?>"
                transform="rotate(-90 55 55)"/>
            </svg>
            <div class="ed-ring-label">
              <div class="pct"><?= $bpct ?>%</div>
              <div class="sub">Budget Used</div>
            </div>
          </div>
          <div class="ed-brow">
            <span class="bl"><span style="background:var(--navy)"></span>Total Budget</span>
            <span class="bv">₹<?= number_format($total_budget, 0) ?></span>
          </div>
          <div class="ed-brow">
            <span class="bl"><span style="background:var(--violet)"></span>Used</span>
            <span class="bv">₹<?= number_format($used_budget, 0) ?></span>
          </div>
          <div class="ed-brow">
            <span class="bl"><span style="background:#10b981"></span>Remaining</span>
            <span class="bv" style="color:<?= $remaining<0?'#dc2626':'#059669' ?>">
              <?= $remaining<0?'-':'' ?>₹<?= number_format(abs($remaining), 0) ?>
            </span>
          </div>
        </div>
        <?php else: ?>
        <div class="ed-no-budget">
          <div class="ico">💰</div>
          <p>No budget set for this event yet.</p>
          <a href="set_budget.php?event_id=<?= $event_id ?>" class="ed-btn ed-btn-gold" style="font-size:11px;padding:10px 18px">
            🎯 &nbsp;Set Budget
          </a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Recent Expenses -->
      <div class="ed-card">
        <div class="ed-card-head">
          <div class="ed-card-title"><span class="dot"></span>Recent <em>Expenses</em></div>
          <a href="expenses.php?event_id=<?= $event_id ?>" class="ed-card-action">All →</a>
        </div>
        <?php if(empty($expenses)): ?>
        <div class="ed-empty">
          <div class="ico">🧾</div>
          <p>No expenses logged yet.<br>
            <a href="expenses.php?event_id=<?= $event_id ?>">Add expenses →</a>
          </p>
        </div>
        <?php else: ?>
        <div class="ed-exp-list">
          <?php foreach(array_slice($expenses, 0, 5) as $exp): ?>
          <div class="ed-exp-item">
            <div class="ed-exp-ico">💸</div>
            <div>
              <div class="ed-exp-name"><?= htmlspecialchars($exp['expense_title']) ?></div>
              <div class="ed-exp-date"><?= date('d M Y', strtotime($exp['expense_date'])) ?></div>
            </div>
            <div class="ed-exp-amt">₹<?= number_format($exp['amount'], 0) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Quick Actions -->
      <div class="ed-card">
        <div class="ed-card-head">
          <div class="ed-card-title"><span class="dot"></span>Quick <em>Actions</em></div>
        </div>
        <div class="ed-qa">
          <a href="search_services.php?event_id=<?= $event_id ?>" class="ed-qa-btn">
            <span class="ai">🔎</span>Choose Services
          </a>
          <a href="bookings.php?event_id=<?= $event_id ?>" class="ed-qa-btn">
            <span class="ai">📋</span>All Bookings
          </a>
          <a href="set_budget.php?event_id=<?= $event_id ?>" class="ed-qa-btn">
            <span class="ai">🎯</span>Set Budget
          </a>
          <a href="expenses.php?event_id=<?= $event_id ?>" class="ed-qa-btn">
            <span class="ai">💰</span>Expenses
          </a>
          <a href="create_event.php?edit=<?= $event_id ?>" class="ed-qa-btn">
            <span class="ai">✏️</span>Edit Event
          </a>
          <a href="my_events.php" class="ed-qa-btn">
            <span class="ai">⬅️</span>Back
          </a>
        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>





