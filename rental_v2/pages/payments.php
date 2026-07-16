<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Rental Property Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i><span>RentManager</span></div>
    <ul class="sidebar-nav">
        <li><a href="../index.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
        <li><a href="tenants.php"><i class="fas fa-users"></i> <span>Tenants</span></a></li>
        <li><a href="properties.php"><i class="fas fa-home"></i> <span>Properties</span></a></li>
        <li><a href="units.php"><i class="fas fa-door-open"></i> <span>Units</span></a></li>
        <li><a href="leases.php"><i class="fas fa-file-contract"></i> <span>Leases</span></a></li>
        <li><a href="payments.php" class="active"><i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="maintenance.php"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>

<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Payment Tracking</span>
        <span class="topbar-date" id="current-date"></span>
    </div>

    <div class="content-area">
        <!-- STAT CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="total-paid">--</div>
                        <div class="stat-label">Paid This Month</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="total-partial">--</div>
                        <div class="stat-label">Partial Payments</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card red">
                    <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="total-overdue">--</div>
                        <div class="stat-label">Overdue</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="total-income">--</div>
                        <div class="stat-label">Total Collected</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PAGE HEADER -->
        <div class="page-header">
            <h4><i class="fas fa-money-bill-wave me-2"></i>Payment Records</h4>
            <button class="btn btn-primary" onclick="openPaymentModal()">
                <i class="fas fa-plus me-1"></i> Record Payment
            </button>
        </div>

        <!-- TABS -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item"><a class="nav-link active" href="#" onclick="loadTab('all', this)">All Payments</a></li>
            <li class="nav-item"><a class="nav-link" href="#" onclick="loadTab('overdue', this)">Overdue</a></li>
        </ul>

        <!-- PAYMENTS TABLE -->
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Tenant</th>
                            <th>Property</th>
                            <th>Unit</th>
                            <th>Amount Paid</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="payments-body">
                        <tr><td colspan="9" class="text-center py-4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- RECORD PAYMENT MODAL -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Record Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">Select Lease (Tenant - Unit) *</label>
                        <select class="form-select" id="lease-select">
                            <option value="">-- Select Active Lease --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Amount Paid (KES) *</label>
                        <input type="number" class="form-control" id="amount-paid" placeholder="e.g. 15000">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" class="form-control" id="payment-date">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Payment Method *</label>
                        <select class="form-select" id="payment-method">
                            <option value="M-Pesa">M-Pesa</option>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference Number</label>
                        <input type="text" class="form-control" id="reference-no" placeholder="e.g. MPE001234">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="savePayment()">
                    <i class="fas fa-save me-1"></i> Record Payment
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    document.getElementById('current-date').textContent = new Date().toDateString();
    document.getElementById('payment-date').value = new Date().toISOString().split('T')[0];
    let paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));

    loadPayments();
    loadStats();

    async function loadPayments() {
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_history');
        if (!res.success) return showAlert(res.message, 'danger');
        renderPayments(res.data);
    }

    function renderPayments(data) {
        const tbody = document.getElementById('payments-body');
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No payment records found.</td></tr>';
            return;
        }
        tbody.innerHTML = data.map((p, i) => `
            <tr>
                <td>${i + 1}</td>
                <td><strong>${p.tenant_name}</strong></td>
                <td>${p.property_name}</td>
                <td>${p.unit_number}</td>
                <td><strong>${formatKES(p.amount_paid)}</strong></td>
                <td>${formatDate(p.payment_date)}</td>
                <td>${p.payment_method}</td>
                <td>${p.reference_no || '--'}</td>
                <td>${statusBadge(p.status)}</td>
            </tr>
        `).join('');
    }

    async function loadStats() {
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_history');
        if (!res.success) return;
        const data = res.data;
        const month = new Date().getMonth() + 1;
        const year  = new Date().getFullYear();
        const thisMonth = data.filter(p => {
            const d = new Date(p.payment_date);
            return d.getMonth() + 1 === month && d.getFullYear() === year;
        });
        document.getElementById('total-paid').textContent    = thisMonth.filter(p => p.status === 'Paid').length;
        document.getElementById('total-partial').textContent = thisMonth.filter(p => p.status === 'Partial').length;
        const total = thisMonth.reduce((s, p) => s + parseFloat(p.amount_paid), 0);
        document.getElementById('total-income').textContent  = 'KES ' + total.toLocaleString();

        const overdue = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_overdue');
        document.getElementById('total-overdue').textContent = overdue.success ? overdue.data.length : '--';
    }

    async function loadTab(type, el) {
        document.querySelectorAll('.nav-link').forEach(a => a.classList.remove('active'));
        el.classList.add('active');
        if (type === 'overdue') {
            const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_overdue');
            if (!res.success) return showAlert(res.message, 'danger');
            const tbody = document.getElementById('payments-body');
            if (res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-success"><i class="fas fa-check-circle me-1"></i>No overdue payments!</td></tr>';
                return;
            }
            tbody.innerHTML = res.data.map((o, i) => `
                <tr class="table-danger">
                    <td>${i + 1}</td>
                    <td><strong>${o.tenant_name}</strong></td>
                    <td>${o.property_name}</td>
                    <td>${o.unit_number}</td>
                    <td><strong>${formatKES(o.balance_due)}</strong></td>
                    <td>--</td>
                    <td>${o.phone}</td>
                    <td>--</td>
                    <td><span class="badge bg-danger">Overdue</span></td>
                </tr>
            `).join('');
        } else {
            loadPayments();
        }
    }

    async function openPaymentModal() {
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_active_leases');
        if (res.success) {
            const sel = document.getElementById('lease-select');
            sel.innerHTML = '<option value="">-- Select Active Lease --</option>' +
                res.data.map(l => `<option value="${l.lease_id}">${l.tenant_name} — ${l.unit_number} (${l.property_name}) — KES ${parseFloat(l.monthly_rent).toLocaleString()}/mo</option>`).join('');
        }
        paymentModal.show();
    }

    async function savePayment() {
        const data = {
            lease_id:       document.getElementById('lease-select').value,
            amount_paid:    document.getElementById('amount-paid').value,
            payment_date:   document.getElementById('payment-date').value,
            payment_method: document.getElementById('payment-method').value,
            reference_no:   document.getElementById('reference-no').value,
        };
        if (!data.lease_id || !data.amount_paid || !data.payment_date) {
            return showAlert('Please fill in all required fields.', 'warning');
        }
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=record_payment', 'POST', data);
        if (res.success) {
            showAlert(res.message, 'success');
            paymentModal.hide();
            loadPayments();
            loadStats();
        } else {
            showAlert(res.message, 'danger');
        }
    }
</script>
</body>
</html>
