<?php
function sendResponse($success, $message, $data = null) {
    header('Content-Type: application/json');
    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response);
    exit;
}

function sanitize($conn, $value) {
    return $conn->real_escape_string(trim($value));
}

function validateRequired($fields, $data) {
    foreach ($fields as $field) {
        if (empty($data[$field])) return "Field '$field' is required.";
    }
    return null;
}
?>
