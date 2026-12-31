<?php
$page_title = "Expenses";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/budget_helpers.php';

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

$success_msg = '';
$error_msg   = '';

// ── Handle ADD expense ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $bid   = (int)trim($_POST['budget_id']      ?? 0);
    $title = trim($_POST['expense_title']        ?? '');
    $amt   = (float)trim($_POST['amount']        ?? 0);
    $date  = trim($_POST['expense_date']         ?? '');
    $cat   = trim($_POST['category']             ?? '');
    $note  = trim($_POST['note']                 ?? '');

    $errs = [];
    if (!$bid)    $errs[] = "Please select an event budget.";
    if (!$title)  $errs[] = "Expense title is required.";
    if ($amt <= 0)$errs[] = "Amount must be greater than 0.";
    if (!$date)   $errs[] = "Date is required.";

    // Verify budget belongs to user
    if ($bid) {
        $bchk = dbOne($pdo,"SELECT bg.budget_id,bg.total_budget,bg.used_budget FROM budgets bg JOIN events e ON bg.event_id=e.event_id WHERE bg.budget_id=? AND e.user_id=?",[$bid,$user_id]);
        if (!$bchk) $errs[] = "Invalid budget selected.";
    }

    if (empty($errs)) {
        try {
            $pdo->prepare("INSERT INTO expenses (budget_id,expense_title,amount,expense_date,category,note) VALUES (?,?,?,?,?,?)")
                ->execute([$bid,$title,$amt,$date,$cat,$note]);
            // Update used_budget
            $pdo->prepare("UPDATE budgets SET used_budget = used_budget + ? WHERE budget_id=?")->execute([$amt,$bid]);
            $success_msg = "Expense \"$title\" added successfully!";
        } catch(Exception $e) {
            $error_msg = "Something went wrong. Please try again.";
        }
    } else {
        $error_msg = implode(' ', $errs);
    }
}

// ── Handle DELETE expense ─────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $exp = dbOne($pdo,"
        SELECT ex.expense_id, ex.amount, ex.budget_id
        FROM expenses ex
        JOIN budgets bg ON ex.budget_id=bg.budget_id
        JOIN events e ON bg.event_id=e.event_id
        WHERE ex.expense_id=? AND e.user_id=?
    ",[$did,$user_id]);
    if ($exp) {
        $pdo->prepare("DELETE FROM expenses WHERE expense_id=?")->execute([$did]);
        $pdo->prepare("UPDATE budgets SET used_budget = GREATEST(used_budget - ?, 0) WHERE budget_id=?")->execute([$exp['amount'],$exp['budget_id']]);
        header("Location: expenses.php".($event_id?"?event_id=$event_id&msg=deleted":"?msg=deleted"));
        exit;
    }
}

// ── User's events with budgets ────────────────────────────
$events_with_budget = getUserEventBudgetSummaries($pdo, $user_id);

// ── Selected event budget ─────────────────────────────────
$sel_budget = [];
$sel_event  = [];
if ($event_id) {
    $sel_event = dbOne($pdo,"SELECT e.*,ec.category_name FROM events e JOIN event_categories ec ON e.category_id=ec.category_id WHERE e.event_id=? AND e.user_id=?",[$event_id,$user_id]);
    $sel_budget= dbOne($pdo,"SELECT * FROM budgets WHERE event_id=?",[$event_id]);
}

// ── Expenses list ─────────────────────────────────────────
$filter_cat   = $_GET['cat']    ?? '';
$filter_event = (int)($_GET['ev'] ?? $event_id);
$search       = trim($_GET['search'] ?? '');

$ewhere  = ["e.user_id = ?"];
$eparams = [$user_id];
if ($filter_event) { $ewhere[] = "e.event_id = ?"; $eparams[] = $filter_event; }
if ($filter_cat)   { $ewhere[] = "IFNULL(ex.category,'') = ?"; $eparams[] = $filter_cat; }
if ($search)       { $ewhere[] = "(ex.expense_title LIKE ? OR IFNULL(ex.category,'') LIKE ?)"; $eparams[] = "%$search%"; $eparams[] = "%$search%"; }

$expenses = dbAll($pdo,"
    SELECT ex.expense_id, ex.expense_title, ex.amount, ex.expense_date, IFNULL(ex.category,'') AS category, ex.note,
           ec.category_name AS event_name, e.event_id, e.location,
           bg.budget_id
    FROM expenses ex
    JOIN budgets bg ON ex.budget_id=bg.budget_id
    JOIN events e ON bg.event_id=e.event_id
    JOIN event_categories ec ON e.category_id=ec.category_id
    WHERE ".implode(' AND ',$ewhere)."
    ORDER BY ex.expense_date DESC
",$eparams);

// ── Summary stats ─────────────────────────────────────────
$budget_summary_all = getUserBudgetSummary($pdo, $user_id);
$total_spent_all = array_sum(array_column($expenses,'amount'));
$total_budget_all = $budget_summary_all['total_budget'];
$used_budget_all = $budget_summary_all['total_spent'];

// ── Category breakdown ────────────────────────────────────
$cat_breakdown = dbAll($pdo,"
    SELECT IFNULL(ex.category,'Miscellaneous') AS category, SUM(ex.amount) AS total, COUNT(*) AS cnt
    FROM expenses ex
    JOIN budgets bg ON ex.budget_id=bg.budget_id
    JOIN events e ON bg.event_id=e.event_id
    WHERE e.user_id=?
    GROUP BY IFNULL(ex.category,'Miscellaneous')
    ORDER BY total DESC
",[$user_id]);

$expense_categories = ['Venue','Catering','Decoration','Photography','Music','Transport','Clothing','Gifts','Miscellaneous'];

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════
   EVENTO — EXPENSES PAGE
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
.ex-hero {
  background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);
  padding:44px 0 0; position:relative; overflow:hidden;
}
.ex-hero::before {
  content:''; position:absolute; inset:0;
  background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
  background-size:24px 24px; pointer-events:none;
}
.ex-hero::after {
  content:'EXPENSES';
  position:absolute; right:-10px; bottom:-20px;
  font-family:var(--ff-d); font-size:7.5rem; font-weight:300;
  color:rgba(255,255,255,.04); letter-spacing:.12em; pointer-events:none; white-space:nowrap;
}
.ex-inner { max-width:1200px; margin:0 auto; padding:0 32px; position:relative; z-index:2 }

.ex-breadcrumb {
  display:flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; color:rgba(255,255,255,.35);
  margin-bottom:20px;
}
.ex-breadcrumb a { color:rgba(255,255,255,.35)!important; text-decoration:none!important; transition:color .2s }
.ex-breadcrumb a:hover { color:var(--gold)!important }
.ex-breadcrumb .sep { opacity:.3 }
.ex-breadcrumb .cur { color:var(--gold) }

.ex-hero-top {
  display:flex; align-items:flex-end; justify-content:space-between;
  gap:20px; flex-wrap:wrap; padding-bottom:28px;
}
.ex-hero-title {
  font-family:var(--ff-d); font-size:clamp(2rem,4vw,3rem);
  font-weight:300; color:#fff; line-height:1.1;
}
.ex-hero-title em { font-style:italic; color:var(--gold2) }
.ex-hero-sub { font-family:var(--ff-b); font-size:13px; font-weight:300; color:rgba(255,255,255,.4); margin-top:8px }
.ex-hero-btn {
  display:inline-flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.09em; text-transform:uppercase;
  padding:12px 22px; border-radius:8px;
  background:linear-gradient(135deg,var(--gold),var(--gold2));
  color:var(--ink)!important; text-decoration:none!important;
  box-shadow:0 4px 14px rgba(232,168,56,.3); transition:all .2s; white-space:nowrap;
  border:none; cursor:pointer;
}
.ex-hero-btn:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(232,168,56,.4) }

/* Stats strip */
.ex-stats {
  display:grid; grid-template-columns:repeat(4,1fr);
  background:rgba(255,255,255,.06);
  border-top:1px solid rgba(255,255,255,.08);
  border-radius:var(--r) var(--r) 0 0; overflow:hidden;
}
.ex-hstat {
  padding:15px 20px; border-right:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; gap:13px;
}
.ex-hstat:last-child { border-right:none }
.ex-hstat-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:rgba(255,255,255,.08);
}
.ex-hstat-num { font-family:var(--ff-d); font-size:1.7rem; font-weight:300; color:#fff; line-height:1 }
.ex-hstat-lbl { font-family:var(--ff-b); font-size:9.5px; font-weight:600; letter-spacing:.1em; text-transform:uppercase; color:rgba(255,255,255,.3); margin-top:2px }

/* ── BODY ── */
.ex-body { max-width:1200px; margin:0 auto; padding:28px 32px 60px }
.ex-layout { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:22px }

/* ── ALERTS ── */
.ex-alert {
  display:flex; align-items:center; gap:10px;
  padding:13px 18px; border-radius:9px; margin-bottom:20px;
  font-family:var(--ff-b); font-size:13.5px; font-weight:500;
}
.ex-alert.success { background:var(--ok-bg);   color:var(--ok);  border:1px solid rgba(5,150,105,.2) }
.ex-alert.error   { background:var(--err-bg);  color:var(--err); border:1px solid rgba(220,38,38,.2) }
.ex-alert.deleted { background:var(--warn-bg); color:var(--warn);border:1px solid rgba(245,158,11,.2) }

/* ── CARD ── */
.ex-card {
  background:#fff; border-radius:var(--r);
  border:1px solid var(--border); overflow:hidden;
  box-shadow:var(--sh); margin-bottom:20px;
}
.ex-card-head {
  padding:15px 22px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
  background:linear-gradient(90deg,rgba(247,245,255,.7),#fff);
}
.ex-card-title {
  font-family:var(--ff-d); font-size:1.15rem; font-weight:300; color:var(--ink);
  display:flex; align-items:center; gap:8px;
}
.ex-card-title em { font-style:italic; color:var(--violet) }
.ex-card-title .dot { width:6px; height:6px; border-radius:50%; background:var(--violet); opacity:.45 }

/* ── ADD EXPENSE FORM ── */
.ex-form { padding:22px }
.ex-field { margin-bottom:17px }
.ex-label {
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.12em; text-transform:uppercase;
  color:var(--muted); margin-bottom:7px; display:block;
}
.ex-label .req { color:#ef4444; margin-left:3px }
.ex-input, .ex-select, .ex-textarea {
  width:100%; font-family:var(--ff-b); font-size:13.5px; font-weight:300;
  padding:11px 14px; background:var(--cream);
  border:1px solid var(--border); border-radius:8px;
  color:var(--ink); outline:none;
  transition:border-color .2s, box-shadow .2s;
}
.ex-input:focus, .ex-select:focus, .ex-textarea:focus {
  border-color:var(--violet); box-shadow:0 0 0 3px rgba(106,13,173,.08); background:#fff;
}
.ex-select {
  -webkit-appearance:none; cursor:pointer;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 12px center;
  padding-right:36px; background-color:var(--cream);
}
.ex-select:focus { background-color:#fff }
.ex-textarea { resize:vertical; min-height:70px; line-height:1.6 }
.ex-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px }

/* Amount input with ₹ prefix */
.ex-amt-wrap { position:relative }
.ex-amt-pre {
  position:absolute; left:13px; top:50%; transform:translateY(-50%);
  font-family:var(--ff-d); font-size:1.1rem; font-weight:300;
  color:var(--muted); pointer-events:none;
}
.ex-amt-wrap .ex-input { padding-left:28px }

.ex-submit {
  width:100%; font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase;
  padding:13px; border-radius:9px; border:none; cursor:pointer;
  background:linear-gradient(135deg,var(--navy),var(--violet));
  color:#fff; box-shadow:0 4px 18px rgba(106,13,173,.25);
  transition:all .25s; display:flex; align-items:center; justify-content:center; gap:8px;
  margin-top:4px;
}
.ex-submit:hover { transform:translateY(-2px); box-shadow:0 8px 26px rgba(106,13,173,.35) }

/* ── TOOLBAR ── */
.ex-toolbar {
  display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:18px;
}
.ex-search-wrap { flex:1; min-width:160px; position:relative }
.ex-search-wrap .ico { position:absolute; left:12px; top:50%; transform:translateY(-50%); font-size:14px; opacity:.35; pointer-events:none }
.ex-search {
  width:100%; padding:10px 12px 10px 36px;
  font-family:var(--ff-b); font-size:13px; font-weight:300;
  background:#fff; border:1px solid var(--border); border-radius:8px;
  color:var(--ink); outline:none; transition:border-color .2s,box-shadow .2s;
}
.ex-search:focus { border-color:var(--violet); box-shadow:0 0 0 3px rgba(106,13,173,.08) }
.ex-fsel {
  font-family:var(--ff-b); font-size:13px;
  padding:10px 30px 10px 12px;
  background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 9px center;
  border:1px solid var(--border); border-radius:8px;
  color:var(--ink); outline:none; cursor:pointer; -webkit-appearance:none;
}
.ex-fbtn {
  font-family:var(--ff-b); font-size:11.5px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:10px 16px; border-radius:8px; border:none; cursor:pointer; transition:all .2s;
  display:inline-flex; align-items:center; gap:5px;
}
.ex-fbtn.go { background:var(--violet); color:#fff }
.ex-fbtn.go:hover { background:var(--navy) }
.ex-fbtn.cl { background:transparent; border:1px solid var(--border); color:var(--muted); text-decoration:none!important }
.ex-fbtn.cl:hover { border-color:var(--violet); color:var(--violet) }

/* ── EXPENSE TABLE ── */
.ex-table-wrap { overflow-x:auto }
.ex-table {
  width:100%; border-collapse:collapse; font-family:var(--ff-b); font-size:13.5px;
}
.ex-table thead th {
  font-size:10px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;
  color:var(--muted); padding:11px 16px;
  border-bottom:1px solid var(--border);
  background:rgba(247,245,255,.55); text-align:left; white-space:nowrap;
}
.ex-table tbody td {
  padding:13px 16px; color:var(--ink);
  border-bottom:1px solid rgba(106,13,173,.05); vertical-align:middle;
}
.ex-table tbody tr:last-child td { border-bottom:none }
.ex-table tbody tr { transition:background .14s; animation:rowIn .3s ease both }
@keyframes rowIn { from{opacity:0;transform:translateX(-6px)} to{opacity:1;transform:none} }
.ex-table tbody tr:hover td { background:rgba(237,233,255,.3) }
.ex-table .fw { font-weight:600 }
.ex-table .amt { font-family:var(--ff-d); font-size:1.2rem; font-weight:300; color:var(--violet) }
.ex-table .muted { color:var(--muted); font-size:12px }

/* Category chip */
.ex-cat-chip {
  display:inline-flex; align-items:center; gap:5px;
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:3px 10px; border-radius:20px;
  background:rgba(106,13,173,.07); color:var(--violet);
}

/* Delete btn */
.ex-del-btn {
  width:30px; height:30px; border-radius:7px; border:1px solid rgba(220,38,38,.2);
  background:transparent; cursor:pointer; display:flex; align-items:center;
  justify-content:center; font-size:13px; color:var(--err); transition:all .18s;
}
.ex-del-btn:hover { background:var(--err-bg); transform:scale(1.1) }

/* ── EMPTY ── */
.ex-empty { padding:40px 22px; text-align:center }
.ex-empty .ico { font-size:40px; margin-bottom:10px; opacity:.3 }
.ex-empty p { font-family:var(--ff-b); font-size:13px; color:var(--muted); line-height:1.6 }

/* ── BUDGET OVERVIEW CARD ── */
.ex-budget-body { padding:20px 22px }
.ex-ring-wrap { display:flex; align-items:center; gap:18px; margin-bottom:18px }
.ex-ring-label .pct { font-family:var(--ff-d); font-size:2rem; font-weight:300; color:var(--violet); line-height:1 }
.ex-ring-label .sub { font-family:var(--ff-b); font-size:10px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); margin-top:3px }
.ex-brow { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid var(--border); font-family:var(--ff-b); font-size:13px }
.ex-brow:last-child { border-bottom:none }
.ex-brow .bl { color:var(--muted); display:flex; align-items:center; gap:7px }
.ex-brow .bl span { width:8px; height:8px; border-radius:2px; display:inline-block }
.ex-brow .bv { font-family:var(--ff-d); font-size:1.2rem; font-weight:300; color:var(--ink) }

/* ── CATEGORY BREAKDOWN ── */
.ex-breakdown { padding:6px 0 }
.ex-cat-row {
  display:flex; align-items:center; gap:12px;
  padding:12px 22px; border-bottom:1px solid var(--border);
}
.ex-cat-row:last-child { border-bottom:none }
.ex-cat-ico-wrap {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:var(--cream);
}
.ex-cat-name { font-family:var(--ff-b); font-size:13px; font-weight:600; color:var(--ink); flex:1 }
.ex-cat-cnt  { font-family:var(--ff-b); font-size:11px; color:var(--muted) }
.ex-cat-amt  { font-family:var(--ff-d); font-size:1.15rem; font-weight:300; color:var(--violet); white-space:nowrap }
.ex-cat-bar-wrap { flex:1; height:4px; background:var(--border); border-radius:20px; overflow:hidden }
.ex-cat-bar { height:100%; border-radius:20px; background:linear-gradient(90deg,var(--navy),var(--violet)) }

/* ── EVENT BUDGET CARDS (right panel) ── */
.ex-ev-budgets { padding:8px 14px 14px }
.ex-ev-bcard {
  padding:13px 14px; border-radius:9px;
  border:1px solid var(--border); margin-bottom:9px;
  cursor:pointer; transition:all .2s;
  text-decoration:none!important; display:block;
}
.ex-ev-bcard:hover { border-color:var(--violet); box-shadow:0 4px 16px rgba(106,13,173,.1); transform:translateY(-1px) }
.ex-ev-bcard.active { border-color:var(--violet); background:rgba(106,13,173,.04) }
.ex-ev-bcard-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px }
.ex-ev-bcard-name { font-family:var(--ff-b); font-size:13px; font-weight:600; color:var(--ink) }
.ex-ev-bcard-loc  { font-family:var(--ff-b); font-size:11px; color:var(--muted); margin-top:2px }
.ex-ev-mini-bar { height:4px; background:var(--border); border-radius:20px; overflow:hidden; margin-bottom:6px }
.ex-ev-mini-fill { height:100%; border-radius:20px; background:linear-gradient(90deg,var(--navy),var(--violet)) }
.ex-ev-mini-fill.warn { background:linear-gradient(90deg,var(--gold),#f59e0b) }
.ex-ev-mini-fill.over { background:linear-gradient(90deg,#ef4444,#dc2626) }
.ex-ev-bcard-meta { display:flex; justify-content:space-between; font-family:var(--ff-b); font-size:11px; color:var(--muted) }
.ex-ev-bcard-meta strong { color:var(--ink) }

/* ── RESPONSIVE ── */
@media(max-width:1100px){ .ex-layout{grid-template-columns:1fr} }
@media(max-width:700px){
  .ex-inner,.ex-body{padding-left:16px;padding-right:16px}
  .ex-stats{grid-template-columns:1fr 1fr}
  .ex-hstat:nth-child(3){border-top:1px solid rgba(255,255,255,.07)}
  .ex-hstat:nth-child(4){border-top:1px solid rgba(255,255,255,.07);border-right:none}
  .ex-row-2{grid-template-columns:1fr}
}
</style>

<!-- ── HERO ── -->
<div class="ex-hero">
  <div class="ex-inner">

    <div class="ex-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <?php if($sel_event): ?>
        <a href="event_details.php?id=<?= $event_id ?>"><?= htmlspecialchars($sel_event['category_name']) ?></a>
        <span class="sep">›</span>
      <?php endif; ?>
      <span class="cur">Expenses</span>
    </div>

    <div class="ex-hero-top">
      <div>
        <h1 class="ex-hero-title">My <em>Expenses</em></h1>
        <p class="ex-hero-sub">Track every rupee spent across all your events.</p>
      </div>
      <button class="ex-hero-btn" onclick="document.getElementById('addExpForm').scrollIntoView({behavior:'smooth'})">
        ➕ &nbsp;Add Expense
      </button>
    </div>

    <!-- Stats strip -->
    <?php
      $overall_pct = $total_budget_all > 0 ? min(100, round(($used_budget_all / $total_budget_all) * 100)) : 0;
      $remaining_all = $total_budget_all - $used_budget_all;
    ?>
    

  </div>
</div>

<!-- ── BODY ── -->
<div class="ex-body">

  <!-- Alerts -->
  <?php if($success_msg): ?>
    <div class="ex-alert success">✅ &nbsp;<?= htmlspecialchars($success_msg) ?></div>
  <?php endif; ?>
  <?php if($error_msg): ?>
    <div class="ex-alert error">⚠️ &nbsp;<?= htmlspecialchars($error_msg) ?></div>
  <?php endif; ?>
  <?php if(isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
    <div class="ex-alert deleted">🗑️ &nbsp;Expense deleted and budget updated.</div>
  <?php endif; ?>

  <div class="ex-layout">

    <!-- ══ LEFT COLUMN ══ -->
    <div>

      <!-- Add Expense Form -->
      <div class="ex-card" id="addExpForm">
        <div class="ex-card-head">
          <div class="ex-card-title"><span class="dot"></span>Add <em>Expense</em></div>
        </div>
        <div class="ex-form">
          <form method="POST" action="">
            <div class="ex-field">
              <label class="ex-label">Event / Budget <span class="req">*</span></label>
              <?php if(empty($events_with_budget)): ?>
                <div style="padding:13px;background:var(--cream);border:1px solid var(--border);border-radius:8px;font-family:var(--ff-b);font-size:13px;color:var(--muted)">
                  No events found. <a href="create_event.php" style="color:var(--violet);font-weight:600;text-decoration:none">Create one →</a>
                </div>
              <?php else: ?>
                <select name="budget_id" class="ex-select" required>
                  <option value="">— Choose event —</option>
                  <?php foreach($events_with_budget as $ev): ?>
                    <?php if(!$ev['budget_id']) continue; // skip events without budget ?>
                    <option value="<?= $ev['budget_id'] ?>"
                      <?= ($event_id == $ev['event_id']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($ev['category_name']) ?> — <?= htmlspecialchars($ev['location']) ?>
                      (₹<?= number_format($ev['total_budget'],0) ?> budget)
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
            </div>

            <div class="ex-field">
              <label class="ex-label">Expense Title <span class="req">*</span></label>
              <input type="text" name="expense_title" class="ex-input"
                placeholder="e.g. Catering advance, Decorator payment..."
                required value="<?= htmlspecialchars($_POST['expense_title'] ?? '') ?>">
            </div>

            <div class="ex-row-2">
              <div class="ex-field">
                <label class="ex-label">Amount <span class="req">*</span></label>
                <div class="ex-amt-wrap">
                  <span class="ex-amt-pre">₹</span>
                  <input type="number" name="amount" class="ex-input"
                    placeholder="0" min="1" step="0.01" required
                    value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>">
                </div>
              </div>
              <div class="ex-field">
                <label class="ex-label">Date <span class="req">*</span></label>
                <input type="date" name="expense_date" class="ex-input"
                  max="<?= date('Y-m-d') ?>" required
                  value="<?= htmlspecialchars($_POST['expense_date'] ?? date('Y-m-d')) ?>">
              </div>
            </div>

            <div class="ex-field">
              <label class="ex-label">Category</label>
              <select name="category" class="ex-select">
                <option value="">— Select Category —</option>
                <?php foreach($expense_categories as $ec): ?>
                  <option value="<?= $ec ?>" <?= ($_POST['category'] ?? '')===$ec?'selected':'' ?>>
                    <?= $ec ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="ex-field">
              <label class="ex-label">Notes (Optional)</label>
              <textarea name="note" class="ex-textarea"
                placeholder="Any additional details about this expense..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
            </div>

            <button type="submit" name="add_expense" class="ex-submit">
              ➕ &nbsp;Add Expense
            </button>
          </form>
        </div>
      </div>

      <!-- Expenses List -->
      <div class="ex-card">
        <div class="ex-card-head">
          <div class="ex-card-title"><span class="dot"></span>All <em>Expenses</em></div>
        </div>

        <!-- Toolbar -->
        <div style="padding:14px 18px;border-bottom:1px solid var(--border)">
          <form method="GET" action="">
            <div class="ex-toolbar">
              <div class="ex-search-wrap">
                <span class="ico">🔍</span>
                <input type="text" name="search" class="ex-search"
                  placeholder="Search expenses..."
                  value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="ev" class="ex-fsel">
                <option value="">All Events</option>
                <?php foreach($events_with_budget as $ev): ?>
                <option value="<?= $ev['event_id'] ?>" <?= $filter_event==$ev['event_id']?'selected':'' ?>>
                  <?= htmlspecialchars($ev['category_name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
              <select name="cat" class="ex-fsel">
                <option value="">All Categories</option>
                <?php foreach($expense_categories as $ec): ?>
                <option value="<?= $ec ?>" <?= $filter_cat===$ec?'selected':'' ?>><?= $ec ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="ex-fbtn go">🔎</button>
              <a href="expenses.php<?= $event_id?"?event_id=$event_id":'' ?>" class="ex-fbtn cl">✕</a>
            </div>
          </form>
        </div>

        <!-- Table -->
        <?php if(empty($expenses)): ?>
        <div class="ex-empty">
          <div class="ico">🧾</div>
          <p>No expenses found<?= ($search||$filter_cat||$filter_event)?'. Try clearing filters':' yet. Add your first expense above' ?>.</p>
        </div>
        <?php else: ?>
        <?php
          $cat_icons = [
            'Venue'=>'🏛️','Catering'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷',
            'Music'=>'🎵','Transport'=>'🚗','Clothing'=>'👗','Gifts'=>'🎁','Miscellaneous'=>'📦',
          ];
        ?>
        <div class="ex-table-wrap">
          <table class="ex-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Event</th>
                <th>Date</th>
                <th>Amount</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($expenses as $i => $ex): ?>
              <tr style="animation-delay:<?= $i*0.04 ?>s">
                <td>
                  <div class="fw"><?= htmlspecialchars($ex['expense_title']) ?></div>
                  <?php if($ex['note']): ?>
                    <div class="muted" style="margin-top:2px;line-height:1.4"><?= htmlspecialchars($ex['note']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if($ex['category']): ?>
                    <span class="ex-cat-chip">
                      <?= $cat_icons[$ex['category']] ?? '📦' ?> <?= htmlspecialchars($ex['category']) ?>
                    </span>
                  <?php else: ?>
                    <span class="muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="event_details.php?id=<?= $ex['event_id'] ?>"
                     style="color:var(--violet)!important;text-decoration:none!important;font-weight:600;font-size:13px">
                    <?= htmlspecialchars($ex['event_name']) ?>
                  </a>
                  <div class="muted">📍 <?= htmlspecialchars($ex['location']) ?></div>
                </td>
                <td class="muted"><?= date('d M Y', strtotime($ex['expense_date'])) ?></td>
                <td class="amt">₹<?= number_format($ex['amount'], 0) ?></td>
                <td>
                  <button class="ex-del-btn"
                    onclick="confirmDel(<?= $ex['expense_id'] ?>, '<?= htmlspecialchars(addslashes($ex['expense_title'])) ?>')"
                    title="Delete expense">🗑️</button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Table footer total -->
        <div style="padding:13px 18px;border-top:1px solid var(--border);background:rgba(247,245,255,.5);display:flex;justify-content:space-between;align-items:center">
          <span style="font-family:var(--ff-b);font-size:12px;color:var(--muted)"><?= count($expenses) ?> expense<?= count($expenses)!=1?'s':'' ?> shown</span>
          <span style="font-family:var(--ff-d);font-size:1.3rem;font-weight:300;color:var(--violet)">
            Total: ₹<?= number_format(array_sum(array_column($expenses,'amount')), 0) ?>
          </span>
        </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ══ RIGHT COLUMN ══ -->
    <div>

      <!-- Overall Budget Ring -->
      <div class="ex-card">
        <div class="ex-card-head">
          <div class="ex-card-title"><span class="dot"></span>Overall <em>Budget</em></div>
        </div>
        <?php
          $r=48; $circ=round(2*M_PI*$r,2); $dash=round($circ*($overall_pct/100),2);
          $rstroke = $overall_pct>=90?'stroke:#ef4444':($overall_pct>=70?'stroke:#f59e0b':'stroke:url(#exRg)');
        ?>
        <div class="ex-budget-body">
          <div class="ex-ring-wrap">
            <svg width="110" height="110" viewBox="0 0 110 110" style="flex-shrink:0">
              <defs>
                <linearGradient id="exRg" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0%" stop-color="#1a1a6e"/><stop offset="100%" stop-color="#6a0dad"/>
                </linearGradient>
              </defs>
              <circle fill="none" stroke="rgba(106,13,173,.1)" stroke-width="10" cx="55" cy="55" r="<?= $r ?>"/>
              <circle fill="none" stroke-width="10" stroke-linecap="round"
                style="<?= $rstroke ?>"
                cx="55" cy="55" r="<?= $r ?>"
                stroke-dasharray="<?= $dash ?> <?= $circ ?>"
                stroke-dashoffset="<?= round($circ/4,2) ?>"
                transform="rotate(-90 55 55)"/>
            </svg>
            <div class="ex-ring-label">
              <div class="pct"><?= $overall_pct ?>%</div>
              <div class="sub">Used</div>
            </div>
          </div>
          <div class="ex-brow">
            <span class="bl"><span style="background:var(--navy)"></span>Total Budget</span>
            <span class="bv">₹<?= number_format($total_budget_all,0) ?></span>
          </div>
          <div class="ex-brow">
            <span class="bl"><span style="background:var(--violet)"></span>Used</span>
            <span class="bv">₹<?= number_format($used_budget_all,0) ?></span>
          </div>
          <div class="ex-brow">
            <span class="bl"><span style="background:#10b981"></span>Remaining</span>
            <span class="bv" style="color:<?= $remaining_all<0?'#dc2626':'#059669' ?>">
              <?= $remaining_all<0?'-':'' ?>₹<?= number_format(abs($remaining_all),0) ?>
            </span>
          </div>
        </div>
      </div>

      <!-- Category Breakdown -->
      <?php if(!empty($cat_breakdown)): ?>
      <div class="ex-card">
        <div class="ex-card-head">
          <div class="ex-card-title"><span class="dot"></span>Spending <em>By Category</em></div>
        </div>
        <?php
          $max_cat = max(array_column($cat_breakdown,'total'));
          $cat_icons2 = ['Venue'=>'🏛️','Catering'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷','Music'=>'🎵','Transport'=>'🚗','Clothing'=>'👗','Gifts'=>'🎁','Miscellaneous'=>'📦'];
        ?>
        <div class="ex-breakdown">
          <?php foreach($cat_breakdown as $cb):
            $pct2 = $max_cat > 0 ? round(($cb['total']/$max_cat)*100) : 0;
            $fill_cls = $pct2 >= 90 ? 'over' : ($pct2 >= 70 ? 'warn' : '');
          ?>
          <div class="ex-cat-row">
            <div class="ex-cat-ico-wrap"><?= $cat_icons2[$cb['category']] ?? '📦' ?></div>
            <div style="flex:1;min-width:0">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px">
                <span class="ex-cat-name"><?= htmlspecialchars($cb['category'] ?: 'Uncategorized') ?></span>
                <span class="ex-cat-amt">₹<?= number_format($cb['total'],0) ?></span>
              </div>
              <div class="ex-cat-bar-wrap">
                <div class="ex-cat-bar <?= $fill_cls ?>" style="width:<?= $pct2 ?>%"></div>
              </div>
              <div style="font-family:var(--ff-b);font-size:11px;color:var(--muted);margin-top:3px">
                <?= $cb['cnt'] ?> expense<?= $cb['cnt']!=1?'s':'' ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Per-event budget cards -->
      <div class="ex-card">
        <div class="ex-card-head">
          <div class="ex-card-title"><span class="dot"></span>Budget <em>Per Event</em></div>
        </div>
        <div class="ex-ev-budgets">
          <?php if(empty($events_with_budget)): ?>
            <div class="ex-empty"><div class="ico">🎪</div><p>No events found.</p></div>
          <?php else: ?>
          <?php foreach($events_with_budget as $ev):
            if(!$ev['budget_id']) continue;
            $epct = $ev['budget_pct'];
            $erem = $ev['remaining'];
            $efill= $epct>=90?'over':($epct>=70?'warn':'');
          ?>
          <a href="expenses.php?event_id=<?= $ev['event_id'] ?>"
             class="ex-ev-bcard <?= $filter_event==$ev['event_id']?'active':'' ?>">
            <div class="ex-ev-bcard-top">
              <div>
                <div class="ex-ev-bcard-name"><?= htmlspecialchars($ev['category_name']) ?></div>
                <div class="ex-ev-bcard-loc">📍 <?= htmlspecialchars($ev['location']) ?></div>
              </div>
              <span style="font-family:var(--ff-b);font-size:12px;font-weight:700;color:<?= $epct>=90?'#dc2626':($epct>=70?'#b45309':'var(--violet)') ?>"><?= $epct ?>%</span>
            </div>
            <div class="ex-ev-mini-bar">
              <div class="ex-ev-mini-fill <?= $efill ?>" style="width:<?= $epct ?>%"></div>
            </div>
            <div class="ex-ev-bcard-meta">
              <span>Budget: <strong>₹<?= number_format($ev['total_budget'],0) ?></strong></span>
              <span><?= $erem<0?'Over: ':'Left: ' ?><strong style="color:<?= $erem<0?'#dc2626':'#059669' ?>">₹<?= number_format(abs($erem),0) ?></strong></span>
            </div>
          </a>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ── DELETE CONFIRM MODAL ── -->
<div id="delModal" style="display:none;position:fixed;inset:0;background:rgba(13,11,26,.6);z-index:1000;align-items:center;justify-content:center;backdrop-filter:blur(4px)">
  <div style="background:#fff;border-radius:14px;padding:36px 40px;max-width:380px;width:90%;text-align:center;box-shadow:0 24px 60px rgba(13,11,26,.2);animation:mIn .3s cubic-bezier(.16,1,.3,1)">
    <div style="font-size:42px;margin-bottom:12px">🗑️</div>
    <div style="font-family:var(--ff-d);font-size:1.5rem;font-weight:300;color:var(--ink);margin-bottom:8px">
      Delete <em id="delName" style="font-style:italic;color:var(--violet)">expense</em>?
    </div>
    <div style="font-family:var(--ff-b);font-size:13px;color:var(--muted);line-height:1.7;margin-bottom:24px">
      This expense will be deleted and your budget will be updated automatically.
    </div>
    <div style="display:flex;gap:10px;justify-content:center">
      <button onclick="closeDelModal()"
        style="font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px 22px;border-radius:8px;background:transparent;border:1px solid var(--border);color:var(--muted);cursor:pointer">
        Keep It
      </button>
      <a id="delLink" href="#"
        style="font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px 22px;border-radius:8px;background:#ef4444;border:none;color:#fff;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:all .2s">
        🗑️ Delete
      </a>
    </div>
  </div>
</div>
<style>
@keyframes mIn { from{opacity:0;transform:scale(.93)} to{opacity:1;transform:none} }
</style>

<script>
function confirmDel(id, title) {
  document.getElementById('delName').textContent = title;
  document.getElementById('delLink').href = 'expenses.php?delete=' + id + '<?= $event_id?"&event_id=$event_id":'' ?>';
  const m = document.getElementById('delModal');
  m.style.display = 'flex'; document.body.style.overflow = 'hidden';
}
function closeDelModal() {
  document.getElementById('delModal').style.display = 'none';
  document.body.style.overflow = '';
}
document.getElementById('delModal').addEventListener('click', function(e){
  if(e.target===this) closeDelModal();
});
document.addEventListener('keydown', e => { if(e.key==='Escape') closeDelModal(); });
</script>

<?php require_once '../includes/footer.php'; ?>
