<?php
// ============================================================
//  EVENTO - Register Page
//  Original split design + Full PHP & JS validation
// ============================================================
$page_title = "Register";
$base = "";
require_once 'config/db.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php'); exit;
}

$errors = [];
$old    = [];
$selected_role = $_POST['role'] ?? $_GET['role'] ?? 'user';

$cities        = ['Ahmedabad','Surat','Vadodara','Rajkot','Gandhinagar','Anand','Bharuch'];
$service_types = ['Catering','Decoration','Photography','Venue Booking','Music & DJ',
                  'Makeup Artist','Event Management','Transportation','Lighting & Sound','Other'];

$allowed_email_domains = [
    'gmail.com','yahoo.com','yahoo.in','yahoo.co.in',
    'outlook.com','hotmail.com','hotmail.in','live.com',
    'icloud.com','me.com','rediffmail.com','rediff.com',
    'protonmail.com','proton.me','ymail.com','googlemail.com',
    'aol.com','zoho.com','tutanota.com','gmx.com',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old          = $_POST;
    $role         = trim($_POST['role']             ?? 'user');
    $first_name   = trim($_POST['first_name']       ?? '');
    $last_name    = trim($_POST['last_name']        ?? '');
    $email        = strtolower(trim($_POST['email'] ?? ''));
    $phone        = trim($_POST['phone']            ?? '');
    $city         = trim($_POST['city']             ?? '');
    $service_type = trim($_POST['service_type']     ?? '');
    $base_price   = trim($_POST['base_price']       ?? '');
    $experience   = trim($_POST['experience']       ?? '0');
    $password     = $_POST['password']              ?? '';
    $confirm      = $_POST['confirm_password']      ?? '';
    $terms        = isset($_POST['terms']);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'register_form')) {
        $errors['general'] = 'Your session expired. Please refresh and try again.';
    }

    if (!in_array($role, ['user', 'provider'], true)) {
        $errors['general'] = 'Invalid account role selected.';
        $role = 'user';
    }

    // ── Validate ──────────────────────────────────────────
    if (empty($first_name))
        $errors['first_name'] = 'First name is required.';
    elseif (!preg_match('/^[a-zA-Z]+$/', $first_name))
        $errors['first_name'] = 'First name must contain letters only.';

    if (empty($last_name))
        $errors['last_name'] = 'Last name is required.';
    elseif (!preg_match('/^[a-zA-Z]+$/', $last_name))
        $errors['last_name'] = 'Last name must contain letters only.';

    if (empty($email))
        $errors['email'] = 'Email address is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Please enter a valid email address.';
    else {
        $domain = strtolower(explode('@', $email)[1] ?? '');
        if (!in_array($domain, $allowed_email_domains))
            $errors['email'] = 'Please use Gmail, Yahoo, Outlook, Hotmail, iCloud or Rediffmail.';
    }

    if (empty($phone))
        $errors['phone'] = 'Phone number is required.';
    elseif (!preg_match('/^[6-9][0-9]{9}$/', $phone))
        $errors['phone'] = 'Phone must be 10 digits starting with 6–9.';

    if (empty($city))
        $errors['city'] = 'Please select your city.';

    if (empty($password))
        $errors['password'] = 'Password is required.';
    elseif (strlen($password) < 8)
        $errors['password'] = 'Password must be at least 8 characters.';
    elseif (!preg_match('/[A-Z]/', $password))
        $errors['password'] = 'Password needs an uppercase letter.';
    elseif (!preg_match('/[a-z]/', $password))
        $errors['password'] = 'Password needs a lowercase letter.';
    elseif (!preg_match('/[0-9]/', $password))
        $errors['password'] = 'Password needs a number.';
    elseif (!preg_match('/[\W_]/', $password))
        $errors['password'] = 'Password needs a special character (@#$! etc).';

    if (empty($errors['password']) && $password !== $confirm)
        $errors['confirm_password'] = 'Passwords do not match.';

    if (!$terms)
        $errors['terms'] = 'You must agree to Terms of Service.';

    if ($role === 'provider') {
        if (empty($service_type))
            $errors['service_type'] = 'Service type is required.';
        if (empty($base_price) || !is_numeric($base_price) || (float)$base_price < 100)
            $errors['base_price'] = 'Valid starting price (min ₹100) is required.';
    }

    if (empty($errors)) {
        try {
            // Check duplicate email
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['email'] = 'This email is already registered. Please login.';
            } else {
                $hashed    = password_hash($password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;

                // Insert user
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, password, role, mobile, city)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$full_name, $email, $hashed, $role, $phone, $city]);
                $new_id = $pdo->lastInsertId();

                // Insert provider details if needed
                if ($role === 'provider') {
                    $stmt2 = $pdo->prepare("
                        INSERT INTO service_providers (user_id, service_type, experience, price, availability)
                        VALUES (?, ?, ?, ?, 1)
                    ");
                    $stmt2->execute([$new_id, $service_type, (int)$experience ?: 0, $base_price]);
                }

                header('Location: login.php?registered=1&role=' . urlencode($role));
                exit;
            }
        } catch (Exception $ex) {
            $errors['general'] = 'Registration failed. Please try again.';
        }
    }
    $selected_role = $role;
}

// Helper: field class
function fc($f, $errors, $old) {
    if (isset($errors[$f]))  return 'ev-input is-invalid';
    if (!empty($old[$f]))    return 'ev-input is-valid';
    return 'ev-input';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — Evento</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link href="assets/css/evento-global.css" rel="stylesheet">
<style>
body { margin:0; padding:0; background:#fff; }

/* ── Toast ── */
#toast-wrap {
    position:fixed; top:20px; right:20px; z-index:99999;
    display:flex; flex-direction:column; gap:10px; width:320px; pointer-events:none;
}
.ev-toast {
    background:#fff; border-radius:12px;
    box-shadow:0 8px 30px rgba(0,0,0,.13);
    display:flex; align-items:flex-start; gap:12px;
    padding:14px 16px 12px; pointer-events:all;
    border-left:4px solid #dc3545; position:relative; overflow:hidden;
    animation:tIn .3s ease forwards;
}
.ev-toast.tok { border-left-color:#28a745; }
.t-ico  { font-size:20px; flex-shrink:0; }
.t-head { font-weight:700; font-size:13px; color:#111; margin-bottom:2px; }
.t-msg  { font-size:12px; color:#666; line-height:1.4; }
.t-x    { position:absolute; top:8px; right:10px; background:none; border:none; font-size:14px; cursor:pointer; color:#ccc; }
.t-bar  { position:absolute; bottom:0; left:0; height:3px; background:#dc3545; }
.ev-toast.tok .t-bar { background:#28a745; }
@keyframes tIn  { from{opacity:0;transform:translateX(40px)} to{opacity:1;transform:none} }
@keyframes tOut { from{opacity:1} to{opacity:0;transform:translateX(40px)} }
@keyframes tBar { from{width:100%} to{width:0} }

/* ── Layout ── */
.ev-auth-wrap { min-height:100vh; display:grid; grid-template-columns:1fr 1.4fr; }

/* ── Left Panel ── */
.ev-auth-left {
    background:linear-gradient(150deg,#1a1a6e 0%,#2D0E7A 52%,#3b0f8c 100%);
    display:flex; flex-direction:column; justify-content:center;
    padding:80px 6vw; position:sticky; top:0; height:100vh; overflow:hidden;
}
.ev-auth-left::before {
    content:''; position:absolute; inset:0;
    background-image:radial-gradient(circle,rgba(255,255,255,.04) 1px,transparent 1px);
    background-size:28px 28px; pointer-events:none;
}
.ev-auth-left-bg {
    position:absolute; inset:0;
    background-image:url('assets/img/gallery/Decoration.jpg');
    background-size:cover; background-position:center;
    opacity:.1; filter:saturate(.3);
}

/* ── Right Panel ── */
.ev-auth-right { background:#fff; padding:50px 6vw; overflow-y:auto; }
.ev-auth-box   { width:100%; max-width:520px; margin:0 auto; }

/* ── Role Tabs ── */
.ev-role-tabs {
    display:flex; gap:0; border:1px solid var(--ev-border);
    border-radius:4px; overflow:hidden; margin-bottom:28px;
}
.ev-role-tab {
    flex:1; padding:12px 8px; text-align:center;
    font-family:var(--ff-body); font-size:12px; font-weight:700;
    letter-spacing:.08em; text-transform:uppercase;
    color:var(--ev-muted); background:var(--ev-cream);
    border:none; cursor:pointer; transition:all .2s;
}
.ev-role-tab.active {
    background:linear-gradient(135deg,var(--ev-navy),var(--ev-violet));
    color:#fff; -webkit-text-fill-color:#fff;
}

/* ── Input States ── */
.ev-input.is-invalid {
    border-color:#dc3545 !important;
    background:#fff5f5 !important;
    box-shadow:0 0 0 3px rgba(220,53,69,.1) !important;
}
.ev-input.is-valid {
    border-color:#28a745 !important;
    background:#f6fff8 !important;
}
.err-msg {
    font-size:12px; color:#dc3545; margin-top:5px;
    display:none; font-family:var(--ff-body);
}
.err-msg.show { display:block; }

/* ── Password strength bar ── */
.pw-bar-wrap { height:4px; background:#eee; border-radius:99px; margin-top:7px; overflow:hidden; }
.pw-bar      { height:100%; width:0; border-radius:99px; transition:all .3s; }
.pw-hint     { font-size:11.5px; color:#aaa; margin-top:4px; font-style:italic; }

/* ── Eye button ── */
.pw-wrap     { position:relative; }
.pw-wrap .ev-input { padding-right:42px; }
.eye-btn     { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; font-size:16px; cursor:pointer; padding:0; }

/* ── Provider section ── */
.provider-sec { display:none; }
.provider-sec.show { display:block; }
.provider-badge {
    background:#f5f0ff; border:1px solid #d0c8ff; border-radius:8px;
    padding:10px 14px; margin-bottom:16px; font-size:13px;
    color:#2e0e8c; font-weight:600;
}

/* ── Email hint ── */
.email-hint {
    background:#f5f0ff; border:1px solid #d0c8ff; border-radius:7px;
    padding:7px 11px; margin-top:6px; font-size:11.5px; color:#555;
}
.email-hint strong { color:#2e0e8c; }

@media(max-width:768px){
    .ev-auth-wrap{grid-template-columns:1fr;}
    .ev-auth-left{display:none;}
    .ev-auth-right{padding:40px 5vw;}
}
</style>
</head>
<body>

<div id="toast-wrap"></div>

<div class="ev-auth-wrap">

  <!-- ══ LEFT ══ -->
  <div class="ev-auth-left">
    <div class="ev-auth-left-bg"></div>
    <div style="position:relative;z-index:2;">
      <a href="index.php" style="text-decoration:none!important;display:block;margin-bottom:48px;">
        <div style="font-family:'Bebas Neue',sans-serif;font-size:38px;letter-spacing:6px;color:#fff;">
          EV<span style="background:linear-gradient(135deg,#E8A838,#F5C76A);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EN</span>TO
        </div>
      </a>
      <h2 style="font-family:var(--ff-display);font-size:clamp(2rem,3.5vw,3rem);font-weight:300;color:#fff;line-height:1.1;margin-bottom:20px;text-shadow:0 0 40px rgba(106,13,173,.6);">
        Join Gujarat's<br>Largest <em style="font-style:italic;color:var(--ev-gold2);-webkit-text-fill-color:var(--ev-gold2);">Event Network.</em>
      </h2>
      <p style="font-family:var(--ff-body);font-size:14.5px;font-weight:300;color:rgba(255,255,255,.5);line-height:1.8;margin-bottom:40px;max-width:340px;">
        Create an account to start planning events or list your services as a provider.
      </p>
      <?php foreach(['Free account — no credit card needed','Access 200+ verified service providers','Real-time budget tracking tools','Book services in minutes'] as $perk): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
        <div style="width:20px;height:20px;border-radius:50%;background:rgba(232,168,56,.2);border:1px solid rgba(232,168,56,.4);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <span style="color:var(--ev-gold);font-size:10px;">✓</span>
        </div>
        <span style="font-family:var(--ff-body);font-size:13.5px;font-weight:300;color:rgba(255,255,255,.6);"><?=$perk?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ══ RIGHT ══ -->
  <div class="ev-auth-right">
    <div class="ev-auth-box">

      <a href="index.php" style="text-decoration:none!important;display:block;margin-bottom:36px;">
        <div style="font-family:'Bebas Neue',sans-serif;font-size:30px;letter-spacing:5px;color:var(--ev-navy);">
          EV<span style="background:linear-gradient(135deg,var(--ev-navy),var(--ev-violet));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EN</span>TO
        </div>
      </a>

      <h1 style="font-family:var(--ff-display);font-size:2.2rem;font-weight:300;color:var(--ev-ink);margin-bottom:6px;">Create Your Account</h1>
      <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;">It's free and takes less than 2 minutes.</p>

      <!-- Role Tabs -->
      <div class="ev-role-tabs">
        <button class="ev-role-tab <?=$selected_role==='user'?'active':''?>" onclick="setRole('user',this)">Event Planner</button>
        <button class="ev-role-tab <?=$selected_role==='provider'?'active':''?>" onclick="setRole('provider',this)">Service Provider</button>
      </div>

      <?php if(!empty($errors['general'])): ?>
      <div style="background:#fef0f0;border:1px solid #c0392b;border-radius:6px;padding:13px 16px;margin-bottom:20px;font-size:13.5px;color:#c0392b;">
        ✕ <?=htmlspecialchars($errors['general'])?>
      </div>
      <?php endif; ?>

      <?php if(isset($_GET['error'])): ?>
      <div style="background:#fef0f0;border:1px solid #c0392b;border-radius:4px;padding:14px 18px;margin-bottom:24px;font-size:13.5px;color:#c0392b;">
        ✕ <?=htmlspecialchars($_GET['error'])?>
      </div>
      <?php endif; ?>

      <form action="register.php" method="POST" id="regForm" novalidate autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken('register_form'))?>">
        <input type="hidden" name="role" id="roleInput" value="<?=htmlspecialchars($selected_role)?>">

        <div class="row g-3">

          <!-- First Name -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">First Name <span style="color:#ef4444">*</span></label>
              <input type="text" name="first_name" id="inp_first_name"
                     class="<?=fc('first_name',$errors,$old)?>"
                     placeholder="Raj"
                     value="<?=htmlspecialchars($old['first_name']??'')?>">
              <div class="err-msg <?=!empty($errors['first_name'])?'show':''?>" id="err_first_name">
                <?=htmlspecialchars($errors['first_name']??'')?>
              </div>
            </div>
          </div>

          <!-- Last Name -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">Last Name <span style="color:#ef4444">*</span></label>
              <input type="text" name="last_name" id="inp_last_name"
                     class="<?=fc('last_name',$errors,$old)?>"
                     placeholder="Mehta"
                     value="<?=htmlspecialchars($old['last_name']??'')?>">
              <div class="err-msg <?=!empty($errors['last_name'])?'show':''?>" id="err_last_name">
                <?=htmlspecialchars($errors['last_name']??'')?>
              </div>
            </div>
          </div>

          <!-- Email -->
          <div class="col-12">
            <div class="ev-form-group">
              <label class="ev-label">Email Address <span style="color:#ef4444">*</span></label>
              <input type="email" name="email" id="inp_email"
                     class="<?=fc('email',$errors,$old)?>"
                     placeholder="raj@gmail.com"
                     value="<?=htmlspecialchars($old['email']??'')?>">
              <div class="err-msg <?=!empty($errors['email'])?'show':''?>" id="err_email">
                <?=htmlspecialchars($errors['email']??'')?>
              </div>
            </div>
          </div>

          <!-- Phone -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">Phone Number <span style="color:#ef4444">*</span></label>
              <input type="tel" name="phone" id="inp_phone"
                     class="<?=fc('phone',$errors,$old)?>"
                     placeholder="9876543210" maxlength="10"
                     value="<?=htmlspecialchars($old['phone']??'')?>">
              <div class="err-msg <?=!empty($errors['phone'])?'show':''?>" id="err_phone">
                <?=htmlspecialchars($errors['phone']??'')?>
              </div>
            </div>
          </div>

          <!-- City -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">City <span style="color:#ef4444">*</span></label>
              <select name="city" id="inp_city" class="<?=fc('city',$errors,$old)?> ev-select">
                <option value="">Select City</option>
                <?php foreach($cities as $c): ?>
                <option value="<?=$c?>" <?=(($old['city']??'')===$c)?'selected':''?>><?=$c?></option>
                <?php endforeach; ?>
              </select>
              <div class="err-msg <?=!empty($errors['city'])?'show':''?>" id="err_city">
                <?=htmlspecialchars($errors['city']??'')?>
              </div>
            </div>
          </div>

          <!-- Provider Fields -->
          <div class="col-12 provider-sec <?=$selected_role==='provider'?'show':''?>" id="providerFields">
            <div class="provider-badge">🏢 Service Provider Details</div>
            <div class="row g-3">

              <!-- Service Type -->
              <div class="col-12">
                <div class="ev-form-group">
                  <label class="ev-label">Service Type <span style="color:#ef4444">*</span></label>
                  <select name="service_type" id="inp_service_type" class="<?=fc('service_type',$errors,$old)?> ev-select">
                    <option value="">Select Service</option>
                    <?php foreach($service_types as $s): ?>
                    <option value="<?=$s?>" <?=(($old['service_type']??'')===$s)?'selected':''?>><?=$s?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="err-msg <?=!empty($errors['service_type'])?'show':''?>" id="err_service_type">
                    <?=htmlspecialchars($errors['service_type']??'')?>
                  </div>
                </div>
              </div>

              <!-- Starting Price + Experience -->
              <div class="col-md-6">
                <div class="ev-form-group">
                  <label class="ev-label">Starting Price (₹) <span style="color:#ef4444">*</span></label>
                  <input type="number" name="base_price" id="inp_base_price" min="100"
                         class="<?=fc('base_price',$errors,$old)?> ev-input"
                         placeholder="e.g. 5000"
                         value="<?=htmlspecialchars($old['base_price']??'')?>">
                  <div class="err-msg <?=!empty($errors['base_price'])?'show':''?>" id="err_base_price">
                    <?=htmlspecialchars($errors['base_price']??'')?>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="ev-form-group">
                  <label class="ev-label">Experience (Yrs) <small style="color:#aaa;font-weight:400">(Optional)</small></label>
                  <input type="number" name="experience" id="inp_experience" min="0" max="50"
                         class="ev-input"
                         placeholder="e.g. 5"
                         value="<?=htmlspecialchars($old['experience']??'')?>">
                </div>
              </div>

            </div>
          </div>

          <!-- Password -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">Password <span style="color:#ef4444">*</span></label>
              <div class="pw-wrap">
                <input type="password" name="password" id="inp_password"
                       class="<?=fc('password',$errors,$old)?>"
                       placeholder="Min. 8 characters">
                <button type="button" class="eye-btn" onclick="togglePw('inp_password',this)">👁️</button>
              </div>
              <div class="pw-bar-wrap"><div class="pw-bar" id="pwBar"></div></div>
              <div class="pw-hint" id="pwHint">Use uppercase, lowercase, number &amp; special char</div>
              <div class="err-msg <?=!empty($errors['password'])?'show':''?>" id="err_password">
                <?=htmlspecialchars($errors['password']??'')?>
              </div>
            </div>
          </div>

          <!-- Confirm Password -->
          <div class="col-md-6">
            <div class="ev-form-group">
              <label class="ev-label">Confirm Password <span style="color:#ef4444">*</span></label>
              <div class="pw-wrap">
                <input type="password" name="confirm_password" id="inp_confirm"
                       class="<?=fc('confirm_password',$errors,$old)?>"
                       placeholder="Re-enter password">
                <button type="button" class="eye-btn" onclick="togglePw('inp_confirm',this)">👁️</button>
              </div>
              <div class="err-msg <?=!empty($errors['confirm_password'])?'show':''?>" id="err_confirm">
                <?=htmlspecialchars($errors['confirm_password']??'')?>
              </div>
            </div>
          </div>

          <!-- Terms -->
          <div class="col-12">
            <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:4px;">
              <input type="checkbox" name="terms" id="termsChk"
                     style="accent-color:var(--ev-violet);width:15px;height:15px;margin-top:3px;flex-shrink:0;"
                     <?=!empty($old['terms'])?'checked':''?>>
              <label for="termsChk" style="font-family:var(--ff-body);font-size:13px;color:var(--ev-muted);cursor:pointer;line-height:1.5;">
                I agree to the
                <a href="#" style="color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;">Terms of Service</a>
                and
                <a href="#" style="color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;">Privacy Policy</a>
              </label>
            </div>
            <div class="err-msg <?=!empty($errors['terms'])?'show':''?>" id="err_terms">
              <?=htmlspecialchars($errors['terms']??'')?>
            </div>
          </div>

          <!-- Submit -->
          <div class="col-12">
            <button type="submit" class="ev-btn ev-btn-gold" style="width:100%;" id="btnSubmit">
              <span id="btnText">Create Account →</span>
            </button>
          </div>

        </div>
      </form>

      <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);text-align:center;margin-top:24px;">
        Already have an account?
        <a href="login.php" style="color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;font-weight:700;">Sign In →</a>
      </p>

    </div>
  </div>

</div>

<script>
// ── Allowed email domains ──────────────────────────────────
var allowedDomains = ['gmail.com','yahoo.com','yahoo.in','yahoo.co.in','outlook.com','hotmail.com',
  'hotmail.in','live.com','icloud.com','me.com','rediffmail.com','rediff.com','protonmail.com',
  'proton.me','ymail.com','googlemail.com','aol.com','zoho.com','tutanota.com','gmx.com'];

// ── Toast ──────────────────────────────────────────────────
function showToast(type, title, msg, ms) {
    ms = ms || 4500;
    var wrap = document.getElementById('toast-wrap');
    var el = document.createElement('div');
    el.className = 'ev-toast' + (type==='ok'?' tok':'');
    el.innerHTML = '<div class="t-ico">'+(type==='ok'?'✅':'❌')+'</div>'
        +'<div><div class="t-head">'+title+'</div><div class="t-msg">'+msg+'</div></div>'
        +'<button class="t-x" onclick="this.parentNode.remove()">✕</button>'
        +'<div class="t-bar" style="animation:tBar '+(ms/1000)+'s linear forwards"></div>';
    wrap.appendChild(el);
    setTimeout(function(){ el.style.animation='tOut .3s forwards'; setTimeout(function(){ el.remove(); },300); }, ms);
}

// ── Field helpers ─────────────────────────────────────────
function setOk(id)      { var el=document.getElementById(id); if(el){el.classList.add('is-valid');el.classList.remove('is-invalid');} hideErr('err_'+id.replace('inp_','')); }
function setErr(id,msg) { var el=document.getElementById(id); if(el){el.classList.add('is-invalid');el.classList.remove('is-valid');} showErr('err_'+id.replace('inp_',''),msg); }
function showErr(id,msg){ var el=document.getElementById(id); if(el){el.textContent=msg;el.classList.add('show');} }
function hideErr(id)    { var el=document.getElementById(id); if(el){el.classList.remove('show');} }

// ── Role toggle ───────────────────────────────────────────
function setRole(role, btn) {
    document.querySelectorAll('.ev-role-tab').forEach(function(b){ b.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('roleInput').value = role;
    var ps = document.getElementById('providerFields');
    if(role==='provider') ps.classList.add('show'); else ps.classList.remove('show');
    document.getElementById('btnText').textContent = role==='provider' ? 'Register as Provider →' : 'Create Account →';
}

// ── Eye toggle ────────────────────────────────────────────
function togglePw(id, btn) {
    var inp = document.getElementById(id);
    inp.type = inp.type==='password' ? 'text' : 'password';
    btn.textContent = inp.type==='password' ? '👁️' : '🙈';
}

// ── Live: First Name ──────────────────────────────────────
document.getElementById('inp_first_name').addEventListener('input', function() {
    this.value = this.value.replace(/[^a-zA-Z]/g,'');
    if (!this.value.trim()) setErr('inp_first_name','First name is required.');
    else setOk('inp_first_name');
});

// ── Live: Last Name ───────────────────────────────────────
document.getElementById('inp_last_name').addEventListener('input', function() {
    this.value = this.value.replace(/[^a-zA-Z]/g,'');
    if (!this.value.trim()) setErr('inp_last_name','Last name is required.');
    else setOk('inp_last_name');
});

// ── Live: Phone ───────────────────────────────────────────
document.getElementById('inp_phone').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g,'').slice(0,10);
    var v = this.value;
    if (!v) setErr('inp_phone','Phone number is required.');
    else if (!/^[6-9][0-9]{9}$/.test(v)) setErr('inp_phone','10-digit number starting with 6–9.');
    else setOk('inp_phone');
});

// ── Live: Email ───────────────────────────────────────────
document.getElementById('inp_email').addEventListener('blur', function() {
    var v = this.value.trim();
    if (!v) { setErr('inp_email','Email is required.'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { setErr('inp_email','Enter a valid email address.'); return; }
    var dom = v.split('@')[1].toLowerCase();
    if (allowedDomains.indexOf(dom) === -1) { setErr('inp_email','Use Gmail, Yahoo, Outlook, Hotmail, iCloud or Rediffmail.'); return; }
    setOk('inp_email');
});

// ── Live: City ────────────────────────────────────────────
document.getElementById('inp_city').addEventListener('change', function() {
    if (!this.value) setErr('inp_city','Please select your city.');
    else setOk('inp_city');
});

// ── Live: Service Type ────────────────────────────────────
document.getElementById('inp_service_type').addEventListener('change', function() {
    if (!this.value) setErr('inp_service_type','Please select your service type.');
    else setOk('inp_service_type');
});

// ── Live: Starting Price ─────────────────────────────────
document.getElementById('inp_base_price').addEventListener('input', function() {
    var v = parseFloat(this.value);
    if (!this.value) setErr('inp_base_price','Starting price is required.');
    else if (isNaN(v) || v < 100) setErr('inp_base_price','Minimum starting price is ₹100.');
    else setOk('inp_base_price');
});

// ── Live: Password strength ───────────────────────────────
document.getElementById('inp_password').addEventListener('input', function() {
    var v = this.value, s = 0;
    var bar = document.getElementById('pwBar'), hint = document.getElementById('pwHint');
    if (v.length>=8)  s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[a-z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[\W_]/.test(v)) s++;
    var lv=['','Very Weak','Weak','Fair','Strong','Very Strong'];
    var cl=['#eee','#ef4444','#f97316','#eab308','#22c55e','#16a34a'];
    var w=['0%','20%','40%','60%','80%','100%'];
    bar.style.width=w[s]; bar.style.background=cl[s];
    hint.textContent = s ? 'Strength: '+lv[s] : 'Use uppercase, lowercase, number & special char';
    hint.style.color = cl[s]||'#aaa';
    var err='';
    if (!v) err='Password is required.';
    else if (v.length<8) err='At least 8 characters required.';
    else if (!/[A-Z]/.test(v)) err='Add an uppercase letter.';
    else if (!/[a-z]/.test(v)) err='Add a lowercase letter.';
    else if (!/[0-9]/.test(v)) err='Add a number.';
    else if (!/[\W_]/.test(v)) err='Add a special character (@#$! etc).';
    if(err) setErr('inp_password',err); else setOk('inp_password');
    var c = document.getElementById('inp_confirm').value;
    if (c) { if(c!==v) setErr('inp_confirm','Passwords do not match.'); else setOk('inp_confirm'); }
});

// ── Live: Confirm Password ────────────────────────────────
document.getElementById('inp_confirm').addEventListener('input', function() {
    var pw = document.getElementById('inp_password').value;
    if (!this.value) setErr('inp_confirm','Please confirm your password.');
    else if (this.value!==pw) setErr('inp_confirm','Passwords do not match.');
    else setOk('inp_confirm');
});

// ── Submit validation ─────────────────────────────────────
document.getElementById('regForm').addEventListener('submit', function(e) {
    var errs = [], role = document.getElementById('roleInput').value;

    var fn = document.getElementById('inp_first_name').value.trim();
    var ln = document.getElementById('inp_last_name').value.trim();
    if (!fn) { setErr('inp_first_name','First name is required.'); errs.push('First name required.'); }
    if (!ln) { setErr('inp_last_name','Last name is required.'); errs.push('Last name required.'); }

    var em = document.getElementById('inp_email').value.trim();
    if (!em) { setErr('inp_email','Email is required.'); errs.push('Email required.'); }
    else {
        var dom = em.split('@')[1]?.toLowerCase();
        if (!dom || allowedDomains.indexOf(dom)===-1) { setErr('inp_email','Use a valid email provider.'); errs.push('Invalid email provider.'); }
    }

    var ph = document.getElementById('inp_phone').value.trim();
    if (!ph || !/^[6-9][0-9]{9}$/.test(ph)) { setErr('inp_phone','Valid 10-digit phone required.'); errs.push('Valid phone required.'); }

    var ci = document.getElementById('inp_city').value;
    if (!ci) { setErr('inp_city','Please select your city.'); errs.push('City required.'); }

    var pw = document.getElementById('inp_password').value;
    if (!pw || pw.length<8 || !/[A-Z]/.test(pw) || !/[a-z]/.test(pw) || !/[0-9]/.test(pw) || !/[\W_]/.test(pw)) {
        setErr('inp_password','Password does not meet requirements.'); errs.push('Password invalid.');
    }
    var cp = document.getElementById('inp_confirm').value;
    if (pw !== cp) { setErr('inp_confirm','Passwords do not match.'); errs.push('Passwords do not match.'); }

    if (role === 'provider') {
        var st = document.getElementById('inp_service_type').value;
        var bp = document.getElementById('inp_base_price').value;
        if (!st) { setErr('inp_service_type','Service type required.'); errs.push('Service type required.'); }
        if (!bp || parseFloat(bp)<100) { setErr('inp_base_price','Min ₹100 starting price required.'); errs.push('Starting price required.'); }
    }

    if (!document.getElementById('termsChk').checked) {
        showErr('err_terms','You must agree to Terms of Service.');
        errs.push('Terms agreement required.');
    } else hideErr('err_terms');

    if (errs.length > 0) {
        e.preventDefault();
        showToast('err', 'Please fix '+errs.length+' error'+(errs.length>1?'s':''), errs[0], 5000);
        var firstErrEl = document.querySelector('.is-invalid');
        if (firstErrEl) firstErrEl.scrollIntoView({behavior:'smooth',block:'center'});
    }
});

// ── Show PHP errors as toasts ─────────────────────────────
window.addEventListener('DOMContentLoaded', function() {
    var phpErrors = <?=json_encode($errors)?>;
    var keys = Object.keys(phpErrors).filter(function(k){ return k!=='general'; });
    keys.forEach(function(k, i) {
        setTimeout(function(){ showToast('err','Error',phpErrors[k],6000); }, i*250);
    });
});
</script>
</body>
</html>
