<?php
// ============================================================
// Rent Payment Tracking Module
// Handles: Record payments, view history, overdue tracking
// ============================================================

require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$conn = getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── RECORD PAYMENT ───────────────────────────────────────
    case 'record_payment':
        $error = validateRequired(['lease_id', 'amount_paid', 'payment_date', 'payment_method'], $_POST);
        if ($error) sendResponse(false, $error);

        $lease_id       = intval($_POST['lease_id']);
        $amount_paid    = floatval($_POST['amount_paid']);
        $payment_date   = sanitize($conn, $_POST['payment_date']);
        $payment_method = sanitize($conn, $_POST['payment_method']);
        $reference_no   = sanitize($conn, $_POST['reference_no'] ?? '');

        // Get lease monthly rent
        $lease = $conn->query("SELECT monthly_rent FROM lease WHERE lease_id=$lease_id AND status='Active'")->fetch_assoc();
        if (!$lease) sendResponse(false, 'Active lease not found.');

        $monthly_rent = floatval($lease['monthly_rent']);
        if ($amount_paid >= $monthly_rent) {
            $status = 'Paid';
        } elseif ($amount_paid > 0) {
            $status = 'Partial';
        } else {
            sendResponse(false, 'Amount paid must be greater than zero.');
        }

        $ref_val = $reference_no ? "'$reference_no'" : 'NULL';
        $sql = "INSERT INTO payment (lease_id, amount_paid, payment_date, payment_method, status, reference_no)
                VALUES ($lease_id, $amount_paid, '$payment_date', '$payment_method', '$status', $ref_val)";

        if ($conn->query($sql)) {
            sendResponse(true, "Payment recorded as '$status'.", [
                'payment_id' => $conn->insert_id,
                'status'     => $status,
                'balance'    => $amount_paid < $monthly_rent ? $monthly_rent - $amount_paid : 0,
            ]);
        } else {
            sendResponse(false, 'Failed to record payment: ' . $conn->error);
        }
        break;

    // ── GET PAYMENT HISTORY ──────────────────────────────────
    case 'get_history':
        $lease_id = intval($_GET['lease_id'] ?? 0);
        $where = $lease_id ? "WHERE pay.lease_id=$lease_id" : '';

        $sql = "SELECT pay.*, t.full_name AS tenant_name, u.unit_number, p.property_name
                FROM payment pay
                JOIN lease l ON pay.lease_id = l.lease_id
                JOIN tenant t ON l.tenant_id = t.tenant_id
                JOIN unit u ON l.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                $where
                ORDER BY pay.payment_date DESC";
        $result = $conn->query($sql);
        $payments = [];
        while ($row = $result->fetch_assoc()) $payments[] = $row;
        sendResponse(true, 'Payment history retrieved.', $payments);
        break;

    // ── GET OVERDUE PAYMENTS ─────────────────────────────────
    case 'get_overdue':
        $sql = "SELECT t.full_name AS tenant_name, t.phone, t.email,
                    u.unit_number, p.property_name,
                    l.lease_id, l.monthly_rent,
                    COALESCE(SUM(pay.amount_paid), 0) AS total_paid_this_month,
                    l.monthly_rent - COALESCE(SUM(pay.amount_paid), 0) AS balance_due,
                    DATEDIFF(CURDATE(), DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS days_overdue
                FROM lease l
                JOIN tenant t ON l.tenant_id = t.tenant_id
                JOIN unit u ON l.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                LEFT JOIN payment pay ON l.lease_id = pay.lease_id
                    AND MONTH(pay.payment_date) = MONTH(CURDATE())
                    AND YEAR(pay.payment_date) = YEAR(CURDATE())
                WHERE l.status = 'Active'
                GROUP BY l.lease_id
                HAVING total_paid_this_month < l.monthly_rent
                ORDER BY balance_due DESC";
        $result = $conn->query($sql);
        $overdue = [];
        while ($row = $result->fetch_assoc()) $overdue[] = $row;
        sendResponse(true, count($overdue) . ' overdue lease(s) found.', $overdue);
        break;

    // ── MONTHLY INCOME REPORT ────────────────────────────────
    case 'monthly_report':
        $month = intval($_GET['month'] ?? date('n'));
        $year  = intval($_GET['year']  ?? date('Y'));

        $sql = "SELECT p.property_name,
                    SUM(pay.amount_paid) AS total_collected,
                    SUM(l.monthly_rent)  AS total_expected,
                    SUM(l.monthly_rent) - SUM(pay.amount_paid) AS outstanding,
                    COUNT(DISTINCT pay.payment_id) AS payment_count
                FROM payment pay
                JOIN lease l ON pay.lease_id = l.lease_id
                JOIN unit u ON l.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                WHERE MONTH(pay.payment_date) = $month
                  AND YEAR(pay.payment_date)  = $year
                GROUP BY p.property_id
                ORDER BY total_collected DESC";
        $result = $conn->query($sql);
        $report = [];
        while ($row = $result->fetch_assoc()) $report[] = $row;

        // Total summary
        $total_sql = "SELECT 
                        SUM(pay.amount_paid) AS grand_total,
                        COUNT(DISTINCT pay.payment_id) AS total_payments
                      FROM payment pay
                      WHERE MONTH(pay.payment_date) = $month
                        AND YEAR(pay.payment_date) = $year";
        $total = $conn->query($total_sql)->fetch_assoc();

        sendResponse(true, "Monthly report for $month/$year.", [
            'by_property' => $report,
            'summary'     => $total,
            'month'       => $month,
            'year'        => $year,
        ]);
        break;

    // ── GET ACTIVE LEASES ────────────────────────────────────
    case 'get_active_leases':
        $sql = "SELECT l.lease_id, l.monthly_rent, l.start_date, l.end_date,
                    t.full_name AS tenant_name, t.phone,
                    u.unit_number, p.property_name
                FROM lease l
                JOIN tenant t ON l.tenant_id = t.tenant_id
                JOIN unit u ON l.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                WHERE l.status = 'Active'
                ORDER BY t.full_name ASC";
        $result = $conn->query($sql);
        $leases = [];
        while ($row = $result->fetch_assoc()) $leases[] = $row;
        sendResponse(true, 'Active leases retrieved.', $leases);
        break;

    // ── PAYMENT SUMMARY PER TENANT ───────────────────────────
    case 'tenant_payment_summary':
        $tenant_id = intval($_GET['tenant_id'] ?? 0);
        if (!$tenant_id) sendResponse(false, 'Tenant ID required.');

        $sql = "SELECT pay.payment_id, pay.amount_paid, pay.payment_date,
                    pay.payment_method, pay.status, pay.reference_no,
                    u.unit_number, p.property_name
                FROM payment pay
                JOIN lease l ON pay.lease_id = l.lease_id
                JOIN unit u ON l.unit_id = u.unit_id
                JOIN property p ON u.property_id = p.property_id
                WHERE l.tenant_id = $tenant_id
                ORDER BY pay.payment_date DESC";
        $result = $conn->query($sql);
        $payments = [];
        $total = 0;
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
            $total += floatval($row['amount_paid']);
        }
        sendResponse(true, 'Tenant payment summary retrieved.', [
            'payments'    => $payments,
            'total_paid'  => $total,
            'total_count' => count($payments),
        ]);
        break;

    default:
        sendResponse(false, 'Invalid action.');
}

$conn->close();
?>
