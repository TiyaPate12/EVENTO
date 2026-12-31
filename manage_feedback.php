<?php
// manage_feedback.php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'feedback';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM feedback WHERE feedback_id=?")->execute([$_GET['delete']]);
    header("Location: manage_feedback.php?msg=deleted"); exit;
}

$feedback = $pdo->query("
    SELECT f.*, u.full_name as user_name,
           sp_u.full_name as provider_name, sp.service_type
    FROM feedback f
    JOIN users u ON f.user_id=u.user_id
    JOIN service_providers sp ON f.provider_id=sp.provider_id
    JOIN users sp_u ON sp.user_id=sp_u.user_id
    ORDER BY f.feedback_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

$s_total = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$s_avg   = $pdo->query("SELECT ROUND(AVG(rating),1) FROM feedback")->fetchColumn();
$s_five  = $pdo->query("SELECT COUNT(*) FROM feedback WHERE rating=5")->fetchColumn();

$msg = ($_GET['msg'] ?? '') === 'deleted' ? 'Feedback deleted.' : '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Feedback — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:22px;}
.stars{color:var(--ev-gold);letter-spacing:1px;}
</style>
</head><body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>
<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Feedback</div><div class="ev-topbar-sub">User reviews and ratings for providers</div></div>
    <div class="ev-topbar-actions"><a href="logout.php" class="ev-topbar-logout">Logout</a><div class="ev-topbar-userbox"><div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div><span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span></div></div>
  </div>
  <div class="ev-content">
    <div class="stat-row">
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_total ?></span><div class="ev-stat-lbl">Total Reviews</div></div>
      <div class="ev-stat-card" style="--c:#E8A838"><span class="ev-stat-num"><?= $s_avg ?: '—' ?></span><div class="ev-stat-lbl">Avg Rating</div></div>
      <div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_five ?></span><div class="ev-stat-lbl">5-Star Reviews</div></div>
    </div>
    <div class="ev-table-card">
      <div class="ev-table-head"><h3>All Feedback <span>(<?= count($feedback) ?>)</span></h3></div>
      <table class="ev-table">
        <thead><tr><th>#</th><th>User</th><th>Provider</th><th>Service</th><th>Rating</th><th>Comment</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($feedback as $f): $stars = intval($f['rating']); ?>
          <tr>
            <td style="color:#b0adca;font-size:11px"><?= $f['feedback_id'] ?></td>
            <td style="font-size:13px"><?= htmlspecialchars($f['user_name']) ?></td>
            <td style="font-size:13px"><?= htmlspecialchars($f['provider_name']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($f['service_type']) ?></td>
            <td><span class="stars"><?= str_repeat('★',$stars).str_repeat('☆',5-$stars) ?></span> <span style="font-size:11px;color:var(--ev-muted)"><?= $stars ?>/5</span></td>
            <td style="font-size:12.5px;color:#4a4860;max-width:200px"><?= htmlspecialchars($f['comments'] ?? '—') ?></td>
            <td style="font-size:11.5px;color:#a09db8"><?= date('d M Y', strtotime($f['feedback_date'])) ?></td>
            <td><a href="?delete=<?= $f['feedback_id'] ?>" onclick="return confirm('Delete this review?')" class="act del">🗑️</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($feedback)): ?><tr><td colspan="8" class="ev-table-empty">No feedback yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body></html>
