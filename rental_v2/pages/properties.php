<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - Rental Property Management System</title>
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
        <li><a href="properties.php" class="active"><i class="fas fa-home"></i> <span>Properties</span></a></li>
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
        <span class="topbar-title">Property Management</span>
        <span class="topbar-date" id="current-date"></span>
    </div>

    <div class="content-area">
        <div class="page-header">
            <h4><i class="fas fa-home me-2"></i>Properties</h4>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus me-1"></i> Add Property
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Property Name</th>
                            <th>Landlord</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Total Units</th>
                            <th>Occupied</th>
                            <th>Vacant</th>
                            <th>Occupancy Rate</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="properties-body">
                        <tr><td colspan="10" class="text-center py-4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal fade" id="propertyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-title"><i class="fas fa-home me-2"></i>Add Property</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="property-id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Landlord *</label>
                        <select class="form-select" id="landlord-select">
                            <option value="">-- Select Landlord --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Property Name *</label>
                        <input type="text" class="form-control" id="property-name" placeholder="e.g. Kamau Apartments">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location *</label>
                        <input type="text" class="form-control" id="location" placeholder="e.g. Kasarani, Nairobi">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Property Type</label>
                        <select class="form-select" id="property-type">
                            <option value="Residential">Residential</option>
                            <option value="Commercial">Commercial</option>
                            <option value="Mixed">Mixed</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Total Units</label>
                        <input type="number" class="form-control" id="total-units" value="1" min="1">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveProperty()">
                    <i class="fas fa-save me-1"></i> Save Property
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    document.getElementById('current-date').textContent = new Date().toDateString();
    let propertyModal = new bootstrap.Modal(document.getElementById('propertyModal'));

    loadProperties();

    async function loadProperties() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_properties');
        if (!res.success) return showAlert(res.message, 'danger');
        const tbody = document.getElementById('properties-body');
        if (res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No properties found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map((p, i) => {
            const rate = p.total_units > 0 ? Math.round((p.occupied / p.total_units) * 100) : 0;
            return `<tr>
                <td>${i + 1}</td>
                <td><strong>${p.property_name}</strong></td>
                <td>${p.landlord_name}</td>
                <td>${p.location}</td>
                <td><span class="badge bg-info">${p.property_type}</span></td>
                <td>${p.total_units}</td>
                <td><span class="badge bg-success">${p.occupied || 0}</span></td>
                <td><span class="badge bg-warning text-dark">${p.vacant || 0}</span></td>
                <td>
                    <div class="progress" style="height:18px; min-width:80px;">
                        <div class="progress-bar bg-success" style="width:${rate}%">${rate}%</div>
                    </div>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="editProperty(${p.property_id})" title="Edit"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteProperty(${p.property_id})" title="Delete"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
        }).join('');
    }

    async function openAddModal() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_landlords');
        if (res.success) {
            document.getElementById('landlord-select').innerHTML =
                '<option value="">-- Select Landlord --</option>' +
                res.data.map(l => `<option value="${l.landlord_id}">${l.full_name}</option>`).join('');
        }
        document.getElementById('modal-title').innerHTML = '<i class="fas fa-home me-2"></i>Add Property';
        document.getElementById('property-id').value = '';
        document.getElementById('property-name').value = '';
        document.getElementById('location').value = '';
        document.getElementById('total-units').value = 1;
        propertyModal.show();
    }

    async function editProperty(id) {
        await openAddModal();
        const res = await fetchAPI(`/rental_v2/modules/properties/property.php?action=get_properties`);
        if (res.success) {
            const p = res.data.find(x => x.property_id == id);
            if (p) {
                document.getElementById('modal-title').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Property';
                document.getElementById('property-id').value    = p.property_id;
                document.getElementById('property-name').value  = p.property_name;
                document.getElementById('location').value       = p.location;
                document.getElementById('property-type').value  = p.property_type;
                document.getElementById('total-units').value    = p.total_units;
            }
        }
    }

    async function saveProperty() {
        const id = document.getElementById('property-id').value;
        const data = {
            landlord_id:   document.getElementById('landlord-select').value,
            property_name: document.getElementById('property-name').value,
            location:      document.getElementById('location').value,
            property_type: document.getElementById('property-type').value,
            total_units:   document.getElementById('total-units').value,
        };
        if (!data.property_name || !data.location) return showAlert('Property name and location are required.', 'warning');
        const action = id ? 'update_property' : 'add_property';
        if (id) data.property_id = id;
        const res = await fetchAPI(`/rental_v2/modules/properties/property.php?action=${action}`, 'POST', data);
        if (res.success) { showAlert(res.message, 'success'); propertyModal.hide(); loadProperties(); }
        else showAlert(res.message, 'danger');
    }

    async function deleteProperty(id) {
        if (!confirmDelete('Delete this property?')) return;
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=delete_property', 'POST', { property_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadProperties(); }
        else showAlert(res.message, 'danger');
    }
</script>
</body>
</html>
