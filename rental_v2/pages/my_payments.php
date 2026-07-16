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
    <title>My Payments - RentManager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">My Payment History</span>
    </div>
    <div class="content-area">
        <!-- SUMMARY -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-info"><div class="stat-number" id="total-paid">--</div><div class="stat-label">Total Paid</div></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="stat-info"><div class="stat-number" id="total-count">--</div><div class="stat-label">Total Payments</div></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fas fa-calendar"></i></div>
                    <div class="stat-info"><div class="stat-number" id="this-month">--</div><div class="stat-label">Paid This Month</div></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white"><i class="fas fa-money-bill-wave me-2"></i>Payment History</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Unit</th><th>Status</th></tr></thead>
                    <tbody id="payments-body"><tr><td colspan="7" class="text-center py-4">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
async function loadPayments() {
    const res = await fetchAPI(`/rental_v2/modules/payments/payment.php?action=tenant_payment_summary&tenant_id=<?= $tenant_id ?>`);
    if (!res.success) return;
    const { payments, total_paid, total_count } = res.data;
    document.getElementById('total-paid').textContent  = formatKES(total_paid);
    document.getElementById('total-count').textContent = total_count;
    const month = new Date().getMonth()+1, year = new Date().getFullYear();
    const thisMonth = payments.filter(p => { const d = new Date(p.payment_date); return d.getMonth()+1===month && d.getFullYear()===year; });
    document.getElementById('this-month').textContent = formatKES(thisMonth.reduce((s,p)=>s+parseFloat(p.amount_paid),0));
    document.getElementById('payments-body').innerHTML = payments.length === 0
        ? '<tr><td colspan="7" class="text-center py-4 text-muted">No payment records found.</td></tr>'
        : payments.map((p,i) => `
            <tr><td>${i+1}</td><td>${formatDate(p.payment_date)}</td><td><strong>${formatKES(p.amount_paid)}</strong></td>
            <td>${p.payment_method}</td><td>${p.reference_no||'--'}</td><td>${p.unit_number}</td><td>${statusBadge(p.status)}</td></tr>`).join('');
}
loadPayments();
</script>
</body>
</html>
