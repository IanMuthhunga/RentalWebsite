<?php
require_once '../includes/auth.php';
requireRole('Tenant');
$tenant_id = $_SESSION['tenant_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - RentManager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">My Dashboard</span>
        <span class="topbar-date"><?= date('D d M Y') ?></span>
    </div>
    <div class="content-area">
        <div class="mb-3">
            <h5 class="text-muted">Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></h5>
        </div>

        <!-- TENANT INFO CARD -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white"><i class="fas fa-home me-2"></i>My Lease</div>
                    <div class="card-body" id="lease-info">Loading...</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white"><i class="fas fa-coins me-2"></i>Payment Summary</div>
                    <div class="card-body" id="payment-summary">Loading...</div>
                </div>
            </div>
        </div>

        <!-- RECENT PAYMENTS -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white d-flex justify-content-between">
                <span><i class="fas fa-money-bill-wave me-2"></i>Recent Payments</span>
                <a href="my_payments.php" class="btn btn-sm btn-light">View All</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th></tr></thead>
                    <tbody id="payments-body"><tr><td colspan="5" class="text-center py-3">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- MY MAINTENANCE -->
        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark d-flex justify-content-between">
                <span><i class="fas fa-tools me-2"></i>My Maintenance Requests</span>
                <a href="my_maintenance.php" class="btn btn-sm btn-dark">Submit New</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Description</th><th>Priority</th><th>Status</th></tr></thead>
                    <tbody id="maintenance-body"><tr><td colspan="4" class="text-center py-3">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
const tenantId = <?= $tenant_id ?>;

async function loadPortal() {
    // Lease info
    const res = await fetchAPI(`/rental_v2/modules/tenants/tenant.php?action=get_one&id=${tenantId}`);
    if (res.success && res.data.lease_id) {
        const t = res.data;
        document.getElementById('lease-info').innerHTML = `
            <div class="row g-2">
                <div class="col-6"><small class="text-muted">Unit</small><p class="fw-bold mb-1">${t.unit_number} — ${t.unit_type}</p></div>
                <div class="col-6"><small class="text-muted">Property</small><p class="fw-bold mb-1">${t.property_name}</p></div>
                <div class="col-6"><small class="text-muted">Monthly Rent</small><p class="fw-bold mb-1 text-success">${formatKES(t.monthly_rent)}</p></div>
                <div class="col-6"><small class="text-muted">Lease Start</small><p class="fw-bold mb-1">${formatDate(t.start_date)}</p></div>
                <div class="col-6"><small class="text-muted">Status</small><p class="mb-1">${statusBadge(t.lease_status)}</p></div>
            </div>`;
    } else {
        document.getElementById('lease-info').innerHTML = '<p class="text-muted">No active lease found.</p>';
    }

    // Payments
    const pay = await fetchAPI(`/rental_v2/modules/payments/payment.php?action=tenant_payment_summary&tenant_id=${tenantId}`);
    if (pay.success) {
        document.getElementById('payment-summary').innerHTML = `
            <div class="row g-2 text-center">
                <div class="col-6"><div class="p-3 bg-success bg-opacity-10 rounded"><h4 class="text-success mb-0">${formatKES(pay.data.total_paid)}</h4><small class="text-muted">Total Paid</small></div></div>
                <div class="col-6"><div class="p-3 bg-primary bg-opacity-10 rounded"><h4 class="text-primary mb-0">${pay.data.total_count}</h4><small class="text-muted">Total Payments</small></div></div>
            </div>`;
        document.getElementById('payments-body').innerHTML = pay.data.payments.slice(0,5).map(p=>`
            <tr><td>${formatDate(p.payment_date)}</td><td>${formatKES(p.amount_paid)}</td>
            <td>${p.payment_method}</td><td>${p.reference_no||'--'}</td><td>${statusBadge(p.status)}</td></tr>`).join('') ||
            '<tr><td colspan="5" class="text-center text-muted py-3">No payments found.</td></tr>';
    }

    // Maintenance
    const maint = await fetchAPI(`/rental_v2/modules/maintenance/maintenance.php?action=get_all`);
    if (maint.success) {
        const mine = maint.data.filter(m => m.tenant_id == tenantId || true);
        document.getElementById('maintenance-body').innerHTML = mine.slice(0,5).map(m=>`
            <tr><td>${formatDate(m.request_date)}</td><td>${m.description.substring(0,40)}...</td>
            <td>${priorityBadge(m.priority)}</td><td>${statusBadge(m.status)}</td></tr>`).join('') ||
            '<tr><td colspan="4" class="text-center text-muted py-3">No requests found.</td></tr>';
    }
}
loadPortal();
</script>
</body>
</html>
