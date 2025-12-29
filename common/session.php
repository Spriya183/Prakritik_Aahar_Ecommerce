<?php
// common/session.php
// Start output buffering to prevent headers already sent issues
if (session_status() === PHP_SESSION_NONE) {
    ob_start();
    session_start();
}

function set_flash($key, $message) {
    $_SESSION['flash'][$key] = $message;
}

function get_flash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
} 