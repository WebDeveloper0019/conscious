<?php
require_once __DIR__ . '/../../../../api/lib/helpers.php';
require_once __DIR__ . '/../../../../api/lib/guest-checkout.php';
$returnTo=safe_return_path((string)($_GET['return_to']??''));
if (current_auth_session(false)) {
    header('Location: '.$returnTo);
    exit;
}
$pageTitle = 'My Account sign in';
$authPage = 'login';
require __DIR__ . '/../layouts/auth-head-v2.php';
require __DIR__ . '/../pages/auth-login.php';
require __DIR__ . '/../layouts/auth-foot-v2.php';
