<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'bookings';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// ── Status update ──
if (isset($_GET['status'], $_GET['id']) && is_numeric($_GET['id'])) {
    $allowed = ['Pending','Approved','Cancelled'];
    if (in_array($_GET['status'], $allowed)) {
        $pdo->prepare("UPDATE bookings SET booking_status=? WHERE booking_id=?")->execute([$_GET['status'], $_GET['id']]);
    }
    header("Location: manage_bookings.php?msg=updated"); exit;
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $pdo->beginTransaction();
        $bookingId = (int)$_GET['delete'];
        $pdo->prepare("DELETE FROM payments WHERE booking_id=?")->execute([$bookingId]);
        $pdo->prepare("DELETE FROM feedback WHERE booking_id=?")->execute([$bookingId]);
        $pdo->prepare("DELETE FROM bookings WHERE booking_id=?")->execute([$bookingId]);
        $pdo->commit();
        header("Location: manage_bookings.php?msg=deleted"); exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: manage_bookings.php?msg=error"); exit;
    }
}

// ── Filters ──
$search = trim($_GET['q'] ?? '');
$filter = $_GET['f'] ?? 'all';
$page   = max(1,intval($_GET['p']??1));
$limit  = 15; $offset = ($page-1)*$limit;

$where = "WHERE 1=1"; $params = [];
if ($search) {
    $where .= " AND (e.event_name LIKE ? OR u.full_name LIKE ? OR sp_u.full_name LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($filter !== 'all') { $where .= " AND b.booking_status=?"; $params[] = $filter; }

$total_q = $pdo->prepare("
    SELECT COUNT(*) FROM bookings b
    JOIN events e ON b.event_id=e.event_id
    JOIN users u ON e.user_id=u.user_id
    JOIN service_providers sp ON b.provider_id=sp.provider_id
    JOIN users sp_u ON sp.user_id=sp_u.user_id
    $where
");
$total_q->execute($params); $total = $total_q->fetchColumn(); $pages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT b.booking_id, b.booking_status, b.booking_date, b.amount, b.notes, b.created_at,
           e.event_name, e.location as event_location, e.guests,
           u.full_name as user_name, u.email as user_email, u.mobile as user_mobile,
           sp.service_type, sp.provider_id,
           sp_u.full_name as provider_name
    FROM bookings b
    JOIN events e ON b.event_id=e.event_id
    JOIN users u ON e.user_id=u.user_id
    JOIN service_providers sp ON b.provider_id=sp.provider_id
    JOIN users sp_u ON sp.user_id=sp_u.user_id
    $where
    ORDER BY b.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$s_all  = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$s_pend = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Pending'")->fetchColumn();
$s_appr = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Approved'")->fetchColumn();
$s_canc = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Cancelled'")->fetchColumn();
$s_rev  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM bookings WHERE booking_status='Approved'")->fetchColumn();

$msg_map = ['updated'=>'Booking status updated!','deleted'=>'Booking deleted.','error'=>'Unable to delete booking right now.'];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Bookings — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin-bottom:22px; }
.stat-link { text-decoration:none!important; }
@media(max-width:1300px){.stat-row{grid-template-columns:repeat(3,1fr);}}
@media(max-width:900px){.stat-row{grid-template-columns:repeat(2,1fr);}}
@media(max-width:560px){.stat-row{grid-template-columns:1fr;}}
</style>
</head>
<body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>

<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Bookings</div><div class="ev-topbar-sub">View and update all booking statuses</div></div>
    <div class="ev-topbar-actions">
      <a href="logout.php" class="ev-topbar-logout">Logout</a>
      <div class="ev-topbar-userbox">
        <div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div>
        <span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span>
      </div>
    </div>
  </div>

  <div class="ev-content">

    <!-- Stats -->
    <div class="stat-row">
      <a href="?f=all" class="stat-link"><div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_all ?></span><div class="ev-stat-lbl">Total</div></div></a>
      <a href="?f=Pending" class="stat-link"><div class="ev-stat-card" style="--c:#f59e0b"><span class="ev-stat-num"><?= $s_pend ?></span><div class="ev-stat-lbl">Pending</div></div></a>
      <a href="?f=Approved" class="stat-link"><div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_appr ?></span><div class="ev-stat-lbl">Approved</div></div></a>
      <a href="?f=Cancelled" class="stat-link"><div class="ev-stat-card" style="--c:#f87171"><span class="ev-stat-num"><?= $s_canc ?></span><div class="ev-stat-lbl">Cancelled</div></div></a>
      <div class="ev-stat-card" style="--c:#E8A838"><span class="ev-stat-num" style="font-size:1.6rem">₹<?= number_format($s_rev) ?></span><div class="ev-stat-lbl">Revenue</div></div>
    </div>

    <!-- Toolbar -->
    <form method="GET" class="ev-toolbar">
      <input type="text" name="q" class="ev-search" placeholder="Search by event name, user, provider..." value="<?= htmlspecialchars($search) ?>">
      <a href="?f=all" class="ev-filter <?= $filter==='all'?'on':'' ?>">All</a>
      <a href="?f=Pending" class="ev-filter <?= $filter==='Pending'?'on':'' ?>">Pending</a>
      <a href="?f=Approved" class="ev-filter <?= $filter==='Approved'?'on':'' ?>">Approved</a>
      <a href="?f=Cancelled" class="ev-filter <?= $filter==='Cancelled'?'on':'' ?>">Cancelled</a>
      <button type="submit" class="ev-btn-gold">Search</button>
    </form>

    <!-- Table -->
    <div class="ev-table-card">
      <div class="ev-table-head">
        <h3>Bookings <span>(<?= $total ?> found)</span></h3>
      </div>
      <div class="ev-table-wrap">
      <table class="ev-table">
        <thead>
          <tr>
            <th>#</th><th>Event</th><th>User</th><th>Provider</th>
            <th>Service</th><th>Amount</th><th>Date</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($bookings as $b): ?>
          <tr>
            <td style="color:#b0adca;font-size:11px">#<?= $b['booking_id'] ?></td>
            <td>
              <div style="font-weight:500;color:var(--ev-ink);font-size:13px"><?= htmlspecialchars($b['event_name']) ?></div>
              <div style="font-size:11px;color:#a09db8"><?= htmlspecialchars($b['event_location']) ?></div>
              <?php if($b['notes']): ?><div style="font-size:10.5px;color:#b0adca;margin-top:2px">📝 <?= htmlspecialchars($b['notes']) ?></div><?php endif; ?>
            </td>
            <td>
              <div style="font-size:13px;color:#3a3850"><?= htmlspecialchars($b['user_name']) ?></div>
              <div style="font-size:11px;color:#a09db8"><?= htmlspecialchars($b['user_mobile']) ?></div>
            </td>
            <td>
              <div style="font-size:13px;color:#3a3850"><?= htmlspecialchars($b['provider_name']) ?></div>
            </td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($b['service_type']) ?></td>
            <td style="color:var(--ev-gold);font-size:13px;font-weight:500">₹<?= number_format($b['amount']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
            <td>
              <!-- Quick status change -->
              <form method="GET" style="display:inline">
                <input type="hidden" name="id" value="<?= $b['booking_id'] ?>">
                <select name="status" class="ev-select" onchange="this.form.submit()" style="font-size:11px;padding:5px 8px">
                  <option value="Pending"   <?= $b['booking_status']==='Pending'?'selected':'' ?>>⏳ Pending</option>
                  <option value="Approved"  <?= $b['booking_status']==='Approved'?'selected':'' ?>>✅ Approved</option>
                  <option value="Cancelled" <?= $b['booking_status']==='Cancelled'?'selected':'' ?>>❌ Cancelled</option>
                </select>
              </form>
            </td>
            <td>
              <div class="acts">
                <a href="?delete=<?= $b['booking_id'] ?>"
                   onclick="return confirm('Delete booking #<?= $b['booking_id'] ?>?')"
                   class="act del" title="Delete">🗑️</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($bookings)): ?><tr><td colspan="9" class="ev-table-empty">No bookings found</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
      <?php if($pages > 1): ?>
      <div class="ev-pagi">
        <div class="ev-pagi-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$total) ?> of <?= $total ?></div>
        <div class="ev-pagi-btns">
          <a href="?p=<?=$page-1?>&q=<?=urlencode($search)?>&f=<?=$filter?>" class="pg <?=$page<=1?'off':''?>">← Prev</a>
          <?php for($i=1;$i<=$pages;$i++): ?><a href="?p=<?=$i?>&q=<?=urlencode($search)?>&f=<?=$filter?>" class="pg <?=$i===$page?'on':''?>"><?=$i?></a><?php endfor; ?>
          <a href="?p=<?=$page+1?>&q=<?=urlencode($search)?>&f=<?=$filter?>" class="pg <?=$page>=$pages?'off':''?>">Next →</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
