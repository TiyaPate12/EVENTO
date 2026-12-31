<?php
$page_title = "My Bookings";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireUser();

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$event_id = (int)($_GET['event_id'] ?? 0);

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

// ── Cancel booking ────────────────────────────────────────
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $cid = (int)$_GET['cancel'];
    // Verify booking belongs to this user and is still pending
    $chk = dbOne($pdo,"
        SELECT b.booking_id FROM bookings b
        JOIN events e ON b.event_id = e.event_id
        WHERE b.booking_id=? AND e.user_id=? AND b.booking_status='Pending'
    ",[$cid, $user_id]);
    if ($chk) {
        $pdo->prepare("UPDATE bookings SET booking_status='Cancelled' WHERE booking_id=?")->execute([$cid]);
    }
    header("Location: bookings.php?msg=cancelled");
    exit;
}

// ── Filters ───────────────────────────────────────────────
$filter_status   = $_GET['status']   ?? '';
$filter_event    = (int)($_GET['event_filter'] ?? $event_id);
$filter_service  = $_GET['service']  ?? '';
$search          = trim($_GET['search'] ?? '');

$where  = ["e.user_id = ?"];
$params = [$user_id];

if ($filter_status) {
    $where[]  = "b.booking_status = ?";
    $params[] = $filter_status;
}
if ($filter_event) {
    $where[]  = "b.event_id = ?";
    $params[] = $filter_event;
}
if ($filter_service) {
    $where[]  = "sp.service_type = ?";
    $params[] = $filter_service;
}
if ($search) {
    $where[]  = "(u.full_name LIKE ? OR sp.service_type LIKE ? OR e.location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// ── Bookings list ─────────────────────────────────────────
$bookings = dbAll($pdo,"
    SELECT b.booking_id, b.booking_status, b.booking_date, b.notes,
           sp.service_type, sp.price, sp.experience, sp.provider_id,
           u.full_name AS provider_name, u.city AS provider_city, u.mobile,
           ec.category_name AS event_name,
           e.event_id, e.event_date, e.location AS event_location,
           p.payment_status, p.amount AS paid_amount, p.payment_id,
           ROUND(AVG(f.rating),1) AS provider_rating
    FROM bookings b
    JOIN events e       ON b.event_id    = e.event_id
    JOIN event_categories ec ON e.category_id = ec.category_id
    JOIN service_providers sp ON b.provider_id = sp.provider_id
    JOIN users u         ON sp.user_id    = u.user_id
    LEFT JOIN payments p ON p.booking_id  = b.booking_id
    LEFT JOIN feedback f ON f.provider_id = sp.provider_id
    WHERE $where_sql
    GROUP BY b.booking_id
    ORDER BY b.booking_date DESC
", $params);

// ── Stats ─────────────────────────────────────────────────
$total_bk     = dbVal($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=?",[$user_id]);
$pending_bk   = dbVal($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? AND b.booking_status='Pending'",[$user_id]);
$approved_bk  = dbVal($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? AND b.booking_status='Approved'",[$user_id]);
$cancelled_bk = dbVal($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? AND b.booking_status='Cancelled'",[$user_id]);
$total_spent  = dbVal($pdo,"SELECT SUM(p.amount) FROM payments p JOIN bookings b ON p.booking_id=b.booking_id JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? AND p.payment_status='Paid'",[$user_id],0);

// ── Filter options ────────────────────────────────────────
$user_events   = dbAll($pdo,"SELECT ev.event_id, ec.category_name, ev.location FROM events ev JOIN event_categories ec ON ev.category_id=ec.category_id WHERE ev.user_id=? ORDER BY ev.event_date DESC",[$user_id]);
$service_types = dbAll($pdo,"SELECT DISTINCT sp.service_type FROM bookings b JOIN service_providers sp ON b.provider_id=sp.provider_id JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? ORDER BY sp.service_type",[$user_id]);

// ── Already reviewed ──────────────────────────────────────
$reviewed_providers = array_column(
    dbAll($pdo,"SELECT provider_id FROM feedback WHERE user_id=?",[$user_id]),
    'provider_id'
);

// ── Context event (if filtered) ───────────────────────────
$ctx_event = $filter_event ? dbOne($pdo,"SELECT ec.category_name, e.location, e.event_date FROM events e JOIN event_categories ec ON e.category_id=ec.category_id WHERE e.event_id=? AND e.user_id=?",[$filter_event,$user_id]) : [];

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════
   EVENTO — MY BOOKINGS PAGE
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
.mb-hero {
  background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);
  padding:44px 0 0; position:relative; overflow:hidden;
}
.mb-hero::before {
  content:''; position:absolute; inset:0;
  background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
  background-size:24px 24px; pointer-events:none;
}
.mb-hero::after {
  content:'BOOKINGS';
  position:absolute; right:-10px; bottom:-20px;
  font-family:var(--ff-d); font-size:7.5rem; font-weight:300;
  color:rgba(255,255,255,.04); letter-spacing:.12em; pointer-events:none; white-space:nowrap;
}
.mb-inner { max-width:1200px; margin:0 auto; padding:0 32px; position:relative; z-index:2 }

.mb-breadcrumb {
  display:flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; color:rgba(255,255,255,.35);
  margin-bottom:20px;
}
.mb-breadcrumb a { color:rgba(255,255,255,.35)!important; text-decoration:none!important; transition:color .2s }
.mb-breadcrumb a:hover { color:var(--gold)!important }
.mb-breadcrumb .sep { opacity:.3 }
.mb-breadcrumb .cur { color:var(--gold) }

.mb-hero-top {
  display:flex; align-items:flex-end; justify-content:space-between;
  gap:20px; flex-wrap:wrap; padding-bottom:28px;
}
.mb-hero-title {
  font-family:var(--ff-d); font-size:clamp(2rem,4vw,3rem);
  font-weight:300; color:#fff; line-height:1.1;
}
.mb-hero-title em { font-style:italic; color:var(--gold2) }
.mb-hero-sub { font-family:var(--ff-b); font-size:13px; font-weight:300; color:rgba(255,255,255,.4); margin-top:8px }

/* context banner */
.mb-ctx {
  display:inline-flex; align-items:center; gap:10px;
  padding:8px 16px; border-radius:8px;
  background:rgba(232,168,56,.1); border:1px solid rgba(232,168,56,.2);
  font-family:var(--ff-b); font-size:12.5px; font-weight:500;
  color:rgba(255,255,255,.7); margin-top:10px;
}
.mb-ctx strong { color:var(--gold2) }

.mb-hero-btn {
  display:inline-flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.09em; text-transform:uppercase;
  padding:12px 22px; border-radius:8px;
  background:linear-gradient(135deg,var(--gold),var(--gold2));
  color:var(--ink)!important; text-decoration:none!important;
  box-shadow:0 4px 14px rgba(232,168,56,.3); transition:all .2s; white-space:nowrap;
}
.mb-hero-btn:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(232,168,56,.4) }

/* Stats strip */
.mb-stats {
  display:grid; grid-template-columns:repeat(5,1fr);
  background:rgba(255,255,255,.06);
  border-top:1px solid rgba(255,255,255,.08);
  border-radius:var(--r) var(--r) 0 0; overflow:hidden;
}
.mb-hstat {
  padding:15px 18px; border-right:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; gap:12px;
}
.mb-hstat:last-child { border-right:none }
.mb-hstat-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:rgba(255,255,255,.08);
}
.mb-hstat-num { font-family:var(--ff-d); font-size:1.7rem; font-weight:300; color:#fff; line-height:1 }
.mb-hstat-lbl { font-family:var(--ff-b); font-size:9.5px; font-weight:600; letter-spacing:.1em; text-transform:uppercase; color:rgba(255,255,255,.3); margin-top:2px }

/* ── BODY ── */
.mb-body { max-width:1200px; margin:0 auto; padding:28px 32px 60px }

/* ── ALERT MSG ── */
.mb-msg {
  display:flex; align-items:center; gap:10px;
  padding:13px 18px; border-radius:9px; margin-bottom:20px;
  font-family:var(--ff-b); font-size:13.5px; font-weight:500;
}
.mb-msg.cancelled { background:var(--warn-bg); color:var(--warn); border:1px solid rgba(245,158,11,.2) }
.mb-msg.success   { background:var(--ok-bg);   color:var(--ok);   border:1px solid rgba(16,185,129,.2) }

/* ── TOOLBAR ── */
.mb-toolbar {
  background:#fff; border-radius:var(--r); border:1px solid var(--border);
  box-shadow:var(--sh); padding:16px 20px;
  display:flex; align-items:center; gap:10px; flex-wrap:wrap;
  margin-bottom:22px;
}
.mb-search-wrap { flex:1; min-width:180px; position:relative }
.mb-search-wrap .ico { position:absolute; left:12px; top:50%; transform:translateY(-50%); font-size:14px; opacity:.35; pointer-events:none }
.mb-search {
  width:100%; padding:10px 12px 10px 36px;
  font-family:var(--ff-b); font-size:13px; font-weight:300;
  background:var(--cream); border:1px solid var(--border); border-radius:8px;
  color:var(--ink); outline:none; transition:border-color .2s, box-shadow .2s;
}
.mb-search:focus { border-color:var(--violet); box-shadow:0 0 0 3px rgba(106,13,173,.08) }
.mb-select {
  font-family:var(--ff-b); font-size:13px;
  padding:10px 30px 10px 12px;
  background:var(--cream) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 10px center;
  border:1px solid var(--border); border-radius:8px;
  color:var(--ink); outline:none; cursor:pointer; -webkit-appearance:none;
  transition:border-color .2s;
}
.mb-select:focus { border-color:var(--violet) }
.mb-filter-btn {
  font-family:var(--ff-b); font-size:11.5px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:10px 18px; border-radius:8px; border:none; cursor:pointer; transition:all .2s;
  display:inline-flex; align-items:center; gap:6px;
}
.mb-filter-btn.apply { background:var(--violet); color:#fff }
.mb-filter-btn.apply:hover { background:var(--navy) }
.mb-filter-btn.reset { background:transparent; border:1px solid var(--border); color:var(--muted) }
.mb-filter-btn.reset:hover { border-color:var(--violet); color:var(--violet) }

/* ── STATUS TABS ── */
.mb-tabs {
  display:flex; gap:6px; margin-bottom:20px; flex-wrap:wrap;
}
.mb-tab {
  font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:8px 18px; border-radius:20px; cursor:pointer;
  text-decoration:none!important; transition:all .2s;
  border:1px solid var(--border); color:var(--muted)!important;
  background:#fff; display:inline-flex; align-items:center; gap:7px;
}
.mb-tab:hover { border-color:var(--violet); color:var(--violet)!important }
.mb-tab.active { background:var(--violet); color:#fff!important; border-color:var(--violet) }
.mb-tab .cnt {
  font-size:10px; font-weight:700;
  background:rgba(255,255,255,.25); color:inherit;
  padding:1px 7px; border-radius:20px;
}
.mb-tab.active .cnt { background:rgba(255,255,255,.2) }

/* results row */
.mb-results-row {
  display:flex; align-items:center; justify-content:space-between;
  margin-bottom:16px; flex-wrap:wrap; gap:8px;
}
.mb-results-count { font-family:var(--ff-b); font-size:13px; color:var(--muted) }
.mb-results-count strong { color:var(--ink); font-weight:700 }

/* ── BOOKING CARDS ── */
.mb-list { display:flex; flex-direction:column; gap:14px }

.mb-card {
  background:#fff; border-radius:var(--r);
  border:1px solid var(--border); box-shadow:var(--sh);
  overflow:hidden; transition:transform .22s, box-shadow .22s;
  animation:bkIn .4s ease both;
}
@keyframes bkIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:none} }
.mb-card:nth-child(1){animation-delay:.04s}.mb-card:nth-child(2){animation-delay:.08s}
.mb-card:nth-child(3){animation-delay:.12s}.mb-card:nth-child(4){animation-delay:.16s}
.mb-card:hover { transform:translateY(-3px); box-shadow:var(--sh-lg) }

/* Status left border */
.mb-card.pending   { border-left:3px solid var(--gold) }
.mb-card.approved  { border-left:3px solid var(--ok) }
.mb-card.cancelled { border-left:3px solid #9ca3af; opacity:.75 }

.mb-card-main {
  padding:20px 22px;
  display:grid;
  grid-template-columns:auto 1fr auto auto;
  align-items:center; gap:18px;
}

/* Icon */
.mb-svc-ico {
  width:52px; height:52px; border-radius:12px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:22px;
  background:var(--cream); border:1px solid var(--border);
}

/* Main info */
.mb-card-info {}
.mb-card-svc {
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.14em; text-transform:uppercase; color:var(--violet); margin-bottom:3px;
}
.mb-card-name {
  font-family:var(--ff-b); font-size:15px; font-weight:700; color:var(--ink); margin-bottom:5px;
}
.mb-card-meta {
  display:flex; align-items:center; gap:14px; flex-wrap:wrap;
  font-family:var(--ff-b); font-size:12.5px; color:var(--muted);
}
.mb-card-meta span { display:flex; align-items:center; gap:5px }

/* Price col */
.mb-price-col { text-align:right; flex-shrink:0 }
.mb-price {
  font-family:var(--ff-d); font-size:1.6rem; font-weight:300; color:var(--violet); line-height:1;
}
.mb-price-lbl { font-family:var(--ff-b); font-size:10px; color:var(--muted); margin-top:3px; font-weight:600; letter-spacing:.06em; text-transform:uppercase }

/* Status + actions col */
.mb-actions-col { display:flex; flex-direction:column; align-items:flex-end; gap:8px; flex-shrink:0 }

/* Badge */
.mb-badge {
  display:inline-flex; align-items:center; gap:5px;
  font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:4px 12px; border-radius:20px;
}
.mb-badge::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor }
.b-ok  { background:var(--ok-bg);   color:var(--ok) }
.b-wn  { background:var(--warn-bg); color:var(--warn) }
.b-er  { background:var(--err-bg);  color:var(--err) }
.b-in  { background:#ede9ff;        color:var(--violet) }

/* Action buttons */
.mb-act-row { display:flex; gap:6px }
.mb-act {
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:6px 14px; border-radius:7px; border:none; cursor:pointer;
  text-decoration:none!important; transition:all .18s;
  display:inline-flex; align-items:center; gap:5px;
}
.mb-act.cancel {
  background:transparent; border:1px solid rgba(220,38,38,.2);
  color:var(--err)!important;
}
.mb-act.cancel:hover { background:var(--err-bg) }
.mb-act.view {
  background:var(--cream); border:1px solid var(--border); color:var(--violet)!important;
}
.mb-act.view:hover { background:var(--violet); color:#fff!important; border-color:var(--violet) }
.mb-act.feedback {
  background:var(--gold-dim); border:1px solid rgba(232,168,56,.25); color:#b45309!important;
}
.mb-act.feedback:hover { background:var(--gold); color:var(--ink)!important; border-color:var(--gold) }
.mb-act.reviewed {
  background:var(--ok-bg); border:1px solid rgba(5,150,105,.2); color:var(--ok)!important;
  pointer-events:none; cursor:default;
}

/* Card footer — event info */
.mb-card-foot {
  padding:11px 22px;
  border-top:1px solid var(--border);
  background:rgba(247,245,255,.5);
  display:flex; align-items:center; justify-content:space-between;
  flex-wrap:wrap; gap:8px;
}
.mb-event-info {
  display:flex; align-items:center; gap:16px; flex-wrap:wrap;
  font-family:var(--ff-b); font-size:12px; color:var(--muted);
}
.mb-event-info .ev-name {
  font-weight:600; color:var(--ink);
  display:flex; align-items:center; gap:6px;
}
.mb-ref {
  font-family:var(--ff-b); font-size:11.5px; font-weight:700;
  color:var(--muted); letter-spacing:.06em;
}

/* Payment badge */
.mb-pay-badge {
  display:inline-flex; align-items:center; gap:5px;
  font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:3px 10px; border-radius:20px;
}
.pay-paid    { background:var(--ok-bg);   color:var(--ok) }
.pay-pending { background:var(--warn-bg); color:var(--warn) }
.pay-none    { background:#f3f4f6; color:#6b7280 }

/* ── EMPTY STATE ── */
.mb-empty {
  text-align:center; padding:80px 24px;
  background:#fff; border-radius:var(--r);
  border:1px dashed rgba(106,13,173,.2);
}
.mb-empty-ico { font-size:52px; margin-bottom:16px; opacity:.35 }
.mb-empty-title { font-family:var(--ff-d); font-size:1.6rem; font-weight:300; color:var(--ink); margin-bottom:8px }
.mb-empty-sub { font-family:var(--ff-b); font-size:13.5px; color:var(--muted); line-height:1.7; margin-bottom:22px }
.mb-empty-btn {
  display:inline-flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; font-weight:700; letter-spacing:.09em; text-transform:uppercase;
  padding:12px 26px; border-radius:8px;
  background:linear-gradient(135deg,var(--navy),var(--violet));
  color:#fff!important; text-decoration:none!important;
  box-shadow:0 4px 16px rgba(106,13,173,.25); transition:all .2s;
}
.mb-empty-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(106,13,173,.35) }

/* ── CANCEL MODAL ── */
.mb-modal-ov {
  display:none; position:fixed; inset:0;
  background:rgba(13,11,26,.6); z-index:1000;
  align-items:center; justify-content:center;
  backdrop-filter:blur(4px);
}
.mb-modal-ov.show { display:flex }
.mb-modal {
  background:#fff; border-radius:14px; padding:36px 40px;
  max-width:400px; width:90%; text-align:center;
  box-shadow:0 24px 60px rgba(13,11,26,.2);
  animation:mIn .3s cubic-bezier(.16,1,.3,1);
}
@keyframes mIn { from{opacity:0;transform:scale(.93)} to{opacity:1;transform:none} }
.mb-modal-ico { font-size:44px; margin-bottom:14px }
.mb-modal-title { font-family:var(--ff-d); font-size:1.55rem; font-weight:300; color:var(--ink); margin-bottom:9px }
.mb-modal-sub { font-family:var(--ff-b); font-size:13px; color:var(--muted); line-height:1.7; margin-bottom:26px }
.mb-modal-btns { display:flex; gap:10px; justify-content:center }
.mb-modal-keep {
  font-family:var(--ff-b); font-size:12px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
  padding:11px 22px; border-radius:8px; background:transparent; border:1px solid var(--border);
  color:var(--muted); cursor:pointer; transition:all .2s;
}
.mb-modal-keep:hover { border-color:var(--violet); color:var(--violet) }
.mb-modal-cancel {
  font-family:var(--ff-b); font-size:12px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
  padding:11px 22px; border-radius:8px; background:#ef4444; border:none;
  color:#fff; cursor:pointer; transition:all .2s;
  text-decoration:none!important; display:inline-flex; align-items:center; gap:6px;
}
.mb-modal-cancel:hover { background:#dc2626; transform:translateY(-1px) }

/* ── RESPONSIVE ── */
@media(max-width:900px){
  .mb-stats{grid-template-columns:repeat(3,1fr)}
  .mb-hstat:nth-child(4),.mb-hstat:nth-child(5){border-top:1px solid rgba(255,255,255,.07)}
  .mb-hstat:nth-child(3){border-right:none}
  .mb-card-main{grid-template-columns:auto 1fr;gap:14px}
  .mb-price-col,.mb-actions-col{grid-column:2}
}
@media(max-width:600px){
  .mb-inner,.mb-body{padding-left:16px;padding-right:16px}
  .mb-card-main{grid-template-columns:1fr;gap:10px}
  .mb-svc-ico{display:none}
  .mb-price-col{text-align:left}
  .mb-actions-col{align-items:flex-start}
  .mb-stats{grid-template-columns:1fr 1fr}
  .mb-hstat:nth-child(5){border-top:1px solid rgba(255,255,255,.07);grid-column:span 2}
}
</style>

<!-- ── HERO ── -->
<div class="mb-hero">
  <div class="mb-inner">

    <div class="mb-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <?php if($ctx_event): ?>
        <a href="event_details.php?id=<?= $filter_event ?>">
          <?= htmlspecialchars($ctx_event['category_name']) ?>
        </a>
        <span class="sep">›</span>
      <?php endif; ?>
      <span class="cur">My Bookings</span>
    </div>

    <div class="mb-hero-top">
      <div>
        <h1 class="mb-hero-title">My <em>Bookings</em></h1>
        <p class="mb-hero-sub">Track and manage all your service provider bookings.</p>
        <?php if($ctx_event): ?>
        <div class="mb-ctx">
          🎪 &nbsp;Showing bookings for: <strong><?= htmlspecialchars($ctx_event['category_name']) ?></strong>
          &nbsp;·&nbsp; 📍 <?= htmlspecialchars($ctx_event['location']) ?>
        </div>
        <?php endif; ?>
      </div>
      <a href="search_services.php" class="mb-hero-btn">🔍 &nbsp;Find Services</a>
    </div>

    <!-- Stats strip removed -->

  </div>
</div>

<!-- ── BODY ── -->
<div class="mb-body">

  <!-- Message -->
  <?php if(isset($_GET['msg'])): ?>
    <?php if($_GET['msg']==='cancelled'): ?>
    <div class="mb-msg cancelled">⚠️ &nbsp;Booking has been cancelled.</div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Filters -->
  <form method="GET" action="">
    <?php if($filter_event): ?><input type="hidden" name="event_filter" value="<?= $filter_event ?>"><?php endif; ?>
    <div class="mb-toolbar">
      <div class="mb-search-wrap">
        <span class="ico">🔍</span>
        <input type="text" name="search" class="mb-search"
          placeholder="Search provider, service, location..."
          value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="event_filter" class="mb-select">
        <option value="">All Events</option>
        <?php foreach($user_events as $ev): ?>
        <option value="<?= $ev['event_id'] ?>" <?= $filter_event==$ev['event_id']?'selected':'' ?>>
          <?= htmlspecialchars($ev['category_name']) ?> — <?= htmlspecialchars($ev['location']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <select name="service" class="mb-select">
        <option value="">All Services</option>
        <?php foreach($service_types as $st): ?>
        <option value="<?= htmlspecialchars($st['service_type']) ?>" <?= $filter_service===$st['service_type']?'selected':'' ?>>
          <?= htmlspecialchars($st['service_type']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="mb-filter-btn apply">🔎 Filter</button>
      <a href="bookings.php" class="mb-filter-btn reset">✕ Reset</a>
    </div>
  </form>

  <!-- Status Tabs -->
  <?php
    $base_qs = http_build_query(array_filter(['search'=>$search,'event_filter'=>$filter_event,'service'=>$filter_service]));
    $base_qs = $base_qs ? '&'.$base_qs : '';
  ?>
  <div class="mb-tabs">
    <a href="bookings.php?<?= $base_qs ?>"
       class="mb-tab <?= !$filter_status?'active':'' ?>">
      All <span class="cnt"><?= $total_bk ?></span>
    </a>
    <a href="bookings.php?status=Pending<?= $base_qs ?>"
       class="mb-tab <?= $filter_status==='Pending'?'active':'' ?>">
      ⏳ Pending <span class="cnt"><?= $pending_bk ?></span>
    </a>
    <a href="bookings.php?status=Approved<?= $base_qs ?>"
       class="mb-tab <?= $filter_status==='Approved'?'active':'' ?>">
      ✅ Approved <span class="cnt"><?= $approved_bk ?></span>
    </a>
    <a href="bookings.php?status=Cancelled<?= $base_qs ?>"
       class="mb-tab <?= $filter_status==='Cancelled'?'active':'' ?>">
      ❌ Cancelled <span class="cnt"><?= $cancelled_bk ?></span>
    </a>
  </div>

  <!-- Results info -->
  <div class="mb-results-row">
    <div class="mb-results-count">
      Showing <strong><?= count($bookings) ?></strong> booking<?= count($bookings)!=1?'s':'' ?>
      <?php if($filter_status || $search || $filter_service): ?>
        <span style="color:var(--violet);font-size:11px;font-weight:700;margin-left:4px">(filtered)</span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Bookings List -->
  <?php if(empty($bookings)): ?>
  <div class="mb-empty">
    <div class="mb-empty-ico">📭</div>
    <div class="mb-empty-title">No Bookings Found</div>
    <div class="mb-empty-sub">
      <?php if($filter_status || $search || $filter_service): ?>
        No bookings match your current filters. Try adjusting the search or tabs.
      <?php else: ?>
        You haven't booked any service providers yet.<br>
        Start by browsing available providers for your event.
      <?php endif; ?>
    </div>
    <a href="search_services.php" class="mb-empty-btn">🔍 &nbsp;Find Service Providers</a>
  </div>

  <?php else: ?>
  <div class="mb-list">
    <?php
    $svc_icons = [
      'Catering Services'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷',
      'Venue Booking'=>'🏛️','Music & DJ'=>'🎵','Makeup Artist'=>'💄',
      'Videography'=>'🎬','Transport'=>'🚗','Florist'=>'💐','Security'=>'🛡️',
    ];
    foreach($bookings as $bk):
      $status_cls = strtolower($bk['booking_status']);
      $icon = $svc_icons[$bk['service_type']] ?? '🎯';
      $badge_cls  = ['Approved'=>'b-ok','Pending'=>'b-wn','Cancelled'=>'b-er'][$bk['booking_status']] ?? 'b-in';
      $already_reviewed = in_array($bk['provider_id'], $reviewed_providers);
      $can_cancel = ($bk['booking_status'] === 'Pending');
      $can_review = ($bk['booking_status'] === 'Approved');
    ?>
    <div class="mb-card <?= $status_cls ?>">
      <div class="mb-card-main">

        <!-- Icon -->
        <div class="mb-svc-ico"><?= $icon ?></div>

        <!-- Info -->
        <div class="mb-card-info">
          <div class="mb-card-svc"><?= htmlspecialchars($bk['service_type']) ?></div>
          <div class="mb-card-name"><?= htmlspecialchars($bk['provider_name']) ?></div>
          <div class="mb-card-meta">
            <span>📍 <?= htmlspecialchars($bk['provider_city']) ?></span>
            <span>📅 <?= date('d M Y', strtotime($bk['booking_date'])) ?></span>
            <span>💼 <?= $bk['experience'] ?? 0 ?> yrs exp</span>
            <?php if($bk['provider_rating'] > 0): ?>
            <span>⭐ <?= $bk['provider_rating'] ?></span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Price -->
        <div class="mb-price-col">
          <div class="mb-price">₹<?= number_format($bk['price'] ?? 0, 0) ?></div>
          <div class="mb-price-lbl">Service Price</div>
          <?php if($bk['payment_id']): ?>
          <div style="margin-top:6px">
            <span class="mb-pay-badge <?= $bk['payment_status']==='Paid'?'pay-paid':'pay-pending' ?>">
              💳 <?= $bk['payment_status'] ?? 'Pending' ?>
            </span>
          </div>
          <?php endif; ?>
        </div>

        <!-- Status + Actions -->
        <div class="mb-actions-col">
          <span class="mb-badge <?= $badge_cls ?>"><?= $bk['booking_status'] ?></span>
          <div class="mb-act-row">
            <a href="event_details.php?id=<?= $bk['event_id'] ?>" class="mb-act view">👁️ View</a>
            <?php if($can_cancel): ?>
              <button class="mb-act cancel"
                onclick="openCancelModal(<?= $bk['booking_id'] ?>, '<?= htmlspecialchars(addslashes($bk['service_type'])) ?>')">
                ✕ Cancel
              </button>
            <?php endif; ?>
            <?php if($can_review): ?>
              <?php if($already_reviewed): ?>
                <span class="mb-act reviewed">⭐ Reviewed</span>
              <?php else: ?>
                <a href="Feedback.php?provider_id=<?= $bk['provider_id'] ?>&event_id=<?= $bk['event_id'] ?>"
                   class="mb-act feedback">⭐ Review</a>
              <?php endif; ?>
            <?php endif; ?>
            <?php if($bk['booking_status'] === 'Approved' && $bk['payment_status'] !== 'Paid'): ?>
              <a href="payment.php?booking_id=<?= $bk['booking_id'] ?>"
                 class="mb-act" style="background:linear-gradient(135deg,#1a1a6e,#6a0dad);color:#fff!important;border:none">
                💳 Pay Now
              </a>
            <?php elseif($bk['payment_status'] === 'Paid'): ?>
              <a href="payment_success.php?booking_id=<?= $bk['booking_id'] ?>"
                 class="mb-act reviewed">✓ Paid</a>
            <?php endif; ?>
          </div>
        </div>

      </div>

      <!-- Footer: event info -->
      <div class="mb-card-foot">
        <div class="mb-event-info">
          <span class="ev-name">
            🎪 <?= htmlspecialchars($bk['event_name']) ?>
          </span>
          <span>📍 <?= htmlspecialchars($bk['event_location']) ?></span>
          <span>🗓️ <?= date('d M Y', strtotime($bk['event_date'])) ?></span>
        </div>
        <div class="mb-ref">
          #BK<?= str_pad($bk['booking_id'], 5, '0', STR_PAD_LEFT) ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>

<!-- ── CANCEL MODAL ── -->
<div class="mb-modal-ov" id="cancelModal">
  <div class="mb-modal">
    <div class="mb-modal-ico">⚠️</div>
    <div class="mb-modal-title">Cancel <em style="font-style:italic;color:var(--violet)" id="mSvcName">this booking</em>?</div>
    <div class="mb-modal-sub">
      This will cancel your pending booking request. You can re-book later if you change your mind.
    </div>
    <div class="mb-modal-btns">
      <button class="mb-modal-keep" onclick="closeCancelModal()">Keep It</button>
      <a href="#" class="mb-modal-cancel" id="mCancelLink">✕ &nbsp;Yes, Cancel</a>
    </div>
  </div>
</div>

<script>
function openCancelModal(id, svc) {
  document.getElementById('mSvcName').textContent = svc;
  document.getElementById('mCancelLink').href = 'bookings.php?cancel=' + id;
  document.getElementById('cancelModal').classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeCancelModal() {
  document.getElementById('cancelModal').classList.remove('show');
  document.body.style.overflow = '';
}
document.getElementById('cancelModal').addEventListener('click', function(e){
  if(e.target===this) closeCancelModal();
});
document.addEventListener('keydown', e => { if(e.key==='Escape') closeCancelModal(); });
</script>

<?php require_once '../includes/footer.php'; ?>