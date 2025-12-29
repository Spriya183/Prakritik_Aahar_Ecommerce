<?php
require_once '../../common/session.php';
// Unset all session variables
$_SESSION = array();
// Destroy the session
if (session_id() != '' || isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}
session_destroy();
// Redirect to login page
header('Location: login.php');
exit; 