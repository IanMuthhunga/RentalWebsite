<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leases - Rental Property Management System</title>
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
        <li><a href="leases.php" class="active"><i class="fas fa-file-contract"></i> <span>Leases</span></a></li>
        <li><a href="payments.php"><i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="maintenance.php"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Leases</span>
    </div>
    <div class="content-area">
        <div class="page-header">
            <h4><i class="fas fa-file-contract me-2"></i>Active Leases</h4>
            <button class="btn btn-primary" onclick="openLeaseModal()"><i class="fas fa-plus me-1"></i> Create Lease</button>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Tenant</th><th>Phone</th><th>Unit</th><th>Property</th><th>Monthly Rent</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="leases-body"><tr><td colspan="10" class="text-center py-4">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- CREATE LEASE MODAL -->
<div class="modal fade" id="leaseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i>Create Lease</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Vacant Unit *</label>
                        <select class="form-select" id="lease-unit"><option value="">-- Select Vacant Unit --</option></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tenant *</label>
                        <select class="form-select" id="lease-tenant"><option value="">-- Select Tenant --</option></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Start Date *</label>
                        <input type="date" class="form-control" id="lease-start">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date (optional)</label>
                        <input type="date" class="form-control" id="lease-end">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Monthly Rent (KES) *</label>
                        <input type="number" class="form-control" id="lease-rent" placeholder="e.g. 15000">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveLease()"><i class="fas fa-save me-1"></i> Create Lease</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    let leaseModal = new bootstrap.Modal(document.getElementById('leaseModal'));
    loadLeases();

    async function loadLeases() {
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_active_leases');
        if (!res.success) return showAlert(res.message, 'danger');
        const tbody = document.getElementById('leases-body');
        if (res.data.length === 0) { tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No active leases found.</td></tr>'; return; }
        tbody.innerHTML = res.data.map((l, i) => `
            <tr>
                <td>${i+1}</td>
                <td><strong>${l.tenant_name}</strong></td>
                <td>${l.phone}</td>
                <td>${l.unit_number}</td>
                <td>${l.property_name}</td>
                <td>${formatKES(l.monthly_rent)}</td>
                <td>${formatDate(l.start_date)}</td>
                <td>${formatDate(l.end_date)}</td>
                <td>${statusBadge('Active')}</td>
                <td><button class="btn btn-sm btn-outline-danger" onclick="terminateLease(${l.lease_id})"><i class="fas fa-times me-1"></i>Terminate</button></td>
            </tr>`).join('');
    }

    async function openLeaseModal() {
        const [units, tenants] = await Promise.all([
            fetchAPI('/rental_v2/modules/properties/property.php?action=get_units'),
            fetchAPI('/rental_v2/modules/tenants/tenant.php?action=get_all'),
        ]);
        if (units.success) {
            document.getElementById('lease-unit').innerHTML = '<option value="">-- Select Vacant Unit --</option>' +
                units.data.filter(u => u.status === 'Vacant').map(u =>
                    `<option value="${u.unit_id}" data-rent="${u.rent_amount}">${u.unit_number} — ${u.property_name} (KES ${parseFloat(u.rent_amount).toLocaleString()})</option>`
                ).join('');
        }
        if (tenants.success) {
            document.getElementById('lease-tenant').innerHTML = '<option value="">-- Select Tenant --</option>' +
                tenants.data.map(t => `<option value="${t.tenant_id}">${t.full_name} — ${t.phone}</option>`).join('');
        }
        document.getElementById('lease-start').value = new Date().toISOString().split('T')[0];
        leaseModal.show();
    }

    // Auto-fill rent when unit selected
    document.getElementById('lease-unit').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt?.dataset.rent) document.getElementById('lease-rent').value = opt.dataset.rent;
    });

    async function saveLease() {
        const data = {
            unit_id:      document.getElementById('lease-unit').value,
            tenant_id:    document.getElementById('lease-tenant').value,
            start_date:   document.getElementById('lease-start').value,
            end_date:     document.getElementById('lease-end').value,
            monthly_rent: document.getElementById('lease-rent').value,
        };
        if (!data.unit_id || !data.tenant_id || !data.start_date || !data.monthly_rent) return showAlert('Please fill required fields.', 'warning');
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=create_lease', 'POST', data);
        if (res.success) { showAlert(res.message, 'success'); leaseModal.hide(); loadLeases(); }
        else showAlert(res.message, 'danger');
    }

    async function terminateLease(id) {
        if (!confirmDelete('Terminate this lease? The unit will become vacant.')) return;
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=terminate_lease', 'POST', { lease_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadLeases(); }
        else showAlert(res.message, 'danger');
    }
</script>
</body>
</html>
