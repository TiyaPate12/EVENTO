<?php
// manage_venues.php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db.php';
$active_page = 'venues';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

function adminVenueColumnExists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return $cache[$key] = ((int)$stmt->fetchColumn() > 0);
}

if (isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $pdo->prepare("INSERT INTO venues (venue_name, location_id, capacity, price, availability) VALUES (?,?,?,?,?)")
            ->execute([trim($_POST['venue_name']), $_POST['location_id'], $_POST['capacity'], $_POST['price'], 1]);
        header("Location: manage_venues.php?msg=added"); exit;
    }
    if ($_POST['action'] === 'edit' && is_numeric($_POST['venue_id'])) {
        $pdo->prepare("UPDATE venues SET venue_name=?, location_id=?, capacity=?, price=?, availability=? WHERE venue_id=?")
            ->execute([trim($_POST['venue_name']), $_POST['location_id'], $_POST['capacity'], $_POST['price'], $_POST['availability'], $_POST['venue_id']]);
        header("Location: manage_venues.php?msg=updated"); exit;
    }
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $venueId = (int)$_GET['delete'];
    $bookingCount = 0;
    if (adminVenueColumnExists($pdo, 'bookings', 'venue_id')) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE venue_id=?");
        $stmt->execute([$venueId]);
        $bookingCount = (int)$stmt->fetchColumn();
    }
    if ($bookingCount > 0) {
        header("Location: manage_venues.php?msg=in_use"); exit;
    }

    $pdo->prepare("DELETE FROM venues WHERE venue_id=?")->execute([$venueId]);
    header("Location: manage_venues.php?msg=deleted"); exit;
}

$bookingCountSql = adminVenueColumnExists($pdo, 'bookings', 'venue_id')
    ? "(SELECT COUNT(*) FROM bookings b WHERE b.venue_id=v.venue_id)"
    : "0";

$venues = $pdo->query("
    SELECT v.*, l.city_name,
           {$bookingCountSql} as booking_count
    FROM venues v JOIN locations l ON v.location_id=l.location_id
    ORDER BY v.venue_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
$locations = $pdo->query("SELECT * FROM locations WHERE status=1 ORDER BY city_name")->fetchAll(PDO::FETCH_ASSOC);
$msg_map = ['added'=>'Venue added!','updated'=>'Venue updated!','deleted'=>'Venue deleted.','in_use'=>'Venue has linked bookings and cannot be deleted.'];
$msg = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Venues — Evento Admin</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/evento-global.css">

<style>
.add-form{background:#fff;border:1px solid var(--ev-border);border-radius:8px;padding:22px;margin-bottom:22px;box-shadow:0 2px 8px rgba(106,13,173,.04);}
.add-form h3{font-family:var(--ff-display);font-size:1.1rem;font-weight:300;color:var(--ev-ink);margin-bottom:18px;}
.form-row{display:grid;grid-template-columns:repeat(4,1fr) auto;gap:10px;align-items:end;}
</style>
</head><body>
<?php require_once '_sidebar.php'; ?>
<?php if($msg): ?><div class="ev-toast" id="t">✅ <?= htmlspecialchars($msg) ?></div><script>setTimeout(()=>{let t=document.getElementById('t');if(t)t.remove();},3500);</script><?php endif; ?>
<div class="ev-main">
  <div class="ev-topbar">
    <div><div class="ev-topbar-title">Manage Venues</div><div class="ev-topbar-sub">Add and manage event venues</div></div>
    <div class="ev-topbar-actions"><a href="logout.php" class="ev-topbar-logout">Logout</a><div class="ev-topbar-userbox"><div class="ev-avatar"><?= strtoupper(substr($admin_username,0,1)) ?></div><span class="ev-topbar-user"><?= htmlspecialchars($admin_username) ?></span></div></div>
  </div>
  <div class="ev-content">
    <!-- Add Form -->
    <div class="add-form">
      <h3>➕ Add New Venue</h3>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
          <div><label class="ev-label">Venue Name</label><input type="text" name="venue_name" class="ev-input" placeholder="e.g. Royal Hall" required></div>
          <div>
            <label class="ev-label">Location / City</label>
            <select name="location_id" class="ev-select" style="width:100%;padding:10px 14px" required>
              <?php foreach($locations as $l): ?><option value="<?= $l['location_id'] ?>"><?= htmlspecialchars($l['city_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="ev-label">Capacity</label><input type="number" name="capacity" class="ev-input" placeholder="e.g. 500" min="1"></div>
          <div><label class="ev-label">Price (₹)</label><input type="number" name="price" class="ev-input" placeholder="e.g. 50000" step="0.01" required></div>
          <div style="padding-top:18px"><button type="submit" class="ev-btn-gold" style="padding:10px 20px;width:100%">Add</button></div>
        </div>
      </form>
    </div>

    <div class="ev-table-card">
      <div class="ev-table-head"><h3>All Venues <span>(<?= count($venues) ?>)</span></h3></div>
      <table class="ev-table">
        <thead><tr><th>#</th><th>Venue Name</th><th>City</th><th>Capacity</th><th>Price</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($venues as $v): ?>
          <tr>
            <td style="color:#b0adca;font-size:11px"><?= $v['venue_id'] ?></td>
            <td style="font-weight:500;color:var(--ev-ink)">🏛️ <?= htmlspecialchars($v['venue_name']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)">📍 <?= htmlspecialchars($v['city_name']) ?></td>
            <td style="font-size:12px;color:var(--ev-muted)"><?= $v['capacity'] ? number_format($v['capacity']).' guests' : '—' ?></td>
            <td style="color:var(--ev-gold);font-size:13px">₹<?= number_format($v['price']) ?></td>
            <td style="font-size:12px;text-align:center"><span style="background:rgba(106,13,173,.25);border-radius:20px;padding:3px 10px;font-size:11px;color:#c084fc"><?= $v['booking_count'] ?></span></td>
            <td><span class="pill <?= $v['availability'] ? 'pill-active' : 'pill-inactive' ?>"><?= $v['availability'] ? 'Available' : 'Unavailable' ?></span></td>
            <td>
              <div class="acts">
                <button class="act ok" onclick="editVenue(<?= htmlspecialchars(json_encode($v)) ?>)" title="Edit">✏️</button>
                <a href="?delete=<?= $v['venue_id'] ?>" onclick="return confirm('Delete venue?')" class="act del" title="Delete">🗑️</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($venues)): ?><tr><td colspan="8" class="ev-table-empty">No venues yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="ev-modal-overlay" id="editModal">
  <div class="ev-modal">
    <div class="ev-modal-title">✏️ Edit Venue</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="venue_id" id="edit_id">
      <div style="display:grid;gap:14px">
        <div><label class="ev-label">Venue Name</label><input type="text" name="venue_name" id="edit_name" class="ev-input" required></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div>
            <label class="ev-label">City</label>
            <select name="location_id" id="edit_loc" class="ev-select" style="width:100%;padding:10px 14px">
              <?php foreach($locations as $l): ?><option value="<?= $l['location_id'] ?>"><?= htmlspecialchars($l['city_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="ev-label">Capacity</label><input type="number" name="capacity" id="edit_cap" class="ev-input" min="1"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div><label class="ev-label">Price (₹)</label><input type="number" name="price" id="edit_price" class="ev-input" step="0.01" required></div>
          <div>
            <label class="ev-label">Availability</label>
            <select name="availability" id="edit_avail" class="ev-select" style="width:100%;padding:10px 14px">
              <option value="1">Available</option><option value="0">Unavailable</option>
            </select>
          </div>
        </div>
      </div>
      <div class="ev-modal-foot">
        <button type="button" class="ev-btn-outline" onclick="closeModal()">Cancel</button>
        <button type="submit" class="ev-btn-gold">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<script>
function editVenue(v) {
  document.getElementById('edit_id').value=v.venue_id;
  document.getElementById('edit_name').value=v.venue_name;
  document.getElementById('edit_loc').value=v.location_id;
  document.getElementById('edit_cap').value=v.capacity;
  document.getElementById('edit_price').value=v.price;
  document.getElementById('edit_avail').value=v.availability;
  document.getElementById('editModal').classList.add('open');
}
function closeModal(){document.getElementById('editModal').classList.remove('open');}
document.getElementById('editModal').addEventListener('click',function(e){if(e.target===this)closeModal();});
</script>
</body></html>
