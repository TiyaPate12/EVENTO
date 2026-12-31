<?php
// ============================================================
//  EVENTO - View Budget Report (user/view_budget.php)
// ============================================================
$page_title = "Budget Report";
$base = "../";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/budget_helpers.php';
requireLogin();
requireUser();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$user_id  = $_SESSION['user_id'];
$event_id = (int)($_GET['event_id'] ?? 0);

try {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE user_id = ? ORDER BY event_date DESC");
    $stmt->execute([$user_id]);
    $user_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $user_events = []; }

$event = null;
if ($event_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ? AND user_id = ?");
        $stmt->execute([$event_id, $user_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) { $event = null; }
} elseif (!empty($user_events)) {
    $event = $user_events[0];
    $event_id = $event['event_id'];
}

$bookings = $expenses = [];
$booking_total = $expense_total = 0;

if ($event) {
    try {
        $stmt = $pdo->prepare("
            SELECT b.booking_id, b.amount, b.booking_date, b.booking_status,
                   sp.service_type,
                   u.full_name AS provider_name
            FROM bookings b
            LEFT JOIN service_providers sp ON b.provider_id = sp.provider_id
            LEFT JOIN users u ON sp.user_id = u.user_id
            WHERE b.event_id = ? AND b.booking_status != 'Cancelled'
            ORDER BY b.booking_date DESC, b.created_at DESC
        ");
        $stmt->execute([$event_id]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $booking_total = array_sum(array_column($bookings, 'amount'));
    } catch (Exception $e) { $bookings = []; }

    try {
        $stmt = $pdo->prepare("
            SELECT ex.*
            FROM expenses ex
            JOIN budgets bg ON ex.budget_id = bg.budget_id
            WHERE bg.event_id = ?
            ORDER BY ex.expense_date DESC
        ");
        $stmt->execute([$event_id]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $expense_total = array_sum(array_column($expenses, 'amount'));
    } catch (Exception $e) { $expenses = []; }
}

$budget = $total_spent = $remaining = $over_budget = $budget_pct = 0;
try {
    $budget_summary = getEventBudgetSummary($pdo, $event_id);
    $budget = $budget_summary['total_budget'];
    $total_spent = $budget_summary['total_spent'];
    $remaining = max(0, $budget_summary['remaining']);
    $over_budget = $budget_summary['over_budget'];
    $budget_pct = $budget_summary['budget_pct'];
} catch (Exception $e) {
    $budget = $total_spent = $remaining = $over_budget = $budget_pct = 0;
}

$category_data = [];
foreach ($bookings as $b) {
    $cat = $b['service_type'] ?? 'Service';
    $category_data[$cat] = ($category_data[$cat] ?? 0) + $b['amount'];
}
foreach ($expenses as $e) {
    $cat = $e['category'] ?? 'Other';
    $category_data[$cat] = ($category_data[$cat] ?? 0) + $e['amount'];
}
arsort($category_data);

$colors = ['#1a1a6e','#6a0dad','#E8A838','#059669','#dc2626','#2563eb','#db2777','#0f766e'];
$tx_count = count($bookings) + count($expenses);
$progress_fill = $budget_pct > 85 ? '#dc2626' : ($budget_pct > 60 ? '#f59e0b' : '#059669');
$ring_r = 48;
$ring_circ = round(2 * M_PI * $ring_r, 2);
$ring_dash = round($ring_circ * ($budget_pct / 100), 2);
$ring_stroke = $budget_pct >= 90 ? 'stroke:#ef4444' : ($budget_pct >= 70 ? 'stroke:#f59e0b' : 'stroke:url(#vbRg)');
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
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

.vb-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.vb-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.vb-hero::after{content:'REPORT';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:8rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.vb-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.vb-breadcrumb{display:flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.vb-breadcrumb a{color:rgba(255,255,255,.35)!important;text-decoration:none!important;transition:color .2s}
.vb-breadcrumb a:hover{color:var(--gold)!important}
.vb-breadcrumb .sep{opacity:.3}
.vb-breadcrumb .cur{color:var(--gold)}
.vb-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.vb-hero-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.vb-hero-title em{font-style:italic;color:var(--gold2)}
.vb-hero-sub{font-family:var(--ff-b);font-size:13px;font-weight:300;color:rgba(255,255,255,.42);margin-top:8px;max-width:620px;line-height:1.75}
.vb-hero-actions{display:flex;gap:10px;flex-wrap:wrap}
.vb-hero-btn{display:inline-flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;text-decoration:none!important;transition:all .2s;white-space:nowrap}
.vb-hero-btn.primary{background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--ink)!important;box-shadow:0 4px 14px rgba(232,168,56,.3)}
.vb-hero-btn.primary:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(232,168,56,.4)}
.vb-hero-btn.ghost{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:rgba(255,255,255,.78)!important}
.vb-hero-btn.ghost:hover{background:rgba(255,255,255,.14);color:#fff!important}
.vb-stats{display:grid;grid-template-columns:repeat(4,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08);border-radius:var(--r) var(--r) 0 0;overflow:hidden}
.vb-hstat{padding:15px 20px;border-right:1px solid rgba(255,255,255,.07);display:flex;align-items:center;gap:13px}
.vb-hstat:last-child{border-right:none}
.vb-hstat-ico{width:36px;height:36px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(255,255,255,.08)}
.vb-hstat-num{font-family:var(--ff-d);font-size:1.7rem;font-weight:300;color:#fff;line-height:1}
.vb-hstat-lbl{font-family:var(--ff-b);font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);margin-top:2px}

.vb-body{max-width:1200px;margin:0 auto;padding:28px 32px 60px}
.vb-card{background:#fff;border-radius:var(--r);border:1px solid var(--border);overflow:hidden;box-shadow:var(--sh);margin-bottom:20px}
.vb-card-head{padding:15px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(90deg,rgba(247,245,255,.7),#fff)}
.vb-card-title{font-family:var(--ff-d);font-size:1.15rem;font-weight:300;color:var(--ink);display:flex;align-items:center;gap:8px}
.vb-card-title em{font-style:italic;color:var(--violet)}
.vb-card-title .dot{width:6px;height:6px;border-radius:50%;background:var(--violet);opacity:.45}
.vb-card-action{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--violet)!important;text-decoration:none!important;padding:5px 12px;border-radius:6px;border:1px solid var(--border);transition:all .2s}
.vb-card-action:hover{background:var(--violet);color:#fff!important;border-color:var(--violet)}
.vb-toolbar{padding:20px 22px}
.vb-toolbar-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.vb-label{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.vb-select{width:100%;max-width:360px;font-family:var(--ff-b);font-size:13.5px;font-weight:300;padding:11px 14px;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:36px}
.vb-select:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background-color:#fff}
.vb-inline-link{display:inline-flex;align-items:center;justify-content:center;gap:6px;font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px 14px;border-radius:8px;border:1px solid var(--border);color:var(--violet)!important;text-decoration:none!important;transition:all .2s}
.vb-inline-link:hover{border-color:var(--violet);background:rgba(106,13,173,.05)}
.vb-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:22px}
.vb-summary{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;padding:20px 22px}
.vb-scard{border:1px solid var(--border);border-radius:9px;padding:18px 16px;background:#fff}
.vb-scard .k{font-family:var(--ff-b);font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:8px}
.vb-scard .v{font-family:var(--ff-d);font-size:1.45rem;font-weight:300;color:var(--ink);line-height:1.1}
.vb-scard .n{font-family:var(--ff-b);font-size:12px;color:var(--muted);margin-top:6px}
.vb-progress{padding:20px 22px}
.vb-ring-wrap{display:flex;align-items:center;gap:18px;margin-bottom:18px}
.vb-ring-label .pct{font-family:var(--ff-d);font-size:2rem;font-weight:300;color:var(--violet);line-height:1}
.vb-ring-label .sub{font-family:var(--ff-b);font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-top:3px}
.vb-brow{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);font-family:var(--ff-b);font-size:13px}
.vb-brow:last-child{border-bottom:none}
.vb-brow .bl{color:var(--muted);display:flex;align-items:center;gap:7px}
.vb-brow .bl span{width:8px;height:8px;border-radius:2px;display:inline-block}
.vb-brow .bv{font-family:var(--ff-d);font-size:1.2rem;font-weight:300;color:var(--ink)}
.vb-track{height:10px;background:var(--border);border-radius:20px;overflow:hidden;margin:14px 0 10px}
.vb-fill{height:100%;border-radius:20px;transition:width .4s ease}
.vb-scale{display:flex;justify-content:space-between;font-family:var(--ff-b);font-size:12px;color:var(--muted)}
.vb-note{margin-top:14px;padding:12px 14px;border-radius:8px;background:#fff5f5;border:1px solid #fecaca;font-family:var(--ff-b);font-size:13px;color:var(--err);line-height:1.6}
.vb-breakdown{padding:14px 22px 18px}
.vb-cat-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)}
.vb-cat-row:last-child{border-bottom:none}
.vb-cat-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0}
.vb-cat-main{flex:1;min-width:0}
.vb-cat-head{display:flex;justify-content:space-between;gap:12px;margin-bottom:6px;font-family:var(--ff-b);font-size:13px}
.vb-cat-name{font-weight:600;color:var(--ink)}
.vb-cat-amt{font-weight:700}
.vb-cat-track{height:6px;background:var(--border);border-radius:20px;overflow:hidden}
.vb-cat-fill{height:100%;border-radius:20px}
.vb-transactions{padding:6px 22px 16px}
.vb-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid rgba(106,13,173,.06)}
.vb-row:last-child{border-bottom:none}
.vb-ico{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.vb-ico.booking{background:#f0ebff;color:var(--violet)}
.vb-ico.expense{background:#fff3e0;color:#b45309}
.vb-main{flex:1;min-width:0}
.vb-name{font-family:var(--ff-b);font-size:13.5px;font-weight:600;color:var(--ink);margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vb-meta{font-family:var(--ff-b);font-size:12px;color:var(--muted)}
.vb-amt{font-family:var(--ff-d);font-size:1.2rem;font-weight:300;color:var(--err);white-space:nowrap}
.vb-empty{padding:42px 22px;text-align:center;font-family:var(--ff-b);font-size:13px;color:var(--muted);line-height:1.7}

@media(max-width:1100px){.vb-grid{grid-template-columns:1fr}}
@media(max-width:700px){
  .vb-inner,.vb-body{padding-left:16px;padding-right:16px}
  .vb-stats{grid-template-columns:1fr 1fr}
  .vb-hstat:nth-child(3){border-top:1px solid rgba(255,255,255,.07)}
  .vb-hstat:nth-child(4){border-top:1px solid rgba(255,255,255,.07);border-right:none}
  .vb-summary{grid-template-columns:1fr}
  .vb-toolbar-row{align-items:stretch}
  .vb-select{max-width:none}
  .vb-hero-actions{width:100%}
  .vb-hero-btn{flex:1;justify-content:center}
}
</style>

<div class="vb-hero">
  <div class="vb-inner">
    <div class="vb-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <?php if ($event): ?>
      <span class="sep">›</span>
      <a href="event_details.php?id=<?= $event_id ?>"><?= htmlspecialchars($event['event_name']) ?></a>
      <?php endif; ?>
      <span class="sep">›</span>
      <span class="cur">Budget Report</span>
    </div>

    <div class="vb-hero-top">
      <div>
        <h1 class="vb-hero-title">Budget <em>Report</em></h1>
        <p class="vb-hero-sub">Review total budget, live spending, category breakdown, and every booking or expense using the same dashboard language as the rest of your user pages.</p>
      </div>
      <?php if ($event): ?>
      <div class="vb-hero-actions">
        <a href="set_budget.php?event_id=<?= $event_id ?>" class="vb-hero-btn primary">Update Budget</a>
        <a href="expenses.php?event_id=<?= $event_id ?>" class="vb-hero-btn ghost">Manage Expenses</a>
      </div>
      <?php endif; ?>
    </div>

    <!-- Stats strip removed -->
  </div>
</div>

<div class="vb-body">
  <div class="vb-card">
    <div class="vb-card-head">
      <div class="vb-card-title"><span class="dot"></span>Select <em>Event</em></div>
    </div>
    <div class="vb-toolbar">
      <form method="GET">
        <div class="vb-toolbar-row">
          <label class="vb-label" for="event_id">Event</label>
          <select name="event_id" id="event_id" class="vb-select" onchange="this.form.submit()">
            <?php foreach ($user_events as $ev): ?>
            <option value="<?= $ev['event_id'] ?>" <?= $event_id === (int)$ev['event_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($ev['event_name']) ?> — <?= date('d M Y', strtotime($ev['event_date'])) ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if ($event): ?>
          <a href="expenses.php?event_id=<?= $event_id ?>" class="vb-inline-link">Add Expense</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <?php if (empty($user_events)): ?>
  <div class="vb-card">
    <div class="vb-empty">No events found yet. Create an event first to see your budget report.</div>
  </div>
  <?php elseif (!$event): ?>
  <div class="vb-card">
    <div class="vb-empty">The selected event could not be loaded for your account.</div>
  </div>
  <?php else: ?>

  <div class="vb-grid">
    <div>
      <div class="vb-card">
        <div class="vb-card-head">
          <div class="vb-card-title"><span class="dot"></span>Budget <em>Progress</em></div>
        </div>
        <div class="vb-progress">
          <?php if ($budget > 0): ?>
          <div class="vb-ring-wrap">
            <svg width="110" height="110" viewBox="0 0 110 110" style="flex-shrink:0">
              <defs>
                <linearGradient id="vbRg" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0%" stop-color="#1a1a6e"/>
                  <stop offset="100%" stop-color="#6a0dad"/>
                </linearGradient>
              </defs>
              <circle fill="none" stroke="rgba(106,13,173,.1)" stroke-width="10" cx="55" cy="55" r="<?= $ring_r ?>"/>
              <circle fill="none" stroke-width="10" stroke-linecap="round" style="<?= $ring_stroke ?>" cx="55" cy="55" r="<?= $ring_r ?>" stroke-dasharray="<?= $ring_dash ?> <?= $ring_circ ?>" stroke-dashoffset="<?= round($ring_circ / 4, 2) ?>" transform="rotate(-90 55 55)"/>
            </svg>
            <div class="vb-ring-label">
              <div class="pct"><?= $budget_pct ?>%</div>
              <div class="sub">Budget Used</div>
            </div>
          </div>
          <div class="vb-brow"><span class="bl"><span style="background:var(--navy)"></span>Total Budget</span><span class="bv">₹<?= number_format($budget,0) ?></span></div>
          <div class="vb-brow"><span class="bl"><span style="background:#ef4444"></span>Total Spent</span><span class="bv">₹<?= number_format($total_spent,0) ?></span></div>
          <div class="vb-brow"><span class="bl"><span style="background:#10b981"></span>Remaining</span><span class="bv" style="color:<?= $remaining > 0 ? '#059669' : '#dc2626' ?>">₹<?= number_format($remaining,0) ?></span></div>
          <div class="vb-track"><div class="vb-fill" style="width:<?= $budget_pct ?>%;background:<?= $progress_fill ?>"></div></div>
          <div class="vb-scale"><span>₹0</span><span>Spent: ₹<?= number_format($total_spent,0) ?></span><span>₹<?= number_format($budget,0) ?></span></div>
          <?php if ($over_budget > 0): ?>
          <div class="vb-note">Over budget by ₹<?= number_format($over_budget,0) ?>. Consider reducing upcoming spend or revising the event budget.</div>
          <?php endif; ?>
          <?php else: ?>
          <div class="vb-empty">No budget is set for this event yet. Use the update button above to add one.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="vb-card">
        <div class="vb-card-head">
          <div class="vb-card-title"><span class="dot"></span>All <em>Transactions</em></div>
          <a href="expenses.php?event_id=<?= $event_id ?>" class="vb-card-action">Manage Expenses</a>
        </div>
        <div class="vb-transactions">
          <?php if (empty($bookings) && empty($expenses)): ?>
          <div class="vb-empty">No transactions have been recorded for this event yet.</div>
          <?php else: ?>
            <?php foreach ($bookings as $bk): ?>
            <div class="vb-row">
              <div class="vb-ico booking">BK</div>
              <div class="vb-main">
                <div class="vb-name"><?= htmlspecialchars($bk['provider_name'] ?? '') ?></div>
                <div class="vb-meta"><?= htmlspecialchars($bk['service_type'] ?? '') ?> • <?= date('d M Y', strtotime($bk['booking_date'])) ?></div>
              </div>
              <div class="vb-amt">-₹<?= number_format($bk['amount'] ?? 0) ?></div>
            </div>
            <?php endforeach; ?>

            <?php foreach ($expenses as $ex): ?>
            <div class="vb-row">
              <div class="vb-ico expense">EX</div>
              <div class="vb-main">
                <div class="vb-name"><?= htmlspecialchars($ex['expense_title'] ?? $ex['title'] ?? '') ?></div>
                <div class="vb-meta"><?= htmlspecialchars($ex['category'] ?? 'Other') ?> • <?= date('d M Y', strtotime($ex['expense_date'])) ?></div>
              </div>
              <div class="vb-amt">-₹<?= number_format($ex['amount'] ?? 0) ?></div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div>
      <div class="vb-card">
        <div class="vb-card-head">
          <div class="vb-card-title"><span class="dot"></span>Quick <em>Summary</em></div>
        </div>
        <div class="vb-summary">
          <div class="vb-scard">
            <div class="k">Bookings</div>
            <div class="v">₹<?= number_format($booking_total,0) ?></div>
            <div class="n"><?= count($bookings) ?> booking<?= count($bookings) !== 1 ? 's' : '' ?></div>
          </div>
          <div class="vb-scard">
            <div class="k">Expenses</div>
            <div class="v">₹<?= number_format($expense_total,0) ?></div>
            <div class="n"><?= count($expenses) ?> expense<?= count($expenses) !== 1 ? 's' : '' ?></div>
          </div>
          <div class="vb-scard">
            <div class="k">Event Date</div>
            <div class="v" style="font-size:1.1rem"><?= date('d M Y', strtotime($event['event_date'])) ?></div>
            <div class="n"><?= htmlspecialchars($event['event_name']) ?></div>
          </div>
          <div class="vb-scard">
            <div class="k">Status</div>
            <div class="v" style="font-size:1.1rem"><?= $budget > 0 ? ($budget_pct . '% used') : 'Budget not set' ?></div>
            <div class="n"><?= $over_budget > 0 ? 'Over budget' : 'Within budget' ?></div>
          </div>
        </div>
      </div>

      <div class="vb-card">
        <div class="vb-card-head">
          <div class="vb-card-title"><span class="dot"></span>Spending <em>By Category</em></div>
        </div>
        <div class="vb-breakdown">
          <?php if (empty($category_data)): ?>
          <div class="vb-empty">No category breakdown is available until bookings or expenses are added.</div>
          <?php else: ?>
            <?php $ci = 0; foreach ($category_data as $cat => $amt): $pct2 = $total_spent > 0 ? round(($amt / $total_spent) * 100) : 0; $col2 = $colors[$ci++ % count($colors)]; ?>
            <div class="vb-cat-row">
              <div class="vb-cat-dot" style="background:<?= $col2 ?>"></div>
              <div class="vb-cat-main">
                <div class="vb-cat-head">
                  <span class="vb-cat-name"><?= htmlspecialchars($cat) ?></span>
                  <span class="vb-cat-amt" style="color:<?= $col2 ?>">₹<?= number_format($amt,0) ?> (<?= $pct2 ?>%)</span>
                </div>
                <div class="vb-cat-track"><div class="vb-cat-fill" style="width:<?= $pct2 ?>%;background:<?= $col2 ?>"></div></div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
