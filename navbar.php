<?php
// includes/navbar.php
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300;1,400&display=swap');

.evento-logo { display: flex !important; align-items: center; text-decoration: none !important; }
.ev-text { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 2.2rem; font-weight: 300; letter-spacing: 0.12em; color: #1a1a6e; -webkit-text-fill-color: #1a1a6e; line-height: 1; text-transform: uppercase; }
.ev-gradient { font-style: italic; font-weight: 400; background: linear-gradient(135deg, #E8A838, #F5C76A); -webkit-background-clip: text; -webkit-text-fill-color: transparent; text-shadow: none; }
.btn-login-new, .btn-register-new {
  display: inline-block;
  padding: 11px 28px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: .08em;
  text-transform: uppercase;
  text-decoration: none !important;
  transition: all 0.25s ease;
}
.btn-login-new {
  margin-right: 10px;
  border: 1.5px solid rgba(26,26,110,.16);
  color: #1a1a6e !important;
  -webkit-text-fill-color: #1a1a6e;
  background: linear-gradient(135deg, #ffffff 0%, #f6f1ff 100%);
  box-shadow: 0 6px 18px rgba(26,26,110,.08);
}
.btn-register-new {
  border: 1.5px solid #1a1a6e;
  color: #fff !important;
  -webkit-text-fill-color: #fff;
  background: linear-gradient(135deg, #1a1a6e 0%, #3b0f8c 55%, #6a0dad 100%);
  box-shadow: 0 10px 24px rgba(106,13,173,.28);
}
.btn-login-new:hover {
  background: linear-gradient(135deg, #f7f0ff 0%, #efe3ff 100%);
  border-color: rgba(106,13,173,.35);
  color: #6a0dad !important;
  -webkit-text-fill-color: #6a0dad;
  box-shadow: 0 10px 22px rgba(106,13,173,.14);
  transform: translateY(-1px);
}
.btn-register-new:hover {
  background: linear-gradient(135deg, #241c8b 0%, #5c17a8 55%, #7a1cc4 100%);
  border-color: #5c17a8;
  color: #fff !important;
  -webkit-text-fill-color: #fff;
  box-shadow: 0 12px 28px rgba(106,13,173,.36);
  transform: translateY(-1px);
}

/* Profile Dropdown */
.ev-profile-wrapper { position: relative; display: inline-block; }
.ev-profile-btn { display: flex; align-items: center; gap: 9px; background: transparent; border: 2px solid #1a1a6e; border-radius: 50px; padding: 5px 14px 5px 5px; cursor: pointer; transition: all 0.25s; }
.ev-profile-btn:hover { background: #f3eeff; border-color: #6a0dad; box-shadow: 0 4px 14px rgba(106,13,173,0.15); }
.ev-avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #3b0f8c, #6a0dad); display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #fff; flex-shrink: 0; text-transform: uppercase; }
.ev-profile-name { font-size: 13px; font-weight: 700; color: #1a1a6e; max-width: 110px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; -webkit-text-fill-color: #1a1a6e; }
.ev-chevron { font-size: 9px; color: #6a0dad; transition: transform 0.3s; }
.ev-dropdown { position: absolute; top: calc(100% + 10px); right: 0; background: #fff; border-radius: 14px; box-shadow: 0 12px 40px rgba(26,26,110,0.15), 0 2px 8px rgba(0,0,0,0.08); min-width: 230px; overflow: hidden; z-index: 99999; opacity: 0; transform: translateY(-10px) scale(0.96); pointer-events: none; transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); transform-origin: top right; }
.ev-dropdown.ev-open { opacity: 1; transform: translateY(0) scale(1); pointer-events: all; }
.ev-dd-head { background: linear-gradient(135deg, #1a1a6e, #3b0f8c); padding: 15px 18px; display: flex; align-items: center; gap: 12px; }
.ev-avatar-lg { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #6a0dad, #e94560); display: flex; align-items: center; justify-content: center; font-size: 19px; font-weight: 700; color: #fff; border: 2px solid rgba(255,255,255,0.25); flex-shrink: 0; text-transform: uppercase; }
.ev-dd-head-name { color: #fff; font-size: 14px; font-weight: 700; line-height: 1.3; }
.ev-dd-head-role { font-size: 11px; font-weight: 500; margin-top: 2px; }
.ev-dd-item { display: flex; align-items: center; gap: 13px; padding: 12px 18px; color: #1a1a2e; text-decoration: none !important; font-size: 13.5px; font-weight: 600; -webkit-text-fill-color: #1a1a2e; border-bottom: 1px solid #f0f0f0; transition: all 0.18s; }
.ev-dd-item:last-child { border-bottom: none; }
.ev-dd-item:hover { background: #f3eeff; color: #3b0f8c !important; -webkit-text-fill-color: #3b0f8c; padding-left: 24px; }
.ev-dd-icon { width: 32px; height: 32px; border-radius: 8px; background: #f3eeff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: background 0.18s; }
.ev-dd-item:hover .ev-dd-icon { background: #6a0dad; }
.ev-dd-item:hover .ev-dd-icon svg { stroke: #fff !important; }
.ev-dd-item.ev-logout { color: #e94560 !important; -webkit-text-fill-color: #e94560; }
.ev-dd-item.ev-logout:hover { background: #fff0f2; color: #c0392b !important; -webkit-text-fill-color: #c0392b; }
.ev-dd-item.ev-logout .ev-dd-icon { background: #fff0f2; }
.ev-dd-item.ev-logout:hover .ev-dd-icon { background: #e94560; }
.ev-dd-divider { height: 6px; background: #f7f7f7; }

/* Developer Nav Link */
.ev-dev-nav-link {
  position: relative;
  color: #E8A838 !important;
  -webkit-text-fill-color: #E8A838 !important;
  font-weight: 600 !important;
}
.ev-dev-nav-link::after {
  content: '✦';
  font-size: 7px;
  color: #E8A838;
  position: absolute;
  top: 0; right: -10px;
  animation: ev-pulse 1.8s ease-in-out infinite;
}
@keyframes ev-pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.4; transform: scale(0.7); }
}

/* Nav underline fix & Smooth Hover */
#navigation li > a { transition: color 0.3s ease, transform 0.2s ease !important; position: relative !important; }
#navigation li > a::after, #navigation li > a::before, 
#navigation > li::after, #navigation > li::before { 
  display: none !important; content: '' !important; border: none !important; 
  background: none !important; height: 0 !important; width: 0 !important; 
  opacity: 0 !important; visibility: hidden !important; 
}
#navigation li, #navigation > li { border: none !important; border-bottom: none !important; list-style: none !important; }
#navigation li a, #navigation li a:hover, #navigation li a:focus, #navigation li a:active { 
  text-decoration: none !important; border: none !important; border-bottom: none !important; box-shadow: none !important; 
}
#navigation > li:hover > a { color: #6a0dad !important; -webkit-text-fill-color: #6a0dad !important; transform: translateY(-1px); }

/* Submenu */
#navigation > li { position: relative !important; }
#navigation > li > a {
  display: inline-flex !important;
  align-items: center !important;
  min-height: 44px !important;
}
#navigation > li:hover {
  z-index: 100000 !important;
}
#navigation .submenu, ul.submenu {
  position: absolute !important;
  top: 100% !important;
  left: 0 !important;
  min-width: 220px !important;
  border: none !important;
  border-top: none !important;
  border-bottom: none !important;
  outline: none !important;
  box-shadow: 0 16px 40px rgba(26,26,110,0.18) !important;
  border-radius: 10px !important;
  overflow: hidden !important;
  padding: 6px 0 !important;
  list-style: none !important;
  background: rgba(255,255,255,0.98) !important;
  backdrop-filter: blur(14px) !important;
  opacity: 0 !important;
  visibility: hidden !important;
  transform: translateY(6px) !important;
  pointer-events: none !important;
  transition: opacity .18s ease, transform .18s ease, visibility .18s ease !important;
  z-index: 99999 !important;
  margin-top: 0 !important;
}
#navigation .submenu li, ul.submenu li { border: none !important; border-bottom: none !important; border-top: none !important; list-style: none !important; padding: 0 !important; margin: 0 !important; background: transparent !important; }
#navigation .submenu li a, ul.submenu li a, #navigation .submenu li a:hover, ul.submenu li a:hover, #navigation .submenu li a::after, #navigation .submenu li a::before { text-decoration: none !important; border: none !important; border-bottom: none !important; outline: none !important; box-shadow: none !important; content: none !important; }
#navigation li:hover > .submenu,
#navigation li:focus-within > .submenu {
  opacity: 1 !important;
  visibility: visible !important;
  transform: translateY(0) !important;
  pointer-events: auto !important;
}

@media (max-width: 1199px) {
  .ev-text { font-size: 1.95rem; letter-spacing: 0.1em; }
  .btn-login-new, .btn-register-new { padding: 10px 20px; font-size: 12px; }
  .ev-profile-name { max-width: 88px; }
}

@media (max-width: 991px) {
  .header-area .main-header { padding: 10px 0; }
  .header-area .logo { padding: 6px 0; }
  .ev-text { font-size: 1.7rem; letter-spacing: 0.08em; }
  .mobile_menu {
    padding: 0 16px 10px;
  }
  .mobile_menu .slicknav_menu {
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    box-shadow: none !important;
  }
  .mobile_menu .slicknav_btn {
    display: block !important;
    width: fit-content !important;
    margin: 0 0 0 auto !important;
    float: none !important;
    background: linear-gradient(135deg, #1a1a6e 0%, #6a0dad 100%) !important;
    border-radius: 12px !important;
    padding: 10px 12px !important;
    top: 0 !important;
    position: relative !important;
  }
  .mobile_menu .slicknav_nav {
    margin-top: 10px !important;
    border: 1px solid rgba(106,13,173,.12) !important;
    border-radius: 14px !important;
    background: #fff !important;
    box-shadow: 0 12px 28px rgba(20,18,41,.08) !important;
    overflow: hidden;
  }
  .mobile_menu .slicknav_nav a {
    color: #1a1a6e !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    padding: 12px 16px !important;
    margin: 0 !important;
    border-bottom: 1px solid rgba(106,13,173,.08);
  }
  .mobile_menu .slicknav_nav li:last-child a {
    border-bottom: none;
  }
  .mobile_menu .slicknav_nav .submenu,
  .mobile_menu .slicknav_nav ul {
    padding-left: 10px !important;
    background: #faf8ff !important;
  }
}

@media (max-width: 575px) {
  .ev-text { font-size: 1.45rem; letter-spacing: 0.06em; }
  .mobile_menu { padding-left: 12px; padding-right: 12px; }
}
</style>

<header>
  <div class="header-area">
    <div class="main-header header-sticky">
      <div class="container-fluid">
        <div class="row align-items-center">

          <div class="col-xl-2 col-lg-2 col-md-2">
            <div class="logo">
              <a href="<?php echo $base; ?>index.php" class="evento-logo" onclick="if (window.location.pathname.endsWith('/index.php') || window.location.pathname === '/' || window.location.pathname.endsWith('/EVENTO/')) { window.scrollTo({ top: 0, behavior: 'smooth' }); return false; }">
                <div class="ev-text">EV<span class="ev-gradient">EN</span>TO</div>
              </a>
            </div>
          </div>

          <div class="col-xl-10 col-lg-10 col-md-10">
            <div class="menu-main d-flex align-items-center justify-content-end">

              <div class="main-menu f-right d-none d-lg-block">
                <nav>
                  <ul id="navigation">
                    <li><a href="<?php echo $base; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $base; ?>about.php">About</a></li>
                    <li><a href="<?php echo $base; ?>index.php#developer-section" class="ev-dev-nav-link">Developer</a></li>
                    <li><a href="<?php echo $base; ?>index.php#services-section">Services</a>
                      <ul class="submenu">
                        <li><a href="<?php echo $base; ?>index.php" class="ev-smenu-link">All Services</a></li>
                        <li><a href="<?php echo $base; ?>index.php#how-it-works" class="ev-smenu-link">How It Works</a></li>
                        <li><a href="<?php echo $base; ?>index.php#services-section" class="ev-smenu-link">Service Categories</a></li>
                      </ul>
                    </li>
                    <li><a href="<?php echo $base; ?>contact.php">Contact</a></li>
                  </ul>
                </nav>
              </div>

              <div class="header-right-btn f-right d-none d-lg-block ml-30">

<?php if (isset($_SESSION['user_id'])): ?>
<?php
  $ev_role     = $_SESSION['user_role'] ?? 'user';
  $ev_username = $_SESSION['user_name'] ?? 'User';
  $ev_initial  = strtoupper(substr(trim($ev_username), 0, 1));
?>

<?php if ($ev_role === 'admin'): ?>
  <a href="<?php echo $base; ?>admin/Dashboard.php" class="btn header-btn">Admin Panel</a>
  <a href="<?php echo $base; ?>logout.php" style="font-size:13px;color:#e94560;font-weight:700;text-decoration:none;margin-left:12px;">Logout</a>

<?php elseif ($ev_role === 'provider'): ?>
  <div class="ev-profile-wrapper">
    <button class="ev-profile-btn" onclick="evToggle(this)">
      <div class="ev-avatar"><?php echo $ev_initial; ?></div>
      <span class="ev-profile-name"><?php echo htmlspecialchars($ev_username); ?></span>
      <span class="ev-chevron">&#9660;</span>
    </button>
    <div class="ev-dropdown">
      <div class="ev-dd-head">
        <div class="ev-avatar-lg"><?php echo $ev_initial; ?></div>
        <div>
          <div class="ev-dd-head-name"><?php echo htmlspecialchars($ev_username); ?></div>
          <div class="ev-dd-head-role" style="color:#e94560;">Service Provider</div>
        </div>
      </div>
      <a href="<?php echo $base; ?>provider/Manage_services.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg></span>Manage Services
      </a>
      <a href="<?php echo $base; ?>provider/Booking_requests.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>Booking Requests
      </a>
      <a href="<?php echo $base; ?>provider/availability.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg></span>Availability
      </a>
      <a href="<?php echo $base; ?>provider/payments.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></span>Payments
      </a>
      <a href="<?php echo $base; ?>provider/reviews.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26"/></svg></span>Reviews
      </a>
      <div class="ev-dd-divider"></div>
      <a href="<?php echo $base; ?>provider/profile.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>My Profile
      </a>
      <div class="ev-dd-divider"></div>
      <a href="<?php echo $base; ?>logout.php" class="ev-dd-item ev-logout">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e94560" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>Sign Out
      </a>
    </div>
  </div>

<?php else: ?>
  <div class="ev-profile-wrapper">
    <button class="ev-profile-btn" onclick="evToggle(this)">
      <div class="ev-avatar"><?php echo $ev_initial; ?></div>
      <span class="ev-profile-name"><?php echo htmlspecialchars($ev_username); ?></span>
      <span class="ev-chevron">&#9660;</span>
    </button>
    <div class="ev-dropdown">
      <div class="ev-dd-head">
        <div class="ev-avatar-lg"><?php echo $ev_initial; ?></div>
        <div>
          <div class="ev-dd-head-name"><?php echo htmlspecialchars($ev_username); ?></div>
          <div class="ev-dd-head-role" style="color:#FFD700;">User Account</div>
        </div>
      </div>
      <a href="<?php echo $base; ?>user/bookings.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>My Bookings
      </a>
      <a href="<?php echo $base; ?>user/my_events.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/></svg></span>My Events
      </a>
      <a href="<?php echo $base; ?>user/expenses.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></span>Expenses
      </a>
      <a href="<?php echo $base; ?>user/view_budget.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg></span>Budget
      </a>
      <a href="<?php echo $base; ?>user/Feedback.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></span>Feedback
      </a>
      <div class="ev-dd-divider"></div>
      <a href="<?php echo $base; ?>user/profile.php" class="ev-dd-item">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6a0dad" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>My Profile
      </a>
      <div class="ev-dd-divider"></div>
      <a href="<?php echo $base; ?>logout.php" class="ev-dd-item ev-logout">
        <span class="ev-dd-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#e94560" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>Sign Out
      </a>
    </div>
  </div>
<?php endif; ?>

<?php else: ?>
  <a href="<?php echo $base; ?>login.php" class="btn-login-new">Login</a>
  <a href="<?php echo $base; ?>register.php" class="btn-register-new">Register</a>
<?php endif; ?>

              </div>
            </div>
          </div>

          <div class="menu-main d-flex align-items-center justify-content-end">
  <div class="mobile_menu d-block d-lg-none ms-auto me-0"></div>

        </div>
      </div>
    </div>
  </div>
</header>

<script>
// ══ DEVELOPER ANCHOR SMOOTH SCROLL ══
document.addEventListener('DOMContentLoaded', function() {
  function evScrollToHash(hash) {
    var map = {
      '#developer': 'developer-section',
      '#developer-section': 'developer-section',
      '#services-section': 'services-section',
      '#how-it-works': 'how-it-works'
    };
    var targetId = map[hash];
    if (!targetId) return false;
    var el = document.getElementById(targetId) || document.getElementById(hash.replace('#', ''));
    if (!el) return false;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return true;
  }

  if (window.location.hash) {
    setTimeout(function() {
      evScrollToHash(window.location.hash);
    }, 400);
  }

  document.querySelectorAll('a[href*="#developer"], a[href*="#developer-section"], a[href*="#services-section"], a[href*="#how-it-works"]').forEach(function(link) {
    link.addEventListener('click', function(e) {
      var url = new URL(this.href, window.location.href);
      var isIndexPage = window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/');

      if (url.hash && isIndexPage) {
        e.preventDefault();
        evScrollToHash(url.hash);
      }
    });
  });
});

// ══ PROFILE DROPDOWN ══
function evToggle(btn) {
  // Propagation rokho taaki document click se turant band na ho
  event.stopPropagation();
  
  var dd = btn.nextElementSibling;
  var ch = btn.querySelector('.ev-chevron');
  var isOpen = dd.classList.contains('ev-open');

  // Pehle sab band karo
  document.querySelectorAll('.ev-dropdown.ev-open').forEach(function(d) {
    d.classList.remove('ev-open');
  });
  document.querySelectorAll('.ev-chevron').forEach(function(c) {
    c.style.transform = 'rotate(0deg)';
  });

  // Agar pehle band tha toh open karo
  if (!isOpen) {
    dd.classList.add('ev-open');
    ch.style.transform = 'rotate(180deg)';
  }
}

// Dropdown ke andar click karne pe band na ho
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.ev-dropdown').forEach(function(dd) {
    dd.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  });
});

// Bahar click karne pe band ho
document.addEventListener('click', function(e) {
  if (!e.target.closest('.ev-profile-wrapper')) {
    document.querySelectorAll('.ev-dropdown.ev-open').forEach(function(d) {
      d.classList.remove('ev-open');
    });
    document.querySelectorAll('.ev-chevron').forEach(function(c) {
      c.style.transform = 'rotate(0deg)';
    });
  }
});

// ══ SUBMENU LINK STYLES ══
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('#navigation .submenu li').forEach(function(li) {
    li.style.cssText += 'border:none!important;border-bottom:none!important;border-top:none!important;text-decoration:none!important;list-style:none!important;background:transparent!important;padding:0!important;margin:0!important;';
  });
  document.querySelectorAll('.ev-smenu-link').forEach(function(a) {
    var baseStyle = 'display:block!important;padding:10px 20px!important;font-size:14px!important;font-weight:500!important;line-height:1.6!important;color:#2d2d2d!important;-webkit-text-fill-color:#2d2d2d!important;background:transparent!important;border:none!important;border-bottom:none!important;text-decoration:none!important;white-space:nowrap!important;transition:background 0.18s,padding-left 0.18s!important;';
    var hoverStyle = 'display:block!important;padding:10px 26px!important;font-size:14px!important;font-weight:500!important;line-height:1.6!important;color:#6a0dad!important;-webkit-text-fill-color:#6a0dad!important;background:#f3eeff!important;border:none!important;border-bottom:none!important;text-decoration:none!important;white-space:nowrap!important;';
    a.style.cssText = baseStyle;
    a.addEventListener('mouseenter', function() { this.style.cssText = hoverStyle; });
    a.addEventListener('mouseleave', function() { this.style.cssText = baseStyle; });
  });
});
</script>

