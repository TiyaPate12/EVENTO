<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'events';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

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

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $pdo->beginTransaction();
        deleteEventCascade($pdo, (int)$_GET['delete']);
        $pdo->commit();
        header("Location: manage_events.php?msg=deleted"); exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: manage_events.php?msg=error"); exit;
    }
}

$search = trim($_GET['q'] ?? '');
$cat    = $_GET['cat'] ?? 'all';
$page   = max(1,intval($_GET['p']??1));
$limit  = 15; $offset = ($page-1)*$limit;

$where = "WHERE 1=1"; $params = [];
if ($search) {
    $where .= " AND (e.event_name LIKE ? OR u.full_name LIKE ? OR e.location LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($cat !== 'all') { $where .= " AND e.category_id=?"; $params[] = $cat; }

$total_q = $pdo->prepare("SELECT COUNT(*) FROM events e JOIN users u ON e.user_id=u.user_id $where");
$total_q->execute($params); $total = $total_q->fetchColumn(); $pages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT e.*, u.full_name as user_name, u.email as user_email, u.city as user_city,
           ec.category_name,
           (SELECT COUNT(*) FROM bookings b WHERE b.event_id=e.event_id) as booking_count,
           (SELECT total_budget FROM budgets bu WHERE bu.event_id=e.event_id LIMIT 1) as total_budget,
           (SELECT used_budget FROM budgets bu WHERE bu.event_id=e.event_id LIMIT 1) as used_budget
    FROM events e
    JOIN users u ON e.user_id=u.user_id
    JOIN event_categories ec ON e.category_id=ec.category_id
    $where
    ORDER BY e.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("SELECT * FROM event_categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);

$s_total    = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$s_upcoming = $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= CURDATE()")->fetchColumn();
$s_past     = $pdo->query("SELECT COUNT(*) FROM events WHERE event_date < CURDATE()")->fetchColumn();

$msg_map = [
    'deleted' => 'Event deleted.',
    'error' => 'Unable to delete the event right now.'
];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';

$cat_icons = ['Wedding'=>'💍','Birthday'=>'🎂','Corporate'=>'💼','Anniversary'=>'🥂','Concert'=>'🎵','Festival'=>'🎊'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Events — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:22px; }
.ev-prog { height:4px; background:var(--ev-border); border-radius:10px; overflow:hidden; margin-top:4px; }
.ev-prog-fill { height:100%; border-radius:10px; background:linear-gradient(90deg,#1a1a6e,#6a0dad); }
.ev-prog-fill.warn { background:linear-gradient(90deg,#f59e0b,#E8A838); }
.ev-prog-fill.over { background:linear-gradient(90deg,#f87171,#ef4444); }
</style>
</head>
<body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>

<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Events</div><div class="ev-topbar-sub">All events created by users</div></div>
    <div class="ev-topbar-actions">
      <a href="logout.php" class="ev-topbar-logout">Logout</a>
      <div class="ev-topbar-userbox">
        <div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div>
        <span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span>
      </div>
    </div>
  </div>

  <div class="ev-content">
    <div class="stat-row">
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_total ?></span><div class="ev-stat-lbl">Total Events</div></div>
      <div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_upcoming ?></span><div class="ev-stat-lbl">Upcoming</div></div>
      <div class="ev-stat-card" style="--c:#818cf8"><span class="ev-stat-num"><?= $s_past ?></span><div class="ev-stat-lbl">Past Events</div></div>
    </div>

    <form method="GET" class="ev-toolbar">
      <input type="text" name="q" class="ev-search" placeholder="Search event name, user, location..." value="<?= htmlspecialchars($search) ?>">
      <select name="cat" class="ev-select" onchange="this.form.submit()">
        <option value="all" <?= $cat==='all'?'selected':'' ?>>All Categories</option>
        <?php foreach($categories as $c): ?>
        <option value="<?= $c['category_id'] ?>" <?= $cat==$c['category_id']?'selected':'' ?>><?= htmlspecialchars($c['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="ev-btn-gold">Search</button>
    </form>

    <div class="ev-table-card">
      <div class="ev-table-head"><h3>Events <span>(<?= $total ?> found)</span></h3></div>
      <table class="ev-table">
        <thead>
          <tr><th>#</th><th>Event</th><th>User</th><th>Category</th><th>Date</th><th>Guests</th><th>Budget</th><th>Bookings</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach($events as $e):
            $icon = $cat_icons[$e['category_name']] ?? '🎪';
            $budget_pct = ($e['total_budget'] && $e['total_budget'] > 0) ? min(100, round($e['used_budget']/$e['total_budget']*100)) : 0;
            $prog_cls = $budget_pct >= 90 ? 'over' : ($budget_pct >= 70 ? 'warn' : '');
            $is_past = strtotime($e['event_date']) < time();
          ?>
          <tr>
            <td style="color:#b0adca;font-size:11px"><?= $e['event_id'] ?></td>
            <td>
              <div style="font-weight:500;color:var(--ev-ink)"><?= $icon ?> <?= htmlspecialchars($e['event_name']) ?></div>
              <div style="font-size:11px;color:#a09db8">📍 <?= htmlspecialchars($e['location']) ?></div>
              <?php if($e['notes']): ?><div style="font-size:10.5px;color:#b0adca">📝 <?= htmlspecialchars($e['notes']) ?></div><?php endif; ?>
            </td>
            <td>
              <div style="font-size:13px"><?= htmlspecialchars($e['user_name']) ?></div>
              <div style="font-size:11px;color:#a09db8"><?= htmlspecialchars($e['user_city']) ?></div>
            </td>
            <td><span style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($e['category_name']) ?></span></td>
            <td>
              <div style="font-size:12px;color:<?= $is_past?'#c0392b':'#047857' ?>"><?= date('d M Y', strtotime($e['event_date'])) ?></div>
              <div style="font-size:10px;color:#b0adca"><?= $is_past ? 'Past' : 'Upcoming' ?></div>
            </td>
            <td style="font-size:13px;text-align:center"><?= $e['guests'] ?? '—' ?></td>
            <td style="min-width:120px">
              <?php if($e['total_budget']): ?>
              <div style="font-size:11.5px;color:var(--ev-gold)">₹<?= number_format($e['used_budget']) ?> / ₹<?= number_format($e['total_budget']) ?></div>
              <div class="ev-prog"><div class="ev-prog-fill <?= $prog_cls ?>" style="width:<?= $budget_pct ?>%"></div></div>
              <?php else: ?><span style="color:#c0bdd8;font-size:12px">—</span><?php endif; ?>
            </td>
            <td style="text-align:center">
              <?php if($e['booking_count'] > 0): ?>
              <span style="background:rgba(106,13,173,.08);border:1px solid rgba(106,13,173,.2);border-radius:20px;padding:3px 10px;font-size:11px;color:var(--ev-violet)"><?= $e['booking_count'] ?></span>
              <?php else: ?><span style="color:#c0bdd8;font-size:12px">0</span><?php endif; ?>
            </td>
            <td>
              <a href="?delete=<?= $e['event_id'] ?>"
                 onclick="return confirm('Delete event &quot;<?= htmlspecialchars(addslashes($e['event_name'])) ?>&quot; and all its bookings?')"
                 class="act del" title="Delete">🗑️</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($events)): ?><tr><td colspan="9" class="ev-table-empty">No events found</td></tr><?php endif; ?>
        </tbody>
      </table>
      <?php if($pages > 1): ?>
      <div class="ev-pagi">
        <div class="ev-pagi-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$total) ?> of <?= $total ?></div>
        <div class="ev-pagi-btns">
          <a href="?p=<?=$page-1?>&q=<?=urlencode($search)?>&cat=<?=$cat?>" class="pg <?=$page<=1?'off':''?>">← Prev</a>
          <?php for($i=1;$i<=$pages;$i++): ?><a href="?p=<?=$i?>&q=<?=urlencode($search)?>&cat=<?=$cat?>" class="pg <?=$i===$page?'on':''?>"><?=$i?></a><?php endfor; ?>
          <a href="?p=<?=$page+1?>&q=<?=urlencode($search)?>&cat=<?=$cat?>" class="pg <?=$page>=$pages?'off':''?>">Next →</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
