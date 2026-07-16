// ============================================================
// Rental Property Management System - JavaScript Helpers
// ============================================================

// ── API FETCH HELPER ─────────────────────────────────────────
async function fetchAPI(url, method = 'GET', data = null) {
    try {
        const options = { method };
        if (data) {
            options.body = new URLSearchParams(data);
            options.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
        }
        const res  = await fetch(url, options);
        return await res.json();
    } catch (err) {
        console.error('API Error:', err);
        return { success: false, message: 'Network error. Please try again.' };
    }
}

// ── SHOW ALERT ───────────────────────────────────────────────
function showAlert(message, type = 'success') {
    let container = document.getElementById('alert-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'alert-container';
        document.body.appendChild(container);
    }
    const id  = 'alert-' + Date.now();
    const html = `
        <div id="${id}" class="alert alert-${type} alert-dismissible fade show shadow" role="alert">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'times-circle' : 'info-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    setTimeout(() => {
        const el = document.getElementById(id);
        if (el) el.remove();
    }, 4000);
}

// ── TOGGLE SIDEBAR ───────────────────────────────────────────
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('main-content').classList.toggle('expanded');
}

// ── PRIORITY BADGE ───────────────────────────────────────────
function priorityBadge(priority) {
    const map = { Urgent: 'danger', High: 'warning', Medium: 'info', Low: 'secondary' };
    return `<span class="badge bg-${map[priority] || 'secondary'}">${priority}</span>`;
}

// ── STATUS BADGE ─────────────────────────────────────────────
function statusBadge(status) {
    const map = {
        Active: 'success', Expired: 'secondary', Terminated: 'danger',
        Pending: 'warning', 'In Progress': 'info', Resolved: 'success', Rejected: 'danger',
        Paid: 'success', Partial: 'warning', Overdue: 'danger',
        Occupied: 'success', Vacant: 'primary', 'Under Maintenance': 'warning',
    };
    return `<span class="badge bg-${map[status] || 'secondary'}">${status}</span>`;
}

// ── CONFIRM DELETE ───────────────────────────────────────────
function confirmDelete(message = 'Are you sure you want to delete this record?') {
    return confirm(message);
}

// ── FORMAT CURRENCY ──────────────────────────────────────────
function formatKES(amount) {
    return 'KES ' + parseFloat(amount || 0).toLocaleString('en-KE', { minimumFractionDigits: 2 });
}

// ── FORMAT DATE ──────────────────────────────────────────────
function formatDate(dateStr) {
    if (!dateStr) return '--';
    return new Date(dateStr).toLocaleDateString('en-KE', { day: '2-digit', month: 'short', year: 'numeric' });
}
