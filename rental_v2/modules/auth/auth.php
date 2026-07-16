<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/helpers.php';

$conn   = getConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── LOGIN ─────────────────────────────────────────────────
    case 'login':
        $email    = sanitize($conn, $_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) sendResponse(false, 'Email and password are required.');

        $sql    = "SELECT * FROM users WHERE email='$email' AND status='Active' LIMIT 1";
        $result = $conn->query($sql);

        if ($result->num_rows === 0) sendResponse(false, 'Invalid email or password.');

        $user = $result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            sendResponse(false, 'Invalid email or password.');
        }

        // Set session
        $_SESSION['user_id']     = $user['user_id'];
        $_SESSION['full_name']   = $user['full_name'];
        $_SESSION['email']       = $user['email'];
        $_SESSION['role']        = $user['role'];
        $_SESSION['landlord_id'] = $user['landlord_id'];
        $_SESSION['tenant_id']   = $user['tenant_id'];

        sendResponse(true, 'Login successful.', [
            'role'      => $user['role'],
            'full_name' => $user['full_name'],
            'redirect'  => '/rental_v2/index.php',
        ]);
        break;

    // ── LOGOUT ───────────────────────────────────────────────
    case 'logout':
        session_destroy();
        header('Location: /rental_v2/login.php');
        exit;

    // ── REGISTER USER ────────────────────────────────────────
    case 'register':
        $error = validateRequired(['full_name', 'email', 'password', 'role'], $_POST);
        if ($error) sendResponse(false, $error);

        $full_name   = sanitize($conn, $_POST['full_name']);
        $email       = sanitize($conn, $_POST['email']);
        $password    = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role        = sanitize($conn, $_POST['role']);
        $landlord_id = !empty($_POST['landlord_id']) ? intval($_POST['landlord_id']) : 'NULL';
        $tenant_id   = !empty($_POST['tenant_id'])   ? intval($_POST['tenant_id'])   : 'NULL';

        // Check email not taken
        $check = $conn->query("SELECT user_id FROM users WHERE email='$email'");
        if ($check->num_rows > 0) sendResponse(false, 'Email already registered.');

        $sql = "INSERT INTO users (full_name, email, password, role, landlord_id, tenant_id)
                VALUES ('$full_name', '$email', '$password', '$role', $landlord_id, $tenant_id)";

        if ($conn->query($sql)) {
            sendResponse(true, 'User registered successfully.', ['user_id' => $conn->insert_id]);
        } else {
            sendResponse(false, 'Failed to register: ' . $conn->error);
        }
        break;

    // ── GET ALL USERS ─────────────────────────────────────────
    case 'get_users':
        $result = $conn->query("SELECT user_id, full_name, email, role, status, created_at FROM users ORDER BY role, full_name");
        $users  = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        sendResponse(true, 'Users retrieved.', $users);
        break;

    // ── DELETE USER ───────────────────────────────────────────
    case 'delete_user':
        $id = intval($_POST['user_id'] ?? 0);
        if (!$id) sendResponse(false, 'User ID required.');
        if ($conn->query("DELETE FROM users WHERE user_id=$id AND role != 'Admin'")) {
            sendResponse(true, 'User deleted.');
        } else {
            sendResponse(false, 'Failed to delete user.');
        }
        break;

    // ── TOGGLE STATUS ─────────────────────────────────────────
    case 'toggle_status':
        $id = intval($_POST['user_id'] ?? 0);
        if (!$id) sendResponse(false, 'User ID required.');
        $conn->query("UPDATE users SET status = IF(status='Active','Inactive','Active') WHERE user_id=$id");
        sendResponse(true, 'User status updated.');
        break;

    // ── SESSION INFO ──────────────────────────────────────────
    case 'session':
        if (isset($_SESSION['user_id'])) {
            sendResponse(true, 'Session active.', [
                'user_id'   => $_SESSION['user_id'],
                'full_name' => $_SESSION['full_name'],
                'role'      => $_SESSION['role'],
                'email'     => $_SESSION['email'],
            ]);
        } else {
            sendResponse(false, 'Not logged in.');
        }
        break;

    default:
        sendResponse(false, 'Invalid action.');
}
$conn->close();
?>
