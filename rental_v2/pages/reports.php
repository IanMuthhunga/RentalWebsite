<?php require_once "../includes/auth.php"; requireLogin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Rental Property Management System</title>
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
        <li><a href="maintenance.php"><i class="fas fa-tools"></i> <span>Maintenance</span></a></li>
        <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
    </ul>
</div>

<div class="main-content" id="main-content">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Reports</span>
        <span class="topbar-date" id="current-date"></span>
    </div>

    <div class="content-area">

        <!-- SUMMARY CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-building"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="total-properties">--</div>
                        <div class="stat-label">Total Properties</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="monthly-income">--</div>
                        <div class="stat-label">This Month's Income</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fas fa-door-open"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="occupancy-rate">--</div>
                        <div class="stat-label">Overall Occupancy</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card red">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-info">
                        <div class="stat-number" id="overdue-count">--</div>
                        <div class="stat-label">Overdue Payments</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <!-- OCCUPANCY REPORT -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-home me-2"></i> Occupancy Report by Property
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Property</th>
                                    <th>Total</th>
                                    <th>Occupied</th>
                                    <th>Vacant</th>
                                    <th>Rate</th>
                                </tr>
                            </thead>
                            <tbody id="occupancy-body">
                                <tr><td colspan="5" class="text-center py-3">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MONTHLY INCOME REPORT -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-coins me-2"></i> Monthly Income Report</span>
                        <div class="d-flex gap-1">
                            <select class="form-select form-select-sm" id="report-month" style="width:auto">
                                <option value="1">January</option><option value="2">February</option>
                                <option value="3">March</option><option value="4">April</option>
                                <option value="5">May</option><option value="6">June</option>
                                <option value="7">July</option><option value="8">August</option>
                                <option value="9">September</option><option value="10">October</option>
                                <option value="11">November</option><option value="12">December</option>
                            </select>
                            <select class="form-select form-select-sm" id="report-year" style="width:auto">
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026" selected>2026</option>
                            </select>
                            <button class="btn btn-sm btn-light" onclick="loadIncomeReport()">Go</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Property</th>
                                    <th>Expected</th>
                                    <th>Collected</th>
                                    <th>Outstanding</th>
                                </tr>
                            </thead>
                            <tbody id="income-body">
                                <tr><td colspan="4" class="text-center py-3">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- OVERDUE PAYMENTS -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-danger text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i> Overdue Payments
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tenant</th>
                                    <th>Phone</th>
                                    <th>Unit</th>
                                    <th>Balance Due</th>
                                </tr>
                            </thead>
                            <tbody id="overdue-body">
                                <tr><td colspan="4" class="text-center py-3">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MAINTENANCE REPORT -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-tools me-2"></i> Maintenance by Property
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Property</th>
                                    <th>Total</th>
                                    <th>Pending</th>
                                    <th>In Progress</th>
                                    <th>Resolved</th>
                                </tr>
                            </thead>
                            <tbody id="maintenance-body">
                                <tr><td colspan="5" class="text-center py-3">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="../js/app.js"></script>
<script>
    document.getElementById('current-date').textContent = new Date().toDateString();

    // Set current month
    const now = new Date();
    document.getElementById('report-month').value = now.getMonth() + 1;
    document.getElementById('report-year').value  = now.getFullYear();

    // Load all reports
    loadOccupancy();
    loadIncomeReport();
    loadOverdue();
    loadMaintenance();
    loadSummaryCards();

    async function loadSummaryCards() {
        // Properties count
        const props = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_properties');
        if (props.success) document.getElementById('total-properties').textContent = props.data.length;

        // Occupancy rate
        const units = await fetchAPI('/rental_v2/modules/properties/property.php?action=get_units');
        if (units.success) {
            const total    = units.data.length;
            const occupied = units.data.filter(u => u.status === 'Occupied').length;
            const rate     = total > 0 ? Math.round((occupied / total) * 100) : 0;
            document.getElementById('occupancy-rate').textContent = rate + '%';
        }

        // Overdue count
        const overdue = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_overdue');
        if (overdue.success) document.getElementById('overdue-count').textContent = overdue.data.length;

        // Monthly income
        const month = now.getMonth() + 1;
        const year  = now.getFullYear();
        const income = await fetchAPI(`/rental_v2/modules/payments/payment.php?action=monthly_report&month=${month}&year=${year}`);
        if (income.success && income.data.summary.grand_total) {
            document.getElementById('monthly-income').textContent = 'KES ' + parseFloat(income.data.summary.grand_total).toLocaleString();
        } else {
            document.getElementById('monthly-income').textContent = 'KES 0';
        }
    }

    async function loadOccupancy() {
        const res = await fetchAPI('/rental_v2/modules/properties/property.php?action=occupancy_report');
        if (!res.success) return;
        const tbody = document.getElementById('occupancy-body');
        if (res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No data found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(p => `
            <tr>
                <td><strong>${p.property_name}</strong><br><small class="text-muted">${p.location}</small></td>
                <td>${p.total_units}</td>
                <td><span class="badge bg-success">${p.occupied || 0}</span></td>
                <td><span class="badge bg-warning text-dark">${p.vacant || 0}</span></td>
                <td>
                    <div class="progress" style="height:16px; min-width:70px">
                        <div class="progress-bar bg-success" style="width:${p.occupancy_rate}%">${p.occupancy_rate}%</div>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    async function loadIncomeReport() {
        const month = document.getElementById('report-month').value;
        const year  = document.getElementById('report-year').value;
        const res   = await fetchAPI(`/rental_v2/modules/payments/payment.php?action=monthly_report&month=${month}&year=${year}`);
        const tbody = document.getElementById('income-body');
        if (!res.success || res.data.by_property.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No income data for this period.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.by_property.map(p => `
            <tr>
                <td><strong>${p.property_name}</strong></td>
                <td>${formatKES(p.total_expected)}</td>
                <td class="text-success"><strong>${formatKES(p.total_collected)}</strong></td>
                <td class="${parseFloat(p.outstanding) > 0 ? 'text-danger' : 'text-success'}">${formatKES(p.outstanding)}</td>
            </tr>
        `).join('') + `
            <tr class="table-light fw-bold">
                <td>TOTAL</td>
                <td>--</td>
                <td class="text-success">${formatKES(res.data.summary.grand_total)}</td>
                <td>--</td>
            </tr>`;
    }

    async function loadOverdue() {
        const res = await fetchAPI('/rental_v2/modules/payments/payment.php?action=get_overdue');
        const tbody = document.getElementById('overdue-body');
        if (!res.success || res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-success py-3"><i class="fas fa-check-circle me-1"></i>No overdue payments!</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(o => `
            <tr class="table-danger">
                <td><strong>${o.tenant_name}</strong></td>
                <td>${o.phone}</td>
                <td>${o.unit_number} — ${o.property_name}</td>
                <td><span class="badge bg-danger">${formatKES(o.balance_due)}</span></td>
            </tr>
        `).join('');
    }

    async function loadMaintenance() {
        const res = await fetchAPI('/rental_v2/modules/maintenance/maintenance.php?action=by_property');
        const tbody = document.getElementById('maintenance-body');
        if (!res.success || res.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No maintenance data.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(p => `
            <tr>
                <td><strong>${p.property_name}</strong></td>
                <td>${p.total}</td>
                <td><span class="badge bg-warning text-dark">${p.pending || 0}</span></td>
                <td><span class="badge bg-info">${p.in_progress || 0}</span></td>
                <td><span class="badge bg-success">${p.resolved || 0}</span></td>
            </tr>
        `).join('');
    }
</script>
</body>
</html>
