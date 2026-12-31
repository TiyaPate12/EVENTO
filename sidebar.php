<?php
// includes/sidebar.php
// User / Provider / Admin dashboard sidebar
$role = $_SESSION['user_role'] ?? '';
$is_admin = isset($_SESSION['admin_id']);
?>
<div class="sidebar" style="
    width: 240px;
    min-height: 100vh;
    background: #1a1a2e;
    padding: 20px 0;
    position: fixed;
    top: 0; left: 0;
    z-index: 999;
    box-shadow: 3px 0 15px rgba(0,0,0,0.3);
">
    <!-- Logo -->
    <div style="text-align:center; padding: 20px 15px 30px;">
        <a href="<?= $base ?>index.php" style="text-decoration:none;">
            <span style="font-size:26px; font-weight:800; color:#e94560; letter-spacing:2px;">EVENTO</span>
        </a>
        <p style="color:#aaa; font-size:11px; margin-top:5px;">
            <?php if ($is_admin): ?>
                🔐 Admin Panel
            <?php elseif ($role === 'provider'): ?>
                🧑‍💼 Provider Panel
            <?php else: ?>
                👤 User Panel
            <?php endif; ?>
        </p>
        <p style="color:#e94560; font-size:13px; margin-top:5px;">
            👋 <?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? 'User') ?>
        </p>
    </div>

    <hr style="border-color:#333; margin: 0 15px 15px;">

    <nav>
        <?php if ($is_admin): ?>
            <!-- ADMIN MENU -->
            <a href="<?= $base ?>admin/Dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="<?= $base ?>admin/manage_users.php" class="sidebar-link"><i class="fas fa-users"></i> Manage Users</a>
            <a href="<?= $base ?>admin/manage_providers.php" class="sidebar-link"><i class="fas fa-user-tie"></i> Manage Providers</a>
            <a href="<?= $base ?>admin/manage_events.php" class="sidebar-link"><i class="fas fa-calendar-alt"></i> Manage Events</a>
            <a href="<?= $base ?>admin/manage_locations.php" class="sidebar-link"><i class="fas fa-map-marker-alt"></i> Locations</a>
            <a href="<?= $base ?>admin/manage_venues.php" class="sidebar-link"><i class="fas fa-building"></i> Venues</a>
            <a href="<?= $base ?>admin/manage_bookings.php" class="sidebar-link"><i class="fas fa-book"></i> Bookings</a>
            <a href="<?= $base ?>admin/manage_payments.php" class="sidebar-link"><i class="fas fa-credit-card"></i> Payments</a>
            <a href="<?= $base ?>admin/manage_feedback.php" class="sidebar-link"><i class="fas fa-star"></i> Feedback</a>
            <a href="<?= $base ?>admin/Inquiries.php" class="sidebar-link"><i class="fas fa-envelope"></i> Inquiries</a>
            <a href="<?= $base ?>admin/logs.php" class="sidebar-link"><i class="fas fa-list"></i> Activity Logs</a>

        <?php elseif ($role === 'provider'): ?>
            <!-- PROVIDER MENU -->
            <a href="<?= $base ?>provider/dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="<?= $base ?>provider/profile.php" class="sidebar-link"><i class="fas fa-user"></i> My Profile</a>
            <a href="<?= $base ?>provider/Manage_services.php" class="sidebar-link"><i class="fas fa-cogs"></i> My Services</a>
            <a href="<?= $base ?>provider/Booking_requests.php" class="sidebar-link"><i class="fas fa-bell"></i> Booking Requests</a>
            <a href="<?= $base ?>provider/availability.php" class="sidebar-link"><i class="fas fa-calendar-check"></i> Availability</a>
            <a href="<?= $base ?>provider/reviews.php" class="sidebar-link"><i class="fas fa-star"></i> Reviews</a>

        <?php else: ?>
            <!-- USER MENU -->
            <a href="<?= $base ?>user/dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="<?= $base ?>user/create_event.php" class="sidebar-link"><i class="fas fa-plus-circle"></i> Create Event</a>
            <a href="<?= $base ?>user/my_events.php" class="sidebar-link"><i class="fas fa-calendar-alt"></i> My Events</a>
            <a href="<?= $base ?>user/search_services.php" class="sidebar-link"><i class="fas fa-search"></i> Search Services</a>
            <a href="<?= $base ?>user/bookings.php" class="sidebar-link"><i class="fas fa-book"></i> My Bookings</a>
            <a href="<?= $base ?>user/set_budget.php" class="sidebar-link"><i class="fas fa-wallet"></i> Budget</a>
            <a href="<?= $base ?>user/Feedback.php" class="sidebar-link"><i class="fas fa-star"></i> Feedback</a>
            <a href="<?= $base ?>user/profile.php" class="sidebar-link"><i class="fas fa-user"></i> My Profile</a>
        <?php endif; ?>

        <hr style="border-color:#333; margin: 15px;">
        <a href="<?= $base ?>logout.php" class="sidebar-link" style="color:#e94560;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>

<style>
.sidebar-link {
    display: block;
    padding: 12px 25px;
    color: #ccc;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
    border-left: 3px solid transparent;
}
.sidebar-link:hover,
.sidebar-link.active {
    color: #fff;
    background: rgba(233, 69, 96, 0.15);
    border-left: 3px solid #e94560;
    text-decoration: none;
}
.sidebar-link i {
    width: 20px;
    margin-right: 8px;
}
</style>

