<?php
// ============================================================
//  EVENTO - Login Page  (Admin button REMOVED for security)
// ============================================================
$page_title = "Login";
$base = "";
require_once 'config/db.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php'); exit;
}

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old      = $_POST;
    $email    = strtolower(trim($_POST['email']    ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'login_form')) {
        $errors['general'] = 'Your session expired. Please try again.';
    }

    // ── Validate ──────────────────────────────────────
    if (empty($email))
        $errors['email'] = 'Email address is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Please enter a valid email address.';

    if (empty($password))
        $errors['password'] = 'Password is required.';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password'])) {
                $errors['general'] = 'Invalid email or password. Please try again.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['user_id'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['user_role']  = $user['role'];
                $_SESSION['user_email'] = $user['email'];

                if ($remember) {
                    setcookie('ev_remember', base64_encode($email), [
                        'expires' => time() + (86400 * 30),
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                // Role based redirect
                if ($user['role'] === 'provider') {
                    header('Location: provider/dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            }
        } catch (Exception $ex) {
            $errors['general'] = 'Login failed. Please try again.';
        }
    }
}

$prefill_email = $old['email'] ?? ($_COOKIE['ev_remember'] ?? '');
if (!empty($prefill_email) && empty($old)) {
    $prefill_email = base64_decode($prefill_email);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Evento</title>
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
.ev-auth-right { background:#fff; padding:0 6vw; overflow-y:auto; display:flex; align-items:center; }
.ev-auth-box   { width:100%; max-width:480px; margin:0 auto; padding:60px 0; }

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
.err-msg { font-size:12px; color:#dc3545; margin-top:5px; display:none; }
.err-msg.show { display:block; }

/* ── Eye button ── */
.pw-wrap     { position:relative; }
.pw-wrap .ev-input { padding-right:42px; }
.eye-btn     { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; font-size:16px; cursor:pointer; padding:0; }

/* ── General Error Box ── */
.gen-err-box {
    background:#fef0f0; border:1px solid #f5a5a5;
    border-radius:8px; padding:13px 16px;
    font-size:13.5px; color:#c0392b; margin-bottom:22px;
    display:flex; align-items:center; gap:10px;
}

/* ── Success Box ── */
.success-box {
    background:#f0fdf4; border:1px solid #86efac;
    border-radius:8px; padding:13px 16px;
    font-size:13.5px; color:#166534; margin-bottom:22px;
    display:flex; align-items:center; gap:10px;
}

/* ── Divider ── */
.divider {
    display:flex; align-items:center; gap:12px;
    margin:24px 0; color:#ccc; font-size:12px;
}
.divider::before, .divider::after {
    content:''; flex:1; height:1px; background:#eee;
}

@media(max-width:768px){
    .ev-auth-wrap{grid-template-columns:1fr;}
    .ev-auth-left{display:none;}
    .ev-auth-right{padding:0 5vw;}
    .ev-auth-box{padding:40px 0;}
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
        Welcome<br>Back to <em style="font-style:italic;color:var(--ev-gold2);-webkit-text-fill-color:var(--ev-gold2);">EVENTO.</em>
      </h2>
      <p style="font-family:var(--ff-body);font-size:14.5px;font-weight:300;color:rgba(255,255,255,.5);line-height:1.8;margin-bottom:40px;max-width:340px;">
        Log in to manage your events, bookings, and connect with top service providers across Gujarat.
      </p>
      <?php foreach([
        'Manage all your events in one place',
        'Track bookings & payments instantly',
        'Connect with 200+ verified providers',
        'Real-time budget & expense tracking',
      ] as $perk): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
        <div style="width:20px;height:20px;border-radius:50%;background:rgba(232,168,56,.2);border:1px solid rgba(232,168,56,.4);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <span style="color:var(--ev-gold);font-size:10px;">✓</span>
        </div>
        <span style="font-family:var(--ff-body);font-size:13.5px;font-weight:300;color:rgba(255,255,255,.6);"><?=$perk?></span>
      </div>
      <?php endforeach; ?>

      <!-- Stats -->
      <div style="display:flex;gap:28px;margin-top:40px;padding-top:32px;border-top:1px solid rgba(255,255,255,.1);">
        <?php foreach([['500+','Events Planned'],['200+','Providers'],['98%','Satisfaction']] as [$n,$l]): ?>
        <div>
          <div style="font-family:'Bebas Neue',sans-serif;font-size:26px;letter-spacing:2px;color:#fff;"><?=$n?></div>
          <div style="font-family:var(--ff-body);font-size:11px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.08em;"><?=$l?></div>
        </div>
        <?php endforeach; ?>
      </div>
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

      <h1 style="font-family:var(--ff-display);font-size:2.2rem;font-weight:300;color:var(--ev-ink);margin-bottom:6px;">Welcome Back</h1>
      <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;">Sign in to your account to continue.</p>

      <?php if(isset($_GET['registered'])): ?>
      <div class="success-box">🎉 Account created successfully! Please log in.</div>
      <?php endif; ?>

      <?php if(!empty($errors['general'])): ?>
      <div class="gen-err-box">❌ <?=htmlspecialchars($errors['general'])?></div>
      <?php endif; ?>

      <form action="login.php" method="POST" id="loginForm" novalidate autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken('login_form'))?>">

        <!-- Email -->
        <div class="ev-form-group" style="margin-bottom:20px;">
          <label class="ev-label">Email Address <span style="color:#ef4444">*</span></label>
          <input type="email" name="email" id="inp_email"
                 class="ev-input <?=!empty($errors['email'])?'is-invalid':(!empty($old['email'])?'is-valid':'')?>"
                 placeholder="raj@gmail.com"
                 value="<?=htmlspecialchars($old['email'] ?? $prefill_email ?? '')?>">
          <div class="err-msg <?=!empty($errors['email'])?'show':''?>" id="err_email">
            <?=htmlspecialchars($errors['email']??'')?>
          </div>
        </div>

        <!-- Password -->
        <div class="ev-form-group" style="margin-bottom:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
            <label class="ev-label" style="margin:0;">Password <span style="color:#ef4444">*</span></label>
            <a href="forgot_password.php" style="font-size:12.5px;color:var(--ev-violet);-webkit-text-fill-color:var(--ev-violet);font-weight:600;text-decoration:none;">Forgot password?</a>
          </div>
          <div class="pw-wrap">
            <input type="password" name="password" id="inp_password"
                   class="ev-input <?=!empty($errors['password'])?'is-invalid':''?>"
                   placeholder="Enter your password">
            <button type="button" class="eye-btn" onclick="togglePw('inp_password',this)">👁️</button>
          </div>
          <div class="err-msg <?=!empty($errors['password'])?'show':''?>" id="err_password">
            <?=htmlspecialchars($errors['password']??'')?>
          </div>
        </div>

        <!-- Remember Me -->
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:24px;margin-top:14px;">
          <input type="checkbox" name="remember" id="rememberChk"
                 style="accent-color:var(--ev-violet);width:15px;height:15px;flex-shrink:0;cursor:pointer;"
                 <?=!empty($_COOKIE['ev_remember'])?'checked':''?>>
          <label for="rememberChk" style="font-family:var(--ff-body);font-size:13px;color:var(--ev-muted);cursor:pointer;">
            Remember me for 30 days
          </label>
        </div>

        <!-- Submit -->
        <button type="submit" class="ev-btn ev-btn-gold" style="width:100%;" id="btnLogin">
          <span id="btnText">Sign In →</span>
        </button>

      </form>

      <div class="divider">or</div>

      <!-- ✅ ONLY User & Provider — Admin button REMOVED -->
      <div style="display:flex;gap:10px;margin-bottom:8px;">
        <a href="login.php?role=user"
           style="flex:1;text-align:center;padding:10px;border-radius:8px;border:1.5px solid #e5e7eb;font-size:13px;font-weight:600;color:#555;text-decoration:none;transition:all .2s;"
           onmouseover="this.style.borderColor='#2e0e8c';this.style.color='#2e0e8c'"
           onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#555'">
          👤 User Login
        </a>
        <a href="login.php?role=provider"
           style="flex:1;text-align:center;padding:10px;border-radius:8px;border:1.5px solid #e5e7eb;font-size:13px;font-weight:600;color:#555;text-decoration:none;transition:all .2s;"
           onmouseover="this.style.borderColor='#2e0e8c';this.style.color='#2e0e8c'"
           onmouseout="this.style.borderColor='#e5e7eb';this.style.color='#555'">
          🏢 Provider Login
        </a>
      </div>

      <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);text-align:center;margin-top:24px;margin-bottom:0;">
        Don't have an account?
        <a href="register.php" style="color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;font-weight:700;">Register Here →</a>
      </p>

    </div>
  </div>

</div>

<script>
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
function setOk(id)      { var el=document.getElementById(id); if(el){el.classList.add('is-valid');el.classList.remove('is-invalid');} hideErr('err_'+id.replace('inp_','')); }
function setErr(id,msg) { var el=document.getElementById(id); if(el){el.classList.add('is-invalid');el.classList.remove('is-valid');} showErrMsg('err_'+id.replace('inp_',''),msg); }
function showErrMsg(id,msg){ var el=document.getElementById(id); if(el){el.textContent=msg;el.classList.add('show');} }
function hideErr(id)    { var el=document.getElementById(id); if(el){el.classList.remove('show');} }
function togglePw(id, btn) {
    var inp = document.getElementById(id);
    inp.type = inp.type==='password' ? 'text' : 'password';
    btn.textContent = inp.type==='password' ? '👁️' : '🙈';
}
document.getElementById('inp_email').addEventListener('blur', function() {
    var v = this.value.trim();
    if (!v) { setErr('inp_email','Email is required.'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { setErr('inp_email','Enter a valid email address.'); return; }
    setOk('inp_email');
});
document.getElementById('inp_email').addEventListener('input', function() {
    if (this.classList.contains('is-invalid') && this.value.trim()) {
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value.trim())) setOk('inp_email');
    }
});
document.getElementById('inp_password').addEventListener('input', function() {
    if (!this.value) setErr('inp_password','Password is required.');
    else { this.classList.remove('is-invalid'); hideErr('err_password'); }
});
document.getElementById('loginForm').addEventListener('submit', function(e) {
    var errs = [];
    var em = document.getElementById('inp_email').value.trim();
    if (!em) { setErr('inp_email','Email is required.'); errs.push('Email required.'); }
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { setErr('inp_email','Enter a valid email address.'); errs.push('Valid email required.'); }
    var pw = document.getElementById('inp_password').value;
    if (!pw) { setErr('inp_password','Password is required.'); errs.push('Password required.'); }
    if (errs.length > 0) {
        e.preventDefault();
        showToast('err', 'Please fix errors', errs[0], 5000);
        var firstErr = document.querySelector('.is-invalid');
        if (firstErr) firstErr.focus();
        return false;
    }
    document.getElementById('btnText').textContent = 'Signing in...';
    document.getElementById('btnLogin').disabled = true;
    document.getElementById('btnLogin').style.opacity = '0.8';
});
window.addEventListener('DOMContentLoaded', function() {
    var phpErrors = <?=json_encode($errors)?>;
    if (phpErrors.general) showToast('err', 'Login Failed', phpErrors.general, 6000);
    <?php if(isset($_GET['registered'])): ?>
    showToast('ok', 'Account Created!', 'Please sign in with your new account.', 5000);
    <?php endif; ?>
});
</script>
</body>
</html>
