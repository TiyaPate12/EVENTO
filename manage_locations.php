<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'locations';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

function adminLocationColumnExists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return $cache[$key] = ((int)$stmt->fetchColumn() > 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add') {
        $pdo->prepare("INSERT INTO locations (city_name, state, status) VALUES (?,?,1)")
            ->execute([trim($_POST['city_name']), trim($_POST['state'])]);
        header("Location: manage_locations.php?msg=added"); exit;
    }
    if ($_POST['action'] === 'edit' && is_numeric($_POST['location_id'])) {
        $pdo->prepare("UPDATE locations SET city_name=?, state=?, status=? WHERE location_id=?")
            ->execute([trim($_POST['city_name']), trim($_POST['state']), $_POST['status'], $_POST['location_id']]);
        header("Location: manage_locations.php?msg=updated"); exit;
    }
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $locationId = (int)$_GET['delete'];
    $eventCount = 0;
    $venueCount = 0;
    if (adminLocationColumnExists($pdo, 'events', 'location_id')) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE location_id=?");
        $stmt->execute([$locationId]);
        $eventCount = (int)$stmt->fetchColumn();
    }
    if (adminLocationColumnExists($pdo, 'venues', 'location_id')) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM venues WHERE location_id=?");
        $stmt->execute([$locationId]);
        $venueCount = (int)$stmt->fetchColumn();
    }

    if ($eventCount > 0 || $venueCount > 0) {
        header("Location: manage_locations.php?msg=in_use"); exit;
    }

    $pdo->prepare("DELETE FROM locations WHERE location_id=?")->execute([$locationId]);
    header("Location: manage_locations.php?msg=deleted"); exit;
}

$eventCountSql = adminLocationColumnExists($pdo, 'events', 'location_id')
    ? "(SELECT COUNT(*) FROM events e WHERE e.location_id=l.location_id)"
    : "0";
$venueCountSql = adminLocationColumnExists($pdo, 'venues', 'location_id')
    ? "(SELECT COUNT(*) FROM venues v WHERE v.location_id=l.location_id)"
    : "0";

$locations = $pdo->query("
    SELECT l.*,
           {$eventCountSql} as event_count,
           {$venueCountSql} as venue_count
    FROM locations l ORDER BY l.city_name
")->fetchAll(PDO::FETCH_ASSOC);

$msg_map = ['added'=>'City added!','updated'=>'Location updated!','deleted'=>'Location deleted.','in_use'=>'Location is linked to existing venues or events and cannot be deleted.'];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Locations — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">

<style>
.two-col{display:grid;grid-template-columns:1fr 2fr;gap:20px;align-items:start;}
.add-card{background:#fff;border:1px solid var(--ev-border);border-radius:8px;padding:22px;box-shadow:0 2px 8px rgba(106,13,173,.04);}
.add-card h3{font-family:var(--ff-display);font-size:1.1rem;font-weight:300;color:var(--ev-ink);margin-bottom:16px;}
@media(max-width:900px){.two-col{grid-template-columns:1fr;}}
</style>
</head><body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>
<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Locations</div><div class="ev-topbar-sub">Cities where Evento operates</div></div>
    <div class="ev-topbar-actions"><a href="logout.php" class="ev-topbar-logout">Logout</a><div class="ev-topbar-userbox"><div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div><span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span></div></div>
  </div>
  <div class="ev-content">
    <div class="two-col">
      <!-- Add Form -->
      <div class="add-card">
        <h3>➕ Add New City</h3>
        <form method="POST">
          <input type="hidden" name="action" value="add">
          <div style="margin-bottom:12px"><label class="ev-label">City Name</label><input type="text" name="city_name" class="ev-input" placeholder="e.g. Bharuch" required></div>
          <div style="margin-bottom:16px"><label class="ev-label">State</label><input type="text" name="state" class="ev-input" placeholder="e.g. Gujarat" value="Gujarat"></div>
          <button type="submit" class="ev-btn-gold" style="width:100%">Add City</button>
        </form>
      </div>
      <!-- Table -->
      <div class="ev-table-card">
        <div class="ev-table-head"><h3>All Locations <span>(<?= count($locations) ?>)</span></h3></div>
        <table class="ev-table">
          <thead><tr><th>#</th><th>City</th><th>State</th><th>Events</th><th>Venues</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach($locations as $l): ?>
            <tr>
              <td style="color:#b0adca;font-size:11px"><?= $l['location_id'] ?></td>
              <td style="font-weight:500;color:var(--ev-ink)">📍 <?= htmlspecialchars($l['city_name']) ?></td>
              <td style="font-size:12px;color:var(--ev-muted)"><?= htmlspecialchars($l['state'] ?? '') ?></td>
              <td style="font-size:12px;text-align:center;color:var(--ev-muted)"><?= $l['event_count'] ?></td>
              <td style="font-size:12px;text-align:center;color:var(--ev-muted)"><?= $l['venue_count'] ?></td>
              <td><span class="pill <?= $l['status'] ? 'pill-active' : 'pill-inactive' ?>"><?= $l['status'] ? 'Active' : 'Inactive' ?></span></td>
              <td>
                <div class="acts">
                  <button class="act ok" onclick="editLoc(<?= htmlspecialchars(json_encode($l)) ?>)">✏️</button>
                  <a href="?delete=<?= $l['location_id'] ?>" onclick="return confirm('Delete <?= htmlspecialchars(addslashes($l['city_name'])) ?>?')" class="act del">🗑️</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="ev-modal-overlay" id="editModal">
  <div class="ev-modal">
    <div class="ev-modal-title">✏️ Edit Location</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="location_id" id="e_id">
      <div style="display:grid;gap:14px">
        <div><label class="ev-label">City Name</label><input type="text" name="city_name" id="e_city" class="ev-input" required></div>
        <div><label class="ev-label">State</label><input type="text" name="state" id="e_state" class="ev-input"></div>
        <div><label class="ev-label">Status</label>
          <select name="status" id="e_status" class="ev-select" style="width:100%;padding:10px 14px">
            <option value="1">Active</option><option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="ev-modal-foot">
        <button type="button" class="ev-btn-outline" onclick="closeModal()">Cancel</button>
        <button type="submit" class="ev-btn-gold">Save</button>
      </div>
    </form>
  </div>
</div>
<script>
function editLoc(l){
  document.getElementById('e_id').value=l.location_id;
  document.getElementById('e_city').value=l.city_name;
  document.getElementById('e_state').value=l.state||'';
  document.getElementById('e_status').value=l.status;
  document.getElementById('editModal').classList.add('open');
}
function closeModal(){document.getElementById('editModal').classList.remove('open');}
document.getElementById('editModal').addEventListener('click',function(e){if(e.target===this)closeModal();});
</script>
</body></html>
