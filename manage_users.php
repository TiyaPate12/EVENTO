<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'users';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// ── DELETE ──
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    try {
        $pdo->beginTransaction();

        // ── STEP 1: Get provider_id if this user is a provider ──
        $prov = $pdo->prepare("SELECT provider_id FROM service_providers WHERE user_id=?");
        $prov->execute([$uid]);
        $provider_id = $prov->fetchColumn();

        // ── STEP 2: Clean up provider's bookings (both directions) ──
        if ($provider_id) {
            // payments → feedback → bookings where this user was the provider
            $pdo->prepare("DELETE FROM payments WHERE booking_id IN (SELECT booking_id FROM bookings WHERE provider_id=?)")->execute([$provider_id]);
            $pdo->prepare("DELETE FROM feedback WHERE booking_id IN (SELECT booking_id FROM bookings WHERE provider_id=?)")->execute([$provider_id]);
            $pdo->prepare("DELETE FROM feedback WHERE provider_id=?")->execute([$provider_id]);
            $pdo->prepare("DELETE FROM bookings WHERE provider_id=?")->execute([$provider_id]);
        }

        // ── STEP 3: Get all event_ids owned by this user ──
        $event_stmt = $pdo->prepare("SELECT event_id FROM events WHERE user_id=?");
        $event_stmt->execute([$uid]);
        $eids = $event_stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($eids)) {
            $in = implode(',', array_map('intval', $eids));

            // ── STEP 4: Delete payments linked to bookings of user's events ──
            $pdo->exec("DELETE FROM payments WHERE booking_id IN (SELECT booking_id FROM bookings WHERE event_id IN ($in))");

            // ── STEP 5: Delete feedback linked to bookings of user's events ──
            $pdo->exec("DELETE FROM feedback WHERE booking_id IN (SELECT booking_id FROM bookings WHERE event_id IN ($in))");

            // ── STEP 6: Delete bookings of user's events ──
            $pdo->exec("DELETE FROM bookings WHERE event_id IN ($in)");

            // ── STEP 7: Delete expenses → budgets of user's events ──
            $pdo->exec("DELETE FROM expenses WHERE budget_id IN (SELECT budget_id FROM budgets WHERE event_id IN ($in))");
            $pdo->exec("DELETE FROM budgets WHERE event_id IN ($in)");
        }

        // ── STEP 8: Delete feedback written by this user ──
        $pdo->prepare("DELETE FROM feedback WHERE user_id=?")->execute([$uid]);

        // ── STEP 9: Delete user's events ──
        $pdo->prepare("DELETE FROM events WHERE user_id=?")->execute([$uid]);

        // ── STEP 10: Delete service_provider profile ──
        $pdo->prepare("DELETE FROM service_providers WHERE user_id=?")->execute([$uid]);

        // ── STEP 11: Finally delete the user ──
        $pdo->prepare("DELETE FROM users WHERE user_id=?")->execute([$uid]);

        $pdo->commit();
        header("Location: manage_users.php?msg=deleted"); exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: manage_users.php?msg=error&err=" . urlencode($e->getMessage())); exit;
    }
}

// ── Search / filter / pagination ──
$search = trim($_GET['q'] ?? '');
$role   = $_GET['role'] ?? 'all';
$page   = max(1, intval($_GET['p'] ?? 1));
$limit  = 15; $offset = ($page-1)*$limit;

$where = "WHERE 1=1"; $params = [];
if ($search) {
    $where .= " AND (full_name LIKE ? OR email LIKE ? OR mobile LIKE ? OR city LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}
if ($role !== 'all') { $where .= " AND role=?"; $params[] = $role; }

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$total_stmt->execute($params); $total = $total_stmt->fetchColumn();
$pages = ceil($total / $limit);

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$s_total = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$s_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$s_provs = $pdo->query("SELECT COUNT(*) FROM users WHERE role='provider'")->fetchColumn();
$s_new   = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();

$msg_map = [
    'deleted' => 'User deleted successfully.',
    'error'   => 'Error: ' . htmlspecialchars($_GET['err'] ?? 'Something went wrong.')
];
$msg      = $msg_map[$_GET['msg'] ?? ''] ?? '';
$msg_type = ($_GET['msg'] ?? '') === 'error' ? '❌' : '✅';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Users — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:22px; }
</style>
</head>
<body>
<?php require_once '_sidebar.php'; ?>

<?php if($msg): ?>
<div class="ev-toast" id="t"><?= $msg_type ?> <?= $msg ?></div>
<script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script>
<?php endif; ?>

<div class="ev-main">
  <div class="ev-topbar">
    <div>
      <div class="ev-topbar-title">Manage Users</div>
      <div class="ev-topbar-sub">All registered users &amp; providers</div>
    </div>
    <div class="ev-topbar-actions">
      <a href="logout.php" class="ev-topbar-logout">Logout</a>
      <div class="ev-topbar-userbox">
        <div class="ev-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
        <span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span>
      </div>
    </div>
  </div>

  <div class="ev-content">

    <!-- Stats -->
    <div class="stat-row">
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_total ?></span><div class="ev-stat-lbl">Total</div></div>
      <div class="ev-stat-card" style="--c:#818cf8"><span class="ev-stat-num"><?= $s_users ?></span><div class="ev-stat-lbl">Users</div></div>
      <div class="ev-stat-card" style="--c:#E8A838"><span class="ev-stat-num"><?= $s_provs ?></span><div class="ev-stat-lbl">Providers</div></div>
      <div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_new ?></span><div class="ev-stat-lbl">New This Month</div></div>
    </div>

    <!-- Toolbar -->
    <form method="GET" class="ev-toolbar">
      <input type="text" name="q" class="ev-search" placeholder="Search name, email, mobile, city..." value="<?= htmlspecialchars($search) ?>">
      <a href="?role=all" class="ev-filter <?= $role==='all'?'on':'' ?>">All</a>
      <a href="?role=user" class="ev-filter <?= $role==='user'?'on':'' ?>">Users</a>
      <a href="?role=provider" class="ev-filter <?= $role==='provider'?'on':'' ?>">Providers</a>
      <button type="submit" class="ev-btn-gold">Search</button>
    </form>

    <!-- Table -->
    <div class="ev-table-card">
      <div class="ev-table-head">
        <h3>Users <span>(<?= $total ?> found)</span></h3>
      </div>
      <table class="ev-table">
        <thead>
          <tr>
            <th>#</th><th>Name</th><th>Mobile</th><th>City</th>
            <th>Role</th><th>Service Type</th><th>Joined</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($users as $u): ?>
          <tr>
            <td style="color:#b0adca;font-size:11px"><?= $u['user_id'] ?></td>
            <td>
              <div class="u-info">
                <div class="u-ava"><?= strtoupper(substr($u['full_name'] ?? '?', 0, 1)) ?></div>
                <div>
                  <div class="u-name"><?= htmlspecialchars($u['full_name'] ?? '') ?></div>
                  <div class="u-sub"><?= htmlspecialchars($u['email'] ?? '') ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($u['mobile'] ?? '—') ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($u['city'] ?? '—') ?></td>
            <td><span class="pill pill-<?= htmlspecialchars($u['role'] ?? '') ?>"><?= ucfirst($u['role'] ?? '') ?></span></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($u['service_type'] ?? '—') ?></td>
            <td style="font-size:11.5px;color:#a09db8"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <div class="acts">
                <a href="?delete=<?= $u['user_id'] ?>"
                   class="act del"
                   onclick="return confirm('Delete <?= htmlspecialchars(addslashes($u['full_name'] ?? ''), ENT_QUOTES) ?>? This will also remove their bookings and provider profile. This cannot be undone.')"
                   title="Delete">🗑️</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($users)): ?>
          <tr><td colspan="8" class="ev-table-empty">No users found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <?php if($pages > 1): ?>
      <div class="ev-pagi">
        <div class="ev-pagi-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit, $total) ?> of <?= $total ?></div>
        <div class="ev-pagi-btns">
          <a href="?p=<?=$page-1?>&q=<?=urlencode($search)?>&role=<?=$role?>" class="pg <?=$page<=1?'off':''?>">← Prev</a>
          <?php for($i=1;$i<=$pages;$i++): ?>
          <a href="?p=<?=$i?>&q=<?=urlencode($search)?>&role=<?=$role?>" class="pg <?=$i===$page?'on':''?>"><?=$i?></a>
          <?php endfor; ?>
          <a href="?p=<?=$page+1?>&q=<?=urlencode($search)?>&role=<?=$role?>" class="pg <?=$page>=$pages?'off':''?>">Next →</a>
        </div>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>
</body>
</html>
