<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'payments';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

if (isset($_GET['status'], $_GET['id']) && is_numeric($_GET['id'])) {
    $allowed = ['Paid','Unpaid'];
    if (in_array($_GET['status'], $allowed)) {
        $pdo->prepare("UPDATE payments SET payment_status=? WHERE payment_id=?")->execute([$_GET['status'], $_GET['id']]);
    }
    header("Location: manage_payments.php?msg=updated"); exit;
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM payments WHERE payment_id=?")->execute([$_GET['delete']]);
    header("Location: manage_payments.php?msg=deleted"); exit;
}

$filter = $_GET['f'] ?? 'all';
$page   = max(1,intval($_GET['p']??1));
$limit  = 15; $offset = ($page-1)*$limit;

$where = "WHERE 1=1"; $params = [];
if ($filter !== 'all') { $where .= " AND p.payment_status=?"; $params[] = $filter; }

$total_q = $pdo->prepare("SELECT COUNT(*) FROM payments p JOIN bookings b ON p.booking_id=b.booking_id $where");
$total_q->execute($params); $total = $total_q->fetchColumn(); $pages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT p.*, b.booking_date, b.booking_status, b.notes as booking_notes,
           e.event_name,
           u.full_name as user_name, u.email as user_email,
           sp.service_type, sp_u.full_name as provider_name
    FROM payments p
    JOIN bookings b ON p.booking_id=b.booking_id
    JOIN events e ON b.event_id=e.event_id
    JOIN users u ON e.user_id=u.user_id
    JOIN service_providers sp ON b.provider_id=sp.provider_id
    JOIN users sp_u ON sp.user_id=sp_u.user_id
    $where
    ORDER BY p.payment_date DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$s_total  = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$s_paid   = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status='Paid'")->fetchColumn();
$s_unpaid = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status='Unpaid'")->fetchColumn();
$s_rev    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='Paid'")->fetchColumn();
$s_pend   = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='Unpaid'")->fetchColumn();

$msg_map = ['updated'=>'Payment status updated!','deleted'=>'Payment deleted.'];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Payments — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:22px;}
@media(max-width:1300px){.stat-row{grid-template-columns:repeat(3,1fr);}}
</style>
</head><body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>
<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Payments</div><div class="ev-topbar-sub">Track and manage all payment records</div></div>
    <div class="ev-topbar-actions"><a href="logout.php" class="ev-topbar-logout">Logout</a><div class="ev-topbar-userbox"><div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div><span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span></div></div>
  </div>
  <div class="ev-content">
    <div class="stat-row">
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_total ?></span><div class="ev-stat-lbl">Total</div></div>
      <div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_paid ?></span><div class="ev-stat-lbl">Paid</div></div>
      <div class="ev-stat-card" style="--c:#f59e0b"><span class="ev-stat-num"><?= $s_unpaid ?></span><div class="ev-stat-lbl">Unpaid</div></div>
      <div class="ev-stat-card" style="--c:#E8A838"><span class="ev-stat-num" style="font-size:1.4rem">₹<?= number_format($s_rev) ?></span><div class="ev-stat-lbl">Collected</div></div>
      <div class="ev-stat-card" style="--c:#f87171"><span class="ev-stat-num" style="font-size:1.4rem">₹<?= number_format($s_pend) ?></span><div class="ev-stat-lbl">Pending</div></div>
    </div>

    <div class="ev-toolbar" style="margin-bottom:20px">
      <a href="?f=all" class="ev-filter <?= $filter==='all'?'on':'' ?>">All</a>
      <a href="?f=Paid" class="ev-filter <?= $filter==='Paid'?'on':'' ?>">Paid</a>
      <a href="?f=Unpaid" class="ev-filter <?= $filter==='Unpaid'?'on':'' ?>">Unpaid</a>
    </div>

    <div class="ev-table-card">
      <div class="ev-table-head"><h3>Payments <span>(<?= $total ?> records)</span></h3></div>
      <table class="ev-table">
        <thead><tr><th>#</th><th>Event</th><th>User</th><th>Provider</th><th>Service</th><th>Amount</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($payments as $p): ?>
          <tr>
            <td style="color:#b0adca;font-size:11px">#<?= $p['payment_id'] ?></td>
            <td style="font-weight:500;color:var(--ev-ink)"><?= htmlspecialchars($p['event_name']) ?></td>
            <td>
              <div style="font-size:13px"><?= htmlspecialchars($p['user_name']) ?></div>
              <div style="font-size:11px;color:#a09db8"><?= htmlspecialchars($p['user_email']) ?></div>
            </td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($p['provider_name']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($p['service_type']) ?></td>
            <td style="color:var(--ev-gold);font-size:13px;font-weight:500">₹<?= number_format($p['amount']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
            <td>
              <form method="GET" style="display:inline">
                <input type="hidden" name="id" value="<?= $p['payment_id'] ?>">
                <select name="status" class="ev-select" onchange="this.form.submit()" style="font-size:11px;padding:5px 8px">
                  <option value="Unpaid" <?= $p['payment_status']==='Unpaid'?'selected':'' ?>>⏳ Unpaid</option>
                  <option value="Paid"   <?= $p['payment_status']==='Paid'?'selected':'' ?>>✅ Paid</option>
                </select>
              </form>
            </td>
            <td><a href="?delete=<?= $p['payment_id'] ?>" onclick="return confirm('Delete payment record?')" class="act del">🗑️</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($payments)): ?><tr><td colspan="9" class="ev-table-empty">No payments found</td></tr><?php endif; ?>
        </tbody>
      </table>
      <?php if($pages > 1): ?>
      <div class="ev-pagi">
        <div class="ev-pagi-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$total) ?> of <?= $total ?></div>
        <div class="ev-pagi-btns">
          <a href="?p=<?=$page-1?>&f=<?=$filter?>" class="pg <?=$page<=1?'off':''?>">← Prev</a>
          <?php for($i=1;$i<=$pages;$i++): ?><a href="?p=<?=$i?>&f=<?=$filter?>" class="pg <?=$i===$page?'on':''?>"><?=$i?></a><?php endfor; ?>
          <a href="?p=<?=$page+1?>&f=<?=$filter?>" class="pg <?=$page>=$pages?'off':''?>">Next →</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body></html>
