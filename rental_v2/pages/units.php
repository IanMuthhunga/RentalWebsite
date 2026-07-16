<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Units - Rental Property Management System</title>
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
        <li><a href="units.php" class="active"><i class="fas fa-door-open"></i> <span>Units</span></a></li>
        <li><a href="leases.php"><i class="fas fa-file-contract"></i> <span>Leases</span></a></li>
        <li><a href="payments.php"><i class="fas fa-money-bill-wave"></i> <span>Payments</span></a></li>
        <li><a href="maintenance.php"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Units</span>
    </div>
    <div class="content-area">
        <div class="page-header">
            <h4><i class="fas fa-door-open me-2"></i>Units</h4>
            <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus me-1"></i> Add Unit</button>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Unit No.</th><th>Property</th><th>Type</th><th>Bedrooms</th><th>Rent (KES)</th><th>Status</th><th>Tenant</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="units-body"><tr><td colspan="9" class="text-center py-4">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD UNIT MODAL -->
<div class="modal fade" id="unitModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-door-open me-2"></i>Add Unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Property *</label>
                        <select class="form-select" id="property-select"><option value="">-- Select Property --</option></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Unit Number *</label>
                        <input type="text" class="form-control" id="unit-number" placeholder="e.g. A1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Unit Type *</label>
                        <select class="form-select" id="unit-type">
                            <option value="Single Room">Single Room</option>
                            <option value="Bedsitter">Bedsitter</option>
                            <option value="1 Bedroom">1 Bedroom</option>
                            <option value="2 Bedroom">2 Bedroom</option>
                            <option value="3 Bedroom">3 Bedroom</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Bedrooms</label>
                        <input type="number" class="form-control" id="bedrooms" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rent Amount (KES) *</label>
                        <input type="number" class="form-control" id="rent-amount" placeholder="e.g. 15000">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveUnit()"><i class="fas fa-save me-1"></i> Save Unit</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    let unitModal = new bootstrap.Modal(document.getElementById('unitModal'));
    loadUnits();

    async function loadUnits() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_units');
        if (!res.success) return showAlert(res.message, 'danger');
        const tbody = document.getElementById('units-body');
        if (res.data.length === 0) { tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No units found.</td></tr>'; return; }
        tbody.innerHTML = res.data.map((u, i) => `
            <tr>
                <td>${i+1}</td>
                <td><strong>${u.unit_number}</strong></td>
                <td>${u.property_name}</td>
                <td>${u.unit_type}</td>
                <td>${u.bedrooms}</td>
                <td>${formatKES(u.rent_amount)}</td>
                <td>${statusBadge(u.status)}</td>
                <td>${u.tenant_name || '<span class="text-muted">Vacant</span>'}</td>
                <td>
                    <select class="form-select form-select-sm d-inline w-auto" onchange="updateUnitStatus(${u.unit_id}, this.value)">
                        <option ${u.status==='Vacant'?'selected':''}>Vacant</option>
                        <option ${u.status==='Occupied'?'selected':''}>Occupied</option>
                        <option ${u.status==='Under Maintenance'?'selected':''}>Under Maintenance</option>
                    </select>
                </td>
            </tr>`).join('');
    }

    async function openAddModal() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_properties');
        if (res.success) {
            document.getElementById('property-select').innerHTML = '<option value="">-- Select Property --</option>' +
                res.data.map(p => `<option value="${p.property_id}">${p.property_name}</option>`).join('');
        }
        unitModal.show();
    }

    async function saveUnit() {
        const data = {
            property_id:  document.getElementById('property-select').value,
            unit_number:  document.getElementById('unit-number').value,
            unit_type:    document.getElementById('unit-type').value,
            bedrooms:     document.getElementById('bedrooms').value,
            rent_amount:  document.getElementById('rent-amount').value,
        };
        if (!data.property_id || !data.unit_number || !data.rent_amount) return showAlert('Please fill required fields.', 'warning');
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=add_unit', 'POST', data);
        if (res.success) { showAlert(res.message, 'success'); unitModal.hide(); loadUnits(); }
        else showAlert(res.message, 'danger');
    }

    async function updateUnitStatus(id, status) {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=update_unit_status', 'POST', { unit_id: id, status });
        if (res.success) showAlert('Unit status updated.', 'success');
        else showAlert(res.message, 'danger');
    }
</script>
</body>
</html>
