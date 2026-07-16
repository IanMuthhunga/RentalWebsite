<?php
require_once 'includes/auth.php';
requireLogin();
$role = $_SESSION['role'];
// Redirect tenants to their portal
if ($role === 'Tenant') { header('Location: /rental_v2/pages/tenant_portal.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RentManager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Dashboard</span>
        <span class="topbar-date"><?= date('D d M Y') ?></span>
    </div>
    <div class="content-area">
        <div class="mb-3">
            <h5 class="text-muted">Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> 
            <span class="badge bg-primary"><?= $role ?></span></h5>
        </div>
        <!-- STAT CARDS -->
        <div class="row g-4 mb-4">
            <div class="col-md-3"><div class="stat-card blue">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-info"><div class="stat-number" id="total-tenants">--</div><div class="stat-label">Total Tenants</div></div>
            </div></div>
            <div class="col-md-3"><div class="stat-card green">
                <div class="stat-icon"><i class="fas fa-door-open"></i></div>
                <div class="stat-info"><div class="stat-number" id="occupied-units">--</div><div class="stat-label">Occupied Units</div></div>
            </div></div>
            <div class="col-md-3"><div class="stat-card orange">
                <div class="stat-icon"><i class="fas fa-door-closed"></i></div>
                <div class="stat-info"><div class="stat-number" id="vacant-units">--</div><div class="stat-label">Vacant Units</div></div>
            </div></div>
            <div class="col-md-3"><div class="stat-card red">
                <div class="stat-icon"><i class="fas fa-tools"></i></div>
                <div class="stat-info"><div class="stat-number" id="pending-maintenance">--</div><div class="stat-label">Pending Maintenance</div></div>
            </div></div>
        </div>
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-danger text-white"><i class="fas fa-exclamation-triangle me-2"></i>Overdue Payments</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0"><thead class="table-light"><tr><th>Tenant</th><th>Unit</th><th>Balance Due</th></tr></thead>
                        <tbody id="overdue-body"><tr><td colspan="3" class="text-center py-3">Loading...</td></tr></tbody></table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark"><i class="fas fa-tools me-2"></i>Pending Maintenance</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0"><thead class="table-light"><tr><th>Unit</th><th>Issue</th><th>Priority</th></tr></thead>
                        <tbody id="maintenance-body"><tr><td colspan="3" class="text-center py-3">Loading...</td></tr></tbody></table>
                    </div>
                </div>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <span><i class="fas fa-users me-2"></i>Recent Tenants</span>
                <a href="pages/tenants.php" class="btn btn-sm btn-light">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0"><thead class="table-light">
                    <tr><th>#</th><th>Name</th><th>Phone</th><th>Unit</th><th>Property</th><th>Lease</th></tr>
                </thead><tbody id="tenants-body"><tr><td colspan="6" class="text-center py-3">Loading...</td></tr></tbody></table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="js/app.js"></script>
<script>
async function loadDashboard() {
    const tenants = await fetchAPI('/rental_v2/modules/tenants/tenant.php?action=get_all');
    if (tenants.success) {
        document.getElementById('total-tenants').textContent = tenants.data.length;
        document.getElementById('tenants-body').innerHTML = tenants.data.slice(0,5).map((t,i) => `
            <tr><td>${i+1}</td><td><strong>${t.full_name}</strong></td><td>${t.phone}</td>
            <td>${t.unit_number||'--'}</td><td>${t.property_name||'--'}</td>
            <td>${t.lease_status?`<span class="badge bg-success">${t.lease_status}</span>`:'<span class="badge bg-secondary">No lease</span>'}</td></tr>`).join('');
    }
    const units = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_units');
    if (units.success) {
        document.getElementById('occupied-units').textContent = units.data.filter(u=>u.status==='Occupied').length;
        document.getElementById('vacant-units').textContent   = units.data.filter(u=>u.status==='Vacant').length;
    }
    const overdue = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_overdue');
    if (overdue.success) {
        document.getElementById('overdue-body').innerHTML = overdue.data.length === 0
            ? '<tr><td colspan="3" class="text-center text-success py-3"><i class="fas fa-check-circle me-1"></i>No overdue payments</td></tr>'
            : overdue.data.slice(0,5).map(o=>`<tr><td>${o.tenant_name}</td><td>${o.unit_number}</td><td><span class="badge bg-danger">KES ${parseFloat(o.balance_due).toLocaleString()}</span></td></tr>`).join('');
    }
    const maint = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=get_all&status=Pending');
    if (maint.success) {
        document.getElementById('pending-maintenance').textContent = maint.data.length;
        document.getElementById('maintenance-body').innerHTML = maint.data.length === 0
            ? '<tr><td colspan="3" class="text-center text-success py-3">No pending requests</td></tr>'
            : maint.data.slice(0,5).map(m=>`<tr><td>${m.unit_number}</td><td>${m.description.substring(0,30)}...</td><td>${priorityBadge(m.priority)}</td></tr>`).join('');
    }
}
loadDashboard();
</script>
</body>
</html>
