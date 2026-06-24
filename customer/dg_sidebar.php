<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav id="sidebar" class="sidebar d-none d-lg-block" style="width: 260px;">
    <div class="sidebar-header text-center py-3">
        <a href="dashboard.php" class="sidebar-brand text-white text-decoration-none">
            <i class="fas fa-coins me-2 text-warning"></i>DigiGold
        </a>
    </div>
    <div class="nav flex-column px-3">
        <a href="dashboard.php" class="nav-link <?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home me-2"></i>Dashboard
        </a>
        <a href="dg_scheme_list.php" class="nav-link <?php echo strpos($currentPage, 'dg_') !== false ? 'active' : ''; ?>">
            <i class="fas fa-coins me-2"></i>DigiGold
        </a>
        <a href="scheme_list.php" class="nav-link">
            <i class="fas fa-gem me-2"></i>Schemes
        </a>
        <a href="payments.php" class="nav-link">
            <i class="fas fa-credit-card me-2"></i>Payments
        </a>
        <a href="profile.php" class="nav-link">
            <i class="fas fa-user me-2"></i>Profile
        </a>
        <a href="support.php" class="nav-link">
            <i class="fas fa-headset me-2"></i>Support
        </a>
        <hr class="my-3">
        <a href="../logout.php" class="nav-link text-danger">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
    </div>
</nav>