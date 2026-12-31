<?php
// Auto redirect after 3 seconds
$base = "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="3;url=index.php">
<title>Evento — Gujarat's Premier Event Platform</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;1,300&family=DM+Sans:wght@300;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/evento-global.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body {
  background: linear-gradient(150deg, #1a1a6e 0%, #2D0E7A 52%, #3b0f8c 100%);
  min-height: 100vh; display: flex; align-items: center; justify-content: center;
  position: relative; overflow: hidden;
}
/* Dot grid */
body::before {
  content: '';
  position: absolute; inset: 0;
  background-image: radial-gradient(circle, rgba(255,255,255,.05) 1px, transparent 1px);
  background-size: 30px 30px; pointer-events: none;
}
/* BG image */
.splash-bg {
  position: absolute; inset: 0;
  background-image: url('assets/img/gallery/Wedding.jpg');
  background-size: cover; background-position: center;
  opacity: .08; filter: saturate(.2);
}
.splash-inner {
  position: relative; z-index: 2; text-align: center;
  animation: splashIn 1s cubic-bezier(.16,1,.3,1) both;
}
@keyframes splashIn { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:none} }

.splash-logo {
  font-family: var(--ff-display);
  font-size: clamp(4rem, 12vw, 9rem);
  letter-spacing: .15em; color: #fff;
  line-height: 1; margin-bottom: 16px;
  text-shadow: 0 0 80px rgba(106,13,173,.8), 0 0 160px rgba(58,29,140,.4);
}
.splash-logo em {
  font-style: normal;
  background: linear-gradient(135deg, #E8A838, #F5C76A);
  -webkit-background-clip: text; -webkit-text-fill-color: transparent;
}
.splash-tagline {
  font-family: 'DM Sans', sans-serif;
  font-size: 13px; font-weight: 500;
  letter-spacing: .28em; text-transform: uppercase;
  color: rgba(255,255,255,.4); margin-bottom: 64px;
}
/* Loader bar */
.splash-loader {
  width: 180px; height: 2px;
  background: rgba(255,255,255,.1);
  border-radius: 50px; overflow: hidden;
  margin: 0 auto 24px;
}
.splash-loader-fill {
  height: 100%; border-radius: 50px;
  background: linear-gradient(90deg, #E8A838, #F5C76A);
  animation: loaderFill 2.8s cubic-bezier(.4,0,.2,1) forwards;
}
@keyframes loaderFill { from{width:0} to{width:100%} }
.splash-note {
  font-family: 'DM Sans', sans-serif;
  font-size: 12px; color: rgba(255,255,255,.25);
  letter-spacing: .08em;
}
/* Decorative circles */
.splash-circle {
  position: absolute; border-radius: 50%;
  background: radial-gradient(circle, rgba(106,13,173,.3), transparent);
  animation: float 6s ease-in-out infinite;
}
.splash-circle:nth-child(1) { width: 400px; height: 400px; top: -100px; left: -100px; animation-delay: 0s; }
.splash-circle:nth-child(2) { width: 300px; height: 300px; bottom: -80px; right: -80px; animation-delay: 2s; }
.splash-circle:nth-child(3) { width: 200px; height: 200px; top: 50%; right: 10%; animation-delay: 1s; }
@keyframes float { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-20px) scale(1.05)} }
/* Skip link */
.splash-skip {
  position: fixed; bottom: 32px; right: 32px;
  font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 500;
  letter-spacing: .1em; text-transform: uppercase;
  color: rgba(255,255,255,.35); text-decoration: none !important;
  border: 1px solid rgba(255,255,255,.12); padding: 10px 20px; border-radius: 2px;
  transition: all .2s;
}
.splash-skip:hover { color: rgba(255,255,255,.7)!important; border-color: rgba(255,255,255,.3); }
</style>
</head>
<body>
  <div class="splash-circle"></div>
  <div class="splash-circle"></div>
  <div class="splash-circle"></div>
  <div class="splash-bg"></div>

  <div class="splash-inner">
    <div class="splash-logo">EV<em>EN</em>TO</div>
    <div class="splash-tagline">Gujarat's Premier Event Platform</div>
    <div class="splash-loader"><div class="splash-loader-fill"></div></div>
    <div class="splash-note">Loading your experience...</div>
  </div>

  <a href="index.php" class="splash-skip">Skip →</a>

  <script>
  setTimeout(()=>{ window.location.href = 'index.php'; }, 3000);
  </script>
</body>
</html>
