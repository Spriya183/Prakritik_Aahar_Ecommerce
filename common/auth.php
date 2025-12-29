<?php
// common/auth.php
require_once __DIR__ . '/session.php';

function is_logged_in() {
    return isset($_SESSION['user']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: /user/views/login.php');
        exit;
    }
}

function require_admin() {
    if (!is_admin()) {
        header('Location: /admin/views/login.php');
        exit;
    }
}

function login($user) {
    $_SESSION['user'] = $user;
}

function logout() {
    unset($_SESSION['user']);
    session_destroy();
} 