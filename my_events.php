<?php
$page_title = "My Events";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireUser();

$user_id = (int)($_SESSION['user_id'] ?? 0);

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

function deleteEventCascade(PDO $pdo, int $eventId): void {
    $pdo->prepare("DELETE FROM payments WHERE booking_id IN (SELECT booking_id FROM bookings WHERE event_id=?)")
        ->execute([$eventId]);
    $pdo->prepare("DELETE FROM feedback WHERE booking_id IN (SELECT booking_id FROM bookings WHERE event_id=?)")
        ->execute([$eventId]);
    $pdo->prepare("DELETE FROM bookings WHERE event_id=?")->execute([$eventId]);
    $pdo->prepare("DELETE FROM expenses WHERE budget_id IN (SELECT budget_id FROM budgets WHERE event_id=?)")
        ->execute([$eventId]);
    $pdo->prepare("DELETE FROM budgets WHERE event_id=?")->execute([$eventId]);
    $pdo->prepare("DELETE FROM events WHERE event_id=?")->execute([$eventId]);
}

// ── Delete event ─────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        $pdo->beginTransaction();
        $check = dbOne($pdo, "SELECT event_id FROM events WHERE event_id=? AND user_id=?", [$del_id, $user_id]);

        if ($check) {
            deleteEventCascade($pdo, $del_id);
            $pdo->commit();
            header("Location: my_events.php?msg=deleted");
            exit;
        }

        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: my_events.php?msg=error");
        exit;
    }
}

// ── Filter/Search ─────────────────────────────────────────
$filter_status   = $_GET['status']   ?? '';
$filter_category = $_GET['category'] ?? '';
$search          = trim($_GET['search'] ?? '');

$where  = ["ev.user_id = ?"];
$params = [$user_id];

if ($filter_status) {
    $where[]  = "ev.status = ?";
    $params[] = $filter_status;
}
if ($filter_category) {
    $where[]  = "ev.category_id = ?";
    $params[] = $filter_category;
}
if ($search) {
    $where[]  = "(ec.category_name LIKE ? OR ev.location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = implode(' AND ', $where);

// ── Events list ───────────────────────────────────────────
$events = dbAll($pdo, "
    SELECT ev.event_id, ev.event_date, ev.location, ev.guests, ev.status,
           ec.category_name, ec.category_id,
           (SELECT COUNT(*) FROM bookings b WHERE b.event_id = ev.event_id) AS booking_count,
           (SELECT SUM(bg.total_budget) FROM budgets bg WHERE bg.event_id = ev.event_id) AS budget,
           (SELECT COALESCE(SUM(b.amount),0) FROM bookings b WHERE b.event_id = ev.event_id AND b.booking_status != 'Cancelled') AS booking_total,
           (SELECT COALESCE(SUM(ex.amount),0) FROM expenses ex JOIN budgets bg2 ON bg2.budget_id = ex.budget_id WHERE bg2.event_id = ev.event_id) AS expense_total
    FROM events ev
    JOIN event_categories ec ON ev.category_id = ec.category_id
    WHERE $where_sql
    ORDER BY ev.event_date DESC
", $params);

// ── Stats ─────────────────────────────────────────────────
$total_events    = dbVal($pdo, "SELECT COUNT(*) FROM events WHERE user_id=?", [$user_id]);
$planned_events  = dbVal($pdo, "SELECT COUNT(*) FROM events WHERE user_id=? AND status='Planned'", [$user_id]);
$completed_events= dbVal($pdo, "SELECT COUNT(*) FROM events WHERE user_id=? AND status='Completed'", [$user_id]);
$total_bookings  = dbVal($pdo, "SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=?", [$user_id]);

// ── Categories for filter ─────────────────────────────────
$categories = dbAll($pdo, "SELECT category_id, category_name FROM event_categories WHERE status=1 ORDER BY category_name");

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════
   EVENTO — MY EVENTS PAGE
   Premium card-grid layout with filters
═══════════════════════════════════════════════ */
:root {
  --ink:#0D0B1A; --cream:#F4F2FF; --white:#fff;
  --gold:#E8A838; --gold2:#F5C76A; --gold-dim:rgba(232,168,56,.13);
  --navy:#1a1a6e; --violet:#6a0dad; --pl:#3b0f8c;
  --muted:#8A8799; --border:rgba(106,13,173,.11);
  --ok:#059669; --ok-bg:#d1fae5;
  --warn:#b45309; --warn-bg:#fef3c7;
  --ff-d:'Cormorant Garamond',Georgia,serif;
  --ff-b:'DM Sans',sans-serif;
  --r:10px; --sh:0 2px 16px rgba(13,11,26,.06);
  --sh-lg:0 12px 40px rgba(106,13,173,.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b)}

/* ── PAGE HERO ── */
.me-hero {
  background: linear-gradient(110deg, var(--navy) 0%, #2D0E7A 55%, var(--pl) 100%);
  padding: 48px 0 0;
  position: relative; overflow: hidden;
}
.me-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image: radial-gradient(circle, rgba(255,255,255,.035) 1px, transparent 1px);
  background-size: 24px 24px; pointer-events: none;
}
.me-hero::after {
  content: 'EVENTS';
  position: absolute; right: -20px; bottom: -20px;
  font-family: var(--ff-d); font-size: 9rem; font-weight: 300;
  color: rgba(255,255,255,.04); letter-spacing: .14em;
  pointer-events: none; white-space: nowrap;
}
.me-hero-inner {
  max-width: 1200px; margin: 0 auto; padding: 0 32px;
  position: relative; z-index: 2;
}
.me-breadcrumb {
  display: flex; align-items: center; gap: 8px;
  font-family: var(--ff-b); font-size: 12px; color: rgba(255,255,255,.35);
  margin-bottom: 20px;
}
.me-breadcrumb a { color: rgba(255,255,255,.35)!important; text-decoration: none!important; transition: color .2s }
.me-breadcrumb a:hover { color: var(--gold)!important }
.me-breadcrumb .sep { opacity: .3 }
.me-breadcrumb .cur { color: var(--gold) }

.me-hero-top {
  display: flex; align-items: flex-end; justify-content: space-between;
  padding-bottom: 32px; gap: 20px; flex-wrap: wrap;
}
.me-hero-title {
  font-family: var(--ff-d); font-size: clamp(2rem, 4vw, 3rem);
  font-weight: 300; color: #fff; line-height: 1.1;
}
.me-hero-title em { font-style: italic; color: var(--gold2) }
.me-hero-sub {
  font-family: var(--ff-b); font-size: 13px; font-weight: 300;
  color: rgba(255,255,255,.4); margin-top: 8px;
}
.me-hero-btn {
  display: inline-flex; align-items: center; gap: 8px;
  font-family: var(--ff-b); font-size: 12px; font-weight: 700;
  letter-spacing: .09em; text-transform: uppercase;
  padding: 12px 24px; border-radius: 8px;
  background: linear-gradient(135deg, var(--gold), var(--gold2));
  color: var(--ink)!important; text-decoration: none!important;
  box-shadow: 0 4px 16px rgba(232,168,56,.3);
  transition: all .2s; white-space: nowrap;
}
.me-hero-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(232,168,56,.4) }

/* Stats strip inside hero */
.me-stats-strip {
  display: grid; grid-template-columns: repeat(4, 1fr);
  background: rgba(255,255,255,.06);
  border-top: 1px solid rgba(255,255,255,.08);
  border-radius: var(--r) var(--r) 0 0;
  overflow: hidden;
}
.me-stat {
  padding: 18px 24px; border-right: 1px solid rgba(255,255,255,.07);
  display: flex; align-items: center; gap: 14px;
}
.me-stat:last-child { border-right: none }
.me-stat-ico {
  width: 38px; height: 38px; border-radius: 9px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center; font-size: 17px;
  background: rgba(255,255,255,.08);
}
.me-stat-num {
  font-family: var(--ff-d); font-size: 1.9rem; font-weight: 300;
  color: #fff; line-height: 1;
}
.me-stat-lbl {
  font-family: var(--ff-b); font-size: 10px; font-weight: 600;
  letter-spacing: .1em; text-transform: uppercase;
  color: rgba(255,255,255,.35); margin-top: 2px;
}

/* ── MAIN BODY ── */
.me-body {
  max-width: 1200px; margin: 0 auto;
  padding: 32px 32px 60px;
}

/* ── TOOLBAR ── */
.me-toolbar {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 28px; flex-wrap: wrap;
}
.me-search-wrap {
  flex: 1; min-width: 200px;
  position: relative;
}
.me-search-wrap .ico {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  font-size: 15px; pointer-events: none; opacity: .4;
}
.me-search {
  width: 100%; padding: 11px 14px 11px 40px;
  font-family: var(--ff-b); font-size: 13.5px; font-weight: 300;
  background: #fff; border: 1px solid var(--border);
  border-radius: 8px; color: var(--ink); outline: none;
  transition: border-color .2s, box-shadow .2s;
}
.me-search:focus { border-color: var(--violet); box-shadow: 0 0 0 3px rgba(106,13,173,.08) }
.me-select {
  font-family: var(--ff-b); font-size: 13px; font-weight: 400;
  padding: 11px 14px; background: #fff;
  border: 1px solid var(--border); border-radius: 8px;
  color: var(--ink); outline: none; cursor: pointer;
  transition: border-color .2s;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
  background-repeat: no-repeat; background-position: right 12px center;
  padding-right: 34px;
}
.me-select:focus { border-color: var(--violet) }
.me-filter-btn {
  font-family: var(--ff-b); font-size: 12px; font-weight: 700;
  letter-spacing: .08em; text-transform: uppercase;
  padding: 11px 18px; border-radius: 8px; border: none;
  cursor: pointer; transition: all .2s;
  display: inline-flex; align-items: center; gap: 6px;
}
.me-filter-btn.apply { background: var(--violet); color: #fff }
.me-filter-btn.apply:hover { background: var(--navy); transform: translateY(-1px) }
.me-filter-btn.reset {
  background: transparent; color: var(--muted);
  border: 1px solid var(--border);
}
.me-filter-btn.reset:hover { border-color: var(--violet); color: var(--violet) }

/* ── RESULTS INFO ── */
.me-results-row {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 20px;
}
.me-results-count {
  font-family: var(--ff-b); font-size: 13px; color: var(--muted);
}
.me-results-count strong { color: var(--ink); font-weight: 700 }
.me-view-toggle { display: flex; gap: 4px }
.me-vbtn {
  width: 34px; height: 34px; border-radius: 7px; border: 1px solid var(--border);
  background: #fff; cursor: pointer; display: flex; align-items: center;
  justify-content: center; font-size: 14px; transition: all .18s; color: var(--muted);
}
.me-vbtn.active, .me-vbtn:hover { background: var(--violet); color: #fff; border-color: var(--violet) }

/* ── SUCCESS/ERROR MSG ── */
.me-msg {
  display: flex; align-items: center; gap: 10px;
  padding: 13px 18px; border-radius: 8px; margin-bottom: 20px;
  font-family: var(--ff-b); font-size: 13.5px; font-weight: 500;
}
.me-msg.success { background: var(--ok-bg); color: var(--ok); border: 1px solid rgba(16,185,129,.2) }
.me-msg.error   { background: #fee2e2; color: #dc2626; border: 1px solid rgba(239,68,68,.2) }

/* ── EVENT CARDS GRID ── */
.me-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.me-grid.list-view {
  grid-template-columns: 1fr;
}

/* Event card */
.me-card {
  background: #fff; border-radius: var(--r);
  border: 1px solid var(--border);
  box-shadow: var(--sh);
  overflow: hidden;
  transition: transform .25s, box-shadow .25s;
  display: flex; flex-direction: column;
  animation: cardIn .4s ease both;
}
@keyframes cardIn { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }
.me-card:nth-child(1){animation-delay:.03s}
.me-card:nth-child(2){animation-delay:.07s}
.me-card:nth-child(3){animation-delay:.11s}
.me-card:nth-child(4){animation-delay:.15s}
.me-card:nth-child(5){animation-delay:.19s}
.me-card:nth-child(6){animation-delay:.23s}
.me-card:hover { transform: translateY(-4px); box-shadow: var(--sh-lg) }

/* Card top color bar */
.me-card-bar {
  height: 4px;
  background: linear-gradient(90deg, var(--navy), var(--violet));
}
.me-card-bar.completed {
  background: linear-gradient(90deg, #059669, #10b981);
}

/* Card header */
.me-card-head {
  padding: 18px 20px 14px;
  display: flex; align-items: flex-start; justify-content: space-between;
  border-bottom: 1px solid var(--border);
}
.me-card-cat {
  font-family: var(--ff-b); font-size: 10px; font-weight: 700;
  letter-spacing: .14em; text-transform: uppercase;
  color: var(--violet); margin-bottom: 5px;
  display: flex; align-items: center; gap: 6px;
}
.me-card-cat::before { content: '✦'; font-size: 7px }
.me-card-name {
  font-family: var(--ff-d); font-size: 1.35rem; font-weight: 300;
  color: var(--ink); line-height: 1.2;
}
.me-status {
  display: inline-flex; align-items: center; gap: 5px;
  font-family: var(--ff-b); font-size: 10px; font-weight: 700;
  letter-spacing: .06em; text-transform: uppercase;
  padding: 4px 10px; border-radius: 20px; white-space: nowrap; flex-shrink: 0;
}
.me-status::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor }
.s-planned   { background: rgba(106,13,173,.08); color: var(--violet) }
.s-completed { background: var(--ok-bg); color: var(--ok) }

/* Card body */
.me-card-body { padding: 16px 20px; flex: 1 }
.me-info-row {
  display: flex; align-items: center; gap: 9px;
  font-family: var(--ff-b); font-size: 13px; color: var(--muted);
  margin-bottom: 9px;
}
.me-info-row:last-child { margin-bottom: 0 }
.me-info-row .ico { font-size: 14px; width: 18px; flex-shrink: 0 }
.me-info-row .val { color: var(--ink); font-weight: 500 }

/* Budget mini bar */
.me-budget-wrap { padding: 0 20px 14px }
.me-budget-label {
  display: flex; justify-content: space-between; align-items: center;
  font-family: var(--ff-b); font-size: 11px; color: var(--muted);
  margin-bottom: 5px;
}
.me-budget-label strong { color: var(--ink) }
.me-budget-track { height: 4px; background: var(--border); border-radius: 20px; overflow: hidden }
.me-budget-fill  {
  height: 100%; border-radius: 20px;
  background: linear-gradient(90deg, var(--navy), var(--violet));
  transition: width .6s cubic-bezier(.16,1,.3,1);
}
.me-budget-fill.over { background: linear-gradient(90deg,#ef4444,#dc2626) }

/* Card footer */
.me-card-foot {
  padding: 12px 20px;
  border-top: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
  gap: 8px; background: rgba(247,245,255,.5);
}
.me-card-meta {
  font-family: var(--ff-b); font-size: 11.5px; color: var(--muted);
  display: flex; align-items: center; gap: 5px;
}
.me-card-actions { display: flex; gap: 6px }
.me-act-btn {
  width: 32px; height: 32px; border-radius: 7px; border: 1px solid var(--border);
  background: #fff; cursor: pointer; display: flex; align-items: center;
  justify-content: center; font-size: 13px; text-decoration: none!important;
  color: var(--muted)!important; transition: all .18s;
}
.me-act-btn:hover { transform: translateY(-1px) }
.me-act-btn.view:hover  { background: var(--violet); color: #fff!important; border-color: var(--violet) }
.me-act-btn.edit:hover  { background: var(--gold);   color: var(--ink)!important; border-color: var(--gold) }
.me-act-btn.del:hover   { background: #ef4444;       color: #fff!important; border-color: #ef4444 }

/* ── LIST VIEW ── */
.me-grid.list-view .me-card {
  flex-direction: row; align-items: stretch;
}
.me-grid.list-view .me-card-bar {
  width: 4px; height: auto; min-height: 100%;
  background: linear-gradient(180deg, var(--navy), var(--violet));
  flex-shrink: 0; border-radius: 0;
}
.me-grid.list-view .me-card-bar.completed {
  background: linear-gradient(180deg, #059669, #10b981);
}
.me-grid.list-view .me-card-content { display: flex; flex: 1; min-width: 0 }
.me-grid.list-view .me-card-head {
  width: 240px; flex-shrink: 0; border-bottom: none;
  border-right: 1px solid var(--border);
  flex-direction: column; align-items: flex-start;
}
.me-grid.list-view .me-card-body { display: flex; align-items: center; gap: 28px; flex: 1 }
.me-grid.list-view .me-info-row { margin-bottom: 0 }
.me-grid.list-view .me-budget-wrap { padding: 0; width: 140px; flex-shrink: 0 }
.me-grid.list-view .me-card-foot { border-top: none; border-left: 1px solid var(--border); flex-direction: column; justify-content: center }

/* ── EMPTY STATE ── */
.me-empty {
  grid-column: 1 / -1;
  text-align: center; padding: 80px 24px;
  background: #fff; border-radius: var(--r);
  border: 1px dashed rgba(106,13,173,.2);
}
.me-empty-icon { font-size: 54px; margin-bottom: 16px; opacity: .35 }
.me-empty-title {
  font-family: var(--ff-d); font-size: 1.6rem; font-weight: 300;
  color: var(--ink); margin-bottom: 8px;
}
.me-empty-sub {
  font-family: var(--ff-b); font-size: 13.5px; color: var(--muted);
  line-height: 1.7; margin-bottom: 24px;
}
.me-empty-btn {
  display: inline-flex; align-items: center; gap: 8px;
  font-family: var(--ff-b); font-size: 12px; font-weight: 700;
  letter-spacing: .09em; text-transform: uppercase;
  padding: 12px 26px; border-radius: 8px;
  background: linear-gradient(135deg, var(--navy), var(--violet));
  color: #fff!important; text-decoration: none!important;
  box-shadow: 0 4px 16px rgba(106,13,173,.25);
  transition: all .2s;
}
.me-empty-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(106,13,173,.35) }

/* ── DELETE CONFIRM MODAL ── */
.me-modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(13,11,26,.6); z-index: 1000;
  align-items: center; justify-content: center;
  backdrop-filter: blur(4px);
}
.me-modal-overlay.show { display: flex }
.me-modal {
  background: #fff; border-radius: 12px;
  padding: 36px 40px; max-width: 400px; width: 90%;
  box-shadow: 0 24px 60px rgba(13,11,26,.2);
  text-align: center; animation: modalIn .3s cubic-bezier(.16,1,.3,1);
}
@keyframes modalIn { from{opacity:0;transform:scale(.94)} to{opacity:1;transform:none} }
.me-modal-icon { font-size: 46px; margin-bottom: 16px }
.me-modal-title {
  font-family: var(--ff-d); font-size: 1.6rem; font-weight: 300;
  color: var(--ink); margin-bottom: 10px;
}
.me-modal-sub {
  font-family: var(--ff-b); font-size: 13.5px; color: var(--muted);
  line-height: 1.7; margin-bottom: 28px;
}
.me-modal-btns { display: flex; gap: 10px; justify-content: center }
.me-modal-cancel {
  font-family: var(--ff-b); font-size: 12px; font-weight: 700;
  letter-spacing: .08em; text-transform: uppercase;
  padding: 11px 22px; border-radius: 8px;
  background: transparent; border: 1px solid var(--border);
  color: var(--muted); cursor: pointer; transition: all .2s;
}
.me-modal-cancel:hover { border-color: var(--violet); color: var(--violet) }
.me-modal-del {
  font-family: var(--ff-b); font-size: 12px; font-weight: 700;
  letter-spacing: .08em; text-transform: uppercase;
  padding: 11px 22px; border-radius: 8px;
  background: #ef4444; border: none;
  color: #fff; cursor: pointer; transition: all .2s;
  text-decoration: none!important; display: inline-flex; align-items: center; gap: 6px;
}
.me-modal-del:hover { background: #dc2626; transform: translateY(-1px) }

/* ── RESPONSIVE ── */
@media(max-width:1024px){ .me-grid{ grid-template-columns:repeat(2,1fr) } }
@media(max-width:700px){
  .me-grid{ grid-template-columns:1fr }
  .me-stats-strip{ grid-template-columns:1fr 1fr }
  .me-stat:nth-child(2){ border-right:none }
  .me-stat:nth-child(3){ border-top:1px solid rgba(255,255,255,.07) }
  .me-stat:nth-child(4){ border-top:1px solid rgba(255,255,255,.07);border-right:none }
  .me-hero-inner{ padding:0 16px }
  .me-body{ padding:20px 16px 50px }
  .me-toolbar{ flex-wrap:wrap }
  .me-grid.list-view .me-card{flex-direction:column}
  .me-grid.list-view .me-card-bar{width:auto;height:4px}
  .me-grid.list-view .me-card-content{flex-direction:column}
  .me-grid.list-view .me-card-head{width:auto;border-right:none;border-bottom:1px solid var(--border)}
  .me-grid.list-view .me-card-body{flex-direction:column;align-items:flex-start;gap:8px}
  .me-grid.list-view .me-budget-wrap{width:100%}
  .me-grid.list-view .me-card-foot{border-left:none;border-top:1px solid var(--border);flex-direction:row}
}
</style>

<!-- ── PAGE HERO ── -->
<div class="me-hero">
  <div class="me-hero-inner">

    <div class="me-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <span class="cur">My Events</span>
    </div>

    <div class="me-hero-top">
      <div>
        <h1 class="me-hero-title">My <em>Events</em></h1>
        <p class="me-hero-sub">All your planned and completed events in one place.</p>
      </div>
      <a href="create_event.php" class="me-hero-btn">➕ &nbsp;Create New Event</a>
    </div>

  </div>
</div>

<!-- ── BODY ── -->
<div class="me-body">

  <!-- Success / Error message -->
  <?php if(isset($_GET['msg'])): ?>
    <?php if($_GET['msg']==='deleted'): ?>
      <div class="me-msg success">✅ &nbsp;Event successfully deleted.</div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if(($_GET['msg'] ?? '')==='error'): ?>
    <div class="me-msg error">Unable to delete this event right now. Please try again.</div>
  <?php endif; ?>

  <!-- Toolbar / Filters -->
  <form method="GET" action="">
    <div class="me-toolbar">
      <div class="me-search-wrap">
        <span class="ico">🔍</span>
        <input type="text" name="search" class="me-search"
          placeholder="Search by event type or location..."
          value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="status" class="me-select">
        <option value="">All Status</option>
        <option value="Planned"   <?= $filter_status==='Planned'  ?'selected':'' ?>>Planned</option>
        <option value="Completed" <?= $filter_status==='Completed'?'selected':'' ?>>Completed</option>
      </select>
      <select name="category" class="me-select">
        <option value="">All Categories</option>
        <?php foreach($categories as $cat): ?>
        <option value="<?= $cat['category_id'] ?>"
          <?= $filter_category==$cat['category_id']?'selected':'' ?>>
          <?= htmlspecialchars($cat['category_name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="me-filter-btn apply">🔎 &nbsp;Filter</button>
      <a href="my_events.php" class="me-filter-btn reset">✕ Reset</a>
    </div>
  </form>

  <!-- Results info + view toggle -->
  <div class="me-results-row">
    <div class="me-results-count">
      Showing <strong><?= count($events) ?></strong> event<?= count($events)!=1?'s':'' ?>
      <?php if($search||$filter_status||$filter_category): ?>
        &nbsp;<span style="color:var(--violet);font-size:11px;font-weight:700">(filtered)</span>
      <?php endif; ?>
    </div>
    <div class="me-view-toggle">
      <button class="me-vbtn active" id="gridBtn" onclick="setView('grid')" title="Grid view">⊞</button>
      <button class="me-vbtn"        id="listBtn" onclick="setView('list')" title="List view">☰</button>
    </div>
  </div>

  <!-- Events Grid -->
  <div class="me-grid" id="eventsGrid">

    <?php if(empty($events)): ?>
    <div class="me-empty">
      <div class="me-empty-icon">🎪</div>
      <div class="me-empty-title">No Events Found</div>
      <div class="me-empty-sub">
        <?php if($search||$filter_status||$filter_category): ?>
          No events match your current filters.<br>Try adjusting the search or filters above.
        <?php else: ?>
          You haven't created any events yet.<br>Start planning your first event today!
        <?php endif; ?>
      </div>
      <?php if(!$search&&!$filter_status&&!$filter_category): ?>
      <a href="create_event.php" class="me-empty-btn">➕ &nbsp;Create Your First Event</a>
      <?php endif; ?>
    </div>

    <?php else: foreach($events as $i => $ev):
      $is_completed = $ev['status'] === 'Completed';
      $budget       = $ev['budget'] ?? 0;

      $used = (float)($ev['booking_total'] ?? 0) + (float)($ev['expense_total'] ?? 0);
      $bpct = $budget>0 ? min(100,round(($used/$budget)*100)) : 0;
    ?>
    <div class="me-card">
      <div class="me-card-bar <?= $is_completed?'completed':'' ?>"></div>
      <div class="me-card-content" style="display:contents">

        <div class="me-card-head">
          <div>
            <div class="me-card-cat"><?= htmlspecialchars($ev['category_name']) ?></div>
            <div class="me-card-name">
              <?= htmlspecialchars($ev['category_name']) ?><br>
              <span style="font-size:.95rem;color:var(--muted);font-style:italic;font-family:var(--ff-d)">
                <?= htmlspecialchars($ev['location']) ?>
              </span>
            </div>
          </div>
          <span class="me-status <?= $is_completed?'s-completed':'s-planned' ?>">
            <?= $ev['status'] ?>
          </span>
        </div>

        <div class="me-card-body">
          <div class="me-info-row">
            <span class="ico">📅</span>
            <span>Date:&nbsp;</span>
            <span class="val"><?= date('d M Y', strtotime($ev['event_date'])) ?></span>
          </div>
          <div class="me-info-row">
            <span class="ico">📍</span>
            <span>Location:&nbsp;</span>
            <span class="val"><?= htmlspecialchars($ev['location']) ?></span>
          </div>
          <div class="me-info-row">
            <span class="ico">👥</span>
            <span>Guests:&nbsp;</span>
            <span class="val"><?= $ev['guests'] ? number_format($ev['guests']) : '—' ?></span>
          </div>
          <div class="me-info-row">
            <span class="ico">📋</span>
            <span>Bookings:&nbsp;</span>
            <span class="val"><?= $ev['booking_count'] ?></span>
          </div>
        </div>

        <!-- Budget mini -->
        <?php if($budget > 0): ?>
        <div class="me-budget-wrap">
          <div class="me-budget-label">
            <span>Budget used</span>
            <strong><?= $bpct ?>%</strong>
          </div>
          <div class="me-budget-track">
            <div class="me-budget-fill <?= $bpct>=90?'over':'' ?>"
                 style="width:<?= $bpct ?>%"></div>
          </div>
        </div>
        <?php endif; ?>

        <div class="me-card-foot">
          <div class="me-card-meta">
            💰 <?= $budget > 0 ? '₹'.number_format($budget,0) : 'No budget set' ?>
          </div>
          <div class="me-card-actions">
            <a href="event_details.php?id=<?= $ev['event_id'] ?>"
               class="me-act-btn view" title="View Details">👁️</a>
            <a href="create_event.php?edit=<?= $ev['event_id'] ?>"
               class="me-act-btn edit" title="Edit Event">✏️</a>
            <button class="me-act-btn del" title="Delete Event"
              onclick="confirmDelete(<?= $ev['event_id'] ?>, '<?= htmlspecialchars(addslashes($ev['category_name'])) ?>')">
              🗑️
            </button>
          </div>
        </div>

      </div>
    </div>
    <?php endforeach; endif; ?>

  </div><!-- /me-grid -->

</div><!-- /me-body -->

<!-- ── DELETE CONFIRM MODAL ── -->
<div class="me-modal-overlay" id="deleteModal">
  <div class="me-modal">
    <div class="me-modal-icon">🗑️</div>
    <div class="me-modal-title">Delete <em style="font-style:italic;color:var(--violet)" id="modalEventName">this event</em>?</div>
    <div class="me-modal-sub">
      This action cannot be undone. All bookings and budget data linked to this event will also be removed.
    </div>
    <div class="me-modal-btns">
      <button class="me-modal-cancel" onclick="closeModal()">Cancel</button>
      <a href="#" class="me-modal-del" id="modalDelLink">🗑️ &nbsp;Yes, Delete</a>
    </div>
  </div>
</div>

<script>
// ── View toggle ──
function setView(v) {
  const grid = document.getElementById('eventsGrid');
  const gb   = document.getElementById('gridBtn');
  const lb   = document.getElementById('listBtn');
  if (v === 'list') {
    grid.classList.add('list-view');
    lb.classList.add('active'); gb.classList.remove('active');
    localStorage.setItem('ev_view','list');
  } else {
    grid.classList.remove('list-view');
    gb.classList.add('active'); lb.classList.remove('active');
    localStorage.setItem('ev_view','grid');
  }
}
// Restore saved view
(function(){
  const saved = localStorage.getItem('ev_view');
  if (saved === 'list') setView('list');
})();

// ── Delete modal ──
function confirmDelete(id, name) {
  document.getElementById('modalEventName').textContent = name;
  document.getElementById('modalDelLink').href = 'my_events.php?delete=' + id;
  document.getElementById('deleteModal').classList.add('show');
}
function closeModal() {
  document.getElementById('deleteModal').classList.remove('show');
}
document.getElementById('deleteModal').addEventListener('click', function(e){
  if (e.target === this) closeModal();
});
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape') closeModal();
});
</script>

<?php require_once '../includes/footer.php'; ?>
