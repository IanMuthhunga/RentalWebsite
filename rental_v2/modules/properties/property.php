<?php
// ============================================================
// Property Management Module
// Handles: Properties, Units, Leases
// ============================================================

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$conn = getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── GET ALL PROPERTIES ───────────────────────────────────
    case 'get_properties':
        $sql = "SELECT p.*, l.full_name AS landlord_name,
                    COUNT(u.unit_id) AS total_units,
                    SUM(CASE WHEN u.status='Occupied' THEN 1 ELSE 0 END) AS occupied,
                    SUM(CASE WHEN u.status='Vacant' THEN 1 ELSE 0 END) AS vacant
                FROM property p
                JOIN landlord l ON p.landlord_id = l.landlord_id
                LEFT JOIN unit u ON p.property_id = u.property_id
                GROUP BY p.property_id
                ORDER BY p.property_name ASC";
        $result = $conn->query($sql);
        $properties = [];
        while ($row = $result->fetch_assoc()) $properties[] = $row;
        sendResponse(true, 'Properties retrieved.', $properties);
        break;

    // ── ADD PROPERTY ─────────────────────────────────────────
    case 'add_property':
        $error = validateRequired(['landlord_id', 'property_name', 'location'], $_POST);
        if ($error) sendResponse(false, $error);

        $landlord_id   = intval($_POST['landlord_id']);
        $property_name = sanitize($conn, $_POST['property_name']);
        $location      = sanitize($conn, $_POST['location']);
        $type          = sanitize($conn, $_POST['property_type'] ?? 'Residential');
        $total_units   = intval($_POST['total_units'] ?? 1);

        $sql = "INSERT INTO property (landlord_id, property_name, location, property_type, total_units)
                VALUES ($landlord_id, '$property_name', '$location', '$type', $total_units)";

        if ($conn->query($sql)) {
            sendResponse(true, 'Property added successfully.', ['property_id' => $conn->insert_id]);
        } else {
            sendResponse(false, 'Failed to add property: ' . $conn->error);
        }
        break;

    // ── UPDATE PROPERTY ──────────────────────────────────────
    case 'update_property':
        $id = intval($_POST['property_id'] ?? 0);
        if (!$id) sendResponse(false, 'Property ID required.');

        $property_name = sanitize($conn, $_POST['property_name'] ?? '');
        $location      = sanitize($conn, $_POST['location'] ?? '');
        $type          = sanitize($conn, $_POST['property_type'] ?? 'Residential');
        $total_units   = intval($_POST['total_units'] ?? 1);

        $sql = "UPDATE property SET 
                    property_name='$property_name', location='$location',
                    property_type='$type', total_units=$total_units
                WHERE property_id=$id";

        if ($conn->query($sql)) {
            sendResponse(true, 'Property updated successfully.');
        } else {
            sendResponse(false, 'Failed to update: ' . $conn->error);
        }
        break;

    // ── DELETE PROPERTY ──────────────────────────────────────
    case 'delete_property':
        $id = intval($_POST['property_id'] ?? 0);
        if (!$id) sendResponse(false, 'Property ID required.');

        $check = $conn->query("SELECT unit_id FROM unit WHERE property_id=$id");
        if ($check->num_rows > 0) {
            sendResponse(false, 'Cannot delete property with existing units. Remove units first.');
        }

        if ($conn->query("DELETE FROM property WHERE property_id=$id")) {
            sendResponse(true, 'Property deleted successfully.');
        } else {
            sendResponse(false, 'Failed to delete: ' . $conn->error);
        }
        break;

    // ── GET ALL UNITS ────────────────────────────────────────
    case 'get_units':
        $property_id = intval($_GET['property_id'] ?? 0);
        $where = $property_id ? "WHERE u.property_id=$property_id" : '';
        $sql = "SELECT u.*, p.property_name,
                    t.full_name AS tenant_name, l.lease_id, l.status AS lease_status
                FROM unit u
                JOIN property p ON u.property_id = p.property_id
                LEFT JOIN lease l ON u.unit_id = l.unit_id AND l.status = 'Active'
                LEFT JOIN tenant t ON l.tenant_id = t.tenant_id
                $where
                ORDER BY p.property_name, u.unit_number";
        $result = $conn->query($sql);
        $units = [];
        while ($row = $result->fetch_assoc()) $units[] = $row;
        sendResponse(true, 'Units retrieved.', $units);
        break;

    // ── ADD UNIT ─────────────────────────────────────────────
    case 'add_unit':
        $error = validateRequired(['property_id', 'unit_number', 'unit_type', 'rent_amount'], $_POST);
        if ($error) sendResponse(false, $error);

        $property_id = intval($_POST['property_id']);
        $unit_number = sanitize($conn, $_POST['unit_number']);
        $unit_type   = sanitize($conn, $_POST['unit_type']);
        $bedrooms    = intval($_POST['bedrooms'] ?? 0);
        $rent_amount = floatval($_POST['rent_amount']);

        $sql = "INSERT INTO unit (property_id, unit_number, unit_type, bedrooms, rent_amount, status)
                VALUES ($property_id, '$unit_number', '$unit_type', $bedrooms, $rent_amount, 'Vacant')";

        if ($conn->query($sql)) {
            sendResponse(true, 'Unit added successfully.', ['unit_id' => $conn->insert_id]);
        } else {
            sendResponse(false, 'Failed to add unit: ' . $conn->error);
        }
        break;

    // ── UPDATE UNIT STATUS ───────────────────────────────────
    case 'update_unit_status':
        $id     = intval($_POST['unit_id'] ?? 0);
        $status = sanitize($conn, $_POST['status'] ?? '');
        if (!$id || !$status) sendResponse(false, 'Unit ID and status are required.');

        if ($conn->query("UPDATE unit SET status='$status' WHERE unit_id=$id")) {
            sendResponse(true, 'Unit status updated.');
        } else {
            sendResponse(false, 'Failed to update unit: ' . $conn->error);
        }
        break;

    // ── CREATE LEASE ─────────────────────────────────────────
    case 'create_lease':
        $error = validateRequired(['unit_id', 'tenant_id', 'start_date', 'monthly_rent'], $_POST);
        if ($error) sendResponse(false, $error);

        $unit_id     = intval($_POST['unit_id']);
        $tenant_id   = intval($_POST['tenant_id']);
        $start_date  = sanitize($conn, $_POST['start_date']);
        $end_date    = sanitize($conn, $_POST['end_date'] ?? '');
        $monthly_rent = floatval($_POST['monthly_rent']);

        // Check unit is vacant
        $check = $conn->query("SELECT status FROM unit WHERE unit_id=$unit_id");
        $unit  = $check->fetch_assoc();
        if ($unit['status'] !== 'Vacant') {
            sendResponse(false, 'Unit is not vacant. Cannot create lease.');
        }

        $end_val = $end_date ? "'$end_date'" : 'NULL';
        $sql = "INSERT INTO lease (unit_id, tenant_id, start_date, end_date, monthly_rent, status)
                VALUES ($unit_id, $tenant_id, '$start_date', $end_val, $monthly_rent, 'Active')";

        if ($conn->query($sql)) {
            $lease_id = $conn->insert_id;
            // Mark unit as occupied
            $conn->query("UPDATE unit SET status='Occupied' WHERE unit_id=$unit_id");
            sendResponse(true, 'Lease created successfully.', ['lease_id' => $lease_id]);
        } else {
            sendResponse(false, 'Failed to create lease: ' . $conn->error);
        }
        break;

    // ── TERMINATE LEASE ──────────────────────────────────────
    case 'terminate_lease':
        $lease_id = intval($_POST['lease_id'] ?? 0);
        if (!$lease_id) sendResponse(false, 'Lease ID required.');

        $lease = $conn->query("SELECT unit_id FROM lease WHERE lease_id=$lease_id")->fetch_assoc();
        if (!$lease) sendResponse(false, 'Lease not found.');

        $conn->query("UPDATE lease SET status='Terminated' WHERE lease_id=$lease_id");
        $conn->query("UPDATE unit SET status='Vacant' WHERE unit_id={$lease['unit_id']}");
        sendResponse(true, 'Lease terminated. Unit is now vacant.');
        break;

    // ── GET LANDLORDS ────────────────────────────────────────
    case 'get_landlords':
        $result = $conn->query("SELECT * FROM landlord ORDER BY full_name ASC");
        $landlords = [];
        while ($row = $result->fetch_assoc()) $landlords[] = $row;
        sendResponse(true, 'Landlords retrieved.', $landlords);
        break;

    // ── ADD LANDLORD ─────────────────────────────────────────
    case 'add_landlord':
        $error = validateRequired(['full_name', 'email', 'phone'], $_POST);
        if ($error) sendResponse(false, $error);

        $full_name = sanitize($conn, $_POST['full_name']);
        $email     = sanitize($conn, $_POST['email']);
        $phone     = sanitize($conn, $_POST['phone']);
        $address   = sanitize($conn, $_POST['address'] ?? '');

        $sql = "INSERT INTO landlord (full_name, email, phone, address)
                VALUES ('$full_name', '$email', '$phone', '$address')";

        if ($conn->query($sql)) {
            sendResponse(true, 'Landlord added successfully.', ['landlord_id' => $conn->insert_id]);
        } else {
            sendResponse(false, 'Failed to add landlord: ' . $conn->error);
        }
        break;

    // ── OCCUPANCY REPORT ─────────────────────────────────────
    case 'occupancy_report':
        $sql = "SELECT p.property_name, p.location,
                    COUNT(u.unit_id) AS total_units,
                    SUM(CASE WHEN u.status='Occupied' THEN 1 ELSE 0 END) AS occupied,
                    SUM(CASE WHEN u.status='Vacant' THEN 1 ELSE 0 END) AS vacant,
                    SUM(CASE WHEN u.status='Under Maintenance' THEN 1 ELSE 0 END) AS under_maintenance,
                    ROUND(SUM(CASE WHEN u.status='Occupied' THEN 1 ELSE 0 END) / COUNT(u.unit_id) * 100, 1) AS occupancy_rate
                FROM property p
                LEFT JOIN unit u ON p.property_id = u.property_id
                GROUP BY p.property_id
                ORDER BY occupancy_rate DESC";
        $result = $conn->query($sql);
        $report = [];
        while ($row = $result->fetch_assoc()) $report[] = $row;
        sendResponse(true, 'Occupancy report generated.', $report);
        break;

    default:
        sendResponse(false, 'Invalid action.');
}

$conn->close();
?>
