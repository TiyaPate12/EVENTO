<?php
// ============================================================
//  EVENTO - Set / Update Budget  (user/set_budget.php)
// ============================================================
$page_title = "Set Event Budget";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/budget_helpers.php';
requireLogin();
requireUser();

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$event_id = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);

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
        if ($event) {
            $event_budget = getEventBudgetSummary($pdo, $event_id);
            $event['total_budget'] = $event_budget['total_budget'];
        }
    } catch (Exception $e) { $event = null; }
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['total_budget'])) {
    $event_id     = (int)($_POST['event_id'] ?? 0);
    $total_budget = trim($_POST['total_budget'] ?? '');

    if (!$event_id)                                                               $errors[] = 'Please select an event.';
    if ($total_budget === '' || !is_numeric($total_budget) || $total_budget < 0) $errors[] = 'Valid budget amount is required.';
    if ($event_id) {
        $owns_event = $pdo->prepare("SELECT event_id FROM events WHERE event_id = ? AND user_id = ? LIMIT 1");
        $owns_event->execute([$event_id, $user_id]);
        if (!$owns_event->fetchColumn()) $errors[] = 'Invalid event selected.';
    }

    if (empty($errors)) {
        try {
            $check = $pdo->prepare("SELECT budget_id, used_budget FROM budgets WHERE event_id = ?");
            $check->execute([$event_id]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $pdo->prepare("UPDATE budgets SET total_budget = ?, updated_at = NOW() WHERE event_id = ?")
                    ->execute([$total_budget, $event_id]);
            } else {
                $pdo->prepare("INSERT INTO budgets (event_id, total_budget, used_budget, updated_at) VALUES (?, ?, 0, NOW())")
                    ->execute([$event_id, $total_budget]);
            }

            $stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ? AND user_id = ?");
            $stmt->execute([$event_id, $user_id]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);
            $event_budget = getEventBudgetSummary($pdo, $event_id);
            $event['total_budget'] = $event_budget['total_budget'];
            $success = 'Budget updated successfully!';
        } catch (Exception $e) {
            $errors[] = 'Failed to update budget: ' . $e->getMessage();
        }
    }
}

$spent = 0;
if ($event_id) {
    try {
        $spent = getEventBudgetSummary($pdo, $event_id)['total_spent'];
    } catch (Exception $e) { $spent = 0; }
}

$recommended = [
    'Small (50-100 guests)'   => ['min' => 50000,   'max' => 150000,  'desc' => 'Birthday, Engagement, Baby Shower'],
    'Medium (100-200 guests)' => ['min' => 150000,  'max' => 400000,  'desc' => 'Wedding, Anniversary, Corporate'],
    'Large (200-500 guests)'  => ['min' => 400000,  'max' => 1200000, 'desc' => 'Grand Wedding, Conference, Exhibition'],
    'Premium (500+ guests)'   => ['min' => 1200000, 'max' => 5000000, 'desc' => 'Large Corporate, Multi-day Events'],
];

require_once '../includes/header.php';
require_once '../includes/navbar.php';

$current_budget = $event['total_budget'] ?? 0;
$current_remaining = max(0, $current_budget - $spent);
$current_pct = $current_budget > 0 ? min(100, round(($spent / $current_budget) * 100)) : 0;
$current_fill = $current_pct > 85 ? '#dc2626' : ($current_pct > 60 ? '#f59e0b' : '#059669');
$ring_r = 48;
$ring_circ = round(2 * M_PI * $ring_r, 2);
$ring_dash = round($ring_circ * ($current_pct / 100), 2);
$ring_stroke = $current_pct >= 90 ? 'stroke:#ef4444' : ($current_pct >= 70 ? 'stroke:#f59e0b' : 'stroke:url(#ubRg)');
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

.ub-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.ub-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.ub-hero::after{content:'BUDGET';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:8rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.ub-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.ub-breadcrumb{display:flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.ub-breadcrumb a{color:rgba(255,255,255,.35)!important;text-decoration:none!important;transition:color .2s}
.ub-breadcrumb a:hover{color:var(--gold)!important}
.ub-breadcrumb .sep{opacity:.3}
.ub-breadcrumb .cur{color:var(--gold)}
.ub-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.ub-hero-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.ub-hero-title em{font-style:italic;color:var(--gold2)}
.ub-hero-sub{font-family:var(--ff-b);font-size:13px;font-weight:300;color:rgba(255,255,255,.42);margin-top:8px;max-width:620px;line-height:1.75}
.ub-hero-btn{display:inline-flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:var(--ink)!important;text-decoration:none!important;box-shadow:0 4px 14px rgba(232,168,56,.3);transition:all .2s;white-space:nowrap}
.ub-hero-btn:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(232,168,56,.4)}
.ub-stats{display:grid;grid-template-columns:repeat(4,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08);border-radius:var(--r) var(--r) 0 0;overflow:hidden}
.ub-hstat{padding:15px 20px;border-right:1px solid rgba(255,255,255,.07);display:flex;align-items:center;gap:13px}
.ub-hstat:last-child{border-right:none}
.ub-hstat-ico{width:36px;height:36px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(255,255,255,.08)}
.ub-hstat-num{font-family:var(--ff-d);font-size:1.7rem;font-weight:300;color:#fff;line-height:1}
.ub-hstat-lbl{font-family:var(--ff-b);font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);margin-top:2px}

.ub-body{max-width:1200px;margin:0 auto;padding:28px 32px 60px}
.ub-layout{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(0,1fr);gap:22px}
.ub-alert{display:flex;align-items:flex-start;gap:10px;padding:13px 18px;border-radius:9px;margin-bottom:20px;font-family:var(--ff-b);font-size:13.5px;font-weight:500}
.ub-alert.ok{background:var(--ok-bg);color:var(--ok);border:1px solid rgba(5,150,105,.2)}
.ub-alert.err{background:var(--err-bg);color:var(--err);border:1px solid rgba(220,38,38,.2)}
.ub-card{background:#fff;border-radius:var(--r);border:1px solid var(--border);overflow:hidden;box-shadow:var(--sh);margin-bottom:20px}
.ub-card-head{padding:15px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(90deg,rgba(247,245,255,.7),#fff)}
.ub-card-title{font-family:var(--ff-d);font-size:1.15rem;font-weight:300;color:var(--ink);display:flex;align-items:center;gap:8px}
.ub-card-title em{font-style:italic;color:var(--violet)}
.ub-card-title .dot{width:6px;height:6px;border-radius:50%;background:var(--violet);opacity:.45}
.ub-card-action{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--violet)!important;text-decoration:none!important;padding:5px 12px;border-radius:6px;border:1px solid var(--border);transition:all .2s}
.ub-card-action:hover{background:var(--violet);color:#fff!important;border-color:var(--violet)}
.ub-form{padding:22px}
.ub-field{margin-bottom:18px}
.ub-label{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:7px;display:block}
.ub-label .req{color:#ef4444;margin-left:3px}
.ub-input,.ub-select{width:100%;font-family:var(--ff-b);font-size:13.5px;font-weight:300;padding:11px 14px;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s}
.ub-input:focus,.ub-select:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background:#fff}
.ub-select{-webkit-appearance:none;cursor:pointer;padding-right:36px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-color:var(--cream)}
.ub-select:focus{background-color:#fff}
.ub-help{font-family:var(--ff-b);font-size:12px;color:var(--muted);margin-top:6px;line-height:1.6}
.ub-amt-wrap{position:relative}
.ub-amt-pre{position:absolute;left:13px;top:50%;transform:translateY(-50%);font-family:var(--ff-d);font-size:1.1rem;color:var(--muted);pointer-events:none}
.ub-amt-wrap .ub-input{padding-left:28px}
.ub-status{background:linear-gradient(135deg,rgba(106,13,173,.05),rgba(232,168,56,.04));border:1px solid rgba(106,13,173,.1);border-radius:9px;padding:18px 18px 16px;margin-bottom:18px}
.ub-srow{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid rgba(106,13,173,.07);font-family:var(--ff-b);font-size:13px}
.ub-srow:last-of-type{border-bottom:none}
.ub-slbl{color:var(--muted)}
.ub-sval{font-weight:600;color:var(--ink)}
.ub-sval.r{color:var(--err)}
.ub-sval.g{color:var(--ok)}
.ub-track{height:6px;background:var(--border);border-radius:20px;overflow:hidden;margin-top:12px}
.ub-fill{height:100%;border-radius:20px;transition:width .45s ease}
.ub-pct{font-family:var(--ff-b);font-size:11px;color:var(--muted);margin-top:5px;text-align:right}
.ub-calc{background:#fffbf0;border:1px solid rgba(232,168,56,.25);border-radius:9px;padding:18px;margin-bottom:18px;display:none}
.ub-calc-ttl{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#92400e;margin-bottom:12px}
.ub-calc-row{display:flex;justify-content:space-between;gap:16px;padding:8px 0;border-bottom:1px solid rgba(232,168,56,.15);font-size:13px}
.ub-calc-row:last-child{border-bottom:none}
.ub-calc-lbl{color:#555}
.ub-calc-val{font-weight:600;color:#b45309;text-align:right}
.ub-submit{width:100%;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:13px;border-radius:9px;border:none;cursor:pointer;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;box-shadow:0 4px 18px rgba(106,13,173,.25);transition:all .25s}
.ub-submit:hover{transform:translateY(-2px);box-shadow:0 8px 26px rgba(106,13,173,.35)}
.ub-links{display:flex;gap:10px;margin-top:14px}
.ub-link{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px;border-radius:8px;border:1px solid var(--border);color:var(--violet)!important;text-decoration:none!important;transition:all .2s}
.ub-link:hover{border-color:var(--violet);background:rgba(106,13,173,.05)}
.ub-empty{padding:42px 22px;text-align:center;font-family:var(--ff-b);font-size:13px;color:var(--muted);line-height:1.7}
.ub-overview{padding:20px 22px}
.ub-ring-wrap{display:flex;align-items:center;gap:18px;margin-bottom:18px}
.ub-ring-label .pct{font-family:var(--ff-d);font-size:2rem;font-weight:300;color:var(--violet);line-height:1}
.ub-ring-label .sub{font-family:var(--ff-b);font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-top:3px}
.ub-brow{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);font-family:var(--ff-b);font-size:13px}
.ub-brow:last-child{border-bottom:none}
.ub-brow .bl{color:var(--muted);display:flex;align-items:center;gap:7px}
.ub-brow .bl span{width:8px;height:8px;border-radius:2px;display:inline-block}
.ub-brow .bv{font-family:var(--ff-d);font-size:1.2rem;font-weight:300;color:var(--ink)}
.ub-rec-list{padding:14px}
.ub-rec-item{border:1px solid var(--border);border-radius:9px;padding:14px 15px;margin-bottom:10px;cursor:pointer;transition:all .2s;background:#fff}
.ub-rec-item:hover{border-color:var(--violet);box-shadow:0 4px 16px rgba(106,13,173,.1);transform:translateY(-1px)}
.ub-rec-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.ub-rec-name{font-family:var(--ff-b);font-size:13px;font-weight:600;color:var(--ink);margin-bottom:3px}
.ub-rec-desc{font-family:var(--ff-b);font-size:11.5px;color:var(--muted);line-height:1.5}
.ub-rec-price{text-align:right}
.ub-rec-min{display:block;font-family:var(--ff-d);font-size:1.1rem;font-weight:300;color:var(--violet);line-height:1}
.ub-rec-max{font-family:var(--ff-b);font-size:11px;color:var(--muted)}
.ub-tips{background:linear-gradient(150deg,var(--navy) 0%,var(--pl) 100%);border-radius:var(--r);padding:22px;box-shadow:var(--sh)}
.ub-tips-title{font-family:var(--ff-d);font-size:1.2rem;font-weight:300;color:#fff;margin-bottom:14px}
.ub-tips-title em{font-style:italic;color:var(--gold2)}
.ub-tips ul{list-style:none;padding:0;margin:0}
.ub-tips li{font-family:var(--ff-b);font-size:12.5px;font-weight:300;color:rgba(255,255,255,.55);line-height:1.7;padding:9px 0;border-bottom:1px solid rgba(255,255,255,.08);display:flex;gap:10px;align-items:flex-start}
.ub-tips li:last-child{border-bottom:none}
.ub-tips li::before{content:'';width:4px;height:4px;border-radius:50%;background:var(--gold);flex-shrink:0;margin-top:8px}

@media(max-width:1100px){.ub-layout{grid-template-columns:1fr}}
@media(max-width:700px){
  .ub-inner,.ub-body{padding-left:16px;padding-right:16px}
  .ub-stats{grid-template-columns:1fr 1fr}
  .ub-hstat:nth-child(3){border-top:1px solid rgba(255,255,255,.07)}
  .ub-hstat:nth-child(4){border-top:1px solid rgba(255,255,255,.07);border-right:none}
  .ub-links{flex-direction:column}
}
</style>

<div class="ub-hero">
  <div class="ub-inner">
    <div class="ub-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <span class="cur">Set Budget</span>
    </div>

    <div class="ub-hero-top">
      <div>
        <h1 class="ub-hero-title">Set <em>Event Budget</em></h1>
        <p class="ub-hero-sub">Create or update the total budget for any event and keep every booking and expense aligned with the rest of your dashboard experience.</p>
      </div>
      <?php if ($event_id): ?>
      <a href="view_budget.php?event_id=<?= $event_id ?>" class="ub-hero-btn">View Report</a>
      <?php endif; ?>
    </div>

    <!-- Stats strip removed -->
  </div>
</div>

<div class="ub-body">
  <?php if (!empty($errors)): ?>
  <div class="ub-alert err">
    <div><?php foreach($errors as $e) echo htmlspecialchars($e).'<br>'; ?></div>
  </div>
  <?php endif; ?>

  <?php if ($success): ?>
  <div class="ub-alert ok"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="ub-layout">
    <div>
      <div class="ub-card">
        <div class="ub-card-head">
          <div class="ub-card-title"><span class="dot"></span>Budget <em>Form</em></div>
        </div>
        <div class="ub-form">
          <form method="POST" action="set_budget.php">
            <div class="ub-field">
              <label class="ub-label">Select Event <span class="req">*</span></label>
              <select name="event_id" class="ub-select" onchange="this.form.submit()" required>
                <option value="">Choose event</option>
                <?php foreach ($user_events as $ev): ?>
                <option value="<?= $ev['event_id'] ?>" <?= $event_id === (int)$ev['event_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ev['event_name']) ?> — <?= date('d M Y', strtotime($ev['event_date'])) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <?php if ($event): ?>
            <?php if ($current_budget > 0): ?>
            <div class="ub-status">
              <div class="ub-srow"><span class="ub-slbl">Current Budget</span><span class="ub-sval">₹<?= number_format($current_budget) ?></span></div>
              <div class="ub-srow"><span class="ub-slbl">Total Spent</span><span class="ub-sval r">₹<?= number_format($spent) ?></span></div>
              <div class="ub-srow"><span class="ub-slbl">Remaining</span><span class="ub-sval g">₹<?= number_format($current_remaining) ?></span></div>
              <div class="ub-track"><div class="ub-fill" style="width:<?= $current_pct ?>%;background:<?= $current_fill ?>"></div></div>
              <div class="ub-pct"><?= $current_pct ?>% used</div>
            </div>
            <?php endif; ?>

            <div class="ub-field">
              <label class="ub-label">Total Budget (₹) <span class="req">*</span></label>
              <div class="ub-amt-wrap">
                <span class="ub-amt-pre">₹</span>
                <input type="number" name="total_budget" id="budgetInput" class="ub-input"
                  min="0" step="500" required
                  value="<?= htmlspecialchars($_POST['total_budget'] ?? $event['total_budget']) ?>"
                  placeholder="Enter total budget amount"
                  oninput="updateCalc(this.value)">
              </div>
              <div class="ub-help">Enter the total amount you want to allocate for this event.</div>
            </div>

            <div class="ub-calc" id="sbCalc">
              <div class="ub-calc-ttl">Suggested Category Breakdown</div>
              <div id="sbBreakdown"></div>
            </div>

            <button type="submit" class="ub-submit"><?= $event['total_budget'] > 0 ? 'Update Budget' : 'Set Budget' ?></button>

            <div class="ub-links">
              <a href="view_budget.php?event_id=<?= $event_id ?>" class="ub-link">View Report</a>
              <a href="expenses.php?event_id=<?= $event_id ?>" class="ub-link">Add Expenses</a>
            </div>
            <?php else: ?>
            <div class="ub-empty">Select an event above to start setting its budget.</div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>

    <div>
      <div class="ub-card">
        <div class="ub-card-head">
          <div class="ub-card-title"><span class="dot"></span>Budget <em>Overview</em></div>
          <?php if ($event_id): ?>
          <a href="view_budget.php?event_id=<?= $event_id ?>" class="ub-card-action">Open Report</a>
          <?php endif; ?>
        </div>
        <div class="ub-overview">
          <?php if ($event): ?>
          <div class="ub-ring-wrap">
            <svg width="110" height="110" viewBox="0 0 110 110" style="flex-shrink:0">
              <defs>
                <linearGradient id="ubRg" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0%" stop-color="#1a1a6e"/>
                  <stop offset="100%" stop-color="#6a0dad"/>
                </linearGradient>
              </defs>
              <circle fill="none" stroke="rgba(106,13,173,.1)" stroke-width="10" cx="55" cy="55" r="<?= $ring_r ?>"/>
              <circle fill="none" stroke-width="10" stroke-linecap="round" style="<?= $ring_stroke ?>" cx="55" cy="55" r="<?= $ring_r ?>" stroke-dasharray="<?= $ring_dash ?> <?= $ring_circ ?>" stroke-dashoffset="<?= round($ring_circ / 4, 2) ?>" transform="rotate(-90 55 55)"/>
            </svg>
            <div class="ub-ring-label">
              <div class="pct"><?= $current_pct ?>%</div>
              <div class="sub">Budget Used</div>
            </div>
          </div>
          <div class="ub-brow"><span class="bl"><span style="background:var(--navy)"></span>Event</span><span class="bv" style="font-size:1rem"><?= htmlspecialchars($event['event_name']) ?></span></div>
          <div class="ub-brow"><span class="bl"><span style="background:var(--violet)"></span>Total Budget</span><span class="bv">₹<?= number_format($current_budget,0) ?></span></div>
          <div class="ub-brow"><span class="bl"><span style="background:#ef4444"></span>Total Spent</span><span class="bv">₹<?= number_format($spent,0) ?></span></div>
          <div class="ub-brow"><span class="bl"><span style="background:#10b981"></span>Remaining</span><span class="bv" style="color:<?= $current_remaining > 0 ? '#059669' : '#dc2626' ?>">₹<?= number_format($current_remaining,0) ?></span></div>
          <?php else: ?>
          <div class="ub-empty">Pick an event to preview its budget status here.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="ub-card">
        <div class="ub-card-head">
          <div class="ub-card-title"><span class="dot"></span>Recommended <em>Budgets</em></div>
        </div>
        <div class="ub-rec-list">
          <?php foreach ($recommended as $label => $rec): ?>
          <div class="ub-rec-item" onclick="var input=document.getElementById('budgetInput'); if(input){input.value=<?= $rec['min'] ?>; updateCalc(<?= $rec['min'] ?>);}">
            <div class="ub-rec-top">
              <div>
                <div class="ub-rec-name"><?= htmlspecialchars($label) ?></div>
                <div class="ub-rec-desc"><?= htmlspecialchars($rec['desc']) ?></div>
              </div>
              <div class="ub-rec-price">
                <span class="ub-rec-min">₹<?= number_format($rec['min']) ?>+</span>
                <span class="ub-rec-max">up to ₹<?= number_format($rec['max']) ?></span>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="ub-tips">
        <div class="ub-tips-title">Budget <em>Tips</em></div>
        <ul>
          <li>Venue and catering usually take the biggest share of an event budget.</li>
          <li>Keep a reserve for last-minute changes and misc expenses.</li>
          <li>Update the budget before adding expenses if your plan changes.</li>
          <li>Use the report page to compare spending across bookings and manual costs.</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
function updateCalc(val) {
  const v = parseFloat(val);
  if (!v || v <= 0) {
    document.getElementById('sbCalc').style.display = 'none';
    return;
  }

  const cats = [
    ['Venue', 35],
    ['Catering', 25],
    ['Decoration', 15],
    ['Photography', 10],
    ['Music & DJ', 7],
    ['Makeup', 3],
    ['Misc / Reserve', 5],
  ];

  let html = '';
  cats.forEach(([name, pct]) => {
    const amt = Math.round(v * pct / 100);
    html += `<div class="ub-calc-row"><span class="ub-calc-lbl">${name}</span><span class="ub-calc-val">${pct}% = ₹${amt.toLocaleString('en-IN')}</span></div>`;
  });

  document.getElementById('sbBreakdown').innerHTML = html;
  document.getElementById('sbCalc').style.display = 'block';
}

window.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('budgetInput');
  if (input && input.value) updateCalc(input.value);
});
</script>

<?php require_once '../includes/footer.php'; ?>
