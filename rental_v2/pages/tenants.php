<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenants - Rental Property Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand"><i class="fas fa-building me-2"></i><span>RentManager</span></div>
    <ul class="sidebar-nav">
        <li><a href="../index.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
        <li><a href="tenants.php" class="active"><i class="fas fa-users"></i> <span>Tenants</span></a></li>
        <li><a href="properties.php"><i class="fas fa-home"></i> <span>Properties</span></a></li>
        <li><a href="units.php"><i class="fas fa-door-open"></i> <span>Units</span></a></li>
        <li><a href="leases.php"><i class="fas fa-file-contract"></i> <span>Leases</span></a></li>
        <li><a href="payments.php"><i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="maintenance.php"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>

<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Tenant Management</span>
        <span class="topbar-date" id="current-date"></span>
    </div>

    <div class="content-area">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <h4><i class="fas fa-users me-2"></i>Tenants</h4>
            <div class="d-flex gap-2">
                <input type="text" id="search-input" class="form-control search-bar" placeholder="Search tenants...">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus me-1"></i> Add Tenant
                </button>
            </div>
        </div>

        <!-- TENANTS TABLE -->
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0" id="tenants-table">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>National ID</th>
                            <th>Unit</th>
                            <th>Property</th>
                            <th>Lease</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tenants-body">
                        <tr><td colspan="9" class="text-center py-4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal fade" id="tenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-title"><i class="fas fa-user-plus me-2"></i>Add Tenant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="tenant-id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full-name" placeholder="e.g. Alice Njeri">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number *</label>
                        <input type="text" class="form-control" id="phone" placeholder="e.g. 0712345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" placeholder="e.g. alice@email.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">National ID</label>
                        <input type="text" class="form-control" id="national-id" placeholder="e.g. 12345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" id="dob">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveTenant()">
                    <i class="fas fa-save me-1"></i> Save Tenant
                </button>
            </div>
        </div>
    </div>
</div>

<!-- VIEW MODAL -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>Tenant Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="view-body">Loading...</div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    document.getElementById('current-date').textContent = new Date().toDateString();
    let tenantModal = new bootstrap.Modal(document.getElementById('tenantModal'));
    let viewModal   = new bootstrap.Modal(document.getElementById('viewModal'));
    let allTenants  = [];

    loadTenants();

    async function loadTenants() {
        const res = await fetchAPI('/rental_v2/modules/tenants/tenant.php?action=get_all');
        if (!res.success) return showAlert(res.message, 'danger');
        allTenants = res.data;
        renderTable(allTenants);
    }

    function renderTable(data) {
        const tbody = document.getElementById('tenants-body');
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No tenants found.</td></tr>';
            return;
        }
        tbody.innerHTML = data.map((t, i) => `
            <tr>
                <td>${i + 1}</td>
                <td><strong>${t.full_name}</strong></td>
                <td>${t.phone}</td>
                <td>${t.email || '--'}</td>
                <td>${t.national_id || '--'}</td>
                <td>${t.unit_number || '<span class="text-muted">No unit</span>'}</td>
                <td>${t.property_name || '--'}</td>
                <td>${t.lease_status ? statusBadge(t.lease_status) : '<span class="badge bg-secondary">No lease</span>'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-info me-1" onclick="viewTenant(${t.tenant_id})" title="View"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editTenant(${t.tenant_id})" title="Edit"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteTenant(${t.tenant_id})" title="Delete"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');
    }

    function openAddModal() {
        document.getElementById('modal-title').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add Tenant';
        document.getElementById('tenant-id').value = '';
        document.getElementById('full-name').value = '';
        document.getElementById('phone').value = '';
        document.getElementById('email').value = '';
        document.getElementById('national-id').value = '';
        document.getElementById('dob').value = '';
        tenantModal.show();
    }

    async function editTenant(id) {
        const res = await fetchAPI(`/rental_v2/modules/tenants/tenant.php?action=get_one&id=${id}`);
        if (!res.success) return showAlert(res.message, 'danger');
        const t = res.data;
        document.getElementById('modal-title').innerHTML = '<i class="fas fa-user-edit me-2"></i>Edit Tenant';
        document.getElementById('tenant-id').value    = t.tenant_id;
        document.getElementById('full-name').value    = t.full_name;
        document.getElementById('phone').value        = t.phone;
        document.getElementById('email').value        = t.email || '';
        document.getElementById('national-id').value  = t.national_id || '';
        document.getElementById('dob').value          = t.date_of_birth || '';
        tenantModal.show();
    }

    async function saveTenant() {
        const id   = document.getElementById('tenant-id').value;
        const data = {
            full_name:     document.getElementById('full-name').value,
            phone:         document.getElementById('phone').value,
            email:         document.getElementById('email').value,
            national_id:   document.getElementById('national-id').value,
            date_of_birth: document.getElementById('dob').value,
        };
        if (!data.full_name || !data.phone) return showAlert('Full name and phone are required.', 'warning');

        let url, postData;
        if (id) {
            url = '/rental_v2/modules/tenants/tenant.php?action=update';
            postData = { ...data, tenant_id: id };
        } else {
            url = '/rental_v2/modules/tenants/tenant.php?action=add';
            postData = data;
        }
        const res = await fetchAPI(url, 'POST', postData);
        if (res.success) {
            showAlert(res.message, 'success');
            tenantModal.hide();
            loadTenants();
        } else {
            showAlert(res.message, 'danger');
        }
    }

    async function viewTenant(id) {
        const res = await fetchAPI(`/rental_v2/modules/tenants/tenant.php?action=get_one&id=${id}`);
        if (!res.success) return showAlert(res.message, 'danger');
        const t = res.data;
        document.getElementById('view-body').innerHTML = `
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label text-muted">Full Name</label><p class="fw-bold">${t.full_name}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Phone</label><p>${t.phone}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Email</label><p>${t.email || '--'}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">National ID</label><p>${t.national_id || '--'}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Date of Birth</label><p>${formatDate(t.date_of_birth)}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Unit</label><p>${t.unit_number || 'Not assigned'}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Property</label><p>${t.property_name || '--'}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Monthly Rent</label><p>${t.monthly_rent ? formatKES(t.monthly_rent) : '--'}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Lease Start</label><p>${formatDate(t.start_date)}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Lease End</label><p>${formatDate(t.end_date)}</p></div>
                <div class="col-md-6"><label class="form-label text-muted">Lease Status</label><p>${t.lease_status ? statusBadge(t.lease_status) : '<span class="badge bg-secondary">No lease</span>'}</p></div>
            </div>`;
        viewModal.show();
    }

    async function deleteTenant(id) {
        if (!confirmDelete('Delete this tenant? This cannot be undone.')) return;
        const res = await fetchAPI('/rental_v2/modules/tenants/tenant.php?action=delete', 'POST', { tenant_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadTenants(); }
        else showAlert(res.message, 'danger');
    }

    // Search
    document.getElementById('search-input').addEventListener('input', function () {
        const q = this.value.toLowerCase();
        const filtered = allTenants.filter(t =>
            t.full_name.toLowerCase().includes(q) ||
            (t.phone || '').includes(q) ||
            (t.email || '').toLowerCase().includes(q) ||
            (t.national_id || '').includes(q)
        );
        renderTable(filtered);
    });
</script>
</body>
</html>
