<?php
// ============================================================
// Maintenance Request Processing Module
// Handles: Submit, View, Update Status, Resolve requests
// ============================================================

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$conn = getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── SUBMIT REQUEST ───────────────────────────────────────
    case 'submit':
        $error = validateRequired(['unit_id', 'tenant_id', 'description'], $_POST);
        if ($error) sendResponse(false, $error);

        $unit_id     = intval($_POST['unit_id']);
        $tenant_id   = intval($_POST['tenant_id']);
        $description = sanitize($conn, $_POST['description']);
        $priority    = sanitize($conn, $_POST['priority'] ?? 'Medium');
        $today       = date('Y-m-d');

        // Verify tenant is linked to this unit
        $check = $conn->query("SELECT l.lease_id FROM lease l 
                               WHERE l.unit_id=$unit_id AND l.tenant_id=$tenant_id AND l.status='Active'");
        if ($check->num_rows === 0) {
            sendResponse(false, 'Tenant does not have an active lease for this unit.');
        }

        $sql = "INSERT INTO maintenance_request (unit_id, tenant_id, description, priority, status, request_date)
                VALUES ($unit_id, $tenant_id, '$description', '$priority', 'Pending', '$today')";

        if ($conn->query($sql)) {
            sendResponse(true, 'Maintenance request submitted successfully.', [
                'request_id' => $conn->insert_id,
                'status'     => 'Pending',
            ]);
        } else {
            sendResponse(false, 'Failed to submit request: ' . $conn->error);
        }
        break;

    // ── GET ALL REQUESTS ─────────────────────────────────────
    case 'get_all':
        $status   = sanitize($conn, $_GET['status'] ?? '');
        $priority = sanitize($conn, $_GET['priority'] ?? '');
        $where    = "WHERE 1=1";
        if ($status)   $where .= " AND mr.status='$status'";
        if ($priority) $where .= " AND mr.priority='$priority'";

        $sql = "SELECT mr.*, 
                    t.full_name AS tenant_name, t.phone AS tenant_phone,
                    u.unit_number, p.property_name,
                    DATEDIFF(CURDATE(), mr.request_date) AS days_open
                FROM maintenance_request mr
                JOIN tenant t ON mr.tenant_id = t.tenant_id
                JOIN unit u ON mr.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                $where
                ORDER BY 
                    FIELD(mr.priority, 'Urgent','High','Medium','Low'),
                    mr.request_date ASC";
        $result = $conn->query($sql);
        $requests = [];
        while ($row = $result->fetch_assoc()) $requests[] = $row;
        sendResponse(true, count($requests) . ' request(s) found.', $requests);
        break;

    // ── GET SINGLE REQUEST ───────────────────────────────────
    case 'get_one':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) sendResponse(false, 'Request ID required.');

        $sql = "SELECT mr.*,
                    t.full_name AS tenant_name, t.phone, t.email,
                    u.unit_number, u.unit_type, p.property_name
                FROM maintenance_request mr
                JOIN tenant t ON mr.tenant_id = t.tenant_id
                JOIN unit u ON mr.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                WHERE mr.request_id = $id";
        $result = $conn->query($sql);
        if ($result->num_rows === 0) sendResponse(false, 'Request not found.');
        sendResponse(true, 'Request retrieved.', $result->fetch_assoc());
        break;

    // ── UPDATE STATUS ────────────────────────────────────────
    case 'update_status':
        $id     = intval($_POST['request_id'] ?? 0);
        $status = sanitize($conn, $_POST['status'] ?? '');
        if (!$id || !$status) sendResponse(false, 'Request ID and status are required.');

        $allowed = ['Pending', 'In Progress', 'Resolved', 'Rejected'];
        if (!in_array($status, $allowed)) {
            sendResponse(false, 'Invalid status. Allowed: ' . implode(', ', $allowed));
        }

        $resolved_val = 'NULL';
        $unit_status_update = '';

        if ($status === 'Resolved') {
            $resolved_val = "'" . date('Y-m-d') . "'";
            // Get unit_id to update its status back to Occupied
            $req = $conn->query("SELECT unit_id FROM maintenance_request WHERE request_id=$id")->fetch_assoc();
            if ($req) {
                $unit_status_update = "UPDATE unit SET status='Occupied' WHERE unit_id={$req['unit_id']};";
            }
        } elseif ($status === 'In Progress') {
            // Mark unit as Under Maintenance
            $req = $conn->query("SELECT unit_id FROM maintenance_request WHERE request_id=$id")->fetch_assoc();
            if ($req) {
                $unit_status_update = "UPDATE unit SET status='Under Maintenance' WHERE unit_id={$req['unit_id']};";
            }
        }

        $sql = "UPDATE maintenance_request 
                SET status='$status', resolved_date=$resolved_val 
                WHERE request_id=$id";

        if ($conn->query($sql)) {
            if ($unit_status_update) $conn->query($unit_status_update);
            sendResponse(true, "Request status updated to '$status'.");
        } else {
            sendResponse(false, 'Failed to update status: ' . $conn->error);
        }
        break;

    // ── UPDATE PRIORITY ──────────────────────────────────────
    case 'update_priority':
        $id       = intval($_POST['request_id'] ?? 0);
        $priority = sanitize($conn, $_POST['priority'] ?? '');
        if (!$id || !$priority) sendResponse(false, 'Request ID and priority are required.');

        if ($conn->query("UPDATE maintenance_request SET priority='$priority' WHERE request_id=$id")) {
            sendResponse(true, "Priority updated to '$priority'.");
        } else {
            sendResponse(false, 'Failed to update priority: ' . $conn->error);
        }
        break;

    // ── DELETE REQUEST ───────────────────────────────────────
    case 'delete':
        $id = intval($_POST['request_id'] ?? 0);
        if (!$id) sendResponse(false, 'Request ID required.');

        if ($conn->query("DELETE FROM maintenance_request WHERE request_id=$id")) {
            sendResponse(true, 'Request deleted successfully.');
        } else {
            sendResponse(false, 'Failed to delete request: ' . $conn->error);
        }
        break;

    // ── MAINTENANCE SUMMARY REPORT ───────────────────────────
    case 'summary_report':
        $sql = "SELECT 
                    COUNT(*) AS total_requests,
                    SUM(CASE WHEN status='Pending'     THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN status='In Progress' THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN status='Resolved'    THEN 1 ELSE 0 END) AS resolved,
                    SUM(CASE WHEN status='Rejected'    THEN 1 ELSE 0 END) AS rejected,
                    SUM(CASE WHEN priority='Urgent'    THEN 1 ELSE 0 END) AS urgent,
                    SUM(CASE WHEN priority='High'      THEN 1 ELSE 0 END) AS high,
                    AVG(DATEDIFF(COALESCE(resolved_date, CURDATE()), request_date)) AS avg_resolution_days
                FROM maintenance_request";
        $result = $conn->query($sql)->fetch_assoc();
        sendResponse(true, 'Maintenance summary generated.', $result);
        break;

    // ── REQUESTS BY PROPERTY ─────────────────────────────────
    case 'by_property':
        $sql = "SELECT p.property_name,
                    COUNT(mr.request_id) AS total,
                    SUM(CASE WHEN mr.status='Pending'     THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN mr.status='In Progress' THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN mr.status='Resolved'    THEN 1 ELSE 0 END) AS resolved
                FROM maintenance_request mr
                JOIN unit u ON mr.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                GROUP BY p.property_id
                ORDER BY total DESC";
        $result = $conn->query($sql);
        $report = [];
        while ($row = $result->fetch_assoc()) $report[] = $row;
        sendResponse(true, 'Maintenance by property retrieved.', $report);
        break;

    default:
        sendResponse(false, 'Invalid action.');
}

$conn->close();
?>
