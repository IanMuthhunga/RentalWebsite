<?php
require_once '../includes/auth.php';
requireRole('Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - RentManager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">User Management</span>
        <span class="topbar-date"><?= date('D d M Y') ?></span>
    </div>
    <div class="content-area">
        <div class="page-header">
            <h4><i class="fas fa-user-cog me-2"></i>System Users</h4>
            <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus me-1"></i> Add User</button>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Full Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="users-body"><tr><td colspan="7" class="text-center py-4">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full-name" placeholder="e.g. John Doe">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" placeholder="e.g. john@email.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" placeholder="Min 8 characters">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role *</label>
                        <select class="form-select" id="role" onchange="toggleRoleFields()">
                            <option value="Admin">Admin</option>
                            <option value="Landlord">Landlord</option>
                            <option value="Tenant">Tenant</option>
                        </select>
                    </div>
                    <div class="col-md-6" id="landlord-field" style="display:none">
                        <label class="form-label">Link to Landlord</label>
                        <select class="form-select" id="landlord-id"><option value="">-- Select Landlord --</option></select>
                    </div>
                    <div class="col-md-6" id="tenant-field" style="display:none">
                        <label class="form-label">Link to Tenant</label>
                        <select class="form-select" id="tenant-id"><option value="">-- Select Tenant --</option></select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" onclick="saveUser()"><i class="fas fa-save me-1"></i> Save User</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    let userModal = new bootstrap.Modal(document.getElementById('userModal'));
    loadUsers();

    async function loadUsers() {
        const res = await fetchAPI('/rental_v2/modules/auth/auth.php?action=get_users');
        if (!res.success) return showAlert(res.message, 'danger');
        const roleColors = { Admin: 'danger', Landlord: 'primary', Tenant: 'success' };
        document.getElementById('users-body').innerHTML = res.data.map((u, i) => `
            <tr>
                <td>${i+1}</td>
                <td><strong>${u.full_name}</strong></td>
                <td>${u.email}</td>
                <td><span class="badge bg-${roleColors[u.role]||'secondary'}">${u.role}</span></td>
                <td>${u.status === 'Active'
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>'}</td>
                <td>${formatDate(u.created_at)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="toggleStatus(${u.user_id})" title="Toggle Status">
                        <i class="fas fa-toggle-${u.status==='Active'?'on':'off'}"></i>
                    </button>
                    ${u.role !== 'Admin' ? `<button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${u.user_id})" title="Delete"><i class="fas fa-trash"></i></button>` : ''}
                </td>
            </tr>`).join('');
    }

    async function openAddModal() {
        const [landlords, tenants] = await Promise.all([
            fetchAPI('/rental_v2/modules/properties/property.php?action=get_landlords'),
            fetchAPI('/rental_v2/modules/tenants/tenant.php?action=get_all'),
        ]);
        if (landlords.success) {
            document.getElementById('landlord-id').innerHTML = '<option value="">-- Select --</option>' +
                landlords.data.map(l => `<option value="${l.landlord_id}">${l.full_name}</option>`).join('');
        }
        if (tenants.success) {
            document.getElementById('tenant-id').innerHTML = '<option value="">-- Select --</option>' +
                tenants.data.map(t => `<option value="${t.tenant_id}">${t.full_name}</option>`).join('');
        }
        userModal.show();
    }

    function toggleRoleFields() {
        const role = document.getElementById('role').value;
        document.getElementById('landlord-field').style.display = role === 'Landlord' ? 'block' : 'none';
        document.getElementById('tenant-field').style.display   = role === 'Tenant'   ? 'block' : 'none';
    }

    async function saveUser() {
        const data = {
            full_name:   document.getElementById('full-name').value,
            email:       document.getElementById('email').value,
            password:    document.getElementById('password').value,
            role:        document.getElementById('role').value,
            landlord_id: document.getElementById('landlord-id').value,
            tenant_id:   document.getElementById('tenant-id').value,
        };
        if (!data.full_name || !data.email || !data.password) return showAlert('Please fill required fields.', 'warning');
        const res = await fetchAPI('/rental_v2/modules/auth/auth.php?action=register', 'POST', data);
        if (res.success) { showAlert(res.message, 'success'); userModal.hide(); loadUsers(); }
        else showAlert(res.message, 'danger');
    }

    async function deleteUser(id) {
        if (!confirmDelete('Delete this user account?')) return;
        const res = await fetchAPI('/rental_v2/modules/auth/auth.php?action=delete_user', 'POST', { user_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadUsers(); }
        else showAlert(res.message, 'danger');
    }

    async function toggleStatus(id) {
        const res = await fetchAPI('/rental_v2/modules/auth/auth.php?action=toggle_status', 'POST', { user_id: id });
        if (res.success) { showAlert(res.message, 'success'); loadUsers(); }
        else showAlert(res.message, 'danger');
    }
</script>
</body>
</html>
