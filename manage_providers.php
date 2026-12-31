<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'providers';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $providerId = (int)$_GET['delete'];
    try {
        $pdo->beginTransaction();
        $ownerStmt = $pdo->prepare("SELECT user_id FROM service_providers WHERE provider_id=? LIMIT 1");
        $ownerStmt->execute([$providerId]);
        $ownerUserId = (int)($ownerStmt->fetchColumn() ?: 0);

        $pdo->prepare("DELETE FROM payments WHERE booking_id IN (SELECT booking_id FROM bookings WHERE provider_id=?)")->execute([$providerId]);
        $pdo->prepare("DELETE FROM feedback WHERE booking_id IN (SELECT booking_id FROM bookings WHERE provider_id=?)")->execute([$providerId]);
        $pdo->prepare("DELETE FROM feedback WHERE provider_id=?")->execute([$providerId]);
        $pdo->prepare("DELETE FROM bookings WHERE provider_id=?")->execute([$providerId]);
        $pdo->prepare("DELETE FROM service_providers WHERE provider_id=?")->execute([$providerId]);

        if ($ownerUserId > 0) {
            $pdo->prepare("UPDATE users SET role='user' WHERE user_id=?")->execute([$ownerUserId]);
        }

        $pdo->commit();
        header("Location: manage_providers.php?msg=deleted"); exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: manage_providers.php?msg=error"); exit;
    }
}
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $cur = $pdo->prepare("SELECT availability FROM service_providers WHERE provider_id=?");
    $cur->execute([$_GET['toggle']]); $row = $cur->fetch();
    if ($row) { $pdo->prepare("UPDATE service_providers SET availability=? WHERE provider_id=?")->execute([$row['availability']?0:1, $_GET['toggle']]); }
    header("Location: manage_providers.php"); exit;
}

$search = trim($_GET['q'] ?? '');
$stype  = $_GET['type'] ?? 'all';
$avail  = $_GET['avail'] ?? 'all';
$page   = max(1,intval($_GET['p']??1));
$limit  = 12; $offset = ($page-1)*$limit;

$where = "WHERE 1=1"; $params = [];
if ($search) {
    $where .= " AND (sp.service_type LIKE ? OR u.full_name LIKE ? OR u.city LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($stype !== 'all') { $where .= " AND sp.service_type=?"; $params[] = $stype; }
if ($avail === '1')   { $where .= " AND sp.availability=1"; }
if ($avail === '0')   { $where .= " AND sp.availability=0"; }

$total_q = $pdo->prepare("SELECT COUNT(*) FROM service_providers sp JOIN users u ON sp.user_id=u.user_id $where");
$total_q->execute($params); $total = $total_q->fetchColumn(); $pages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT sp.*, u.full_name, u.email, u.mobile, u.city,
           (SELECT COUNT(*) FROM bookings b WHERE b.provider_id=sp.provider_id) as bookings_count,
           (SELECT AVG(f.rating) FROM feedback f WHERE f.provider_id=sp.provider_id) as avg_rating
    FROM service_providers sp
    JOIN users u ON sp.user_id=u.user_id
    $where
    ORDER BY sp.provider_id DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// All service types for filter
$service_types = $pdo->query("SELECT DISTINCT service_type FROM service_providers ORDER BY service_type")->fetchAll(PDO::FETCH_COLUMN);

// Stats
$s_total = $pdo->query("SELECT COUNT(*) FROM service_providers")->fetchColumn();
$s_avail = $pdo->query("SELECT COUNT(*) FROM service_providers WHERE availability=1")->fetchColumn();
$s_unavail = $pdo->query("SELECT COUNT(*) FROM service_providers WHERE availability=0")->fetchColumn();

$msg_map = ['deleted'=>'Provider removed.','error'=>'Unable to remove provider right now.'];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';

$type_icons = ['Catering'=>'🍽️','Photography'=>'📷','Decoration'=>'🎊','Venue Booking'=>'🏛️','Music & DJ'=>'🎵','Makeup Artist'=>'💄','Lighting & Sound'=>'💡','Videography'=>'🎥'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Providers — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">

<style>
.stat-row { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:22px; }
.prov-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.prov-card { background:#fff; border:1px solid var(--ev-border); border-radius:8px; overflow:hidden; transition:transform .2s,box-shadow .2s; box-shadow:0 2px 8px rgba(106,13,173,.04); }
.prov-card:hover { transform:translateY(-2px); box-shadow:0 10px 28px rgba(106,13,173,.1); }
.prov-card-top { padding:20px 20px 14px; border-bottom:1px solid var(--ev-border); }
.prov-icon { font-size:26px; margin-bottom:10px; display:block; }
.prov-name { font-family:var(--ff-display); font-size:1.2rem; font-weight:300; color:var(--ev-ink); }
.prov-type { font-size:10px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--ev-muted); margin-top:2px; }
.prov-card-body { padding:14px 20px; }
.prov-meta { display:flex; align-items:center; gap:6px; font-size:12px; color:var(--ev-muted); margin-bottom:5px; }
.prov-card-foot { padding:12px 20px; border-top:1px solid var(--ev-border); display:flex; align-items:center; justify-content:space-between; background:var(--ev-cream); }
.prov-price { font-family:var(--ff-display); font-size:1.1rem; color:var(--ev-violet); }
@media(max-width:1200px){ .prov-grid{grid-template-columns:repeat(2,1fr);} }
@media(max-width:768px){ .prov-grid{grid-template-columns:1fr;} }
</style>
</head>
<body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>

<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Providers</div><div class="ev-topbar-sub">View and manage all service providers</div></div>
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
      <div class="ev-stat-card" style="--c:#6a0dad"><span class="ev-stat-num"><?= $s_total ?></span><div class="ev-stat-lbl">Total Providers</div></div>
      <div class="ev-stat-card" style="--c:#34d399"><span class="ev-stat-num"><?= $s_avail ?></span><div class="ev-stat-lbl">Available</div></div>
      <div class="ev-stat-card" style="--c:#f87171"><span class="ev-stat-num"><?= $s_unavail ?></span><div class="ev-stat-lbl">Unavailable</div></div>
    </div>

    <!-- Toolbar -->
    <form method="GET" class="ev-toolbar">
      <input type="text" name="q" class="ev-search" placeholder="Search by name, service, city..." value="<?= htmlspecialchars($search) ?>">
      <select name="type" class="ev-select" onchange="this.form.submit()">
        <option value="all" <?= $stype==='all'?'selected':'' ?>>All Types</option>
        <?php foreach($service_types as $st): ?>
        <option value="<?= htmlspecialchars($st) ?>" <?= $stype===$st?'selected':'' ?>><?= htmlspecialchars($st) ?></option>
        <?php endforeach; ?>
      </select>
      <a href="?avail=all&q=<?=urlencode($search)?>" class="ev-filter <?= $avail==='all'?'on':'' ?>">All</a>
      <a href="?avail=1&q=<?=urlencode($search)?>" class="ev-filter <?= $avail==='1'?'on':'' ?>">Available</a>
      <a href="?avail=0&q=<?=urlencode($search)?>" class="ev-filter <?= $avail==='0'?'on':'' ?>">Unavailable</a>
      <button type="submit" class="ev-btn-gold">Search</button>
    </form>

    <div style="font-size:12px;color:#a09db8;margin-bottom:14px"><?= $total ?> provider<?= $total!=1?'s':'' ?> found</div>

    <!-- Cards Grid -->
    <div class="prov-grid">
      <?php foreach($providers as $p):
        $icon = $type_icons[$p['service_type']] ?? '🎯';
        $stars = $p['avg_rating'] ? round($p['avg_rating']) : 0;
      ?>
      <div class="prov-card">
        <div class="prov-card-top">
          <span class="prov-icon"><?= $icon ?></span>
          <div class="prov-name"><?= htmlspecialchars($p['full_name']) ?></div>
          <div class="prov-type"><?= htmlspecialchars($p['service_type']) ?></div>
        </div>
        <div class="prov-card-body">
          <div class="prov-meta">📧 <?= htmlspecialchars($p['email']) ?></div>
          <div class="prov-meta">📱 <?= htmlspecialchars($p['mobile']) ?></div>
          <div class="prov-meta">📍 <?= htmlspecialchars($p['city']) ?></div>
          <div class="prov-meta">💼 <?= $p['experience'] ?> yrs experience</div>
          <div class="prov-meta">📋 <?= $p['bookings_count'] ?> booking<?= $p['bookings_count']!=1?'s':'' ?></div>
          <?php if($stars): ?>
          <div class="prov-meta stars"><?= str_repeat('★',$stars).str_repeat('☆',5-$stars) ?> <span style="color:var(--ev-muted)">(<?= number_format($p['avg_rating'],1) ?>)</span></div>
          <?php endif; ?>
        </div>
        <div class="prov-card-foot">
          <div>
            <div class="prov-price">₹<?= number_format($p['price']) ?></div>
            <div style="font-size:10px;color:#a09db8;margin-top:2px">Starting price</div>
          </div>
          <div style="display:flex;align-items:center;gap:6px">
            <span class="pill <?= $p['availability'] ? 'pill-active' : 'pill-inactive' ?>"><?= $p['availability'] ? 'Available' : 'Unavailable' ?></span>
            <a href="?toggle=<?= $p['provider_id'] ?>" class="act <?= $p['availability'] ? 'warn' : 'ok' ?>" title="Toggle availability">
              <?= $p['availability'] ? '🔒' : '🔓' ?>
            </a>
            <a href="?delete=<?= $p['provider_id'] ?>"
               onclick="return confirm('Remove provider <?= htmlspecialchars(addslashes($p['full_name'])) ?>?')"
               class="act del" title="Delete">🗑️</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if(empty($providers)): ?>
      <div style="grid-column:1/-1;text-align:center;color:#c0bdd8;padding:60px 0;font-style:italic">No providers found</div>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if($pages > 1): ?>
    <div class="ev-pagi" style="border:none;padding-top:20px">
      <div class="ev-pagi-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$total) ?> of <?= $total ?></div>
      <div class="ev-pagi-btns">
        <a href="?p=<?=$page-1?>&q=<?=urlencode($search)?>&type=<?=urlencode($stype)?>&avail=<?=$avail?>" class="pg <?=$page<=1?'off':''?>">← Prev</a>
        <?php for($i=1;$i<=$pages;$i++): ?><a href="?p=<?=$i?>&q=<?=urlencode($search)?>&type=<?=urlencode($stype)?>&avail=<?=$avail?>" class="pg <?=$i===$page?'on':''?>"><?=$i?></a><?php endfor; ?>
        <a href="?p=<?=$page+1?>&q=<?=urlencode($search)?>&type=<?=urlencode($stype)?>&avail=<?=$avail?>" class="pg <?=$page>=$pages?'off':''?>">Next →</a>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
