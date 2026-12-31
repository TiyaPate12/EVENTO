<?php
$page_title = "Home";
$base = "";
require_once 'config/db.php';
require_once 'config/auth.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">

<style>
:root {
  --ink:    #0D0B1A;
  --cream:  #F7F5FF;
  --gold:   #E8A838;
  --gold2:  #F5C76A;
  --navy:   #1a1a6e;
  --violet: #6a0dad;
  --primary:#1a1a6e;
  --pl:     #3b0f8c;
  --accent: #6a0dad;
  --muted:  #8A8799;
  --border: rgba(106,13,173,0.18);
  --ff-display: 'Cormorant Garamond', Georgia, serif;
  --ff-body:    'DM Sans', sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ── SCROLL REVEAL ── */
.reveal { opacity: 0; transform: translateY(40px); transition: opacity .8s cubic-bezier(.16,1,.3,1), transform .8s cubic-bezier(.16,1,.3,1); }
.reveal.visible { opacity: 1; transform: none; }
.reveal-delay-1 { transition-delay: .1s; }
.reveal-delay-2 { transition-delay: .2s; }
.reveal-delay-3 { transition-delay: .3s; }
.reveal-delay-4 { transition-delay: .4s; }

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.ev2-hero {
  background: linear-gradient(150deg, var(--navy) 0%, #2D0E7A 52%, var(--pl) 100%);
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1fr 1fr;
  position: relative;
  overflow: hidden;
}
.ev2-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
  background-size: 200px 200px;
  opacity: .4; pointer-events: none; z-index: 1;
}
.ev2-hero::after {
  content: '';
  position: absolute;
  left: 50%; top: 10%; bottom: 10%;
  width: 1px;
  background: linear-gradient(to bottom, transparent, rgba(232,168,56,.5), transparent);
  opacity: .5; z-index: 2;
}
.ev2-hero-left {
  display: flex; flex-direction: column; justify-content: center;
  padding: 120px 80px 120px 7vw;
  position: relative; z-index: 3;
}

/* FIX 1: Added position:relative to hero-right so badge positions correctly */
.ev2-hero-right {
  position: relative; z-index: 3; overflow: hidden;
}
.ev2-hero-right img {
  width: 100%; height: 100%; object-fit: cover;
  opacity: .55;
  filter: saturate(.6) brightness(.7);
  animation: heroZoom 12s ease-in-out infinite alternate;
}
@keyframes heroZoom { from{transform:scale(1)} to{transform:scale(1.06)} }
.ev2-hero-right::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(to right, var(--navy) 0%, transparent 40%),
              linear-gradient(to top, var(--ink) 0%, transparent 50%);
}
.ev2-eyebrow {
  display: inline-flex; align-items: center; gap: 12px;
  margin-bottom: 36px;
}
.ev2-eyebrow-line { width: 40px; height: 1px; background: var(--gold); }
.ev2-eyebrow-text {
  font-family: var(--ff-body);
  font-size: 11px; font-weight: 500;
  letter-spacing: .22em; text-transform: uppercase;
  color: var(--gold);
}
.ev2-hero h1 {
  font-family: var(--ff-display) !important;
  font-size: clamp(3.2rem, 5.5vw, 5.6rem) !important;
  font-weight: 300 !important;
  color: #fff !important;
  line-height: 1.08 !important;
  letter-spacing: -.01em !important;
  margin-bottom: 28px !important;
  text-shadow: 0 0 60px rgba(106,13,173,.7), 0 0 120px rgba(58,29,140,.4), 0 4px 24px rgba(0,0,0,.5);
}
.ev2-hero h1 em {
  font-style: italic;
  color: var(--gold2) !important;
  -webkit-text-fill-color: var(--gold2) !important;
  text-shadow: 0 0 40px rgba(232,168,56,.8), 0 0 80px rgba(232,168,56,.3);
}
.ev2-hero-sub {
  font-family: var(--ff-body);
  font-size: 15.5px; font-weight: 300;
  color: rgba(255,255,255,.65);
  line-height: 1.85; max-width: 420px;
  margin-bottom: 52px;
  text-shadow: 0 1px 8px rgba(0,0,0,.3);
}
.ev2-hero-btns { display: flex; gap: 16px; flex-wrap: wrap; align-items: center; }

/* Buttons */
.ev2-btn-gold {
  font-family: var(--ff-body);
  font-size: 13px; font-weight: 500;
  letter-spacing: .1em; text-transform: uppercase;
  padding: 16px 38px; border-radius: 2px;
  background: var(--gold);
  color: var(--ink) !important; -webkit-text-fill-color: var(--ink) !important;
  text-decoration: none !important; border: none;
  transition: all .3s ease; display: inline-block;
  position: relative; overflow: hidden;
}
.ev2-btn-gold::after {
  content: '';
  position: absolute; inset: 0;
  background: var(--gold2);
  transform: translateX(-101%);
  transition: transform .3s ease;
}
.ev2-btn-gold:hover::after { transform: translateX(0); }
.ev2-btn-gold span { position: relative; z-index: 1; }
.ev2-btn-outline {
  font-family: var(--ff-body);
  font-size: 13px; font-weight: 500;
  letter-spacing: .1em; text-transform: uppercase;
  padding: 15px 36px; border-radius: 2px;
  background: transparent;
  border: 1px solid rgba(255,255,255,.25);
  color: rgba(255,255,255,.75) !important; -webkit-text-fill-color: rgba(255,255,255,.75) !important;
  text-decoration: none !important;
  transition: all .3s ease; display: inline-block;
}
.ev2-btn-outline:hover {
  border-color: var(--gold);
  color: var(--gold) !important; -webkit-text-fill-color: var(--gold) !important;
}

/* Stats strip */
.ev2-stats {
  display: flex; gap: 0;
  margin-top: 72px;
  border-top: 1px solid rgba(255,255,255,.1);
  padding-top: 40px;
}
.ev2-stat {
  padding-right: 40px; margin-right: 40px;
  border-right: 1px solid rgba(255,255,255,.1);
}
.ev2-stat:last-child { border-right: none; padding-right: 0; margin-right: 0; }
.ev2-stat-num {
  font-family: var(--ff-display);
  font-size: 2.6rem; font-weight: 300;
  color: var(--gold);
  display: block; line-height: 1;
  margin-bottom: 6px;
}
.ev2-stat-lbl {
  font-family: var(--ff-body);
  font-size: 11px; font-weight: 500;
  letter-spacing: .14em; text-transform: uppercase;
  color: rgba(255,255,255,.35);
}

/* FIX 2: Badge z-index raised above ::after overlay of hero-right */
.ev2-hero-badge {
  position: absolute; bottom: 48px; left: 24px;
  background: rgba(26,26,110,.95);
  border: 1px solid rgba(232,168,56,.3);
  box-shadow: 0 8px 32px rgba(0,0,0,.5);
  border-radius: 4px;
  padding: 20px 28px;
  z-index: 20;
  backdrop-filter: blur(20px);
}
.ev2-hero-badge-num {
  font-family: var(--ff-display);
  font-size: 2.2rem; color: var(--gold);
  display: block; line-height: 1;
}
.ev2-hero-badge-lbl {
  font-family: var(--ff-body);
  font-size: 11px; color: rgba(255,255,255,.5);
  font-weight: 400; letter-spacing: .06em;
  margin-top: 4px;
}

/* ════════════════════════════════════
   MARQUEE STRIP
════════════════════════════════════ */
.ev2-marquee-wrap {
  background: linear-gradient(90deg, var(--navy), var(--pl), var(--accent), var(--pl), var(--navy));
  padding: 14px 0; overflow: hidden;
}
.ev2-marquee-track {
  display: flex; gap: 0; white-space: nowrap;
  animation: marquee 28s linear infinite;
}
@keyframes marquee { from{transform:translateX(0)} to{transform:translateX(-50%)} }
.ev2-marquee-item {
  font-family: var(--ff-body);
  font-size: 12px; font-weight: 700;
  letter-spacing: .18em; text-transform: uppercase;
  color: rgba(255,255,255,.9);
  padding: 0 48px;
  display: inline-flex; align-items: center; gap: 48px;
}
.ev2-marquee-item::after { content: '✦'; font-size: 8px; color: var(--gold); }

/* ════════════════════════════════════
   ABOUT
════════════════════════════════════ */
.ev2-about { background: var(--cream); padding: 120px 0; }
.ev2-section-label {
  font-family: var(--ff-body);
  font-size: 11px; font-weight: 500;
  letter-spacing: .2em; text-transform: uppercase;
  color: var(--accent);
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 20px;
}
.ev2-section-label::before { content: ''; width: 28px; height: 1px; background: var(--accent); }
.ev2-section-title {
  font-family: var(--ff-display) !important;
  font-size: clamp(2.2rem, 4vw, 3.6rem) !important;
  font-weight: 300 !important;
  color: var(--ink) !important;
  line-height: 1.15 !important;
  margin-bottom: 24px !important;
}
.ev2-section-title em { font-style: italic; color: var(--accent) !important; -webkit-text-fill-color: var(--accent) !important; }
.ev2-body-text {
  font-family: var(--ff-body);
  font-size: 15.5px; font-weight: 300;
  color: #555; line-height: 1.9;
}
.ev2-feat-row {
  display: grid; grid-template-columns: 1fr 1fr; gap: 0;
  margin-top: 48px;
  border: 1px solid rgba(106,13,173,.1);
  border-radius: 4px; overflow: hidden;
}
.ev2-feat {
  padding: 32px 36px;
  border-right: 1px solid rgba(106,13,173,.1);
  border-bottom: 1px solid rgba(106,13,173,.1);
  transition: background .3s;
}
.ev2-feat:nth-child(2n) { border-right: none; }
.ev2-feat:nth-child(3), .ev2-feat:nth-child(4) { border-bottom: none; }
.ev2-feat:hover { background: #fff; }
.ev2-feat-icon { font-size: 26px; margin-bottom: 14px; display: block; }
.ev2-feat-title {
  font-family: var(--ff-body);
  font-size: 14px; font-weight: 700;
  color: var(--ink); margin-bottom: 6px; letter-spacing: .02em;
}
.ev2-feat-desc { font-family: var(--ff-body); font-size: 13.5px; color: var(--muted); line-height: 1.7; }

/* FIX 3: About image - overflow visible so card doesn't clip */
.ev2-about-img { position: relative; height: 100%; min-height: 520px; overflow: visible; }
.ev2-about-img img { width: 100%; height: 100%; object-fit: cover; border-radius: 4px; filter: saturate(.85); }
.ev2-about-img-card {
  position: absolute; bottom: -24px; right: -12px;
  background: var(--navy);
  border-left: 3px solid var(--gold);
  border-radius: 4px; padding: 28px 36px; color: #fff;
  z-index: 2;
}
.ev2-about-img-card-num { font-family: var(--ff-display); font-size: 3rem; color: var(--gold); display: block; line-height: 1; }
.ev2-about-img-card-lbl { font-family: var(--ff-body); font-size: 12px; color: rgba(255,255,255,.5); letter-spacing: .06em; margin-top: 6px; }

/* ════════════════════════════════════
   DEVELOPER SECTION
════════════════════════════════════ */
.ev2-dev {
  background: linear-gradient(150deg, var(--navy) 0%, #2D0E7A 52%, var(--pl) 100%);
  padding: 120px 0;
  position: relative;
  overflow: hidden;
}
.ev2-dev::before {
  content: 'EVENTO';
  position: absolute; top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  font-family: var(--ff-display);
  font-size: clamp(6rem, 18vw, 16rem); font-weight: 300;
  color: rgba(255,255,255,.025);
  white-space: nowrap; pointer-events: none; letter-spacing: .15em;
}
.ev2-dev-inner {
  max-width: 1060px;
  margin: 0 auto;
  padding: 0 40px;
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 80px;
  align-items: center;
  position: relative; z-index: 2;
}
.ev2-dev-photo-wrap {
  display: flex; flex-direction: column;
  align-items: center; gap: 20px;
}
.ev2-dev-circle {
  width: 300px;
  height: 380px;
  border-radius: 12px;
  border: 2px solid rgba(232,168,56,.55);
  overflow: hidden;
  background: linear-gradient(135deg, rgba(106,13,173,.45), rgba(26,26,110,.85));
  box-shadow: 0 0 0 10px rgba(232,168,56,.06), 0 0 60px rgba(106,13,173,.4);
  transition: box-shadow .4s;
}
.ev2-dev-circle:hover { box-shadow: 0 0 0 14px rgba(232,168,56,.1), 0 0 80px rgba(106,13,173,.6); }
.ev2-dev-circle img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top center;
}
.ev2-dev-name {
  font-family: var(--ff-display);
  font-size: 1.9rem; font-weight: 300;
  color: #fff; text-align: center; letter-spacing: .02em;
}
.ev2-dev-role {
  font-family: var(--ff-body);
  font-size: 11px; font-weight: 600;
  letter-spacing: .2em; text-transform: uppercase;
  color: var(--gold); text-align: center;
  margin-top: -8px;
}
.ev2-dev-skills { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
.ev2-dev-pill {
  font-family: var(--ff-body);
  font-size: 11px; font-weight: 500;
  letter-spacing: .07em;
  padding: 5px 15px; border-radius: 20px;
  border: 1px solid rgba(232,168,56,.35);
  color: rgba(255,255,255,.7);
  background: rgba(232,168,56,.06);
  transition: all .2s;
}
.ev2-dev-pill:hover { border-color: var(--gold); color: var(--gold); background: rgba(232,168,56,.12); }
.ev2-dev-content { color: #fff; }
.ev2-section-title-light {
  font-family: var(--ff-display) !important;
  font-size: clamp(2.2rem, 4vw, 3.6rem) !important;
  font-weight: 300 !important;
  color: #fff !important;
  line-height: 1.15 !important;
  margin-bottom: 16px !important;
}
.ev2-section-title-light em { font-style: italic; color: var(--gold2) !important; -webkit-text-fill-color: var(--gold2) !important; }
.ev2-dev-divider {
  width: 48px; height: 1px;
  background: linear-gradient(90deg, var(--gold), transparent);
  margin-bottom: 28px;
}
.ev2-dev-desc {
  font-family: var(--ff-body);
  font-size: 15px; font-weight: 300;
  color: rgba(255,255,255,.6);
  line-height: 1.9; margin-bottom: 16px;
}
.ev2-dev-desc strong { color: rgba(255,255,255,.9); font-weight: 500; }
.ev2-dev-quote {
  margin-top: 28px; padding: 20px 28px;
  border-left: 2px solid var(--gold);
  background: rgba(232,168,56,.06);
  border-radius: 0 4px 4px 0;
}
.ev2-dev-quote p {
  font-family: var(--ff-display);
  font-size: 1.2rem; font-style: italic; font-weight: 300;
  color: rgba(255,255,255,.78);
  line-height: 1.6; margin: 0;
}

/* ════════════════════════════════════
   HOW IT WORKS
════════════════════════════════════ */
.ev2-hiw {
  background: linear-gradient(160deg, var(--navy) 0%, #1a0850 50%, var(--pl) 100%);
  padding: 120px 0;
}
.ev2-tab-bar {
  display: flex; gap: 0;
  border-bottom: 1px solid rgba(255,255,255,.1);
  margin-bottom: 64px;
}
.ev2-tab {
  font-family: var(--ff-body);
  font-size: 13px; font-weight: 500;
  letter-spacing: .1em; text-transform: uppercase;
  padding: 16px 32px;
  color: rgba(255,255,255,.4);
  background: none; border: none; cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px; transition: all .25s;
}
.ev2-tab:hover { color: rgba(255,255,255,.7); }
.ev2-tab.active { color: var(--gold); border-bottom-color: var(--gold); }
.ev2-step-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 2px; }
.ev2-step {
  background: rgba(255,255,255,.04);
  border: 1px solid rgba(255,255,255,.08);
  padding: 48px 36px; position: relative; transition: background .3s;
}
.ev2-step:hover { background: rgba(106,13,173,.18); border-color: rgba(106,13,173,.35); }
.ev2-step-num {
  font-family: var(--ff-display);
  font-size: 4.5rem; font-weight: 300;
  color: rgba(255,255,255,.06);
  position: absolute; top: 24px; right: 28px;
  line-height: 1; pointer-events: none; user-select: none;
}
.ev2-step-icon { font-size: 28px; display: block; margin-bottom: 20px; }
.ev2-step h3 {
  font-family: var(--ff-body) !important;
  font-size: 15px !important; font-weight: 700 !important;
  color: #fff !important; margin-bottom: 12px !important; letter-spacing: .02em !important;
}
.ev2-step p {
  font-family: var(--ff-body) !important;
  font-size: 13.5px !important;
  color: rgba(255,255,255,.45) !important;
  line-height: 1.8 !important; margin: 0 !important;
}
.ev2-hiw-pane { display: none; }
.ev2-hiw-pane.active { display: block; animation: fadeUp .4s ease both; }
@keyframes fadeUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:none} }

/* ════════════════════════════════════
   GALLERY
════════════════════════════════════ */
/* FIX 4: Added bottom padding to gallery section */
.ev2-gallery { background: var(--cream); padding: 120px 0 80px; }
.ev2-gallery-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  grid-template-rows: 300px 300px;
  gap: 4px; margin-top: 64px;
}
.ev2-gi { overflow: hidden; position: relative; cursor: pointer; }
.ev2-gi:first-child { grid-row: span 2; }
.ev2-gi-bg {
  width: 100%; height: 100%;
  background-size: cover; background-position: center;
  transition: transform .7s cubic-bezier(.16,1,.3,1);
  filter: saturate(.75) brightness(.85);
}
.ev2-gi:hover .ev2-gi-bg { transform: scale(1.06); filter: saturate(1) brightness(.9); }
.ev2-gi::after {
  content: ''; position: absolute; inset: 0;
  background: linear-gradient(to top, rgba(13,11,26,.7) 0%, transparent 60%);
  opacity: 0; transition: opacity .4s;
}
.ev2-gi:hover::after { opacity: 1; }

/* ════════════════════════════════════
   SERVICES
════════════════════════════════════ */
.ev2-services { background: var(--cream); padding: 120px 0; }
.ev2-service-cards { display: grid; grid-template-columns: repeat(3,1fr); gap: 2px; margin-top: 64px; }
a.ev2-svc-card { display: block; text-decoration: none !important; color: inherit !important; -webkit-text-fill-color: inherit !important; }
.ev2-svc-card {
  background: #fff; padding: 48px 36px;
  border: 1px solid rgba(106,13,173,.08);
  transition: all .3s ease; position: relative; overflow: hidden; cursor: pointer;
}
.ev2-svc-card::before {
  content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 3px;
  background: linear-gradient(90deg, var(--navy), var(--accent));
  transform: scaleX(0); transform-origin: left; transition: transform .4s ease;
}
.ev2-svc-card:hover { transform: translateY(-4px); box-shadow: 0 24px 60px rgba(106,13,173,.12); }
.ev2-svc-card:hover::before { transform: scaleX(1); }
.ev2-svc-card.featured { background: linear-gradient(150deg, var(--navy) 0%, var(--pl) 100%); border-color: transparent; }
.ev2-svc-card.featured::before { background: var(--gold); }
.ev2-svc-emoji { font-size: 2.5rem; display: block; margin-bottom: 20px; }
.ev2-svc-tag {
  font-family: var(--ff-body); font-size: 10px; font-weight: 700;
  letter-spacing: .18em; text-transform: uppercase;
  color: var(--accent); display: block; margin-bottom: 10px;
}
.ev2-svc-card.featured .ev2-svc-tag { color: var(--gold); }
.ev2-svc-title {
  font-family: var(--ff-display) !important;
  font-size: 1.9rem !important; font-weight: 300 !important;
  color: var(--ink) !important; margin-bottom: 24px !important; line-height: 1.2 !important;
}
.ev2-svc-card.featured .ev2-svc-title { color: #fff !important; -webkit-text-fill-color: #fff !important; }
.ev2-svc-list { list-style: none !important; padding: 0 !important; margin: 0 0 32px !important; }
.ev2-svc-list li {
  font-family: var(--ff-body); font-size: 13.5px; font-weight: 300;
  color: var(--muted); padding: 9px 0;
  border-bottom: 1px solid rgba(106,13,173,.08);
  display: flex; align-items: center; gap: 10px;
  text-decoration: none !important;
}
.ev2-svc-list li:last-child { border-bottom: none !important; }
.ev2-svc-list li::before { content: ''; width: 4px; height: 4px; border-radius: 50%; background: var(--accent); flex-shrink: 0; }
.ev2-svc-card.featured .ev2-svc-list li { color: rgba(255,255,255,.5); border-color: rgba(255,255,255,.08); }
.ev2-svc-card.featured .ev2-svc-list li::before { background: var(--gold); }
.ev2-svc-link {
  font-family: var(--ff-body); font-size: 12px; font-weight: 700;
  letter-spacing: .14em; text-transform: uppercase;
  color: var(--accent) !important; -webkit-text-fill-color: var(--accent) !important;
  text-decoration: none !important;
  display: inline-flex; align-items: center; gap: 8px; transition: gap .2s;
}
.ev2-svc-card:hover .ev2-svc-link { gap: 14px; }
.ev2-svc-card.featured .ev2-svc-link { color: var(--gold) !important; -webkit-text-fill-color: var(--gold) !important; }

/* ════════════════════════════════════
   PROVIDERS
════════════════════════════════════ */
.ev2-providers { background: var(--ink); padding: 120px 0; }

/* FIX 5: Providers grid now also responds at tablet breakpoint (handled in media query below) */
.ev2-prov-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 2px; margin-top: 64px; }
.ev2-prov-card { position: relative; overflow: hidden; cursor: pointer; height: 320px; }
.ev2-prov-img {
  width: 100%; height: 100%; object-fit: cover;
  transition: transform .6s cubic-bezier(.16,1,.3,1);
  filter: saturate(.6) brightness(.6);
}
.ev2-prov-card:hover .ev2-prov-img { transform: scale(1.06); filter: saturate(.85) brightness(.65); }
.ev2-prov-overlay {
  position: absolute; inset: 0;
  background: linear-gradient(to top, rgba(13,11,26,.9) 0%, rgba(13,11,26,.1) 65%, transparent 100%);
}
.ev2-prov-body {
  position: absolute; bottom: 0; left: 0; right: 0;
  padding: 28px; z-index: 2;
  transform: translateY(8px); transition: transform .35s ease;
}
.ev2-prov-card:hover .ev2-prov-body { transform: none; }
.ev2-prov-tag {
  font-family: var(--ff-body); font-size: 10px; font-weight: 700;
  letter-spacing: .14em; text-transform: uppercase;
  color: var(--gold); display: block; margin-bottom: 6px;
}
.ev2-prov-name { font-family: var(--ff-display) !important; font-size: 1.5rem !important; font-weight: 300 !important; color: #fff !important; margin: 0 !important; }

/* ════════════════════════════════════
   CITIES
════════════════════════════════════ */
.ev2-cities { background: linear-gradient(135deg, var(--navy) 0%, #0d0840 100%); padding: 120px 0; }
.ev2-city-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 2px; margin-top: 64px; }
.ev2-city {
  padding: 32px 36px;
  border: 1px solid rgba(106,13,173,.2);
  display: flex; align-items: center; gap: 16px;
  transition: all .25s; cursor: default;
}
.ev2-city:hover { background: rgba(106,13,173,.15); border-color: rgba(106,13,173,.5); }
.ev2-city-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--gold); flex-shrink: 0; box-shadow: 0 0 10px rgba(232,168,56,.6); }
.ev2-city-name { font-family: var(--ff-display); font-size: 1.4rem; font-weight: 300; color: rgba(255,255,255,.8); letter-spacing: .02em; }

/* ════════════════════════════════════
   EVENT TYPES
════════════════════════════════════ */
.ev2-events { background: var(--cream); padding: 120px 0; }
.ev2-event-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-top: 64px; }
.ev2-event-card { position: relative; overflow: hidden; height: 480px; }
.ev2-event-img {
  width: 100%; height: 100%; object-fit: cover;
  transition: transform .7s cubic-bezier(.16,1,.3,1);
  filter: saturate(.7) brightness(.6);
}
.ev2-event-card:hover .ev2-event-img { transform: scale(1.04); filter: saturate(.9) brightness(.65); }
.ev2-event-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(13,11,26,.85) 0%, transparent 65%); }
.ev2-event-body { position: absolute; bottom: 0; left: 0; right: 0; padding: 48px; }
.ev2-event-tag {
  font-family: var(--ff-body); font-size: 10px; font-weight: 700;
  letter-spacing: .18em; text-transform: uppercase;
  color: var(--gold); display: block; margin-bottom: 12px;
}
.ev2-event-title {
  font-family: var(--ff-display) !important;
  font-size: clamp(1.6rem, 2.5vw, 2.2rem) !important;
  font-weight: 300 !important;
  color: #fff !important; margin-bottom: 20px !important; line-height: 1.2 !important;
}
.ev2-event-cta {
  font-family: var(--ff-body); font-size: 12px; font-weight: 700;
  letter-spacing: .14em; text-transform: uppercase;
  color: rgba(255,255,255,.6) !important; -webkit-text-fill-color: rgba(255,255,255,.6) !important;
  text-decoration: none !important;
  display: inline-flex; align-items: center; gap: 8px; transition: all .25s;
}
.ev2-event-cta:hover { color: var(--gold) !important; -webkit-text-fill-color: var(--gold) !important; gap: 14px; }

/* ════════════════════════════════════
   CTA FINAL
════════════════════════════════════ */
.ev2-cta {
  background: linear-gradient(150deg, var(--navy) 0%, #2D0E7A 55%, var(--pl) 100%);
  padding: 140px 0; text-align: center; position: relative; overflow: hidden;
}
.ev2-cta::before {
  content: 'EVENTO';
  position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
  font-family: var(--ff-display); font-size: clamp(8rem, 20vw, 18rem); font-weight: 300;
  color: rgba(255,255,255,.03); white-space: nowrap; pointer-events: none; letter-spacing: .1em;
}
.ev2-cta-eyebrow {
  font-family: var(--ff-body); font-size: 11px; font-weight: 500;
  letter-spacing: .2em; text-transform: uppercase; color: var(--gold);
  display: flex; align-items: center; justify-content: center; gap: 14px; margin-bottom: 32px;
}
.ev2-cta-eyebrow::before, .ev2-cta-eyebrow::after { content: ''; width: 40px; height: 1px; background: var(--gold); opacity: .5; }
.ev2-cta h2 {
  font-family: var(--ff-display) !important;
  font-size: clamp(2.8rem, 6vw, 5.5rem) !important;
  font-weight: 300 !important; color: #fff !important;
  line-height: 1.1 !important; margin-bottom: 20px !important;
}
.ev2-cta h2 em { font-style: italic; color: var(--gold2) !important; -webkit-text-fill-color: var(--gold2) !important; }
.ev2-cta p { font-family: var(--ff-body); font-size: 16px; color: rgba(255,255,255,.4); line-height: 1.75; max-width: 440px; margin: 0 auto 52px; }
.ev2-cta-btns { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }

/* ════════════════════════════════════
   SCROLL TO TOP
════════════════════════════════════ */
.ev2-scroll-top {
  position: fixed; bottom: 32px; right: 32px;
  width: 50px; height: 50px;
  background: linear-gradient(135deg, var(--navy), var(--accent));
  border: 1px solid rgba(232,168,56,.35);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; z-index: 9999;
  box-shadow: 0 8px 24px rgba(26,26,110,.45);
  opacity: 0; transform: translateY(20px);
  transition: all .35s cubic-bezier(.16,1,.3,1);
}
.ev2-scroll-top.visible { opacity: 1; transform: translateY(0); }
.ev2-scroll-top:hover { transform: translateY(-4px) scale(1.1); box-shadow: 0 14px 32px rgba(106,13,173,.55); }
.ev2-scroll-top svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round; }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media(max-width: 991px) {
  .ev2-hero { grid-template-columns: 1fr; min-height: auto; }
  .ev2-hero-right { height: 40vh; min-height: 300px; display: block; position: relative; }
  .ev2-hero-right img { width: 100%; height: 100%; object-fit: cover; }
  .ev2-hero::after { display: none; }
  .ev2-hero-left { padding: 60px 5vw 40px; }
  .ev2-stats { flex-wrap: wrap; margin-top: 40px; padding-top: 30px; gap: 20px; }
  .ev2-stat { padding-right: 0; margin-right: 0; border-right: none; width: 45%; }
  
  .ev2-step-grid { grid-template-columns: 1fr; }
  .ev2-service-cards { grid-template-columns: 1fr; }
  /* FIX 5 continued: prov-grid tablet breakpoint added */
  .ev2-prov-grid { grid-template-columns: 1fr 1fr; }
  .ev2-city-grid { grid-template-columns: 1fr; }
  .ev2-event-grid { grid-template-columns: 1fr; }
  .ev2-event-card { height: 360px; }
  .ev2-feat-row { grid-template-columns: 1fr; }
  .ev2-about-img { min-height: 320px; }
  .ev2-about-img-card { right: 0; bottom: -10px; padding: 20px 24px; }
  .ev2-gallery-grid { grid-template-columns: 1fr 1fr; grid-template-rows: auto; }
  .ev2-gi:first-child { grid-row: span 1; }
  .ev2-gi { height: 220px; }
  .ev2-dev-inner { grid-template-columns: 1fr; gap: 48px; padding: 0 5vw; }
}
@media(min-width: 860px) and (max-width: 1199px) {
  .ev2-hero-left { padding: 96px 44px 96px 5vw; }
  .ev2-stats { margin-top: 48px; }
  .ev2-stat { padding-right: 24px; margin-right: 24px; }
}
@media(min-width: 576px) and (max-width: 991px) {
  .ev2-step-grid { grid-template-columns: 1fr 1fr; }
  .ev2-service-cards { grid-template-columns: 1fr 1fr; }
  .ev2-city-grid { grid-template-columns: 1fr 1fr; }
}
@media(max-width: 575px) {
  .ev2-prov-grid { grid-template-columns: 1fr; }
  .ev2-tab { padding: 12px 16px; font-size: 11px; }
  .ev2-dev-circle { width: 240px; height: 300px; }
}
</style>

<main>

<!-- ── HERO ── -->
<section class="ev2-hero">
  <div class="ev2-hero-left">
    <div class="ev2-eyebrow reveal">
      <span class="ev2-eyebrow-line"></span>
      <span class="ev2-eyebrow-text">Gujarat's Premier Event Platform</span>
    </div>
    <h1 class="reveal reveal-delay-1">
      Where Dreams<br>
      Become <em>Unforgettable</em><br>
      Events.
    </h1>
    <p class="ev2-hero-sub reveal reveal-delay-2">
      Gujarat's most trusted event planning platform — caterers, decorators, photographers and venues in one place. Create your perfect event, exactly in your own style.
    </p>
    <div class="ev2-hero-btns reveal reveal-delay-3">
      <a href="register.php" class="ev2-btn-gold"><span>Start Planning</span></a>
      <a href="login.php" class="ev2-btn-outline">Sign In</a>
    </div>
    <div class="ev2-stats reveal reveal-delay-4">
      <div class="ev2-stat">
        <span class="ev2-stat-num">500+</span>
        <span class="ev2-stat-lbl">Events</span>
      </div>
      <div class="ev2-stat">
        <span class="ev2-stat-num">200+</span>
        <span class="ev2-stat-lbl">Providers</span>
      </div>
      <!-- FIX 6: Changed stat from 7 to 6 to match actual city count in array -->
      <div class="ev2-stat">
        <span class="ev2-stat-num">6</span>
        <span class="ev2-stat-lbl">Cities</span>
      </div>
    </div>
  </div>
  <div class="ev2-hero-right">
    <img src="assets/img/gallery/Wedding.jpg" alt="Evento Events">
    <div class="ev2-hero-badge reveal">
      <span class="ev2-hero-badge-num">100%</span>
      <div class="ev2-hero-badge-lbl">Verified<br>Professionals</div>
    </div>
  </div>
</section>

<!-- ── MARQUEE ── -->
<!-- FIX 7: Reduced repetition from 4x to 2x — enough for seamless loop, lighter DOM -->
<div class="ev2-marquee-wrap">
  <div class="ev2-marquee-track">
    <?php
    $items = ['Weddings', 'Corporate Events', 'Birthdays', 'Anniversaries', 'Catering', 'Photography', 'Decoration', 'Venue Booking', 'Music & DJ', 'Makeup Artist'];
    $repeated = array_merge($items, $items);
    foreach($repeated as $item): ?>
    <span class="ev2-marquee-item"><?= htmlspecialchars($item) ?></span>
    <?php endforeach; ?>
  </div>
</div>

<!-- ── ABOUT ── -->
<section class="ev2-about">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5 order-lg-2">
        <span class="ev2-section-label reveal">About Evento</span>
        <h2 class="ev2-section-title reveal reveal-delay-1">Your Complete <em>Event</em> Management Platform.</h2>
        <p class="ev2-body-text reveal reveal-delay-2">
          Whether you're planning an intimate wedding or a large corporate conference — Evento brings together verified service providers, smart budget tracking, and seamless booking in one place.
        </p>
        <div class="ev2-feat-row reveal reveal-delay-3">
          <div class="ev2-feat">
            <span class="ev2-feat-icon">📍</span>
            <div class="ev2-feat-title">Gujarat Coverage</div>
            <p class="ev2-feat-desc">All major cities — Ahmedabad, Surat, Vadodara &amp; beyond.</p>
          </div>
          <div class="ev2-feat">
            <span class="ev2-feat-icon">🎯</span>
            <div class="ev2-feat-title">Every Occasion</div>
            <p class="ev2-feat-desc">Weddings, birthdays, corporate — every event type covered.</p>
          </div>
          <div class="ev2-feat">
            <span class="ev2-feat-icon">💰</span>
            <div class="ev2-feat-title">Budget Tracking</div>
            <p class="ev2-feat-desc">Real-time expense tracking so you never overspend.</p>
          </div>
          <div class="ev2-feat">
            <span class="ev2-feat-icon">✅</span>
            <div class="ev2-feat-title">Verified Providers</div>
            <p class="ev2-feat-desc">Every provider is vetted and reviewed by real clients.</p>
          </div>
        </div>
        <a href="register.php" class="ev2-btn-gold mt-5 d-inline-block reveal reveal-delay-4"><span>Get Started Free</span></a>
      </div>
      <div class="col-lg-7 order-lg-1" style="overflow:visible;">
        <div class="ev2-about-img reveal">
          <img src="assets/img/gallery/about1.png" alt="Evento Platform">
          <div class="ev2-about-img-card">
            <span class="ev2-about-img-card-num">500+</span>
            <div class="ev2-about-img-card-lbl">Events Managed</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── DEVELOPER ── -->
<section class="ev2-dev" id="developer-section" data-anchor="developer">
  <div class="ev2-dev-inner">

    <div class="ev2-dev-photo-wrap">
      <div class="ev2-dev-circle">
        <img src="assets/img/devloper/Tiya.jpg" alt="Tiya Patel">
      </div>
      <div class="ev2-dev-name">Tiya Patel</div>
      <div class="ev2-dev-role">Full-Stack Developer</div>
      <div class="ev2-dev-skills">
        <span class="ev2-dev-pill">PHP</span>
        <span class="ev2-dev-pill">MySQL</span>
        <span class="ev2-dev-pill">HTML</span>
        <span class="ev2-dev-pill">CSS</span>
        <span class="ev2-dev-pill">JS</span>
      </div>
    </div>

    <div class="ev2-dev-content">
      <span class="ev2-section-label reveal" style="color:var(--gold);--accent:var(--gold)">Meet the Developer</span>
      <h2 class="ev2-section-title-light reveal reveal-delay-1">The <em>Mind</em> Behind Evento</h2>
      <div class="ev2-dev-divider reveal reveal-delay-1"></div>
      <p class="ev2-dev-desc reveal reveal-delay-2">
        One developer. One vision. A platform that connects thousands of event planners with verified professionals across Gujarat.
      </p>
      <p class="ev2-dev-desc reveal reveal-delay-3">
        Evento started as an idea — <strong>what if finding a caterer, decorator, or photographer for your special day was as easy as a few clicks?</strong> That idea became this platform. Built end-to-end — UI design, backend logic, database design, and every feature you see — all crafted solo, from scratch, using PHP, MySQL, HTML and CSS, with one single goal: making your event unforgettable.
      </p>
      <div class="ev2-dev-quote reveal reveal-delay-4">
        <p>"Because great events deserve great technology."</p>
      </div>
    </div>

  </div>
</section>

<!-- ── HOW IT WORKS ── -->
<section class="ev2-hiw" id="how-it-works">
  <div class="container">
    <div class="text-center mb-4">
      <span class="ev2-section-label reveal" style="justify-content:center;">Simple Process</span>
      <h2 class="ev2-section-title-light reveal reveal-delay-1">How <em>Evento</em> Works</h2>
    </div>
    <div class="ev2-tab-bar reveal reveal-delay-2">
      <button class="ev2-tab active" onclick="ev2Tab('users',this)">For Users</button>
      <button class="ev2-tab" onclick="ev2Tab('providers',this)">For Providers</button>
      <button class="ev2-tab" onclick="ev2Tab('budget',this)">Budget Tools</button>
    </div>
    <div class="ev2-hiw-pane active" id="ev2-users">
      <div class="ev2-step-grid">
        <div class="ev2-step"><span class="ev2-step-num">01</span><span class="ev2-step-icon">📝</span><h3>Register &amp; Create Event</h3><p>Sign up free and create your event — Wedding, Birthday, Corporate. Add date, location and guests in seconds.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">02</span><span class="ev2-step-icon">🔍</span><h3>Find &amp; Book Providers</h3><p>Browse verified caterers, decorators, photographers and venues. View profiles, pricing and availability.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">03</span><span class="ev2-step-icon">📊</span><h3>Track Budget &amp; Expenses</h3><p>Set your event budget and Evento auto-tracks every expense. View remaining budget live and add manual costs.</p></div>
      </div>
    </div>
    <div class="ev2-hiw-pane" id="ev2-providers">
      <div class="ev2-step-grid">
        <div class="ev2-step"><span class="ev2-step-num">01</span><span class="ev2-step-icon">🎯</span><h3>Register as Provider</h3><p>List your service type, experience, pricing and city. Setup takes just a few minutes.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">02</span><span class="ev2-step-icon">🔔</span><h3>Receive Bookings</h3><p>Get instant notifications for requests. View event details and accept or reject per your availability.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">03</span><span class="ev2-step-icon">📈</span><h3>Grow Your Business</h3><p>Track bookings, manage your calendar, collect feedback and build your reputation on Evento.</p></div>
      </div>
    </div>
    <div class="ev2-hiw-pane" id="ev2-budget">
      <div class="ev2-step-grid">
        <div class="ev2-step"><span class="ev2-step-num">01</span><span class="ev2-step-icon">🎯</span><h3>Set Total Budget</h3><p>Define your total budget for each event. Evento tracks all expenses and bookings against it automatically.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">02</span><span class="ev2-step-icon">⏱️</span><h3>Live Budget Tracking</h3><p>Live progress bar shows used vs remaining budget at every step. Always stay within your limits.</p></div>
        <div class="ev2-step"><span class="ev2-step-num">03</span><span class="ev2-step-icon">✏️</span><h3>Add Manual Expenses</h3><p>Log miscellaneous costs — invitations, transport, gifts — all in one place for a complete budget view.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- ── GALLERY ── -->
<section class="ev2-gallery">
  <div class="container">
    <div class="row align-items-end">
      <div class="col-lg-6">
        <span class="ev2-section-label reveal">Our Work</span>
        <h2 class="ev2-section-title reveal reveal-delay-1">Events We've <em>Helped Create</em></h2>
      </div>
      <div class="col-lg-6 text-lg-end">
        <a href="register.php" class="ev2-btn-gold reveal reveal-delay-2"><span>Start Your Event →</span></a>
      </div>
    </div>
  </div>
  <div class="ev2-gallery-grid mt-5 reveal">
    <div class="ev2-gi"><div class="ev2-gi-bg" style="background-image:url(assets/img/gallery/Wedding.jpg)"></div></div>
    <div class="ev2-gi"><div class="ev2-gi-bg" style="background-image:url(assets/img/gallery/Music&DJ.jpg)"></div></div>
    <div class="ev2-gi"><div class="ev2-gi-bg" style="background-image:url(assets/img/gallery/MakeupArtist.jpg)"></div></div>
    <div class="ev2-gi"><div class="ev2-gi-bg" style="background-image:url(assets/img/gallery/Decoration.jpg)"></div></div>
    <div class="ev2-gi"><div class="ev2-gi-bg" style="background-image:url(assets/img/gallery/Corporate.jpg)"></div></div>
  </div>
</section>

<!-- ── SERVICES ── -->
<section class="ev2-services" id="services-section">
  <div class="container">
    <div class="text-center">
      <span class="ev2-section-label reveal" style="justify-content:center;">Categories</span>
      <h2 class="ev2-section-title reveal reveal-delay-1">Service <em>Categories</em></h2>
      <p class="ev2-body-text reveal reveal-delay-2 mx-auto" style="max-width:480px;">All popular event service categories available across Gujarat on Evento.</p>
    </div>
    <div class="ev2-service-cards reveal reveal-delay-3">
      <a href="providers.php?category=Catering+Services" class="ev2-svc-card">
        <span class="ev2-svc-emoji">🍽️</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Catering Services</h3>
        <ul class="ev2-svc-list">
          <li>Multi-cuisine menus</li>
          <li>Live counters available</li>
          <li>Veg &amp; Non-veg options</li>
          <li>Custom packages</li>
        </ul>
        <span class="ev2-svc-link">Browse Caterers →</span>
      </a>
      <a href="providers.php?category=Decoration" class="ev2-svc-card featured">
        <span class="ev2-svc-emoji">🎊</span>
        <span class="ev2-svc-tag">Most Popular</span>
        <h3 class="ev2-svc-title">Decoration</h3>
        <ul class="ev2-svc-list">
          <li>Theme-based decor</li>
          <li>Floral arrangements</li>
          <li>Stage &amp; mandap setup</li>
          <li>Lighting &amp; draping</li>
        </ul>
        <span class="ev2-svc-link">Browse Decorators →</span>
      </a>
      <a href="providers.php?category=Photography" class="ev2-svc-card">
        <span class="ev2-svc-emoji">📷</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Photography</h3>
        <ul class="ev2-svc-list">
          <li>Professional photography</li>
          <li>Videography &amp; reels</li>
          <li>Drone coverage</li>
          <li>Same-day highlights</li>
        </ul>
        <span class="ev2-svc-link">Browse Photographers →</span>
      </a>
    </div>
    <div class="ev2-service-cards reveal reveal-delay-4" style="margin-top:2px;">
      <a href="providers.php?category=Venue+Booking" class="ev2-svc-card">
        <span class="ev2-svc-emoji">🏛️</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Venue Booking</h3>
        <ul class="ev2-svc-list">
          <li>Banquet halls</li>
          <li>Open grounds &amp; rooftops</li>
          <li>Verified across 6 cities</li>
          <li>All capacities</li>
        </ul>
        <span class="ev2-svc-link">Browse Venues →</span>
      </a>
      <a href="providers.php?category=Music+%26+DJ" class="ev2-svc-card">
        <span class="ev2-svc-emoji">🎵</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Music &amp; DJ</h3>
        <ul class="ev2-svc-list">
          <li>Live bands</li>
          <li>DJ setups</li>
          <li>Sound systems</li>
          <li>Entertainment for every vibe</li>
        </ul>
        <span class="ev2-svc-link">Browse DJs →</span>
      </a>
      <a href="providers.php?category=Makeup+Artist" class="ev2-svc-card">
        <span class="ev2-svc-emoji">💄</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Makeup Artist</h3>
        <ul class="ev2-svc-list">
          <li>Bridal makeup</li>
          <li>Party looks</li>
          <li>Hairstyling</li>
          <li>At-home service</li>
        </ul>
        <span class="ev2-svc-link">Browse Artists →</span>
      </a>
    </div>
    <div class="ev2-service-cards reveal" style="margin-top:2px;">
      <a href="providers.php?category=Event+Management" class="ev2-svc-card">
        <span class="ev2-svc-emoji">📋</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Event Management</h3>
        <ul class="ev2-svc-list">
          <li>End-to-end planning</li>
          <li>Guest coordination</li>
          <li>Timeline handling</li>
          <li>Vendor management</li>
        </ul>
        <span class="ev2-svc-link">Browse Managers →</span>
      </a>
      <a href="providers.php?category=Transportation" class="ev2-svc-card">
        <span class="ev2-svc-emoji">🚗</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Transportation</h3>
        <ul class="ev2-svc-list">
          <li>Guest pickup & drop</li>
          <li>Luxury cars</li>
          <li>Group travel options</li>
          <li>City-to-venue support</li>
        </ul>
        <span class="ev2-svc-link">Browse Transport →</span>
      </a>
      <a href="providers.php?category=Lighting+%26+Sound" class="ev2-svc-card">
        <span class="ev2-svc-emoji">💡</span>
        <span class="ev2-svc-tag">Category</span>
        <h3 class="ev2-svc-title">Lighting &amp; Sound</h3>
        <ul class="ev2-svc-list">
          <li>Stage lighting</li>
          <li>Professional sound setup</li>
          <li>Ambient effects</li>
          <li>Indoor &amp; outdoor rigs</li>
        </ul>
        <span class="ev2-svc-link">Browse Setups →</span>
      </a>
    </div>
  </div>
</section>

<!-- ── PROVIDERS ── -->
<section class="ev2-providers">
  <div class="container">
    <div class="row align-items-end mb-0">
      <div class="col-lg-7">
        <span class="ev2-section-label reveal" style="color:var(--gold);--accent:var(--gold)">Our Network</span>
        <h2 class="ev2-section-title-light reveal reveal-delay-1">Top Service Types <em>on Evento</em></h2>
        <p class="ev2-body-text reveal reveal-delay-2" style="color:rgba(255,255,255,.4);">Verified and experienced professionals available across Gujarat.</p>
      </div>
      <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
        <!-- FIX 8: Added rel="noopener" to external-style anchor for best practice -->
        <a href="register.php" class="ev2-btn-gold reveal reveal-delay-2" rel="noopener"><span>Join as Provider</span></a>
      </div>
    </div>
  </div>
  <div class="container-fluid px-0 mt-5">
    <div class="ev2-prov-grid reveal">
      <?php
      $providers = [
        ['Catering Services', 'Food & Beverages', 'assets/img/service_provider/Catering Services.jpg', 'Catering+Services'],
        ['Decoration',        'Theme & Decor',    'assets/img/service_provider/Decoration.jpg',        'Decoration'],
        ['Photography',       'Photo & Video',    'assets/img/service_provider/Photography.jpg',       'Photography'],
        ['Venue Booking',     'Halls & Grounds',  'assets/img/service_provider/Venue Booking.jpg',     'Venue+Booking'],
        ['Music & DJ',        'Entertainment',    'assets/img/service_provider/Music&DJ.jpg',          'Music+%26+DJ'],
        ['Makeup Artist',     'Beauty & Grooming','assets/img/service_provider/MakeupArtist.jpg',      'Makeup+Artist'],
        ['Event Management',  'Full Planning',    'assets/img/gallery/Corporate.jpg',                  'Event+Management'],
        ['Transportation',    'Travel Support',   'assets/img/gallery/Wedding.jpg',                    'Transportation'],
        ['Lighting & Sound',  'Technical Setup',  'assets/img/gallery/Decoration.jpg',                 'Lighting+%26+Sound'],
      ];
      foreach ($providers as [$name, $type, $img, $cat]): ?>
      <a href="providers.php?category=<?= $cat ?>" class="ev2-prov-card" style="text-decoration:none;" rel="noopener">
        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($name) ?>" class="ev2-prov-img" loading="lazy">
        <div class="ev2-prov-overlay"></div>
        <div class="ev2-prov-body">
          <span class="ev2-prov-tag"><?= htmlspecialchars($type) ?></span>
          <h4 class="ev2-prov-name"><?= htmlspecialchars($name) ?></h4>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CITIES ── -->
<section class="ev2-cities">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <span class="ev2-section-label reveal" style="color:var(--gold);--accent:var(--gold)">Where We Operate</span>
        <h2 class="ev2-section-title-light reveal reveal-delay-1">Cities Across <em>Gujarat.</em></h2>
        <p class="ev2-body-text reveal reveal-delay-2" style="color:rgba(255,255,255,.4);">
          Verified service providers in all major cities of Gujarat, ready to make your event unforgettable.
        </p>
        <a href="register.php" class="ev2-btn-gold mt-4 d-inline-block reveal reveal-delay-3"><span>Find Providers Near You</span></a>
      </div>
      <div class="col-lg-7">
        <!-- FIX 6 continued: 6 cities listed, matches stat -->
        <div class="ev2-city-grid reveal reveal-delay-2">
          <?php foreach(['Ahmedabad','Surat','Vadodara','Rajkot','Gandhinagar','Anand'] as $city): ?>
          <div class="ev2-city">
            <div class="ev2-city-dot"></div>
            <span class="ev2-city-name"><?= htmlspecialchars($city) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── EVENT TYPES ── -->
<section class="ev2-events">
  <div class="container">
    <span class="ev2-section-label reveal">Occasions</span>
    <h2 class="ev2-section-title reveal reveal-delay-1">Popular <em>Event Types</em></h2>
  </div>
  <div class="container-fluid px-0 mt-0">
    <div class="ev2-event-grid reveal">
      <div class="ev2-event-card">
        <img src="assets/img/gallery/Wedding.jpg" alt="Wedding" class="ev2-event-img" loading="lazy">
        <div class="ev2-event-overlay"></div>
        <div class="ev2-event-body">
          <span class="ev2-event-tag">Most Popular</span>
          <h3 class="ev2-event-title">Plan Your Dream Wedding with Evento</h3>
          <a href="register.php" class="ev2-event-cta">Start Planning →</a>
        </div>
      </div>
      <div class="ev2-event-card">
        <img src="assets/img/gallery/Corporate.jpg" alt="Corporate" class="ev2-event-img" loading="lazy">
        <div class="ev2-event-overlay"></div>
        <div class="ev2-event-body">
          <span class="ev2-event-tag">Business Events</span>
          <h3 class="ev2-event-title">Corporate Events &amp; Conferences Made Simple</h3>
          <a href="register.php" class="ev2-event-cta">Start Planning →</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── CTA ── -->
<section class="ev2-cta">
  <div class="container" style="position:relative;z-index:2;">
    <div class="ev2-cta-eyebrow reveal">Get Started Today</div>
    <h2 class="reveal reveal-delay-1">Ready to Plan Your<br><em>Perfect Event?</em></h2>
    <p class="reveal reveal-delay-2">Join thousands of event planners across Gujarat who trust Evento to bring their vision to life.</p>
    <div class="ev2-cta-btns reveal reveal-delay-3">
      <a href="register.php" class="ev2-btn-gold"><span>Create Free Account</span></a>
      <a href="contact.php" class="ev2-btn-outline">Talk to Us</a>
    </div>
  </div>
</section>

</main>

<!-- ── SCROLL TO TOP ── -->
<button class="ev2-scroll-top" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top" aria-label="Scroll to top">
  <svg viewBox="0 0 24 24"><polyline points="18,15 12,9 6,15"/></svg>
</button>

<script>
// Scroll Reveal
const revealEls = document.querySelectorAll('.reveal');
const revealObs = new IntersectionObserver((entries) => {
  entries.forEach(e => { if(e.isIntersecting){ e.target.classList.add('visible'); revealObs.unobserve(e.target); } });
}, { threshold: 0.12 });
revealEls.forEach(el => revealObs.observe(el));

// HIW Tabs
function ev2Tab(id, btn) {
  document.querySelectorAll('.ev2-hiw-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.ev2-tab').forEach(b => b.classList.remove('active'));
  document.getElementById('ev2-' + id).classList.add('active');
  btn.classList.add('active');
}

// Scroll To Top
const scrollBtn = document.getElementById('scrollTopBtn');
window.addEventListener('scroll', function() {
  scrollBtn.classList.toggle('visible', window.scrollY > 400);
});
</script>

<?php require_once 'includes/footer.php'; ?>
