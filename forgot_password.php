<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/db.php';
require_once 'config/auth.php';
require_once 'config/security.php';

$mode = 'request';
$error = '';
$info = '';
$emailValue = strtolower(trim((string)($_POST['email'] ?? '')));
$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$resetRecord = null;

function isStrongResetPassword(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[\W_]/', $password);
}

if ($token !== '') {
    $resetRecord = findPasswordResetRecord($pdo, $token);
    if ($resetRecord) {
        $mode = 'reset';
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['reset_password'])) {
        $error = 'This password reset link is invalid or has expired. Please request a new one.';
    }
}

if (isset($_POST['request_reset'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'forgot_password_request')) {
        $error = 'Your session expired. Please try again.';
    } elseif ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT user_id, email FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$emailValue]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $issuedToken = issuePasswordResetToken($pdo, (int)$user['user_id'], (string)$user['email']);
            $resetLink = buildAbsoluteUrl('forgot_password.php?token=' . urlencode($issuedToken));
            sendPasswordResetEmail((string)$user['email'], $resetLink);
        }

        $mode = 'requested';
        $info = 'If an account exists for that email address, a reset link has been sent.';
    }
}

if (isset($_POST['reset_password'])) {
    $mode = 'reset';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'forgot_password_reset')) {
        $error = 'Your session expired. Please open the reset link again.';
    } else {
        $resetRecord = findPasswordResetRecord($pdo, $token);

        if (!$resetRecord) {
            $mode = 'request';
            $error = 'This password reset link is invalid or has expired. Please request a new one.';
        } elseif (!isStrongResetPassword($newPassword)) {
            $error = 'Password must be 8+ characters with uppercase, lowercase, number, and special character.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([
                $hashedPassword,
                (int)$resetRecord['user_id'],
            ]);
            consumePasswordResetToken($pdo, (int)$resetRecord['reset_id']);
            $mode = 'done';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - Evento</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link href="assets/css/evento-global.css" rel="stylesheet">
<style>
body { margin:0; padding:0; background:#fff; }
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
.ev-auth-wrap { min-height:100vh; display:grid; grid-template-columns:1fr 1.4fr; }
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
.ev-auth-right { background:#fff; padding:0 6vw; overflow-y:auto; display:flex; align-items:center; }
.ev-auth-box   { width:100%; max-width:480px; margin:0 auto; padding:60px 0; }
.ev-input.is-invalid {
    border-color:#dc3545 !important;
    background:#fff5f5 !important;
    box-shadow:0 0 0 3px rgba(220,53,69,.1) !important;
}
.err-msg { font-size:12px; color:#dc3545; margin-top:5px; display:none; }
.err-msg.show { display:block; }
.pw-wrap { position:relative; }
.pw-wrap .ev-input { padding-right:42px; }
.eye-btn { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; font-size:13px; cursor:pointer; padding:0; color:#6a0dad; font-weight:700; }
.gen-err-box {
    background:#fef0f0; border:1px solid #f5a5a5;
    border-radius:8px; padding:13px 16px;
    font-size:13.5px; color:#c0392b; margin-bottom:22px;
    display:flex; align-items:center; gap:10px;
}
.success-box {
    background:#f0fdf4; border:1px solid #86efac;
    border-radius:8px; padding:13px 16px;
    font-size:13.5px; color:#166534; margin-bottom:22px;
    display:flex; align-items:center; gap:10px;
}
.ev-steps { display:flex; align-items:center; margin-bottom:32px; }
.ev-step-item {
    display:flex; align-items:center; gap:8px;
    font-family:var(--ff-body); font-size:12px; font-weight:500;
    letter-spacing:.08em; text-transform:uppercase; color:var(--ev-muted);
}
.ev-step-item.active { color:var(--ev-violet); }
.ev-step-item.done   { color:#166534; }
.ev-step-num {
    width:26px; height:26px; border-radius:50%;
    background:#f0eff5; display:flex; align-items:center; justify-content:center;
    font-size:11px; font-weight:700; color:var(--ev-muted); flex-shrink:0;
    border:1.5px solid #e0dff0;
}
.ev-step-item.active .ev-step-num { background:var(--ev-violet); color:#fff; border-color:var(--ev-violet); }
.ev-step-item.done .ev-step-num { background:#166534; color:#fff; border-color:#166534; }
.ev-step-line { flex:1; height:1px; background:#e0dff0; margin:0 10px; max-width:36px; }
.pw-strength-bar { height:3px; border-radius:50px; background:#eee; margin-top:8px; overflow:hidden; }
.pw-strength-fill { height:100%; border-radius:50px; transition:width .3s,background .3s; width:0; }
.pw-strength-label { font-size:11px; color:var(--ev-muted); margin-top:4px; font-family:var(--ff-body); }
.ev-success-state { text-align:center; padding:20px 0; }
.ev-success-icon {
    width:80px; height:80px; border-radius:50%;
    background:#f0fdf4; border:2px solid #86efac;
    display:flex; align-items:center; justify-content:center;
    margin:0 auto 24px; font-size:36px;
}
@media(max-width:768px){
    .ev-auth-wrap { grid-template-columns:1fr; }
    .ev-auth-left { display:none; }
    .ev-auth-right { padding:0 5vw; }
    .ev-auth-box { padding:40px 0; }
}
</style>
</head>
<body>

<div id="toast-wrap"></div>

<div class="ev-auth-wrap">
  <div class="ev-auth-left">
    <div class="ev-auth-left-bg"></div>
    <div style="position:relative;z-index:2;">
      <a href="index.php" style="text-decoration:none!important;display:block;margin-bottom:48px;">
        <div style="font-family:'Bebas Neue',sans-serif;font-size:38px;letter-spacing:6px;color:#fff;">
          EV<span style="background:linear-gradient(135deg,#E8A838,#F5C76A);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EN</span>TO
        </div>
      </a>
      <h2 style="font-family:var(--ff-display);font-size:clamp(2rem,3.5vw,3rem);font-weight:300;color:#fff;line-height:1.1;margin-bottom:20px;text-shadow:0 0 40px rgba(106,13,173,.6);">
        Account<br>Recovery on <em style="font-style:italic;color:var(--ev-gold2);-webkit-text-fill-color:var(--ev-gold2);">EVENTO.</em>
      </h2>
      <p style="font-family:var(--ff-body);font-size:14.5px;font-weight:300;color:rgba(255,255,255,.5);line-height:1.8;margin-bottom:40px;max-width:340px;">
        Reset your password quickly and securely to regain access to your Evento account.
      </p>
      <?php foreach ([
          'Request a secure reset link',
          'Open the link from your email inbox',
          'Set a strong new password',
      ] as $perk): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
        <div style="width:20px;height:20px;border-radius:50%;background:rgba(232,168,56,.2);border:1px solid rgba(232,168,56,.4);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <span style="color:var(--ev-gold);font-size:10px;">?</span>
        </div>
        <span style="font-family:var(--ff-body);font-size:13.5px;font-weight:300;color:rgba(255,255,255,.6);"><?= htmlspecialchars($perk) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="ev-auth-right">
    <div class="ev-auth-box">
      <a href="index.php" style="text-decoration:none!important;display:block;margin-bottom:36px;">
        <div style="font-family:'Bebas Neue',sans-serif;font-size:30px;letter-spacing:5px;color:var(--ev-navy);">
          EV<span style="background:linear-gradient(135deg,var(--ev-navy),var(--ev-violet));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EN</span>TO
        </div>
      </a>

      <div class="ev-steps">
        <div class="ev-step-item <?= in_array($mode, ['request', 'requested', 'reset', 'done'], true) ? ($mode === 'request' ? 'active' : 'done') : '' ?>">
          <div class="ev-step-num"><?= $mode === 'request' ? '1' : '?' ?></div>
          Request
        </div>
        <div class="ev-step-line"></div>
        <div class="ev-step-item <?= in_array($mode, ['requested', 'reset', 'done'], true) ? ($mode === 'reset' ? 'active' : 'done') : '' ?>">
          <div class="ev-step-num"><?= $mode === 'reset' ? '2' : (in_array($mode, ['requested', 'done'], true) ? '?' : '2') ?></div>
          Reset
        </div>
        <div class="ev-step-line"></div>
        <div class="ev-step-item <?= $mode === 'done' ? 'done' : '' ?>">
          <div class="ev-step-num"><?= $mode === 'done' ? '?' : '3' ?></div>
          Done
        </div>
      </div>

      <?php if ($mode === 'done'): ?>
        <div class="ev-success-state">
          <div class="ev-success-icon">?</div>
          <h2 style="font-family:var(--ff-display);font-size:2rem;font-weight:300;color:var(--ev-ink);margin-bottom:10px;">Password Reset</h2>
          <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;line-height:1.7;">
            Your password has been updated successfully. You can now sign in with your new password.
          </p>
          <a href="login.php" class="ev-btn ev-btn-gold" style="width:100%;display:block;text-align:center;">
            <span>Go to Login -></span>
          </a>
        </div>
      <?php elseif ($mode === 'reset'): ?>
        <h1 style="font-family:var(--ff-display);font-size:2.2rem;font-weight:300;color:var(--ev-ink);margin-bottom:6px;">Set New Password</h1>
        <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;">
          Create a strong password for <strong style="color:var(--ev-violet);"><?= htmlspecialchars((string)($resetRecord['email'] ?? 'your account')) ?></strong>
        </p>

        <?php if ($error !== ''): ?>
          <div class="gen-err-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off" id="resetForm">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken('forgot_password_reset')) ?>">
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

          <div class="ev-form-group" style="margin-bottom:20px;">
            <label class="ev-label">New Password <span style="color:#ef4444">*</span></label>
            <div class="pw-wrap">
              <input type="password" name="new_password" id="inp_newpw" class="ev-input" placeholder="8+ characters with a strong mix" oninput="checkStrength(this.value)" required>
              <button type="button" class="eye-btn" onclick="togglePw('inp_newpw', this)">Show</button>
            </div>
            <div class="pw-strength-bar"><div class="pw-strength-fill" id="strengthFill"></div></div>
            <div class="pw-strength-label" id="strengthLabel">Enter a password</div>
          </div>

          <div class="ev-form-group" style="margin-bottom:24px;">
            <label class="ev-label">Confirm Password <span style="color:#ef4444">*</span></label>
            <div class="pw-wrap">
              <input type="password" name="confirm_password" id="inp_confirmpw" class="ev-input" placeholder="Re-enter password" required>
              <button type="button" class="eye-btn" onclick="togglePw('inp_confirmpw', this)">Show</button>
            </div>
          </div>

          <button type="submit" name="reset_password" class="ev-btn ev-btn-gold" style="width:100%;" id="btnReset">
            <span id="btnResetText">Reset Password -></span>
          </button>
        </form>
      <?php elseif ($mode === 'requested'): ?>
        <h1 style="font-family:var(--ff-display);font-size:2.2rem;font-weight:300;color:var(--ev-ink);margin-bottom:6px;">Check Your Email</h1>
        <div class="success-box"><?= htmlspecialchars($info) ?></div>
        <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;line-height:1.7;">
          For security, the reset link expires after 30 minutes and can only be used once.
        </p>
        <a href="login.php" class="ev-btn ev-btn-gold" style="width:100%;display:block;text-align:center;">
          <span>Back to Login -></span>
        </a>
      <?php else: ?>
        <h1 style="font-family:var(--ff-display);font-size:2.2rem;font-weight:300;color:var(--ev-ink);margin-bottom:6px;">Forgot Password?</h1>
        <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);margin-bottom:28px;">
          Enter your registered email address and we will send you a secure reset link.
        </p>

        <?php if ($error !== ''): ?>
          <div class="gen-err-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off" id="emailForm">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken('forgot_password_request')) ?>">
          <div class="ev-form-group" style="margin-bottom:20px;">
            <label class="ev-label">Email Address <span style="color:#ef4444">*</span></label>
            <input type="email" name="email" id="inp_email" class="ev-input" placeholder="name@example.com" value="<?= htmlspecialchars($emailValue) ?>" required autofocus>
            <div class="err-msg" id="err_email"></div>
          </div>

          <button type="submit" name="request_reset" class="ev-btn ev-btn-gold" style="width:100%;" id="btnEmail">
            <span id="btnEmailText">Send Reset Link -></span>
          </button>
        </form>

        <p style="font-family:var(--ff-body);font-size:14px;color:var(--ev-muted);text-align:center;margin-top:24px;margin-bottom:0;">
          Remember your password?
          <a href="login.php" style="color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;font-weight:700;">Back to Login -></a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function showToast(type, title, msg, ms) {
    ms = ms || 4500;
    var wrap = document.getElementById('toast-wrap');
    var el = document.createElement('div');
    el.className = 'ev-toast' + (type === 'ok' ? ' tok' : '');
    el.innerHTML = '<div class="t-ico">' + (type === 'ok' ? 'OK' : '!') + '</div>'
        + '<div><div class="t-head">' + title + '</div><div class="t-msg">' + msg + '</div></div>'
        + '<button class="t-x" onclick="this.parentNode.remove()">x</button>'
        + '<div class="t-bar" style="animation:tBar ' + (ms / 1000) + 's linear forwards"></div>';
    wrap.appendChild(el);
    setTimeout(function () {
        el.style.animation = 'tOut .3s forwards';
        setTimeout(function () { el.remove(); }, 300);
    }, ms);
}

function togglePw(id, btn) {
    var inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.textContent = inp.type === 'password' ? 'Show' : 'Hide';
}

function checkStrength(val) {
    var fill = document.getElementById('strengthFill');
    var label = document.getElementById('strengthLabel');
    if (!fill || !label) return;
    var score = 0;
    if (val.length >= 8) score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    var map = [
        { w: '0%', bg: 'transparent', lbl: 'Enter a password' },
        { w: '25%', bg: '#ef4444', lbl: 'Weak' },
        { w: '50%', bg: '#f59e0b', lbl: 'Fair' },
        { w: '75%', bg: '#3b82f6', lbl: 'Good' },
        { w: '100%', bg: '#0a7a45', lbl: 'Strong' }
    ];
    var s = val.length === 0 ? 0 : Math.min(score, 4);
    fill.style.width = map[s].w;
    fill.style.background = map[s].bg;
    label.textContent = map[s].lbl;
    label.style.color = map[s].bg === 'transparent' ? '' : map[s].bg;
}

var emailForm = document.getElementById('emailForm');
if (emailForm) {
    emailForm.addEventListener('submit', function (e) {
        var email = document.getElementById('inp_email').value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            e.preventDefault();
            document.getElementById('inp_email').classList.add('is-invalid');
            var errEl = document.getElementById('err_email');
            errEl.textContent = 'Please enter a valid email address.';
            errEl.classList.add('show');
            showToast('err', 'Invalid Email', 'Please enter a valid email address.');
            return false;
        }
        document.getElementById('btnEmailText').textContent = 'Sending...';
    });
}

var resetForm = document.getElementById('resetForm');
if (resetForm) {
    resetForm.addEventListener('submit', function (e) {
        var p1 = document.getElementById('inp_newpw').value;
        var p2 = document.getElementById('inp_confirmpw').value;
        if (p1.length < 8 || !/[A-Z]/.test(p1) || !/[a-z]/.test(p1) || !/[0-9]/.test(p1) || !/[^A-Za-z0-9]/.test(p1)) {
            e.preventDefault();
            showToast('err', 'Weak Password', 'Use 8+ characters with uppercase, lowercase, number, and special character.');
            return false;
        }
        if (p1 !== p2) {
            e.preventDefault();
            document.getElementById('inp_confirmpw').classList.add('is-invalid');
            showToast('err', 'Mismatch', 'Passwords do not match.');
            return false;
        }
        document.getElementById('btnResetText').textContent = 'Resetting...';
    });
}

<?php if ($error !== ''): ?>
showToast('err', 'Error', '<?= addslashes($error) ?>', 5000);
<?php elseif ($info !== ''): ?>
showToast('ok', 'Reset Link Sent', '<?= addslashes($info) ?>', 5000);
<?php endif; ?>
</script>
</body>
</html>
