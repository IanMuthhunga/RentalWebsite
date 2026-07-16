<?php
session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /rental_v2/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles)) {
        http_response_code(403);
        die('<h3>Access Denied. You do not have permission to view this page.</h3><a href="/rental_v2/index.php">Go Back</a>');
    }
}

function isAdmin()    { return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'; }
function isLandlord() { return isset($_SESSION['role']) && $_SESSION['role'] === 'Landlord'; }
function isTenant()   { return isset($_SESSION['role']) && $_SESSION['role'] === 'Tenant'; }
function currentUser(){ return $_SESSION ?? []; }
?>
