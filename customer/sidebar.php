<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar d-none d-lg-block" style="width: 260px;">
    <div class="sidebar-header text-center py-4">
        <a href="dashboard.php" class="sidebar-brand text-white text-decoration-none">
            <i class="fas fa-coins me-2 text-warning"></i>DigiGold
        </a>
    </div>
    <div class="nav flex-column px-3">
        <a href="dashboard.php" class="nav-link <?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home me-2"></i>Dashboard
        </a>
        <a href="scheme_list.php" class="nav-link <?php echo $currentPage == 'scheme_list.php' ? 'active' : ''; ?>">
            <i class="fas fa-gem me-2"></i>Schemes
        </a>
        <a href="dg_scheme_list.php" class="nav-link <?php echo $currentPage == 'dg_scheme_list.php' ? 'active' : ''; ?>">
            <i class="fas fa-coins me-2"></i>DigiGold
        </a>
        <a href="scheme_dashboard.php" class="nav-link <?php echo $currentPage == 'scheme_dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-layer-group me-2"></i>My Schemes
        </a>
        <a href="payments.php" class="nav-link <?php echo $currentPage == 'payments.php' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card me-2"></i>Payments
        </a>
        <hr class="my-3 opacity-25">
        <a href="profile.php" class="nav-link <?php echo $currentPage == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user me-2"></i>Profile
        </a>
        <a href="support.php" class="nav-link <?php echo $currentPage == 'support.php' ? 'active' : ''; ?>">
            <i class="fas fa-headset me-2"></i>Support
        </a>
        <hr class="my-3 opacity-25">
        <a href="../logout.php" class="nav-link text-danger">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
    </div>
</nav>

<style>
.sidebar {
    background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
}
.sidebar-brand {
    font-size: 1.3rem;
    font-weight: 700;
}
.sidebar .nav-link {
    color: rgba(255,255,255,0.7);
    padding: 12px 20px;
    border-radius: 8px;
    margin: 2px 8px;
    transition: 0.3s;
}
.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    background: rgba(180, 148, 31, 0.2);
    color: white;
}
</style>