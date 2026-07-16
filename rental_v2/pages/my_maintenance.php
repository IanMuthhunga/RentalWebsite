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
    <title>My Maintenance - RentManager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">My Maintenance Requests</span>
    </div>
    <div class="content-area">
        <div class="page-header">
            <h4><i class="fas fa-tools me-2"></i>Maintenance Requests</h4>
            <button class="btn btn-primary" onclick="openSubmitModal()"><i class="fas fa-plus me-1"></i> Submit Request</button>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Description</th><th>Priority</th><th>Status</th><th>Date Submitted</th><th>Resolved</th></tr></thead>
                    <tbody id="maint-body"><tr><td colspan="6" class="text-center py-4">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- SUBMIT MODAL -->
<div class="modal fade" id="submitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tools me-2"></i>Submit Maintenance Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="unit-id" value="">
                <div class="mb-3">
                    <label class="form-label">Description of Issue *</label>
                    <textarea class="form-control" id="description" rows="4" placeholder="Describe the issue in detail..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Priority</label>
                    <select class="form-select" id="priority">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="submitRequest()"><i class="fas fa-paper-plane me-1"></i> Submit</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
const tenantId = <?= $tenant_id ?>;
let submitModal = new bootstrap.Modal(document.getElementById('submitModal'));
let myUnitId = null;

async function loadRequests() {
    const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=get_all');
    if (!res.success) return;
    const mine = res.data.filter(m => m.tenant_name === '<?= htmlspecialchars($_SESSION['full_name']) ?>');
    const tbody = document.getElementById('maint-body');
    if (mine.length === 0) { tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No requests found.</td></tr>'; return; }
    tbody.innerHTML = mine.map((m,i) => `
        <tr><td>${i+1}</td><td>${m.description}</td><td>${priorityBadge(m.priority)}</td>
        <td>${statusBadge(m.status)}</td><td>${formatDate(m.request_date)}</td>
        <td>${formatDate(m.resolved_date)}</td></tr>`).join('');
}

async function openSubmitModal() {
    // Get tenant's unit
    const res = await fetchAPI(`/rental_v2/modules/tenants/tenant.php?action=get_one&id=${tenantId}`);
    if (res.success && res.data.lease_id) {
        // Get unit_id from units list matching tenant's unit_number
        const unitsRes = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_units');
        if (unitsRes.success) {
            const myUnit = unitsRes.data.find(u => u.unit_number === res.data.unit_number);
            if (myUnit) {
                myUnitId = myUnit.unit_id;
                submitModal.show();
                return;
            }
        }
    }
    showAlert('You do not have an active lease unit to submit a request for.', 'warning');
}

async function submitRequest() {
    if (!myUnitId) return showAlert('No unit found.', 'danger');
    const data = { unit_id: myUnitId, tenant_id: tenantId, description: document.getElementById('description').value, priority: document.getElementById('priority').value };
    if (!data.description) return showAlert('Please describe the issue.', 'warning');
    const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=submit', 'POST', data);
    if (res.success) { showAlert(res.message, 'success'); submitModal.hide(); loadRequests(); }
    else showAlert(res.message, 'danger');
}

loadRequests();
</script>
</body>
</html>
