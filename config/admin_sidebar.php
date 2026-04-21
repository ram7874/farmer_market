<?php
// Common admin sidebar - usage: <?php $active_page = 'dashboard'; include 'config/admin_sidebar.php'; ?>

<style>
.sidebar {
    background: #2c3e50;
    color: white;
    min-height: 100vh;
    padding: 20px 0;
}
.sidebar .nav-link {
    color: #ecf0f1;
    padding: 15px 20px;
    border-radius: 5px;
    margin: 2px 10px;
}
.sidebar .nav-link:hover, .sidebar .nav-link.active {
    background: #34495e;
    color: white;
}
</style>
<!-- Sidebar -->
<div class="col-md-3 col-lg-2 px-0">
    <div class="sidebar">
        <div class="text-center mb-4">
            <i class="fas fa-leaf fa-3x text-success"></i>
            <h5 class="mt-2">Farmers Market</h5>
            <small>Admin Panel</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link <?php echo ($active_page == 'dashboard') ? 'active' : ''; ?>" href="admin-dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link <?php echo ($active_page == 'users') ? 'active' : ''; ?>" href="admin-users.php">
                <i class="fas fa-users"></i> Manage Users
            </a>
            <a class="nav-link <?php echo ($active_page == 'products') ? 'active' : ''; ?>" href="admin-products.php">
                <i class="fas fa-box"></i> Manage Products
            </a>
            <a class="nav-link <?php echo ($active_page == 'orders') ? 'active' : ''; ?>" href="admin-orders.php">
                <i class="fas fa-shopping-cart"></i> Manage Orders
            </a>
            <a class="nav-link <?php echo ($active_page == 'payments') ? 'active' : ''; ?>" href="admin-payments.php">
                <i class="fas fa-money-bill-wave"></i> Payment Management
            </a>
            <a class="nav-link <?php echo ($active_page == 'withdrawals') ? 'active' : ''; ?>" href="admin-withdrawals.php">
                <i class="fas fa-wallet"></i> Withdrawals
            </a>
            <a class="nav-link <?php echo ($active_page == 'feedback') ? 'active' : ''; ?>" href="admin-feedback.php">
                <i class="fas fa-star"></i> Website Feedback
            </a>
            <a class="nav-link <?php echo ($active_page == 'reviews') ? 'active' : ''; ?>" href="admin-reviews.php">
                <i class="fas fa-comments"></i> Product Reviews
            </a>
            <a class="nav-link <?php echo ($active_page == 'coupons') ? 'active' : ''; ?>" href="admin-coupons.php">
                <i class="fas fa-tag"></i> Manage Coupons
            </a>
            <a class="nav-link" href="admin-logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
</div>

