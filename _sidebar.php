<?php
// _sidebar.php — include in every admin page
// Usage: $active_page = 'dashboard'; require_once '_sidebar.php';
$pending_bookings = 0;
try {
    $pending_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='Pending'")->fetchColumn();
} catch(Exception $e) {}
$admin_username = $_SESSION['admin_username'] ?? 'Admin';
?>
<style>
/* ═══════════════════════════════════════════════════════
   EVENTO ADMIN — matches evento-global.css theme exactly
═══════════════════════════════════════════════════════ */
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap');

:root {
  --ev-ink:     #0D0B1A;
  --ev-cream:   #F7F5FF;
  --ev-gold:    #E8A838;
  --ev-gold2:   #F5C76A;
  --ev-navy:    #1a1a6e;
  --ev-purple:  #2D0E7A;
  --ev-violet:  #6a0dad;
  --ev-pl:      #3b0f8c;
  --ev-muted:   #8A8799;
  --ev-border:  rgba(106,13,173,0.14);
  --ff-display: 'Cormorant Garamond', Georgia, serif;
  --ff-body:    'DM Sans', sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { background: var(--ev-cream); font-family: var(--ff-body); color: var(--ev-ink); }
a { text-decoration: none !important; }

/* ── SIDEBAR ── */
.ev-sidebar {
  width: 240px; min-height: 100vh;
  position: fixed; left: 0; top: 0;
  background: linear-gradient(180deg, var(--ev-navy) 0%, #0d0b1a 100%);
  border-right: 1px solid rgba(255,255,255,.07);
  z-index: 200; display: flex; flex-direction: column;
  overflow-y: auto;
}
.ev-sidebar-logo {
  padding: 28px 24px 22px;
  border-bottom: 1px solid rgba(255,255,255,.07);
  font-family: var(--ff-display);
  font-size: 26px; letter-spacing: 5px; color: #fff;
  flex-shrink: 0;
}
.ev-sidebar-logo em { color: var(--ev-gold); font-style: normal; }
.ev-sidebar-badge {
  font-family: var(--ff-body);
  font-size: 9px; letter-spacing: .2em; text-transform: uppercase;
  color: rgba(255,255,255,.25); margin-top: 3px; display: block;
}
.nav-section {
  font-size: 9px; font-weight: 700; letter-spacing: .22em;
  text-transform: uppercase; color: rgba(255,255,255,.18);
  padding: 20px 24px 6px;
}
.nav-link-ev {
  display: flex; align-items: center; gap: 10px;
  font-family: var(--ff-body); font-size: 13px; font-weight: 400;
  color: rgba(255,255,255,.42) !important;
  padding: 11px 24px;
  border-left: 3px solid transparent;
  transition: all .2s;
}
.nav-link-ev:hover {
  color: rgba(255,255,255,.85) !important;
  background: rgba(106,13,173,.18);
  border-left-color: rgba(232,168,56,.4);
}
.nav-link-ev.active {
  color: #fff !important;
  background: linear-gradient(90deg, rgba(106,13,173,.3), rgba(106,13,173,.08));
  border-left-color: var(--ev-gold);
}
.nav-link-ev .ni { width: 18px; text-align: center; font-size: 14px; flex-shrink: 0; }
.nav-badge {
  margin-left: auto;
  background: var(--ev-gold); color: var(--ev-ink);
  font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 20px;
}
.sidebar-footer {
  margin-top: auto; padding: 16px 24px;
  border-top: 1px solid rgba(255,255,255,.07);
  font-size: 11px; color: rgba(255,255,255,.25); flex-shrink: 0;
}
.sidebar-footer strong { color: rgba(255,255,255,.55); }

/* ── MAIN LAYOUT ── */
.ev-main { margin-left: 240px; min-height: 100vh; background: var(--ev-cream); }

/* ── TOPBAR ── */
.ev-topbar {
  background: #fff;
  border-bottom: 2px solid var(--ev-border);
  padding: 16px 32px;
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 100;
  box-shadow: 0 2px 16px rgba(106,13,173,.06);
}
.ev-topbar-title {
  font-family: var(--ff-display);
  font-size: 1.8rem; font-weight: 300; color: var(--ev-ink); line-height: 1;
}
.ev-topbar-sub {
  font-family: var(--ff-body);
  font-size: 11.5px; color: var(--ev-muted); margin-top: 3px;
}
.ev-avatar {
  width: 38px; height: 38px; border-radius: 50%;
  background: linear-gradient(135deg, var(--ev-navy), var(--ev-violet));
  border: 2px solid rgba(232,168,56,.4);
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 700; color: var(--ev-gold);
}
.ev-topbar-user { font-family: var(--ff-body); font-size: 13px; color: var(--ev-muted); }
.ev-topbar-actions {
  display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;
}
.ev-topbar-userbox {
  display: flex; align-items: center; gap: 10px;
}
.ev-topbar-logout {
  display: inline-flex; align-items: center; justify-content: center;
  padding: 8px 14px; border-radius: 999px;
  border: 1px solid rgba(233,69,96,.2);
  background: #fff0f2;
  color: #e94560 !important;
  font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
  transition: all .18s;
}
.ev-topbar-logout:hover {
  background: #e94560;
  border-color: #e94560;
  color: #fff !important;
  transform: translateY(-1px);
}

/* ── CONTENT ── */
.ev-content { padding: 28px 32px; }
.ev-table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.ev-table-wrap .ev-table { min-width: 860px; }

/* ── STAT CARDS ── */
.ev-stat-card {
  background: #fff;
  border: 1px solid var(--ev-border);
  border-radius: 8px; padding: 22px;
  border-top: 3px solid var(--c, var(--ev-violet));
  transition: transform .2s, box-shadow .2s;
}
.ev-stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(106,13,173,.1); }
.ev-stat-num {
  font-family: var(--ff-display);
  font-size: 2.4rem; font-weight: 300; color: var(--ev-ink);
  display: block; line-height: 1;
}
.ev-stat-lbl {
  font-family: var(--ff-body);
  font-size: 10px; font-weight: 700; letter-spacing: .14em;
  text-transform: uppercase; color: var(--ev-muted); margin-top: 5px;
}

/* ── TOOLBAR ── */
.ev-toolbar {
  background: #fff; border: 1px solid var(--ev-border);
  border-radius: 8px; padding: 14px 18px;
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 20px; flex-wrap: wrap;
  box-shadow: 0 2px 8px rgba(106,13,173,.04);
}
.ev-search {
  flex: 1; min-width: 180px;
  background: var(--ev-cream); border: 1px solid var(--ev-border);
  border-radius: 6px; padding: 9px 14px;
  font-size: 13px; color: var(--ev-ink); outline: none;
  font-family: var(--ff-body); transition: border-color .2s, box-shadow .2s;
}
.ev-search::placeholder { color: var(--ev-muted); }
.ev-search:focus { border-color: var(--ev-violet); box-shadow: 0 0 0 3px rgba(106,13,173,.08); }
.ev-filter {
  padding: 8px 15px; border-radius: 6px; font-size: 11px; font-weight: 700;
  letter-spacing: .08em; text-transform: uppercase; cursor: pointer;
  border: 1px solid var(--ev-border); background: transparent;
  color: var(--ev-muted); transition: all .18s; font-family: var(--ff-body);
}
.ev-filter:hover, .ev-filter.on {
  border-color: var(--ev-violet); color: var(--ev-violet);
  background: rgba(106,13,173,.06);
}
.ev-btn-gold {
  padding: 9px 20px; background: var(--ev-gold); color: var(--ev-ink) !important;
  border: none; border-radius: 6px; font-size: 11px; font-weight: 700;
  letter-spacing: .08em; text-transform: uppercase; cursor: pointer;
  transition: all .2s; font-family: var(--ff-body);
  box-shadow: 0 4px 14px rgba(232,168,56,.3);
}
.ev-btn-gold:hover { background: var(--ev-gold2); transform: translateY(-1px); }
.ev-btn-outline {
  padding: 8px 16px; background: transparent;
  border: 1.5px solid var(--ev-violet); border-radius: 6px;
  font-size: 11px; font-weight: 700; letter-spacing: .08em;
  text-transform: uppercase; color: var(--ev-violet) !important;
  cursor: pointer; transition: all .18s; font-family: var(--ff-body);
}
.ev-btn-outline:hover { background: var(--ev-violet); color: #fff !important; }

/* ── TABLE CARD ── */
.ev-table-card {
  background: #fff; border: 1px solid var(--ev-border);
  border-radius: 8px; overflow: hidden;
  box-shadow: 0 2px 12px rgba(106,13,173,.05);
}
.ev-table-head {
  padding: 18px 24px; border-bottom: 2px solid var(--ev-border);
  display: flex; align-items: center; justify-content: space-between;
  background: #fff;
}
.ev-table-head h3 {
  font-family: var(--ff-display);
  font-size: 1.2rem; font-weight: 300; color: var(--ev-ink);
}
.ev-table-head span { font-size: 12px; color: var(--ev-muted); }
.ev-table { width: 100%; border-collapse: collapse; }
.ev-table thead th {
  font-family: var(--ff-body);
  font-size: 10px; font-weight: 700; letter-spacing: .16em;
  text-transform: uppercase; color: var(--ev-muted);
  padding: 12px 20px; text-align: left;
  border-bottom: 1px solid var(--ev-border);
  background: var(--ev-cream);
}
.ev-table tbody td {
  padding: 13px 20px; font-size: 13.5px; color: #3a3850;
  border-bottom: 1px solid var(--ev-border);
  vertical-align: middle; font-family: var(--ff-body);
}
.ev-table tbody tr:last-child td { border-bottom: none; }
.ev-table tbody tr:hover td { background: rgba(106,13,173,.025); }
.ev-table-empty {
  text-align: center; color: var(--ev-muted) !important;
  padding: 48px 0 !important; font-style: italic; font-size: 13px !important;
}

/* ── STATUS PILLS ── */
.pill {
  display: inline-flex; align-items: center; gap: 5px;
  font-size: 10px; font-weight: 700; letter-spacing: .08em;
  text-transform: uppercase; padding: 4px 11px; border-radius: 20px;
  font-family: var(--ff-body);
}
.pill::before { content: ''; width: 4px; height: 4px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
.pill-pending   { background: rgba(245,158,11,.1);  color: #b45309; }
.pill-approved  { background: rgba(5,150,105,.1);   color: #047857; }
.pill-completed { background: rgba(79,70,229,.1);   color: #4f46e5; }
.pill-cancelled { background: rgba(220,53,69,.08);  color: #c0392b; }
.pill-active    { background: rgba(5,150,105,.1);   color: #047857; }
.pill-inactive  { background: rgba(220,53,69,.08);  color: #c0392b; }
.pill-paid      { background: rgba(5,150,105,.1);   color: #047857; }
.pill-unpaid    { background: rgba(245,158,11,.1);  color: #b45309; }
.pill-user      { background: rgba(106,13,173,.08); color: var(--ev-violet); }
.pill-provider  { background: rgba(232,168,56,.12); color: #8a5c0a; }

/* ── ACTION BUTTONS ── */
.act {
  display: inline-flex; align-items: center; justify-content: center;
  width: 30px; height: 30px; border-radius: 6px; font-size: 13px;
  border: 1px solid var(--ev-border); transition: all .18s;
  cursor: pointer; background: transparent;
}
.act:hover { background: var(--ev-cream); border-color: var(--ev-violet); }
.act.del:hover { background: rgba(220,53,69,.06); border-color: rgba(220,53,69,.35); }
.act.ok:hover  { background: rgba(5,150,105,.06); border-color: rgba(5,150,105,.35); }
.act.warn:hover{ background: rgba(245,158,11,.06); border-color: rgba(245,158,11,.35); }
.acts { display: flex; gap: 5px; }

/* ── USER AVATAR ── */
.u-ava {
  width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, var(--ev-navy), var(--ev-violet));
  display: inline-flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; color: var(--ev-gold);
}
.u-info { display: flex; align-items: center; gap: 10px; }
.u-name { font-weight: 500; color: var(--ev-ink); font-size: 13.5px; }
.u-sub  { font-size: 11.5px; color: var(--ev-muted); }

/* ── PAGINATION ── */
.ev-pagi {
  display: flex; align-items: center; justify-content: space-between;
  padding: 14px 22px; border-top: 1px solid var(--ev-border);
  background: var(--ev-cream);
}
.ev-pagi-info { font-size: 12px; color: var(--ev-muted); font-family: var(--ff-body); }
.ev-pagi-btns { display: flex; gap: 5px; }
.pg {
  padding: 7px 13px; border-radius: 5px; font-size: 12px; font-weight: 600;
  border: 1px solid var(--ev-border); color: var(--ev-muted) !important;
  transition: all .18s; font-family: var(--ff-body); background: #fff;
}
.pg:hover, .pg.on { border-color: var(--ev-violet); color: var(--ev-violet) !important; background: rgba(106,13,173,.06); }
.pg.off { opacity: .35; pointer-events: none; }

/* ── SELECT ── */
.ev-select {
  background: var(--ev-cream); border: 1px solid var(--ev-border);
  border-radius: 6px; padding: 7px 12px; font-size: 12.5px;
  color: var(--ev-ink); cursor: pointer; outline: none;
  font-family: var(--ff-body); transition: border-color .18s;
}
.ev-select:focus { border-color: var(--ev-violet); box-shadow: 0 0 0 3px rgba(106,13,173,.08); }

/* ── TOAST ── */
.ev-toast {
  position: fixed; top: 20px; right: 20px; z-index: 9999;
  background: #fff; border-radius: 8px;
  padding: 13px 20px; font-size: 13px; color: var(--ev-ink);
  box-shadow: 0 8px 30px rgba(106,13,173,.15);
  animation: tIn .3s ease; border-left: 4px solid var(--ev-violet);
  font-family: var(--ff-body);
}
@keyframes tIn { from{opacity:0;transform:translateX(30px)} to{opacity:1;transform:none} }

/* ── FORM INPUTS ── */
.ev-input {
  width: 100%; background: var(--ev-cream); border: 1px solid var(--ev-border);
  border-radius: 6px; padding: 10px 14px; font-size: 13.5px;
  color: var(--ev-ink); outline: none; font-family: var(--ff-body);
  transition: border-color .2s, box-shadow .2s;
}
.ev-input::placeholder { color: var(--ev-muted); }
.ev-input:focus { border-color: var(--ev-violet); box-shadow: 0 0 0 3px rgba(106,13,173,.08); }
.ev-label {
  font-size: 10px; font-weight: 700; letter-spacing: .12em;
  text-transform: uppercase; color: var(--ev-muted);
  display: block; margin-bottom: 7px; font-family: var(--ff-body);
}

/* ── MODAL ── */
.ev-modal-overlay {
  position: fixed; inset: 0; background: rgba(13,11,26,.45);
  backdrop-filter: blur(4px); z-index: 1000;
  display: flex; align-items: center; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .25s;
}
.ev-modal-overlay.open { opacity: 1; pointer-events: all; }
.ev-modal {
  background: #fff; border: 1px solid var(--ev-border);
  border-radius: 12px; padding: 30px; width: 90%; max-width: 480px;
  box-shadow: 0 24px 60px rgba(106,13,173,.15);
  transform: translateY(16px); transition: transform .25s;
}
.ev-modal-overlay.open .ev-modal { transform: none; }
.ev-modal-title { font-family: var(--ff-display); font-size: 1.5rem; font-weight: 300; color: var(--ev-ink); margin-bottom: 22px; }
.ev-modal-foot { display: flex; gap: 10px; justify-content: flex-end; margin-top: 22px; }

/* ── MISC ── */
.ev-prog { height: 5px; background: var(--ev-border); border-radius: 10px; overflow: hidden; margin-top: 5px; }
.ev-prog-fill { height: 100%; border-radius: 10px; background: linear-gradient(90deg, var(--ev-navy), var(--ev-violet)); }
.ev-prog-fill.warn { background: linear-gradient(90deg, var(--ev-gold), #f59e0b); }
.ev-prog-fill.over { background: linear-gradient(90deg, #ef4444, #c0392b); }
.stars { color: var(--ev-gold); letter-spacing: 1px; }
.add-form-card { background: #fff; border: 1px solid var(--ev-border); border-radius: 8px; padding: 24px; margin-bottom: 22px; }
.add-form-card h3 { font-family: var(--ff-display); font-size: 1.1rem; font-weight: 300; color: var(--ev-ink); margin-bottom: 18px; }

@media(max-width:991px){
  .ev-topbar { padding: 14px 18px; gap: 12px; align-items: flex-start; }
  .ev-content { padding: 22px 18px; }
}
@media(max-width:768px){ .ev-sidebar{display:none;} .ev-main{margin-left:0;} .ev-content{padding:20px 16px;} }
@media(max-width:700px){
  .ev-topbar { flex-direction: column; }
  .ev-topbar-title { font-size: 1.45rem; }
  .ev-topbar-user { font-size: 12px; }
  .ev-topbar-actions { width: 100%; justify-content: flex-start; }
  .ev-toolbar { padding: 12px; }
  .ev-search,
  .ev-filter,
  .ev-btn-gold,
  .ev-btn-outline { width: 100%; text-align: center; justify-content: center; }
  .ev-table-head { padding: 14px 16px; flex-direction: column; align-items: flex-start; gap: 6px; }
}
@media(max-width:480px){
  .ev-content { padding: 18px 14px; }
  .ev-topbar { padding: 12px 14px; }
  .ev-topbar-title { font-size: 1.25rem; }
  .ev-avatar { width: 34px; height: 34px; }
}
</style>

<!-- ══ SIDEBAR HTML ══ -->
<aside class="ev-sidebar">
  <div class="ev-sidebar-logo">
    EV<em>EN</em>TO
    <span class="ev-sidebar-badge">Admin Panel</span>
  </div>

  <div class="nav-section">Overview</div>
  <a href="Dashboard.php" class="nav-link-ev <?= ($active_page??'')==='dashboard'?'active':'' ?>">
    <span class="ni">🏠</span> Dashboard
  </a>

  <div class="nav-section">Management</div>
  <a href="manage_users.php" class="nav-link-ev <?= ($active_page??'')==='users'?'active':'' ?>">
    <span class="ni">👤</span> Users
  </a>
  <a href="manage_providers.php" class="nav-link-ev <?= ($active_page??'')==='providers'?'active':'' ?>">
    <span class="ni">🎯</span> Providers
  </a>
  <a href="manage_bookings.php" class="nav-link-ev <?= ($active_page??'')==='bookings'?'active':'' ?>">
    <span class="ni">📋</span> Bookings
    <?php if($pending_bookings > 0): ?>
    <span class="nav-badge"><?= $pending_bookings ?></span>
    <?php endif; ?>
  </a>
  <a href="manage_events.php" class="nav-link-ev <?= ($active_page??'')==='events'?'active':'' ?>">
    <span class="ni">🎪</span> Events
  </a>
  <a href="manage_venues.php" class="nav-link-ev <?= ($active_page??'')==='venues'?'active':'' ?>">
    <span class="ni">🏛️</span> Venues
  </a>
  <a href="manage_payments.php" class="nav-link-ev <?= ($active_page??'')==='payments'?'active':'' ?>">
    <span class="ni">💳</span> Payments
  </a>

  <div class="nav-section">More</div>
  <a href="Inquiries.php" class="nav-link-ev <?= ($active_page??'')==='inquiries'?'active':'' ?>">
    <span class="ni">📩</span> Inquiries
  </a>
  <a href="manage_feedback.php" class="nav-link-ev <?= ($active_page??'')==='feedback'?'active':'' ?>">
    <span class="ni">⭐</span> Feedback
  </a>
  <a href="manage_locations.php" class="nav-link-ev <?= ($active_page??'')==='locations'?'active':'' ?>">
    <span class="ni">📍</span> Locations
  </a>
  <a href="logs.php" class="nav-link-ev <?= ($active_page??'')==='logs'?'active':'' ?>">
    <span class="ni">📝</span> Logs
  </a>

  <div class="nav-section">Account</div>
  <a href="../index.php" class="nav-link-ev" target="_blank">
    <span class="ni">🌐</span> View Site
  </a>
  <a href="logout.php" class="nav-link-ev">
    <span class="ni">🚪</span> Logout
  </a>

  <div class="sidebar-footer">
    Signed in as <strong><?= htmlspecialchars($admin_username) ?></strong>
  </div>
</aside>
