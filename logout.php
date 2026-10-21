<?php
/**
 * MODULE 1 - Logout
 * POST + CSRF only, session fully destroyed (data, cookie, ID), logout logged (P5).
 */
require __DIR__ . '/lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
csrf_check();

if (current_user_id() !== null) {
    audit('LOGOUT', current_user_id());
}
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();

header('Location: login.php');
exit;
