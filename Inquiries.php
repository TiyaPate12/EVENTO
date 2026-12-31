<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../config/db.php';

$active_page = 'inquiries';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS inquiries (
        inquiry_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(191) NOT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        event_type VARCHAR(100) DEFAULT NULL,
        subject VARCHAR(191) DEFAULT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

if (isset($_GET['delete']) && ctype_digit((string)$_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM inquiries WHERE inquiry_id = ?");
    $stmt->execute([$deleteId]);
    header('Location: Inquiries.php?msg=deleted');
    exit;
}

$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['p'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];
if ($search !== '') {
    $where = "WHERE name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?";
    $params = ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM inquiries {$where}");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));

$stmt = $pdo->prepare("SELECT * FROM inquiries {$where} ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}");
$stmt->execute($params);
$inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$todayCount = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$monthCount = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
$uniqueEmails = (int)$pdo->query("SELECT COUNT(DISTINCT email) FROM inquiries")->fetchColumn();

$msg = '';
if (($_GET['msg'] ?? '') === 'deleted') {
    $msg = 'Inquiry deleted successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inquiries - Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
.stat-row { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:22px; }
.ev-message { font-size:12px; color:#5f5b74; line-height:1.6; max-width:420px; white-space:normal; }
.ev-actions { display:flex; gap:8px; }
.ev-action-danger {
  display:inline-flex; align-items:center; justify-content:center;
  padding:8px 12px; border-radius:10px; font-size:12px; font-weight:700;
  color:#b91c1c; background:#fff1f2; border:1px solid #fecdd3; text-decoration:none;
}
@media (max-width: 1100px) { .stat-row { grid-template-columns:repeat(2,1fr); } }
@media (max-width: 720px) { .stat-row { grid-template-columns:1fr; } }
</style>
</head>
<body>
<?php require_once '_sidebar.php'; ?>

<?php if ($msg): ?>
<div class="ev-toast" id="t">OK <?= htmlspecialchars($msg) ?></div>
<script>setTimeout(function(){var t=document.getElementById('t'); if(t) t.remove();}, 3500);</script>
<?php endif; ?>

<div class="ev-main">
  <div class="ev-topbar">
    <div>
      <div class="ev-topbar-title">Inquiries</div>
      <div class="ev-topbar-sub">Messages submitted from the contact page</div>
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
    <div class="stat-row">
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $total ?></span><div class="ev-stat-lbl">Total Inquiries</div></div>
      <div class="ev-stat-card" style="--c:#0a7a45"><span class="ev-stat-num"><?= $todayCount ?></span><div class="ev-stat-lbl">Today</div></div>
      <div class="ev-stat-card" style="--c:#E8A838"><span class="ev-stat-num"><?= $monthCount ?></span><div class="ev-stat-lbl">This Month</div></div>
      <div class="ev-stat-card" style="--c:#2563eb"><span class="ev-stat-num"><?= $uniqueEmails ?></span><div class="ev-stat-lbl">Unique Email IDs</div></div>
    </div>

    <form method="GET" class="ev-toolbar">
      <input type="text" name="q" class="ev-search" placeholder="Search name, email, subject, message..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="ev-btn-gold">Search</button>
      <?php if ($search !== ''): ?>
      <a href="Inquiries.php" class="ev-filter on">Clear</a>
      <?php endif; ?>
    </form>

    <div class="ev-table-card">
      <div class="ev-table-head">
        <h3>Inbox <span>(<?= $total ?> found)</span></h3>
      </div>
      <table class="ev-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Event Type</th>
            <th>Subject</th>
            <th>Message</th>
            <th>Received</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($inquiries)): ?>
          <tr>
            <td colspan="8" style="text-align:center;padding:26px 18px;color:#6b7280;">No inquiries found.</td>
          </tr>
          <?php else: ?>
          <?php foreach ($inquiries as $inquiry): ?>
          <tr>
            <td><?= htmlspecialchars($inquiry['name']) ?></td>
            <td><?= htmlspecialchars($inquiry['email']) ?></td>
            <td><?= htmlspecialchars((string)($inquiry['phone'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($inquiry['event_type'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($inquiry['subject'] ?? '-')) ?></td>
            <td><div class="ev-message"><?= nl2br(htmlspecialchars($inquiry['message'])) ?></div></td>
            <td><?= date('d M Y, h:i A', strtotime($inquiry['created_at'])) ?></td>
            <td>
              <div class="ev-actions">
                <a href="mailto:<?= rawurlencode($inquiry['email']) ?>" class="ev-filter">Reply</a>
                <a href="Inquiries.php?delete=<?= (int)$inquiry['inquiry_id'] ?>" class="ev-action-danger" onclick="return confirm('Delete this inquiry?')">Delete</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="ev-pagination" style="margin-top:18px;">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a href="?p=<?= $p ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="ev-page <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
