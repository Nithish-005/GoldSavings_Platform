    <style>
        .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex;
            padding: 12px 0;
            z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }

        .pwa-nav-item {
            flex: 1;
            text-align: center;
            color: #94A3B8;
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .pwa-nav-item i {
            display: block;
            font-size: 1.3rem;
            margin-bottom: 6px;
        }

        .pwa-nav-item span {
            display: block;
        }

        .pwa-nav-item.active {
            color: var(--primary-red);
        }
    </style>

    <!-- PWA Bottom Navigation Bar -->
    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i><span><?php echo $lang['home'] ?? 'Home'; ?></span>
        </a>
        <a href="schemes.php" class="pwa-nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['schemes.php', 'scheme_list.php', 'scheme_detail.php', 'scheme_enroll.php', 'dg_scheme_list.php', 'dg_scheme_detail.php', 'dg_scheme_enroll.php']) ? 'active' : ''; ?>">
            <i class="fas fa-gem"></i><span><?php echo $lang['schemes'] ?? 'Schemes'; ?></span>
        </a>
        <a href="dg_scheme_list.php" class="pwa-nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['dg_my_schemes.php', 'dg_redeem.php', 'dg_payment.php', 'dg_payment_response.php', 'dg_payment_receipt.php']) ? 'active' : ''; ?>">
            <i class="fas fa-coins"></i><span>DigiGold</span>
        </a>
        <a href="payments.php" class="pwa-nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['payments.php', 'invest.php', 'invest_history.php', 'scheme_pay.php', 'scheme_dashboard.php', 'payment_response.php', 'investment_receipt.php', 'scheme_receipt.php', 'scheme_redeem.php']) ? 'active' : ''; ?>">
            <i class="fas fa-wallet"></i><span><?php echo $lang['pay'] ?? 'Pay'; ?></span>
        </a>
        <a href="profile.php" class="pwa-nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-circle"></i><span><?php echo $lang['profile'] ?? 'Profile'; ?></span>
        </a>
        <a href="../logout.php" class="pwa-nav-item">
            <i class="fas fa-power-off"></i><span><?php echo $lang['logout'] ?? 'Logout'; ?></span>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop();
        const navItems = document.querySelectorAll('.pwa-nav-item');
        navItems.forEach(item => {
            if (item.getAttribute('href') === currentPage || (currentPage === '' && item.getAttribute('href') === 'dashboard.php')) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    });
    </script>