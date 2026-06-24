<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$dg_pages = ['dg_schemes.php', 'dg_enrollments.php', 'dg_payments.php', 'dg_gold_rates.php', 'dg_redemptions.php', 'dg_reports.php', 'digigold_schemes.php'];
$isDgActive = in_array($currentPage, $dg_pages);
$arrowClass = $isDgActive ? 'fa-chevron-up' : 'fa-chevron-down';
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="../assets/images/logo.png" alt="Logo" height="45">
        <a href="index.php" class="sidebar-brand">CLIENTA <span>DIGIGOLD</span></a>
    </div>
    <div class="sidebar-nav">
        <a href="index.php" class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        
        <a href="schemes.php" class="nav-link <?php echo in_array($currentPage, ['schemes.php', 'scheme_details.php', 'scheme_add_installment.php', 'scheme_redemptions.php']) ? 'active' : ''; ?>"><i class="fas fa-layer-group"></i> Scheme Management</a>
        
        <a href="customers.php" class="nav-link <?php echo in_array($currentPage, ['customers.php', 'customer_details.php', 'customer_payments.php']) ? 'active' : ''; ?>"><i class="fas fa-users"></i> Customer Management</a>
        
        <a href="payments.php" class="nav-link <?php echo $currentPage == 'payments.php' ? 'active' : ''; ?>"><i class="fas fa-indian-rupee-sign"></i> Payment Tracking</a>
        
        <a href="javascript:void(0)" class="nav-link" id="dgToggleBtn" onclick="toggleDgDropdown()">
            <i class="fas fa-coins"></i> DigiGold <i class="fas <?php echo $arrowClass; ?> ms-dd-arrow"></i>
        </a>
        
        <div class="dg-dropdown" id="dgDropdown">
            <a href="dg_schemes.php" class="nav-link-sub <?php echo $currentPage == 'dg_schemes.php' ? 'active' : ''; ?>"><i class="fas fa-gem"></i> Schemes</a>
            <a href="dg_enrollments.php" class="nav-link-sub <?php echo $currentPage == 'dg_enrollments.php' ? 'active' : ''; ?>"><i class="fas fa-user-plus"></i> Enrollments</a>
            <a href="dg_payments.php" class="nav-link-sub <?php echo $currentPage == 'dg_payments.php' ? 'active' : ''; ?>"><i class="fas fa-wallet"></i> Payments</a>
            <a href="dg_gold_rates.php" class="nav-link-sub <?php echo $currentPage == 'dg_gold_rates.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Gold Rates</a>
            <a href="dg_redemptions.php" class="nav-link-sub <?php echo $currentPage == 'dg_redemptions.php' ? 'active' : ''; ?>"><i class="fas fa-exchange-alt"></i> Redemptions</a>
            <a href="dg_reports.php" class="nav-link-sub <?php echo $currentPage == 'dg_reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i> Reports</a>
        </div>
        
        <a href="final_scheme.php" class="nav-link <?php echo in_array($currentPage, ['final_scheme.php', 'scheme_reports.php']) ? 'active' : ''; ?>"><i class="fas fa-file-contract"></i> Scheme Reports</a>
        
        <a href="support_man.php" class="nav-link <?php echo $currentPage == 'support_man.php' ? 'active' : ''; ?>"><i class="fas fa-headset"></i> Support</a>
        
        <a href="new_arrivals.php" class="nav-link <?php echo $currentPage == 'new_arrivals.php' ? 'active' : ''; ?>"><i class="fas fa-sparkles"></i> New Arrivals</a>
        
        <a href="settings.php" class="nav-link <?php echo in_array($currentPage, ['settings.php', 'system_logs.php', 'send-notification.php']) ? 'active' : ''; ?>"><i class="fas fa-cog"></i> System Settings</a>
        
        <hr class="mx-4 opacity-10">
        
        <a href="../logout.php" class="nav-link text-danger"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</div>

<style>
.dg-dropdown {
    display: none;
    padding: 6px 0;
    background: rgba(0,0,0,0.2);
    margin: 0 10px 8px 10px;
    border-radius: 8px;
}
.dg-dropdown.show {
    display: block;
}
.nav-link-sub {
    color: #9CA3AF;
    padding: 10px 16px 10px 20px;
    font-weight: 500;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    text-decoration: none;
    transition: 0.2s;
    margin: 2px 8px;
    border-radius: 6px;
}
.nav-link-sub:hover {
    color: #fff;
    background: rgba(255,255,255,0.1);
}
.nav-link-sub.active {
    color: #fff;
    background: rgba(180,148,31,0.25);
    border-left: 3px solid #B4941F;
}
.nav-link-sub i:first-child {
    width: 20px;
    margin-right: 10px;
    text-align: center;
}
.ms-dd-arrow {
    margin-left: auto;
    font-size: 0.7rem;
    transition: transform 0.3s;
}
#dgToggleBtn.active .ms-dd-arrow {
    transform: rotate(180deg);
}
</style>

<script>
function toggleDgDropdown() {
    var dd = document.getElementById('dgDropdown');
    var btn = document.getElementById('dgToggleBtn');
    if (dd.style.display === 'block') {
        dd.style.display = 'none';
        btn.classList.remove('active');
    } else {
        dd.style.display = 'block';
        btn.classList.add('active');
    }
}
document.addEventListener('DOMContentLoaded', function() {
    var activeLink = document.querySelector('.nav-link-sub.active');
    if (activeLink) {
        document.getElementById('dgDropdown').style.display = 'block';
        document.getElementById('dgToggleBtn').classList.add('active');
    }
});
</script>