<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - Rental Property Management System</title>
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
        <li><a href="payments.php"><i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="maintenance.php" class="active"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>

<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Maintenance Requests</span>
        <span class="topbar-date" id="current-date"></span>
    </div>

    <div class="content-area">

        <!-- STAT CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="count-pending">--</div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="count-inprogress">--</div>
                        <div class="stat-label">In Progress</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="count-resolved">--</div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card red">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="count-urgent">--</div>
                        <div class="stat-label">Urgent</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PAGE HEADER -->
        <div class="page-header">
            <h4><i class="fas fa-tools me-2"></i>Maintenance Requests</h4>
            <div class="d-flex gap-2">
                <select class="form-select" id="filter-status" onchange="loadRequests()">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Rejected">Rejected</option>
                </select>
                <select class="form-select" id="filter-priority" onchange="loadRequests()">
                    <option value="">All Priorities</option>
                    <option value="Urgent">Urgent</option>
                    <option value="High">High</option>
                    <option value="Medium">Medium</option>
                    <option value="Low">Low</option>
                </select>
                <button class="btn btn-primary" onclick="openSubmitModal()">
                    <i class="fas fa-plus me-1"></i> New Request
                </button>
            </div>
        </div>

        <!-- TABLE -->
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Tenant</th>
                            <th>Unit</th>
                            <th>Property</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Days Open</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="maintenance-body">
                        <tr><td colspan="10" class="text-center py-4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- SUBMIT REQUEST MODAL -->
<div class="modal fade" id="submitModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tools me-2"></i>Submit Maintenance Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Unit *</label>
                        <select class="form-select" id="unit-select" onchange="loadTenantsForUnit()">
                            <option value="">-- Select Unit --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Select Tenant *</label>
                        <select class="form-select" id="tenant-select">
                            <option value="">-- Select Tenant --</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Description of Issue *</label>
                        <textarea class="form-control" id="description" rows="3" placeholder="Describe the maintenance issue in detail..."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Priority *</label>
                        <select class="form-select" id="priority">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="submitRequest()">
                    <i class="fas fa-paper-plane me-1"></i> Submit Request
                </button>
            </div>
        </div>
    </div>
</div>

<!-- UPDATE STATUS MODAL -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Request Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="update-request-id">
                <div class="mb-3">
                    <label class="form-label">New Status *</label>
                    <select class="form-select" id="new-status">
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Priority</label>
                    <select class="form-select" id="new-priority">
                        <option value="Low">Low</option>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="updateStatus()">
                    <i class="fas fa-save me-1"></i> Update
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    document.getElementById('current-date').textContent = new Date().toDateString();
    let submitModal = new bootstrap.Modal(document.getElementById('submitModal'));
    let statusModal = new bootstrap.Modal(document.getElementById('statusModal'));

    loadRequests();
    loadSummary();

    async function loadRequests() {
        const status   = document.getElementById('filter-status').value;
        const priority = document.getElementById('filter-priority').value;
        let url = '/rental_v2/modules/maintenance/maintenance.php?action=get_all';
        if (status)   url += `&status=${status}`;
        if (priority) url += `&priority=${priority}`;

        const res = await fetchAPI(url);
        if (!res.success) return showAlert(res.message, 'danger');
        const tbody = document.getElementById('maintenance-body');
        if (res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No requests found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map((r, i) => `
            <tr>
                <td>${i + 1}</td>
                <td><strong>${r.tenant_name}</strong><br><small class="text-muted">${r.tenant_phone}</small></td>
                <td>${r.unit_number}</td>
                <td>${r.property_name}</td>
                <td>${r.description.length > 40 ? r.description.substring(0, 40) + '...' : r.description}</td>
                <td>${priorityBadge(r.priority)}</td>
                <td>${statusBadge(r.status)}</td>
                <td>${formatDate(r.request_date)}</td>
                <td><span class="badge ${r.days_open > 7 ? 'bg-danger' : 'bg-secondary'}">${r.days_open} days</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="openStatusModal(${r.request_id}, '${r.status}', '${r.priority}')" title="Update Status"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteRequest(${r.request_id})" title="Delete"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');
    }

    async function loadSummary() {
        const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=summary_report');
        if (!res.success) return;
        const d = res.data;
        document.getElementById('count-pending').textContent    = d.pending || 0;
        document.getElementById('count-inprogress').textContent = d.in_progress || 0;
        document.getElementById('count-resolved').textContent   = d.resolved || 0;
        document.getElementById('count-urgent').textContent     = d.urgent || 0;
    }

    async function openSubmitModal() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_units');
        if (res.success) {
            const sel = document.getElementById('unit-select');
            sel.innerHTML = '<option value="">-- Select Unit --</option>' +
                res.data.filter(u => u.status === 'Occupied').map(u =>
                    `<option value="${u.unit_id}" data-tenant="${u.tenant_id || ''}">${u.unit_number} — ${u.property_name} (${u.tenant_name || 'No tenant'})</option>`
                ).join('');
        }
        submitModal.show();
    }

    async function loadTenantsForUnit() {
        const sel = document.getElementById('unit-select');
        const opt = sel.options[sel.selectedIndex];
        const tenantId = opt?.dataset.tenant;
        const tenantSel = document.getElementById('tenant-select');
        if (tenantId) {
            const res = await fetchAPI(`/rental_v2/modules/tenants/tenant.php?action=get_one&id=${tenantId}`);
            if (res.success) {
                tenantSel.innerHTML = `<option value="${res.data.tenant_id}">${res.data.full_name}</option>`;
            }
        } else {
            tenantSel.innerHTML = '<option value="">-- Select Tenant --</option>';
        }
    }

    async function submitRequest() {
        const data = {
            unit_id:     document.getElementById('unit-select').value,
            tenant_id:   document.getElementById('tenant-select').value,
            description: document.getElementById('description').value,
            priority:    document.getElementById('priority').value,
        };
        if (!data.unit_id || !data.tenant_id || !data.description) {
            return showAlert('Please fill in all required fields.', 'warning');
        }
        const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=submit', 'POST', data);
        if (res.success) {
            showAlert(res.message, 'success');
            submitModal.hide();
            loadRequests();
            loadSummary();
        } else {
            showAlert(res.message, 'danger');
        }
    }

    function openStatusModal(id, status, priority) {
        document.getElementById('update-request-id').value = id;
        document.getElementById('new-status').value   = status;
        document.getElementById('new-priority').value = priority;
        statusModal.show();
    }

    async function updateStatus() {
        const id       = document.getElementById('update-request-id').value;
        const status   = document.getElementById('new-status').value;
        const priority = document.getElementById('new-priority').value;
        const res1 = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=update_status',   'POST', { request_id: id, status });
        const res2 = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=update_priority', 'POST', { request_id: id, priority });
        if (res1.success) {
            showAlert('Request updated successfully.', 'success');
            statusModal.hide();
            loadRequests();
            loadSummary();
        } else {
            showAlert(res1.message, 'danger');
        }
    }

    async function deleteRequest(id) {
        if (!confirmDelete('Delete this maintenance request?')) return;
        const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=delete', 'POST', { request_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadRequests(); loadSummary(); }
        else showAlert(res.message, 'danger');
    }
</script>
</body>
</html>
