<?php
$page_title = "My Profile";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireUser();

$user_id = (int)($_SESSION['user_id'] ?? 0);

// ── Helpers ──────────────────────────────────────────────
function dbAll(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll();
}
function dbOne(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetch() ?: [];
}
function dbVal(PDO $pdo, string $sql, array $p = [], $d = 0) {
    $s = $pdo->prepare($sql); $s->execute($p);
    $v = $s->fetchColumn(); return $v !== false ? $v : $d;
}

$success_msg = '';
$error_msg   = '';

// ── Fetch user ────────────────────────────────────────────
$user = dbOne($pdo, "SELECT * FROM users WHERE user_id = ?", [$user_id]);
if (!$user) { header("Location: ../logout.php"); exit; }

// ── Handle profile update ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $mobile    = trim($_POST['mobile']    ?? '');
    $city      = trim($_POST['city']      ?? '');
    $address   = trim($_POST['address']   ?? '');
    $bio       = trim($_POST['bio']       ?? '');

    $errs = [];
    if (!$full_name) $errs[] = "Full name is required.";
    if ($mobile && !preg_match('/^[0-9]{10}$/', $mobile)) $errs[] = "Enter a valid 10-digit mobile number.";

    // Handle profile image upload
    $profile_image = $user['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $file     = $_FILES['profile_image'];
        $allowed  = ['image/jpeg','image/png','image/webp','image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($file['type'], $allowed)) {
            $errs[] = "Only JPG, PNG, WebP images allowed.";
        } elseif ($file['size'] > $max_size) {
            $errs[] = "Image must be under 2MB.";
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $dest     = '../uploads/profiles/' . $filename;
            if (!is_dir('../uploads/profiles/')) mkdir('../uploads/profiles/', 0755, true);
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $profile_image = 'uploads/profiles/' . $filename;
            } else {
                $errs[] = "Failed to upload image.";
            }
        }
    }

    if (empty($errs)) {
        $pdo->prepare("
            UPDATE users SET full_name=?, mobile=?, city=?, address=?, bio=?, profile_image=?
            WHERE user_id=?
        ")->execute([$full_name, $mobile, $city, $address, $bio, $profile_image, $user_id]);

        $_SESSION['user_name'] = $full_name;
        $success_msg = "Profile updated successfully!";
        $user = dbOne($pdo, "SELECT * FROM users WHERE user_id=?", [$user_id]);
    } else {
        $error_msg = implode(' ', $errs);
    }
}

// ── Handle password change ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $cur_pass  = $_POST['current_password'] ?? '';
    $new_pass  = $_POST['new_password']     ?? '';
    $conf_pass = $_POST['confirm_password'] ?? '';

    $errs = [];
    if (!password_verify($cur_pass, $user['password'])) $errs[] = "Current password is incorrect.";
    if (strlen($new_pass) < 6) $errs[] = "New password must be at least 6 characters.";
    if ($new_pass !== $conf_pass) $errs[] = "Passwords do not match.";

    if (empty($errs)) {
        $pdo->prepare("UPDATE users SET password=? WHERE user_id=?")
            ->execute([password_hash($new_pass, PASSWORD_DEFAULT), $user_id]);
        $success_msg = "Password changed successfully!";
    } else {
        $error_msg = implode(' ', $errs);
    }
}

// ── User activity stats ───────────────────────────────────
$total_events    = dbVal($pdo,"SELECT COUNT(*) FROM events WHERE user_id=?",[$user_id]);
$total_bookings  = dbVal($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=?",[$user_id]);
$total_spent     = dbVal($pdo,"SELECT SUM(p.amount) FROM payments p JOIN bookings b ON p.booking_id=b.booking_id JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? AND p.payment_status='Paid'",[$user_id],0);
$reviews_given   = dbVal($pdo,"SELECT COUNT(*) FROM feedback WHERE user_id=?",[$user_id]);
$member_since    = date('M Y', strtotime($user['created_at'] ?? 'now'));

// ── Recent activity ───────────────────────────────────────
$recent_events = dbAll($pdo,"
    SELECT ev.event_id, ec.category_name, ev.event_date, ev.location, ev.status
    FROM events ev JOIN event_categories ec ON ev.category_id=ec.category_id
    WHERE ev.user_id=? ORDER BY ev.event_date DESC LIMIT 4
",[$user_id]);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════
   EVENTO — USER PROFILE PAGE
═══════════════════════════════════════════════ */
:root {
  --ink:#0D0B1A; --cream:#F4F2FF; --white:#fff;
  --gold:#E8A838; --gold2:#F5C76A; --gold-dim:rgba(232,168,56,.13);
  --navy:#1a1a6e; --violet:#6a0dad; --pl:#3b0f8c;
  --muted:#8A8799; --border:rgba(106,13,173,.11);
  --ok:#059669; --ok-bg:#d1fae5;
  --err:#dc2626; --err-bg:#fee2e2;
  --ff-d:'Cormorant Garamond',Georgia,serif;
  --ff-b:'DM Sans',sans-serif;
  --r:10px; --sh:0 2px 16px rgba(13,11,26,.06);
  --sh-lg:0 12px 40px rgba(106,13,173,.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b)}

/* ── HERO ── */
.pr-hero {
  background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);
  padding:44px 0 70px; position:relative; overflow:hidden;
}
.pr-hero::before {
  content:''; position:absolute; inset:0;
  background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
  background-size:24px 24px; pointer-events:none;
}
.pr-hero::after {
  content:'PROFILE';
  position:absolute; right:-10px; bottom:-22px;
  font-family:var(--ff-d); font-size:9rem; font-weight:300;
  color:rgba(255,255,255,.04); letter-spacing:.14em; pointer-events:none;
}
.pr-inner { max-width:1100px; margin:0 auto; padding:0 32px; position:relative; z-index:2 }

.pr-breadcrumb {
  display:flex; align-items:center; gap:8px;
  font-family:var(--ff-b); font-size:12px; color:rgba(255,255,255,.35); margin-bottom:26px;
}
.pr-breadcrumb a { color:rgba(255,255,255,.35)!important; text-decoration:none!important; transition:color .2s }
.pr-breadcrumb a:hover { color:var(--gold)!important }
.pr-breadcrumb .sep { opacity:.3 }
.pr-breadcrumb .cur { color:var(--gold) }

/* Avatar + name row */
.pr-identity {
  display:flex; align-items:center; gap:24px; flex-wrap:wrap;
}
.pr-avatar-wrap { position:relative; flex-shrink:0 }
.pr-avatar {
  width:88px; height:88px; border-radius:22px;
  background:linear-gradient(135deg,rgba(255,255,255,.18),rgba(255,255,255,.06));
  border:2px solid rgba(232,168,56,.4);
  display:flex; align-items:center; justify-content:center;
  font-family:var(--ff-d); font-size:2.4rem; color:#fff;
  overflow:hidden;
}
.pr-avatar img { width:100%; height:100%; object-fit:cover }
.pr-avatar-edit {
  position:absolute; bottom:-4px; right:-4px;
  width:28px; height:28px; border-radius:50%;
  background:var(--gold); border:2px solid var(--navy);
  display:flex; align-items:center; justify-content:center;
  font-size:12px; cursor:pointer; transition:transform .2s;
}
.pr-avatar-edit:hover { transform:scale(1.15) }
.pr-name-block {}
.pr-name {
  font-family:var(--ff-d); font-size:clamp(1.8rem,3.5vw,2.6rem);
  font-weight:300; color:#fff; line-height:1.1; margin-bottom:6px;
}
.pr-name em { font-style:italic; color:var(--gold2) }
.pr-email { font-family:var(--ff-b); font-size:13px; color:rgba(255,255,255,.45); margin-bottom:10px }
.pr-tags { display:flex; gap:8px; flex-wrap:wrap }
.pr-tag {
  display:inline-flex; align-items:center; gap:5px;
  font-family:var(--ff-b); font-size:10.5px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase;
  padding:4px 12px; border-radius:20px;
}
.pr-tag.role   { background:rgba(232,168,56,.15); color:var(--gold); border:1px solid rgba(232,168,56,.2) }
.pr-tag.member { background:rgba(255,255,255,.08); color:rgba(255,255,255,.5); border:1px solid rgba(255,255,255,.1) }
.pr-tag.active { background:rgba(16,185,129,.15); color:#6ee7b7; border:1px solid rgba(110,231,183,.2) }

/* Stats strip */
.pr-stats {
  display:grid; grid-template-columns:repeat(4,1fr);
  margin-top:28px;
  background:rgba(255,255,255,.06);
  border:1px solid rgba(255,255,255,.08);
  border-radius:var(--r); overflow:hidden;
}
.pr-hstat {
  padding:15px 18px; border-right:1px solid rgba(255,255,255,.07);
  display:flex; align-items:center; gap:13px;
}
.pr-hstat:last-child { border-right:none }
.pr-hstat-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:rgba(255,255,255,.08);
}
.pr-hstat-num { font-family:var(--ff-d); font-size:1.7rem; font-weight:300; color:#fff; line-height:1 }
.pr-hstat-lbl { font-family:var(--ff-b); font-size:9.5px; font-weight:600; letter-spacing:.1em; text-transform:uppercase; color:rgba(255,255,255,.3); margin-top:2px }

/* ── BODY ── */
.pr-body { max-width:1100px; margin:-36px auto 0; padding:0 32px 60px; position:relative; z-index:5 }
.pr-layout { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr); gap:22px }

/* ── TABS ── */
.pr-tabs {
  display:flex; gap:4px; margin-bottom:20px;
  background:#fff; border-radius:var(--r);
  border:1px solid var(--border); padding:6px;
  box-shadow:var(--sh);
}
.pr-tab {
  flex:1; font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:10px; border-radius:7px; border:none; cursor:pointer;
  transition:all .2s; color:var(--muted); background:transparent;
  display:flex; align-items:center; justify-content:center; gap:7px;
}
.pr-tab:hover { color:var(--violet) }
.pr-tab.active { background:linear-gradient(135deg,var(--navy),var(--violet)); color:#fff; box-shadow:0 4px 14px rgba(106,13,173,.22) }

/* ── CARD ── */
.pr-card {
  background:#fff; border-radius:var(--r);
  border:1px solid var(--border); overflow:hidden;
  box-shadow:var(--sh); margin-bottom:20px;
}
.pr-card-head {
  padding:15px 22px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
  background:linear-gradient(90deg,rgba(247,245,255,.7),#fff);
}
.pr-card-title {
  font-family:var(--ff-d); font-size:1.15rem; font-weight:300; color:var(--ink);
  display:flex; align-items:center; gap:8px;
}
.pr-card-title em { font-style:italic; color:var(--violet) }
.pr-card-title .dot { width:6px; height:6px; border-radius:50%; background:var(--violet); opacity:.45 }

/* ── ALERTS ── */
.pr-alert {
  display:flex; align-items:center; gap:10px; padding:13px 18px;
  border-radius:9px; margin-bottom:18px;
  font-family:var(--ff-b); font-size:13.5px; font-weight:500;
}
.pr-alert.success { background:var(--ok-bg);  color:var(--ok);  border:1px solid rgba(5,150,105,.2) }
.pr-alert.error   { background:var(--err-bg); color:var(--err); border:1px solid rgba(220,38,38,.2) }

/* ── FORM ── */
.pr-form { padding:24px 22px }
.pr-field { margin-bottom:18px }
.pr-label {
  font-family:var(--ff-b); font-size:11px; font-weight:700;
  letter-spacing:.12em; text-transform:uppercase;
  color:var(--muted); margin-bottom:7px; display:block;
}
.pr-input, .pr-textarea {
  width:100%; font-family:var(--ff-b); font-size:13.5px; font-weight:300;
  padding:11px 14px; background:var(--cream); border:1px solid var(--border);
  border-radius:8px; color:var(--ink); outline:none;
  transition:border-color .2s, box-shadow .2s;
}
.pr-input:focus, .pr-textarea:focus {
  border-color:var(--violet); box-shadow:0 0 0 3px rgba(106,13,173,.08); background:#fff;
}
.pr-input:disabled {
  background:#f3f4f6; color:var(--muted); cursor:not-allowed;
}
.pr-textarea { resize:vertical; min-height:80px; line-height:1.65 }
.pr-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px }
.pr-input-hint { font-family:var(--ff-b); font-size:11.5px; color:var(--muted); margin-top:5px }

/* Avatar upload area */
.pr-upload-area {
  border:2px dashed var(--border); border-radius:10px;
  padding:20px; text-align:center; cursor:pointer;
  transition:all .2s; position:relative;
}
.pr-upload-area:hover { border-color:var(--violet); background:rgba(106,13,173,.03) }
.pr-upload-area input[type=file] {
  position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%;
}
.pr-upload-ico { font-size:28px; margin-bottom:8px; opacity:.4 }
.pr-upload-text { font-family:var(--ff-b); font-size:12.5px; color:var(--muted); line-height:1.6 }
.pr-upload-text strong { color:var(--violet); font-weight:700 }

/* Preview */
.pr-img-preview {
  display:none; width:80px; height:80px; border-radius:14px;
  object-fit:cover; border:2px solid var(--border); margin:0 auto 10px;
}

/* Password strength */
.pr-strength { margin-top:7px; display:none }
.pr-strength-bar { height:4px; border-radius:20px; background:var(--border); overflow:hidden; margin-bottom:5px }
.pr-strength-fill { height:100%; border-radius:20px; width:0; transition:width .3s, background .3s }
.pr-strength-lbl { font-family:var(--ff-b); font-size:11.5px; color:var(--muted) }

.pr-submit {
  width:100%; font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.1em; text-transform:uppercase;
  padding:14px; border-radius:9px; border:none; cursor:pointer;
  background:linear-gradient(135deg,var(--navy),var(--violet));
  color:#fff; box-shadow:0 4px 18px rgba(106,13,173,.25);
  transition:all .25s; display:flex; align-items:center; justify-content:center; gap:8px;
}
.pr-submit:hover { transform:translateY(-2px); box-shadow:0 8px 26px rgba(106,13,173,.35) }

/* ── INFO LIST ── */
.pr-info-list { padding:4px 0 }
.pr-info-row {
  display:flex; align-items:center; gap:14px;
  padding:13px 22px; border-bottom:1px solid var(--border);
}
.pr-info-row:last-child { border-bottom:none }
.pr-info-ico {
  width:36px; height:36px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  background:var(--cream);
}
.pr-info-lbl { font-family:var(--ff-b); font-size:10.5px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); margin-bottom:3px }
.pr-info-val { font-family:var(--ff-b); font-size:13.5px; font-weight:500; color:var(--ink) }
.pr-info-val.empty { color:var(--muted); font-style:italic; font-weight:300 }

/* ── RECENT EVENTS ── */
.pr-ev-list { padding:8px 14px 14px }
.pr-ev-item {
  display:flex; align-items:center; gap:13px;
  padding:12px 14px; border-radius:9px;
  border:1px solid var(--border); margin-bottom:9px;
  text-decoration:none!important; transition:all .2s;
  background:#fff;
}
.pr-ev-item:hover { border-color:var(--violet); transform:translateX(3px); box-shadow:0 4px 16px rgba(106,13,173,.1) }
.pr-ev-ico {
  width:38px; height:38px; border-radius:9px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center; font-size:18px;
  background:var(--cream);
}
.pr-ev-name { font-family:var(--ff-b); font-size:13.5px; font-weight:600; color:var(--ink) }
.pr-ev-meta { font-family:var(--ff-b); font-size:11.5px; color:var(--muted); margin-top:2px }
.pr-ev-status {
  margin-left:auto; font-family:var(--ff-b); font-size:10px; font-weight:700;
  letter-spacing:.07em; text-transform:uppercase;
  padding:3px 10px; border-radius:20px; white-space:nowrap;
  display:inline-flex; align-items:center; gap:4px;
}
.pr-ev-status::before { content:''; width:5px; height:5px; border-radius:50%; background:currentColor }
.ev-planned   { background:rgba(106,13,173,.08); color:var(--violet) }
.ev-completed { background:var(--ok-bg); color:var(--ok) }

/* ── DANGER ZONE ── */
.pr-danger { padding:20px 22px }
.pr-danger-title { font-family:var(--ff-b); font-size:12px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--err); margin-bottom:10px }
.pr-danger-text  { font-family:var(--ff-b); font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:14px }
.pr-danger-btn {
  font-family:var(--ff-b); font-size:12px; font-weight:700;
  letter-spacing:.08em; text-transform:uppercase;
  padding:10px 20px; border-radius:8px;
  background:transparent; border:1px solid rgba(220,38,38,.3);
  color:var(--err); cursor:pointer; transition:all .2s;
}
.pr-danger-btn:hover { background:var(--err-bg); border-color:var(--err) }

/* tab panels */
.pr-panel { display:none }
.pr-panel.active { display:block }

/* ── RESPONSIVE ── */
@media(max-width:1000px){ .pr-layout{grid-template-columns:1fr} }
@media(max-width:700px){
  .pr-inner,.pr-body{padding-left:16px;padding-right:16px}
  .pr-stats{grid-template-columns:1fr 1fr}
  .pr-hstat:nth-child(3){border-top:1px solid rgba(255,255,255,.07)}
  .pr-hstat:nth-child(4){border-top:1px solid rgba(255,255,255,.07);border-right:none}
  .pr-row-2{grid-template-columns:1fr}
  .pr-tabs{flex-wrap:wrap}
}
</style>

<!-- ── HERO ── -->
<div class="pr-hero">
  <div class="pr-inner">

    <div class="pr-breadcrumb">
      <a href="../dashboard.php">Dashboard</a>
      <span class="sep">›</span>
      <span class="cur">My Profile</span>
    </div>

    <div class="pr-identity">
      <div class="pr-avatar-wrap">
        <div class="pr-avatar" id="heroAvatar">
          <?php if(!empty($user['profile_image']) && file_exists('../'.$user['profile_image'])): ?>
            <img src="<?= htmlspecialchars('../'.$user['profile_image']) ?>" alt="Avatar">
          <?php else: ?>
            <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
          <?php endif; ?>
        </div>
        <div class="pr-avatar-edit" onclick="document.getElementById('avatarFile').click()" title="Change photo">✏️</div>
      </div>
      <div class="pr-name-block">
        <?php
          $parts = explode(' ', $user['full_name'], 2);
          $first = $parts[0]; $last = $parts[1] ?? '';
        ?>
        <h1 class="pr-name"><?= htmlspecialchars($first) ?> <em><?= htmlspecialchars($last) ?></em></h1>
        <div class="pr-email">✉️ &nbsp;<?= htmlspecialchars($user['email']) ?></div>
        <div class="pr-tags">
          <span class="pr-tag role">👤 User</span>
          <span class="pr-tag member">🗓️ Since <?= $member_since ?></span>
          <span class="pr-tag active">● Active</span>
        </div>
      </div>
    </div>

    <!-- Stats -->
    

  </div>
</div>

<!-- ── BODY ── -->
<div class="pr-body">

  <!-- Alerts -->
  <?php if($success_msg): ?>
    <div class="pr-alert success">✅ &nbsp;<?= htmlspecialchars($success_msg) ?></div>
  <?php endif; ?>
  <?php if($error_msg): ?>
    <div class="pr-alert error">⚠️ &nbsp;<?= htmlspecialchars($error_msg) ?></div>
  <?php endif; ?>

  <div class="pr-layout">

    <!-- ══ LEFT COLUMN ══ -->
    <div>

      <!-- Tabs -->
      <div class="pr-tabs">
        <button class="pr-tab active" onclick="switchTab('profile', this)">👤 &nbsp;Edit Profile</button>
        <button class="pr-tab" onclick="switchTab('password', this)">🔒 &nbsp;Password</button>
      </div>

      <!-- ── PANEL: Edit Profile ── -->
      <div class="pr-panel active" id="panel-profile">
        <div class="pr-card">
          <div class="pr-card-head">
            <div class="pr-card-title"><span class="dot"></span>Personal <em>Information</em></div>
          </div>
          <div class="pr-form">
            <form method="POST" enctype="multipart/form-data">

              <!-- Avatar upload -->
              <div class="pr-field">
                <label class="pr-label">Profile Photo</label>
                <div class="pr-upload-area" id="uploadArea">
                  <img id="imgPreview" class="pr-img-preview" alt="Preview">
                  <input type="file" name="profile_image" id="avatarFile"
                    accept="image/jpeg,image/png,image/webp"
                    onchange="previewImage(this)">
                  <div class="pr-upload-ico" id="uploadIco">📷</div>
                  <div class="pr-upload-text">
                    <strong>Click to upload</strong> or drag & drop<br>
                    JPG, PNG, WebP — max 2MB
                  </div>
                </div>
              </div>

              <div class="pr-field">
                <label class="pr-label">Full Name <span style="color:#ef4444">*</span></label>
                <input type="text" name="full_name" class="pr-input"
                  value="<?= htmlspecialchars($user['full_name']) ?>" required>
              </div>

              <div class="pr-field">
                <label class="pr-label">Email Address</label>
                <input type="email" class="pr-input" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                <div class="pr-input-hint">Email cannot be changed. Contact support if needed.</div>
              </div>

              <div class="pr-row-2">
                <div class="pr-field">
                  <label class="pr-label">Mobile Number</label>
                  <input type="tel" name="mobile" class="pr-input"
                    placeholder="10-digit number"
                    value="<?= htmlspecialchars($user['mobile'] ?? '') ?>"
                    maxlength="10">
                </div>
                <div class="pr-field">
                  <label class="pr-label">City</label>
                  <input type="text" name="city" class="pr-input"
                    placeholder="Your city"
                    value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                </div>
              </div>

              <div class="pr-field">
                <label class="pr-label">Address</label>
                <input type="text" name="address" class="pr-input"
                  placeholder="Your address"
                  value="<?= htmlspecialchars($user['address'] ?? '') ?>">
              </div>

              <div class="pr-field">
                <label class="pr-label">Bio / About</label>
                <textarea name="bio" class="pr-textarea"
                  placeholder="Tell us a little about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
              </div>

              <button type="submit" name="update_profile" class="pr-submit">
                💾 &nbsp;Save Changes
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- ── PANEL: Change Password ── -->
      <div class="pr-panel" id="panel-password">
        <div class="pr-card">
          <div class="pr-card-head">
            <div class="pr-card-title"><span class="dot"></span>Change <em>Password</em></div>
          </div>
          <div class="pr-form">
            <form method="POST">

              <div class="pr-field">
                <label class="pr-label">Current Password <span style="color:#ef4444">*</span></label>
                <div style="position:relative">
                  <input type="password" name="current_password" class="pr-input"
                    id="curPass" placeholder="Enter current password" required
                    style="padding-right:44px">
                  <button type="button" onclick="toggleVis('curPass',this)"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--muted)">👁️</button>
                </div>
              </div>

              <div class="pr-field">
                <label class="pr-label">New Password <span style="color:#ef4444">*</span></label>
                <div style="position:relative">
                  <input type="password" name="new_password" class="pr-input"
                    id="newPass" placeholder="Min. 6 characters" required
                    oninput="checkStrength(this.value)" style="padding-right:44px">
                  <button type="button" onclick="toggleVis('newPass',this)"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--muted)">👁️</button>
                </div>
                <div class="pr-strength" id="strengthWrap">
                  <div class="pr-strength-bar">
                    <div class="pr-strength-fill" id="strengthFill"></div>
                  </div>
                  <div class="pr-strength-lbl" id="strengthLbl"></div>
                </div>
              </div>

              <div class="pr-field">
                <label class="pr-label">Confirm New Password <span style="color:#ef4444">*</span></label>
                <div style="position:relative">
                  <input type="password" name="confirm_password" class="pr-input"
                    id="confPass" placeholder="Re-enter new password" required
                    oninput="checkMatch()" style="padding-right:44px">
                  <button type="button" onclick="toggleVis('confPass',this)"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--muted)">👁️</button>
                </div>
                <div class="pr-input-hint" id="matchHint"></div>
              </div>

              <button type="submit" name="change_password" class="pr-submit">
                🔒 &nbsp;Update Password
              </button>
            </form>
          </div>
        </div>

        <!-- Danger zone -->
        <div class="pr-card">
          <div class="pr-card-head">
            <div class="pr-card-title"><span class="dot" style="background:#ef4444"></span>Danger <em style="color:#ef4444">Zone</em></div>
          </div>
          <div class="pr-danger">
            <div class="pr-danger-title">⚠️ Delete Account</div>
            <div class="pr-danger-text">
              Permanently delete your account and all associated data — events, bookings, expenses. This action cannot be undone.
            </div>
            <button class="pr-danger-btn" onclick="alert('Please contact support to delete your account.')">
              🗑️ &nbsp;Request Account Deletion
            </button>
          </div>
        </div>
      </div>

    </div>

    <!-- ══ RIGHT COLUMN ══ -->
    <div>

      <!-- Profile summary card -->
      <div class="pr-card">
        <div class="pr-card-head">
          <div class="pr-card-title"><span class="dot"></span>Profile <em>Summary</em></div>
        </div>
        <div class="pr-info-list">
          <div class="pr-info-row">
            <div class="pr-info-ico">👤</div>
            <div>
              <div class="pr-info-lbl">Full Name</div>
              <div class="pr-info-val"><?= htmlspecialchars($user['full_name']) ?></div>
            </div>
          </div>
          <div class="pr-info-row">
            <div class="pr-info-ico">✉️</div>
            <div>
              <div class="pr-info-lbl">Email</div>
              <div class="pr-info-val"><?= htmlspecialchars($user['email']) ?></div>
            </div>
          </div>
          <div class="pr-info-row">
            <div class="pr-info-ico">📞</div>
            <div>
              <div class="pr-info-lbl">Mobile</div>
              <div class="pr-info-val <?= empty($user['mobile'])?'empty':'' ?>">
                <?= !empty($user['mobile']) ? htmlspecialchars($user['mobile']) : 'Not set' ?>
              </div>
            </div>
          </div>
          <div class="pr-info-row">
            <div class="pr-info-ico">📍</div>
            <div>
              <div class="pr-info-lbl">City</div>
              <div class="pr-info-val <?= empty($user['city'])?'empty':'' ?>">
                <?= !empty($user['city']) ? htmlspecialchars($user['city']) : 'Not set' ?>
              </div>
            </div>
          </div>
          <div class="pr-info-row">
            <div class="pr-info-ico">🏠</div>
            <div>
              <div class="pr-info-lbl">Address</div>
              <div class="pr-info-val <?= empty($user['address'])?'empty':'' ?>">
                <?= !empty($user['address']) ? htmlspecialchars($user['address']) : 'Not set' ?>
              </div>
            </div>
          </div>
          <?php if(!empty($user['bio'])): ?>
          <div class="pr-info-row">
            <div class="pr-info-ico">📝</div>
            <div>
              <div class="pr-info-lbl">Bio</div>
              <div class="pr-info-val" style="font-size:13px;line-height:1.6">
                <?= htmlspecialchars($user['bio']) ?>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recent events -->
      <div class="pr-card">
        <div class="pr-card-head">
          <div class="pr-card-title"><span class="dot"></span>Recent <em>Events</em></div>
          <a href="my_events.php"
            style="font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--violet)!important;text-decoration:none!important;padding:5px 12px;border-radius:6px;border:1px solid var(--border);transition:all .2s"
            onmouseover="this.style.background='var(--violet)';this.style.color='#fff'"
            onmouseout="this.style.background='';this.style.color='var(--violet)'">
            All →
          </a>
        </div>
        <div class="pr-ev-list">
          <?php if(empty($recent_events)): ?>
          <div style="padding:24px;text-align:center">
            <div style="font-size:32px;margin-bottom:8px;opacity:.3">🎪</div>
            <p style="font-family:var(--ff-b);font-size:13px;color:var(--muted)">
              No events yet. <a href="create_event.php" style="color:var(--violet);font-weight:600;text-decoration:none">Create one →</a>
            </p>
          </div>
          <?php else: foreach($recent_events as $ev): ?>
          <a href="event_details.php?id=<?= $ev['event_id'] ?>" class="pr-ev-item">
            <div class="pr-ev-ico">🎪</div>
            <div style="flex:1;min-width:0">
              <div class="pr-ev-name"><?= htmlspecialchars($ev['category_name']) ?></div>
              <div class="pr-ev-meta">📍 <?= htmlspecialchars($ev['location']) ?> &nbsp;·&nbsp; <?= date('d M Y', strtotime($ev['event_date'])) ?></div>
            </div>
            <span class="pr-ev-status <?= $ev['status']==='Completed'?'ev-completed':'ev-planned' ?>">
              <?= $ev['status'] ?>
            </span>
          </a>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Quick links -->
      <div class="pr-card">
        <div class="pr-card-head">
          <div class="pr-card-title"><span class="dot"></span>Quick <em>Links</em></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:14px">
          <?php
          $links = [
            ['my_events.php',      '📅', 'My Events'],
            ['bookings.php',       '📋', 'Bookings'],
            ['search_services.php','🔍', 'Find Services'],
            ['expenses.php',       '💰', 'Expenses'],
          ];
          foreach($links as $l): ?>
          <a href="<?= $l[0] ?>"
            style="display:flex;flex-direction:column;align-items:center;gap:7px;padding:14px 10px;border-radius:9px;background:var(--cream);border:1px solid var(--border);font-family:var(--ff-b);font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--violet)!important;text-decoration:none!important;transition:all .2s"
            onmouseover="this.style.background='var(--violet)';this.style.color='#fff!important';this.style.transform='translateY(-2px)'"
            onmouseout="this.style.background='var(--cream)';this.style.color='var(--violet)';this.style.transform=''">
            <span style="font-size:20px"><?= $l[1] ?></span>
            <?= $l[2] ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
// ── Tab switching ──
function switchTab(name, btn) {
  document.querySelectorAll('.pr-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.pr-tab').forEach(t => t.classList.remove('active'));
  document.getElementById('panel-' + name).classList.add('active');
  btn.classList.add('active');
}

// ── Image preview ──
function previewImage(input) {
  const file = input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const prev = document.getElementById('imgPreview');
    const ico  = document.getElementById('uploadIco');
    prev.src = e.target.result;
    prev.style.display = 'block';
    if (ico) ico.style.display = 'none';
    // Update hero avatar preview
    const hero = document.getElementById('heroAvatar');
    if (hero) hero.innerHTML = `<img src="${e.target.result}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">`;
  };
  reader.readAsDataURL(file);
}

// ── Password visibility toggle ──
function toggleVis(id, btn) {
  const inp = document.getElementById(id);
  if (!inp) return;
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.textContent = inp.type === 'password' ? '👁️' : '🙈';
}

// ── Password strength ──
function checkStrength(val) {
  const wrap = document.getElementById('strengthWrap');
  const fill = document.getElementById('strengthFill');
  const lbl  = document.getElementById('strengthLbl');
  if (!wrap) return;
  wrap.style.display = val ? 'block' : 'none';
  let score = 0;
  if (val.length >= 6)  score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val))   score++;
  if (/[0-9]/.test(val))   score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;
  const levels = ['','Weak','Fair','Good','Strong','Very Strong'];
  const colors = ['','#ef4444','#f59e0b','#3b82f6','#10b981','#059669'];
  const pcts   = [0, 20, 40, 60, 80, 100];
  fill.style.width      = pcts[score] + '%';
  fill.style.background = colors[score];
  lbl.textContent       = levels[score] || '';
  lbl.style.color       = colors[score];
}

// ── Password match check ──
function checkMatch() {
  const np = document.getElementById('newPass')?.value || '';
  const cp = document.getElementById('confPass')?.value || '';
  const hint = document.getElementById('matchHint');
  if (!hint || !cp) return;
  if (np === cp) {
    hint.textContent = '✅ Passwords match';
    hint.style.color = 'var(--ok)';
  } else {
    hint.textContent = '❌ Passwords do not match';
    hint.style.color = 'var(--err)';
  }
}

// ── Drag & drop on upload area ──
const ua = document.getElementById('uploadArea');
if (ua) {
  ua.addEventListener('dragover', e => { e.preventDefault(); ua.style.borderColor='var(--violet)'; });
  ua.addEventListener('dragleave', () => { ua.style.borderColor=''; });
  ua.addEventListener('drop', e => {
    e.preventDefault(); ua.style.borderColor='';
    const inp = document.getElementById('avatarFile');
    if (inp && e.dataTransfer.files.length) {
      inp.files = e.dataTransfer.files;
      previewImage(inp);
    }
  });
}
</script>

<?php require_once '../includes/footer.php'; ?>
