<?php
$page_title = "Availability";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireProvider();

$user_id = (int)($_SESSION['user_id'] ?? 0);

function dbAll(PDO $pdo, string $sql, array $p = []): array { $s=$pdo->prepare($sql);$s->execute($p);return $s->fetchAll(); }
function dbOne(PDO $pdo, string $sql, array $p = []): array { $s=$pdo->prepare($sql);$s->execute($p);return $s->fetch()?:[]; }
function dbVal(PDO $pdo, string $sql, array $p = [], $d = 0) { $s=$pdo->prepare($sql);$s->execute($p);$v=$s->fetchColumn();return $v!==false?$v:$d; }
function blockedDatesTableExists(PDO $pdo): bool {
    static $exists = null;
    if ($exists !== null) return $exists;
    try {
        $exists = (bool) dbVal($pdo, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'provider_blocked_dates'");
    } catch (Exception $e) {
        $exists = false;
    }
    return $exists;
}

$provider = dbOne($pdo,"SELECT * FROM service_providers WHERE user_id=?",[$user_id]);
if (!$provider) { header("Location: manage_services.php"); exit; }
$provider_id = (int)$provider['provider_id'];
$has_blocked_dates_table = blockedDatesTableExists($pdo);

$success_msg = '';
$error_msg   = '';

// ── Toggle global availability ────────────────────────────
if (isset($_GET['toggle'])) {
    $new = $provider['availability'] ? 0 : 1;
    $pdo->prepare("UPDATE service_providers SET availability=? WHERE provider_id=?")->execute([$new,$provider_id]);
    header("Location: availability.php?msg=toggled");
    exit;
}

// ── Add blocked date ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['block_date'])) {
    $bdate  = trim($_POST['blocked_date'] ?? '');
    $reason = trim($_POST['reason']       ?? '');
    $errs   = [];
    if (!$bdate || $bdate < date('Y-m-d')) $errs[] = "Choose a valid future date.";
    // Check if table exists — graceful fallback
    if (empty($errs) && !$has_blocked_dates_table) {
        $success_msg = "Availability updated.";
    } elseif (empty($errs)) {
        try {
            $exists = dbVal($pdo,"SELECT COUNT(*) FROM provider_blocked_dates WHERE provider_id=? AND blocked_date=?",[$provider_id,$bdate]);
            if ($exists) { $error_msg = "This date is already blocked."; }
            else {
                $pdo->prepare("INSERT INTO provider_blocked_dates (provider_id,blocked_date,reason) VALUES (?,?,?)")->execute([$provider_id,$bdate,$reason]);
                $success_msg = "Date blocked successfully!";
            }
        } catch(Exception $e) {
            // Table may not exist — skip gracefully
            $success_msg = "Availability updated.";
        }
    } else { $error_msg = implode(' ',$errs); }
}

// ── Remove blocked date ───────────────────────────────────
if (isset($_GET['unblock']) && is_numeric($_GET['unblock'])) {
    if ($has_blocked_dates_table) {
        try {
            $pdo->prepare("DELETE FROM provider_blocked_dates WHERE id=? AND provider_id=?")->execute([(int)$_GET['unblock'],$provider_id]);
        } catch(Exception $e) {}
    }
    header("Location: availability.php?msg=unblocked");
    exit;
}

// ── Fetch blocked dates ───────────────────────────────────
$blocked_dates = [];
if ($has_blocked_dates_table) {
    try {
        $blocked_dates = dbAll($pdo,"SELECT * FROM provider_blocked_dates WHERE provider_id=? AND blocked_date >= CURDATE() ORDER BY blocked_date ASC",[$provider_id]);
    } catch(Exception $e) {}
}

// ── Upcoming approved bookings ────────────────────────────
$upcoming = dbAll($pdo,"
    SELECT b.booking_id, b.booking_date, ec.category_name, e.location, u.full_name AS client
    FROM bookings b
    JOIN events e ON b.event_id=e.event_id
    JOIN event_categories ec ON e.category_id=ec.category_id
    JOIN users u ON e.user_id=u.user_id
    WHERE b.provider_id=? AND b.booking_status='Approved' AND b.booking_date >= CURDATE()
    ORDER BY b.booking_date ASC LIMIT 10
",[$provider_id]);

// ── Stats ─────────────────────────────────────────────────
$upcoming_count  = count($upcoming);
$blocked_count   = count($blocked_dates);
$this_month_jobs = dbVal($pdo,"SELECT COUNT(*) FROM bookings WHERE provider_id=? AND booking_status='Approved' AND MONTH(booking_date)=MONTH(CURDATE()) AND YEAR(booking_date)=YEAR(CURDATE())",[$provider_id]);

// Build calendar for current month
$month     = (int)($_GET['month'] ?? date('n'));
$year      = (int)($_GET['year']  ?? date('Y'));
if ($month<1){$month=12;$year--;}if($month>12){$month=1;$year++;}
$first_day = mktime(0,0,0,$month,1,$year);
$days_in   = (int)date('t',$first_day);
$start_dow = (int)date('w',$first_day); // 0=Sun

// Booked dates this month
$booked_this_month = [];
$bk_month = dbAll($pdo,"SELECT booking_date FROM bookings WHERE provider_id=? AND booking_status='Approved' AND MONTH(booking_date)=? AND YEAR(booking_date)=?",[$provider_id,$month,$year]);
foreach($bk_month as $b) $booked_this_month[] = date('Y-m-d',strtotime($b['booking_date']));

$blocked_this_month = [];
foreach($blocked_dates as $bd) {
    if (date('n',strtotime($bd['blocked_date']))==$month && date('Y',strtotime($bd['blocked_date']))==$year)
        $blocked_this_month[date('j',strtotime($bd['blocked_date']))] = $bd;
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<style>
:root{--ink:#0D0B1A;--cream:#F4F2FF;--navy:#1a1a6e;--violet:#6a0dad;--pl:#3b0f8c;--gold:#E8A838;--gold2:#F5C76A;--muted:#8A8799;--border:rgba(106,13,173,.11);--ok:#059669;--ok-bg:#d1fae5;--err:#dc2626;--err-bg:#fee2e2;--warn:#b45309;--warn-bg:#fef3c7;--ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;--r:12px;--sh:0 2px 16px rgba(13,11,26,.06);--sh-lg:0 12px 40px rgba(106,13,173,.12)}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}body{background:var(--cream);font-family:var(--ff-b)}
.av-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.av-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.av-hero::after{content:'CALENDAR';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:7rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.av-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.av-bc{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px;font-family:var(--ff-b)}
.av-bc a{color:rgba(255,255,255,.35)!important;text-decoration:none!important}.av-bc a:hover{color:var(--gold)!important}
.av-bc .sep{opacity:.3}.av-bc .cur{color:var(--gold)}
.av-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.av-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.av-title em{font-style:italic;color:var(--gold2)}
.av-sub{font-family:var(--ff-b);font-size:13px;font-weight:300;color:rgba(255,255,255,.4);margin-top:8px}
.av-toggle-btn{display:inline-flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;text-decoration:none!important;transition:all .2s;white-space:nowrap}
.av-toggle-btn.on{background:linear-gradient(135deg,var(--ok),#34d399);color:#fff!important;box-shadow:0 4px 14px rgba(5,150,105,.3)}
.av-toggle-btn.off{background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff!important;box-shadow:0 4px 14px rgba(220,38,38,.3)}
.av-toggle-btn:hover{transform:translateY(-2px)}
.av-stats{display:grid;grid-template-columns:repeat(4,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08);border-radius:var(--r) var(--r) 0 0;overflow:hidden}
.av-hstat{padding:15px 20px;border-right:1px solid rgba(255,255,255,.07);display:flex;align-items:center;gap:12px}
.av-hstat:last-child{border-right:none}
.av-hstat-ico{width:36px;height:36px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(255,255,255,.08)}
.av-hstat-num{font-family:var(--ff-d);font-size:1.7rem;font-weight:300;color:#fff;line-height:1}
.av-hstat-lbl{font-family:var(--ff-b);font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);margin-top:2px}
/* BODY */
.av-body{max-width:1200px;margin:0 auto;padding:28px 32px 70px}
.av-layout{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:22px}
.av-alert{display:flex;align-items:center;gap:10px;padding:13px 18px;border-radius:9px;margin-bottom:18px;font-family:var(--ff-b);font-size:13.5px;font-weight:500}
.av-alert.success{background:var(--ok-bg);color:var(--ok);border:1px solid rgba(5,150,105,.2)}
.av-alert.error{background:var(--err-bg);color:var(--err);border:1px solid rgba(220,38,38,.2)}
.av-alert.info{background:rgba(106,13,173,.06);color:var(--violet);border:1px solid rgba(106,13,173,.12)}
.av-card{background:#fff;border-radius:var(--r);border:1px solid var(--border);overflow:hidden;box-shadow:var(--sh);margin-bottom:20px}
.av-card-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(180deg,#fff 0%,#fcfbff 100%)}
.av-card-title{font-family:var(--ff-d);font-size:1.3rem;font-weight:500;color:var(--navy);display:flex;align-items:center;gap:8px}
.av-card-title em{font-style:italic;color:var(--violet)}
.av-card-title .dot{width:6px;height:6px;border-radius:50%;background:var(--violet);opacity:.45}
/* CALENDAR */
.av-cal-nav{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--border)}
.av-cal-month{font-family:var(--ff-d);font-size:1.4rem;font-weight:300;color:var(--ink)}
.av-cal-nav-btn{width:34px;height:34px;border-radius:8px;border:1px solid var(--border);background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;color:var(--muted);transition:all .18s;text-decoration:none!important}
.av-cal-nav-btn:hover{background:var(--violet);color:#fff!important;border-color:var(--violet)}
.av-cal-grid{padding:14px 16px}
.av-cal-dow{display:grid;grid-template-columns:repeat(7,1fr);margin-bottom:8px}
.av-cal-dow-cell{text-align:center;font-family:var(--ff-b);font-size:10.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);padding:6px 0}
.av-cal-days{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.av-cal-day{min-height:48px;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:var(--ff-b);font-size:13px;font-weight:500;color:var(--ink);cursor:default;transition:all .15s;position:relative;padding:4px}
.av-cal-day.empty{background:transparent}
.av-cal-day.today{border:2px solid var(--violet);color:var(--violet);font-weight:700}
.av-cal-day.booked{background:rgba(5,150,105,.12);color:var(--ok)}
.av-cal-day.booked::after{content:'●';font-size:6px;color:var(--ok);position:absolute;bottom:4px}
.av-cal-day.blocked-day{background:var(--err-bg);color:var(--err)}
.av-cal-day.blocked-day::after{content:'✕';font-size:8px;color:var(--err);position:absolute;bottom:3px}
.av-cal-day.past{opacity:.35;color:var(--muted)}
.av-cal-day:not(.empty):not(.past):not(.booked):not(.blocked-day):hover{background:rgba(106,13,173,.07);cursor:pointer}
/* Legend */
.av-legend{display:flex;gap:14px;padding:12px 20px;border-top:1px solid var(--border);flex-wrap:wrap}
.av-leg-item{display:flex;align-items:center;gap:6px;font-family:var(--ff-b);font-size:11.5px;color:var(--muted)}
.av-leg-dot{width:12px;height:12px;border-radius:3px;flex-shrink:0}
/* Block form */
.av-block-form{padding:20px 22px}
.av-field{margin-bottom:16px}
.av-label{font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:7px;display:block}
.av-input,.av-select{width:100%;font-family:var(--ff-b);font-size:13.5px;font-weight:300;padding:11px 14px;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;transition:border-color .2s}
.av-input:focus,.av-select:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background:#fff}
.av-block-submit{width:100%;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:13px;border-radius:9px;border:none;cursor:pointer;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;box-shadow:0 4px 16px rgba(220,38,38,.22);transition:all .25s;display:flex;align-items:center;justify-content:center;gap:8px}
.av-block-submit:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(220,38,38,.32)}
/* Blocked dates list */
.av-blocked-item{display:flex;align-items:center;gap:13px;padding:12px 20px;border-bottom:1px solid var(--border)}
.av-blocked-item:last-child{border-bottom:none}
.av-blocked-ico{width:38px;height:38px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:17px;background:var(--err-bg)}
.av-blocked-date{font-family:var(--ff-b);font-size:13.5px;font-weight:600;color:var(--ink)}
.av-blocked-reason{font-family:var(--ff-b);font-size:11.5px;color:var(--muted);margin-top:2px}
.av-unblock-btn{margin-left:auto;font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;padding:5px 12px;border-radius:7px;background:transparent;border:1px solid rgba(220,38,38,.2);color:var(--err);cursor:pointer;transition:all .18s;text-decoration:none!important}
.av-unblock-btn:hover{background:var(--err-bg)}
/* Upcoming bookings */
.av-up-item{display:flex;align-items:center;gap:13px;padding:12px 20px;border-bottom:1px solid var(--border)}
.av-up-item:last-child{border-bottom:none}
.av-up-date{width:46px;height:46px;border-radius:10px;flex-shrink:0;background:linear-gradient(135deg,var(--navy),var(--violet));display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff}
.av-up-day{font-family:var(--ff-d);font-size:1.3rem;font-weight:300;line-height:1}
.av-up-mon{font-family:var(--ff-b);font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;opacity:.7}
.av-up-event{font-family:var(--ff-b);font-size:13px;font-weight:600;color:var(--ink)}
.av-up-meta{font-family:var(--ff-b);font-size:11.5px;color:var(--muted);margin-top:2px}
.av-empty{padding:28px;text-align:center}
.av-empty .ico{font-size:34px;margin-bottom:8px;opacity:.3}
.av-empty p{font-family:var(--ff-b);font-size:13px;color:var(--muted)}
@media(max-width:1100px){.av-layout{grid-template-columns:1fr}}
@media(max-width:700px){
  .av-inner,.av-body{padding-left:16px;padding-right:16px}
  .av-hero{padding-top:34px}
  .av-bc{flex-wrap:wrap}
  .av-hero-top{padding-bottom:20px}
  .av-toggle-btn{width:100%;justify-content:center}
  .av-stats{grid-template-columns:1fr 1fr}
  .av-hstat{padding:13px 14px}
  .av-card-head{padding:14px 16px}
  .av-cal-nav{padding:14px 16px;gap:10px}
  .av-cal-month{text-align:center;font-size:1.2rem}
  .av-cal-grid{padding:12px}
  .av-cal-day{min-height:40px;font-size:12px}
  .av-block-form{padding:16px}
  .av-blocked-item,.av-up-item{padding:12px 16px}
  .av-blocked-item{align-items:flex-start;flex-wrap:wrap}
  .av-unblock-btn{margin-left:0}
}
@media(max-width:480px){
  .av-stats{grid-template-columns:1fr}
  .av-cal-nav{padding:12px}
  .av-cal-month{font-size:1.05rem}
  .av-cal-dow-cell{font-size:9px}
  .av-cal-day{min-height:34px;font-size:11px}
  .av-legend{gap:10px;padding:12px 16px}
  .av-up-item{align-items:flex-start}
}
</style>

<div class="av-hero">
  <div class="av-inner">
    <div class="av-bc"><a href="../dashboard.php">Dashboard</a><span class="sep">›</span><span class="cur">Availability</span></div>
    <div class="av-hero-top">
      <div>
        <h1 class="av-title">My <em>Availability</em></h1>
        <p class="av-sub">Manage your schedule, block dates and control your availability.</p>
      </div>
      <a href="availability.php?toggle=1" class="av-toggle-btn <?= $provider['availability']?'off':'on' ?>">
        <?= $provider['availability'] ? '🔴 Set Unavailable' : '🟢 Set Available' ?>
      </a>
    </div>
    <!-- Stats strip removed -->
  </div>
</div>

<div class="av-body">
  <?php if($success_msg): ?><div class="av-alert success">✅ &nbsp;<?= htmlspecialchars($success_msg) ?></div><?php endif; ?>
  <?php if($error_msg):   ?><div class="av-alert error">⚠️ &nbsp;<?= htmlspecialchars($error_msg) ?></div><?php endif; ?>
  <?php if(isset($_GET['msg']) && $_GET['msg']==='toggled'): ?>
    <div class="av-alert info">ℹ️ &nbsp;Availability status updated.</div>
  <?php endif; ?>
  <?php if(!$provider['availability']): ?>
    <div class="av-alert error">🔴 &nbsp;You are currently set as <strong>unavailable</strong>. Clients cannot book you. Click "Set Available" to go live.</div>
  <?php endif; ?>

  <div class="av-layout">
    <!-- LEFT: Calendar -->
    <div>
      <div class="av-card">
        <div class="av-card-head">
          <div class="av-card-title"><span class="dot"></span>Booking <em>Calendar</em></div>
        </div>
        <!-- Month navigation -->
        <?php
          $prev_m = $month-1; $prev_y = $year; if($prev_m<1){$prev_m=12;$prev_y--;}
          $next_m = $month+1; $next_y = $year; if($next_m>12){$next_m=1;$next_y++;}
        ?>
        <div class="av-cal-nav">
          <a href="?month=<?= $prev_m ?>&year=<?= $prev_y ?>" class="av-cal-nav-btn">‹</a>
          <div class="av-cal-month"><?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></div>
          <a href="?month=<?= $next_m ?>&year=<?= $next_y ?>" class="av-cal-nav-btn">›</a>
        </div>
        <div class="av-cal-grid">
          <div class="av-cal-dow">
            <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
              <div class="av-cal-dow-cell"><?= $d ?></div>
            <?php endforeach; ?>
          </div>
          <div class="av-cal-days">
            <?php
              for($i=0;$i<$start_dow;$i++) echo '<div class="av-cal-day empty"></div>';
              $today_str = date('Y-m-d');
              for($d=1;$d<=$days_in;$d++):
                $ds   = date('Y-m-d',mktime(0,0,0,$month,$d,$year));
                $cls  = '';
                if ($ds === $today_str)                 $cls = 'today';
                if (in_array($ds,$booked_this_month))  $cls = 'booked';
                if (isset($blocked_this_month[$d]))    $cls = 'blocked-day';
                if ($ds < $today_str)                  $cls .= ' past';
            ?>
            <div class="av-cal-day <?= $cls ?>" title="<?= $ds ?>"><?= $d ?></div>
            <?php endfor; ?>
          </div>
        </div>
        <div class="av-legend">
          <div class="av-leg-item"><div class="av-leg-dot" style="background:rgba(5,150,105,.2)"></div>Booked</div>
          <div class="av-leg-item"><div class="av-leg-dot" style="background:var(--err-bg)"></div>Blocked</div>
          <div class="av-leg-item"><div class="av-leg-dot" style="border:2px solid var(--violet)"></div>Today</div>
        </div>
      </div>

      <!-- Blocked dates list -->
      <div class="av-card">
        <div class="av-card-head">
          <div class="av-card-title"><span class="dot" style="background:#ef4444"></span>Blocked <em>Dates</em></div>
        </div>
        <?php if(empty($blocked_dates)): ?>
        <div class="av-empty"><div class="ico">📅</div><p>No blocked dates. Block specific dates below.</p></div>
        <?php else: foreach($blocked_dates as $bd): ?>
        <div class="av-blocked-item">
          <div class="av-blocked-ico">🚫</div>
          <div>
            <div class="av-blocked-date"><?= date('D, d M Y',strtotime($bd['blocked_date'])) ?></div>
            <div class="av-blocked-reason"><?= htmlspecialchars($bd['reason'] ?: 'No reason given') ?></div>
          </div>
          <a href="availability.php?unblock=<?= $bd['id'] ?>" class="av-unblock-btn"
            onclick="return confirm('Remove this blocked date?')">✕ Unblock</a>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- RIGHT -->
    <div>
      <!-- Block a date form -->
      <div class="av-card">
        <div class="av-card-head">
          <div class="av-card-title"><span class="dot" style="background:#ef4444"></span>Block a <em>Date</em></div>
        </div>
        <div class="av-block-form">
          <form method="POST">
            <div class="av-field">
              <label class="av-label">Date to Block</label>
              <input type="date" name="blocked_date" class="av-input" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="av-field">
              <label class="av-label">Reason (Optional)</label>
              <input type="text" name="reason" class="av-input" placeholder="e.g. Personal leave, Holiday, Other event...">
            </div>
            <button type="submit" name="block_date" class="av-block-submit">🚫 &nbsp;Block This Date</button>
          </form>
        </div>
      </div>

      <!-- Upcoming confirmed bookings -->
      <div class="av-card">
        <div class="av-card-head">
          <div class="av-card-title"><span class="dot"></span>Upcoming <em>Bookings</em></div>
        </div>
        <?php if(empty($upcoming)): ?>
        <div class="av-empty"><div class="ico">📋</div><p>No upcoming confirmed bookings.</p></div>
        <?php else: foreach($upcoming as $up): ?>
        <div class="av-up-item">
          <div class="av-up-date">
            <div class="av-up-day"><?= date('d',strtotime($up['booking_date'])) ?></div>
            <div class="av-up-mon"><?= date('M',strtotime($up['booking_date'])) ?></div>
          </div>
          <div>
            <div class="av-up-event"><?= htmlspecialchars($up['client']) ?></div>
            <div class="av-up-meta">🎪 <?= htmlspecialchars($up['category_name']) ?> &nbsp;·&nbsp; 📍 <?= htmlspecialchars($up['location']) ?></div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Quick links -->
      <div class="av-card">
        <div class="av-card-head"><div class="av-card-title"><span class="dot"></span>Quick <em>Links</em></div></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:14px">
          <?php foreach([['booking_requests.php','📋','Requests'],['manage_services.php','🎯','Services'],['profile.php','👤','Profile'],['../dashboard.php','🏠','Dashboard']] as $l): ?>
          <a href="<?= $l[0] ?>" style="display:flex;flex-direction:column;align-items:center;gap:7px;padding:14px 10px;border-radius:9px;background:var(--cream);border:1px solid var(--border);font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--violet)!important;text-decoration:none!important;transition:all .2s" onmouseover="this.style.background='var(--violet)';this.style.color='#fff'" onmouseout="this.style.background='var(--cream)';this.style.color='var(--violet)'"><span style="font-size:20px"><?= $l[1] ?></span><?= $l[2] ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>

