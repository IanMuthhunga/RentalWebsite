<?php
// ============================================================
// Tenant Management Module
// Handles: Add, View, Update, Delete Tenants
// ============================================================

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$conn = getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── GET ALL TENANTS ──────────────────────────────────────
    case 'get_all':
        $sql = "SELECT t.*, 
                    l.lease_id, l.status AS lease_status,
                    u.unit_number, p.property_name
                FROM tenant t
                LEFT JOIN lease l ON t.tenant_id = l.tenant_id AND l.status = 'Active'
                LEFT JOIN unit u ON l.unit_id = u.unit_id
                LEFT JOIN property p ON u.property_id = p.property_id
                ORDER BY t.full_name ASC";
        $result = $conn->query($sql);
        $tenants = [];
        while ($row = $result->fetch_assoc()) {
            $tenants[] = $row;
        }
        sendResponse(true, 'Tenants retrieved successfully.', $tenants);
        break;

    // ── GET SINGLE TENANT ────────────────────────────────────
    case 'get_one':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) sendResponse(false, 'Tenant ID is required.');

        $sql = "SELECT t.*, 
                    l.lease_id, l.start_date, l.end_date, l.monthly_rent, l.status AS lease_status,
                    u.unit_number, u.unit_type, p.property_name
                FROM tenant t
                LEFT JOIN lease l ON t.tenant_id = l.tenant_id AND l.status = 'Active'
                LEFT JOIN unit u ON l.unit_id = u.unit_id
                LEFT JOIN property p ON u.property_id = p.property_id
                WHERE t.tenant_id = $id";
        $result = $conn->query($sql);
        if ($result->num_rows === 0) sendResponse(false, 'Tenant not found.');
        sendResponse(true, 'Tenant retrieved.', $result->fetch_assoc());
        break;

    // ── ADD TENANT ───────────────────────────────────────────
    case 'add':
        $error = validateRequired(['full_name', 'phone'], $_POST);
        if ($error) sendResponse(false, $error);

        $full_name   = sanitize($conn, $_POST['full_name']);
        $email       = sanitize($conn, $_POST['email'] ?? '');
        $phone       = sanitize($conn, $_POST['phone']);
        $national_id = sanitize($conn, $_POST['national_id'] ?? '');
        $dob         = sanitize($conn, $_POST['date_of_birth'] ?? '');

        $dob_val = $dob ? "'$dob'" : 'NULL';
        $sql = "INSERT INTO tenant (full_name, email, phone, national_id, date_of_birth)
                VALUES ('$full_name', '$email', '$phone', '$national_id', $dob_val)";

        if ($conn->query($sql)) {
            sendResponse(true, 'Tenant added successfully.', ['tenant_id' => $conn->insert_id]);
        } else {
            sendResponse(false, 'Failed to add tenant: ' . $conn->error);
        }
        break;

    // ── UPDATE TENANT ────────────────────────────────────────
    case 'update':
        $id = intval($_POST['tenant_id'] ?? 0);
        if (!$id) sendResponse(false, 'Tenant ID is required.');

        $full_name   = sanitize($conn, $_POST['full_name'] ?? '');
        $email       = sanitize($conn, $_POST['email'] ?? '');
        $phone       = sanitize($conn, $_POST['phone'] ?? '');
        $national_id = sanitize($conn, $_POST['national_id'] ?? '');

        $sql = "UPDATE tenant SET 
                    full_name='$full_name', email='$email', 
                    phone='$phone', national_id='$national_id'
                WHERE tenant_id=$id";

        if ($conn->query($sql)) {
            sendResponse(true, 'Tenant updated successfully.');
        } else {
            sendResponse(false, 'Failed to update tenant: ' . $conn->error);
        }
        break;

    // ── DELETE TENANT ────────────────────────────────────────
    case 'delete':
        $id = intval($_POST['tenant_id'] ?? 0);
        if (!$id) sendResponse(false, 'Tenant ID is required.');

        // Check for active leases first
        $check = $conn->query("SELECT lease_id FROM lease WHERE tenant_id=$id AND status='Active'");
        if ($check->num_rows > 0) {
            sendResponse(false, 'Cannot delete tenant with an active lease. Terminate the lease first.');
        }

        if ($conn->query("DELETE FROM tenant WHERE tenant_id=$id")) {
            sendResponse(true, 'Tenant deleted successfully.');
        } else {
            sendResponse(false, 'Failed to delete tenant: ' . $conn->error);
        }
        break;

    // ── SEARCH TENANTS ───────────────────────────────────────
    case 'search':
        $keyword = sanitize($conn, $_GET['q'] ?? '');
        $sql = "SELECT t.*, u.unit_number, p.property_name
                FROM tenant t
                LEFT JOIN lease l ON t.tenant_id = l.tenant_id AND l.status = 'Active'
                LEFT JOIN unit u ON l.unit_id = u.unit_id
                LEFT JOIN property p ON u.property_id = p.property_id
                WHERE t.full_name LIKE '%$keyword%' 
                   OR t.email LIKE '%$keyword%' 
                   OR t.phone LIKE '%$keyword%'
                   OR t.national_id LIKE '%$keyword%'";
        $result = $conn->query($sql);
        $tenants = [];
        while ($row = $result->fetch_assoc()) $tenants[] = $row;
        sendResponse(true, count($tenants) . ' tenant(s) found.', $tenants);
        break;

    default:
        sendResponse(false, 'Invalid action.');
}

$conn->close();
?>
