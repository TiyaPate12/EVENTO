<?php
$page_title = "Manage Services";
$base = "../";

require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireProvider();

$user_id = (int)($_SESSION['user_id'] ?? 0);

function hasServiceColumn(PDO $pdo, string $column): bool {
    static $cache = [];
    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'service_providers' AND COLUMN_NAME = ?");
    $stmt->execute([$column]);
    $cache[$column] = ((int)$stmt->fetchColumn() > 0);
    return $cache[$column];
}

$provider_stmt = $pdo->prepare("
    SELECT u.full_name, u.city, sp.*
    FROM users u
    LEFT JOIN service_providers sp ON sp.user_id = u.user_id
    WHERE u.user_id = ?
    LIMIT 1
");
$provider_stmt->execute([$user_id]);
$provider = $provider_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_type = trim((string)($_POST['service_type'] ?? ''));
    $experience = (int)($_POST['experience'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $availability = isset($_POST['availability']) ? 1 : 0;
    $description = trim((string)($_POST['description'] ?? ''));

    if ($service_type === '') {
        $errors[] = 'Service type is required.';
    }
    if ($price <= 0) {
        $errors[] = 'Valid price is required.';
    }

    if (empty($errors)) {
        if (!empty($provider['provider_id'])) {
            $updates = ['service_type = ?', 'experience = ?', 'price = ?', 'availability = ?'];
            $params = [$service_type, $experience, $price, $availability];
            if (hasServiceColumn($pdo, 'description')) {
                $updates[] = 'description = ?';
                $params[] = $description;
            }
            $params[] = (int)$provider['provider_id'];

            $pdo->prepare("UPDATE service_providers SET " . implode(', ', $updates) . " WHERE provider_id = ?")->execute($params);
        } else {
            $columns = ['user_id', 'service_type', 'experience', 'price', 'availability'];
            $params = [$user_id, $service_type, $experience, $price, $availability];
            if (hasServiceColumn($pdo, 'description')) {
                $columns[] = 'description';
                $params[] = $description;
            }

            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $pdo->prepare("INSERT INTO service_providers (" . implode(', ', $columns) . ") VALUES ($placeholders)")->execute($params);
        }

        $success = 'Service details updated successfully.';
        $provider_stmt->execute([$user_id]);
        $provider = $provider_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
$service_type_label = trim((string)($provider['service_type'] ?? ''));
$service_price = (float)($provider['price'] ?? 0);
$service_experience = (int)($provider['experience'] ?? 0);
$service_active = !isset($provider['availability']) || (int)$provider['availability'] === 1;
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">

<style>
:root{
  --ink:#0D0B1A;--cream:#F4F2FF;--navy:#1a1a6e;--violet:#6a0dad;--pl:#3b0f8c;
  --gold:#E8A838;--gold2:#F5C76A;--muted:#8A8799;--border:rgba(106,13,173,.11);
  --ok:#059669;--ok-bg:#d1fae5;--err:#dc2626;--err-bg:#fee2e2;
  --warn:#b45309;--warn-bg:#fef3c7;
  --ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;
  --r:12px;--sh:0 2px 16px rgba(13,11,26,.06);--sh-lg:0 12px 40px rgba(106,13,173,.1);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b);color:var(--ink)}

.ms-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.ms-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.ms-hero::after{content:'SERVICES';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:7rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.ms-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.ms-bc{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.ms-bc a{color:rgba(255,255,255,.35)!important;text-decoration:none!important}
.ms-bc a:hover{color:var(--gold)!important}
.ms-bc .cur{color:var(--gold)}
.ms-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.ms-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.ms-title em{font-style:italic;color:var(--gold2)}
.ms-sub{font-size:13px;font-weight:300;color:rgba(255,255,255,.4);margin-top:8px;max-width:720px}
.ms-hero-btn{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;background:#fff;color:var(--navy)!important;text-decoration:none!important;box-shadow:0 4px 18px rgba(0,0,0,.18);transition:all .2s;white-space:nowrap}
.ms-hero-btn:hover{background:#eef1ff;transform:translateY(-2px)}
.ms-stats{display:grid;grid-template-columns:repeat(4,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08);border-radius:var(--r) var(--r) 0 0;overflow:hidden}
.ms-hstat{display:flex;align-items:center;gap:14px;padding:20px 24px;border-right:1px solid rgba(255,255,255,.07)}
.ms-hstat:last-child{border-right:none}
.ms-hstat-ico{font-size:24px;opacity:.7}
.ms-hstat-num{font-family:var(--ff-d);font-size:1.8rem;font-weight:500;color:#fff;line-height:1}
.ms-hstat-lbl{font-size:11px;color:rgba(255,255,255,.4);margin-top:3px;letter-spacing:.05em;text-transform:uppercase}

.ms-body{max-width:1200px;margin:0 auto;padding:28px 32px 70px}
.ms-layout{display:grid;grid-template-columns:320px 1fr;gap:22px;align-items:start}
.ms-card{background:#fff;border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);overflow:hidden;margin-bottom:18px}
.ms-card-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;background:linear-gradient(180deg,#fff 0%,#fcfbff 100%)}
.ms-card-title{font-family:var(--ff-d);font-size:1.3rem;font-weight:500;color:var(--navy)}
.ms-card-title em{color:var(--violet);font-style:italic}
.ms-card-badge{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.ms-card-body{padding:22px}
.ms-alert{padding:14px 16px;border-radius:12px;font-size:13.5px;font-weight:600;margin:0 0 18px}
.ms-alert.ok{background:var(--ok-bg);color:var(--ok);border:1px solid rgba(5,150,105,.15)}
.ms-alert.err{background:var(--err-bg);color:var(--err);border:1px solid rgba(220,38,38,.15)}
.ms-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.ms-field.full{grid-column:1 / -1}
.ms-label{display:block;margin-bottom:8px;font-size:11px;letter-spacing:.1em;text-transform:uppercase;font-weight:700;color:var(--muted)}
.ms-input,.ms-textarea{width:100%;padding:13px 14px;border-radius:12px;border:1px solid var(--border);background:#faf8ff;outline:none;font-family:var(--ff-b);font-size:13px;color:var(--ink);transition:border-color .2s,box-shadow .2s,background .2s}
.ms-input:focus,.ms-textarea:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background:#fff}
.ms-textarea{min-height:140px;resize:vertical}
.ms-check-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border:1px solid var(--border);border-radius:12px;background:#faf8ff;flex-wrap:wrap}
.ms-check-copy strong{display:block;font-size:13px;color:var(--ink)}
.ms-check-copy span{display:block;font-size:12px;color:var(--muted);margin-top:4px}
.ms-check{display:inline-flex;align-items:center;gap:10px;font-size:13px;color:var(--ink);font-weight:500}
.ms-actions{grid-column:1 / -1;display:flex;gap:12px;flex-wrap:wrap;padding-top:4px}
.ms-btn,.ms-link{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 18px;border-radius:12px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none!important}
.ms-btn{border:none;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;cursor:pointer;box-shadow:0 8px 20px rgba(106,13,173,.18)}
.ms-link{border:1px solid var(--border);background:#fff;color:var(--violet)!important}
.ms-side-block{padding:22px}
.ms-side-name{font-family:var(--ff-d);font-size:1.55rem;font-weight:500;color:var(--navy);margin-bottom:4px}
.ms-side-sub{font-size:13px;color:var(--muted)}
.ms-mini-stat{padding:14px 0;border-top:1px solid var(--border)}
.ms-mini-stat:first-child{border-top:none;padding-top:0}
.ms-mini-stat-label{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
.ms-mini-stat-value{font-size:14px;font-weight:600;color:var(--ink)}
.ms-note{font-size:13px;line-height:1.7;color:var(--muted)}
.ms-link-list{display:flex;flex-direction:column;gap:10px}
.ms-link-item{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:#faf8ff;color:var(--ink)!important;text-decoration:none!important;font-size:13px;font-weight:600}
.ms-link-item span:last-child{color:var(--violet)}

@media(max-width:1080px){.ms-layout{grid-template-columns:1fr}}
@media(max-width:720px){
  .ms-inner,.ms-body{padding-left:16px;padding-right:16px}
  .ms-stats{grid-template-columns:1fr 1fr}
  .ms-hstat{padding:16px}
  .ms-form{grid-template-columns:1fr}
}
@media(max-width:520px){.ms-stats{grid-template-columns:1fr}}
</style>

<div class="ms-hero">
  <div class="ms-inner">
    <div class="ms-bc">
      <a href="../dashboard.php">Dashboard</a>
      <span>/</span>
      <span class="cur">Manage Services</span>
    </div>
    <div class="ms-hero-top">
      <div>
        <h1 class="ms-title">Manage <em>Services</em></h1>
        <p class="ms-sub">Keep your service profile complete, pricing clear, and availability ready for new client requests.</p>
      </div>
      <a href="payments.php" class="ms-hero-btn">View Payments</a>
    </div>
    <!-- Stats strip removed -->
  </div>
</div>

<main class="ms-body">
  <div class="ms-layout">
    <aside>
      <div class="ms-card">
        <div class="ms-card-head">
          <div class="ms-card-title">Profile <em>Snapshot</em></div>
          <div class="ms-card-badge">Overview</div>
        </div>
        <div class="ms-side-block">
          <div class="ms-side-name"><?= htmlspecialchars($provider['full_name'] ?? 'Provider Account') ?></div>
          <div class="ms-side-sub"><?= htmlspecialchars($provider['city'] ?? 'City not set') ?></div>
          <div class="ms-mini-stat">
            <div class="ms-mini-stat-label">Current Service</div>
            <div class="ms-mini-stat-value"><?= htmlspecialchars($service_type_label !== '' ? $service_type_label : 'Not added yet') ?></div>
          </div>
          <div class="ms-mini-stat">
            <div class="ms-mini-stat-label">Starting Price</div>
            <div class="ms-mini-stat-value"><?= $service_price > 0 ? 'Rs ' . number_format($service_price, 2) : 'Add your pricing' ?></div>
          </div>
          <div class="ms-mini-stat">
            <div class="ms-mini-stat-label">Experience</div>
            <div class="ms-mini-stat-value"><?= $service_experience > 0 ? $service_experience . ' years' : 'Add experience' ?></div>
          </div>
          <div class="ms-mini-stat">
            <div class="ms-mini-stat-label">Status</div>
            <div class="ms-mini-stat-value"><?= $service_active ? 'Active for new bookings' : 'Currently unavailable' ?></div>
          </div>
        </div>
      </div>

      <div class="ms-card">
        <div class="ms-card-head">
          <div class="ms-card-title">Quick <em>Links</em></div>
          <div class="ms-card-badge">Navigation</div>
        </div>
        <div class="ms-side-block">
          <div class="ms-link-list">
            <a class="ms-link-item" href="profile.php"><span>Provider Profile</span><span>Open</span></a>
            <a class="ms-link-item" href="Booking_requests.php"><span>Booking Requests</span><span>Open</span></a>
            <a class="ms-link-item" href="payments.php"><span>Payments</span><span>Open</span></a>
            <a class="ms-link-item" href="availability.php"><span>Availability</span><span>Open</span></a>
          </div>
        </div>
      </div>

      <div class="ms-card">
        <div class="ms-card-head">
          <div class="ms-card-title">Service <em>Notes</em></div>
          <div class="ms-card-badge">Tips</div>
        </div>
        <div class="ms-side-block">
          <p class="ms-note">Keep your service type, price, and description updated so clients see the same polished profile across requests, payments, and your provider profile pages.</p>
        </div>
      </div>

    </aside>

    <section>
      <div class="ms-card">
        <div class="ms-card-head">
          <div class="ms-card-title">Service <em>Details</em></div>
          <div class="ms-card-badge">Provider Setup</div>
        </div>
        <div class="ms-card-body">
          <?php if (!empty($success)): ?>
            <div class="ms-alert ok"><?= htmlspecialchars($success) ?></div>
          <?php endif; ?>
          <?php if (!empty($errors)): ?>
            <div class="ms-alert err"><?= htmlspecialchars(implode(' ', $errors)) ?></div>
          <?php endif; ?>

          <form method="POST" class="ms-form">
            <div class="ms-field">
              <label class="ms-label">Service Type</label>
              <input class="ms-input" type="text" name="service_type" value="<?= htmlspecialchars($provider['service_type'] ?? '') ?>" placeholder="e.g. Decoration">
            </div>
            <div class="ms-field">
              <label class="ms-label">Starting Price</label>
              <input class="ms-input" type="number" step="0.01" min="0" name="price" value="<?= htmlspecialchars((string)($provider['price'] ?? '')) ?>" placeholder="e.g. 5000">
            </div>
            <div class="ms-field">
              <label class="ms-label">Experience</label>
              <input class="ms-input" type="number" min="0" name="experience" value="<?= htmlspecialchars((string)($provider['experience'] ?? '0')) ?>" placeholder="Years of experience">
            </div>
            <div class="ms-field">
              <label class="ms-label">City</label>
              <input class="ms-input" type="text" value="<?= htmlspecialchars($provider['city'] ?? '') ?>" readonly>
            </div>
            <div class="ms-field full">
              <label class="ms-label">Service Description</label>
              <textarea class="ms-textarea" name="description" placeholder="Describe what you provide, package details, timings, setup etc."><?= htmlspecialchars($provider['description'] ?? '') ?></textarea>
            </div>
            <div class="ms-field full">
              <div class="ms-check-row">
                <div class="ms-check-copy">
                  <strong>Availability Status</strong>
                  <span>Use this toggle to control whether you appear open for new bookings.</span>
                </div>
                <label class="ms-check">
                  <input type="checkbox" name="availability" <?= $service_active ? 'checked' : '' ?>>
                  <span>Available for new bookings</span>
                </label>
              </div>
            </div>
            <div class="ms-actions">
              <button class="ms-btn" type="submit">Save Service</button>
              <a class="ms-link" href="Booking_requests.php">Booking Requests</a>
              <a class="ms-link" href="availability.php">Availability</a>
            </div>
          </form>
        </div>
      </div>
    </section>
  </div>
</main>

<?php require_once '../includes/footer.php'; ?>
