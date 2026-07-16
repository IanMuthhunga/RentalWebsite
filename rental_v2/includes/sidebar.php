<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requireLogin();
$role      = $_SESSION['role'];
$full_name = $_SESSION['full_name'];
$current   = basename($_SERVER['PHP_SELF']);
$base      = ($current === 'index.php' && strpos($_SERVER['PHP_SELF'], '/pages/') === false) ? '' : '../';
?>
<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-building me-2"></i>
        <span>RentManager</span>
    </div>
    <ul class="sidebar-nav">
        <?php if ($role === 'Admin' || $role === 'Landlord'): ?>
        <li><a href="<?= $base ?>index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
        <li><a href="<?= $base ?>pages/tenants.php" class="<?= $current === 'tenants.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> <span>Tenants</span></a></li>
        <li><a href="<?= $base ?>pages/properties.php" class="<?= $current === 'properties.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> <span>Properties</span></a></li>
        <li><a href="<?= $base ?>pages/units.php" class="<?= $current === 'units.php' ? 'active' : '' ?>">
            <i class="fas fa-door-open"></i> <span>Units</span></a></li>
        <li><a href="<?= $base ?>pages/leases.php" class="<?= $current === 'leases.php' ? 'active' : '' ?>">
            <i class="fas fa-file-contract"></i> <span>Leases</span></a></li>
        <li><a href="<?= $base ?>pages/payments.php" class="<?= $current === 'payments.php' ? 'active' : '' ?>">
            <i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="<?= $base ?>pages/maintenance.php" class="<?= $current === 'maintenance.php' ? 'active' : '' ?>">
            <i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="<?= $base ?>pages/reports.php" class="<?= $current === 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
        <?php if ($role === 'Admin'): ?>
        <li><a href="<?= $base ?>pages/users.php" class="<?= $current === 'users.php' ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i> <span>Users</span></a></li>
        <?php endif; ?>
        <?php else: ?>
        <!-- TENANT MENU -->
        <li><a href="<?= $base ?>pages/tenant_portal.php" class="<?= $current === 'tenant_portal.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> <span>My Dashboard</span></a></li>
        <li><a href="<?= $base ?>pages/my_payments.php" class="<?= $current === 'my_payments.php' ? 'active' : '' ?>">
            <i class="fas fa-money-bill-wave"></i> <span>My Payments</span></a></li>
        <li><a href="<?= $base ?>pages/my_maintenance.php" class="<?= $current === 'my_maintenance.php' ? 'active' : '' ?>">
            <i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <?php endif; ?>
    </ul>
    <!-- USER PROFILE AT BOTTOM -->
    <div style="padding:16px 20px; border-top:1px solid rgba(255,255,255,.15); margin-top:auto;">
        <div style="color:rgba(255,255,255,.7); font-size:.82rem; margin-bottom:4px;">
            <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($full_name) ?>
        </div>
        <div style="color:rgba(255,255,255,.5); font-size:.78rem; margin-bottom:10px;">
            <span class="badge bg-light text-dark"><?= $role ?></span>
        </div>
        <a href="/rental_v2/modules/auth/auth.php?action=logout" class="btn btn-sm btn-outline-light w-100">
            <i class="fas fa-sign-out-alt me-1"></i> Logout
        </a>
    </div>
</div>
