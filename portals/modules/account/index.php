<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../api/lib/helpers.php';

// One public Account entry point, routed by the authenticated principal.
// Admin authentication is deliberately not offered by the public login.
$session = current_auth_session(false);
if (!$session) {
    header('Location: /conscious/account/login', true, 302);
    exit;
}

$destinations = [
    'customer' => '/conscious/account/dashboard',
    'vendor' => '/conscious/partner/dashboard',
    'influencer' => '/conscious/creator',
    'admin' => '/conscious/admin',
];
$destination = $destinations[(string)($session['principal_type'] ?? '')] ?? null;
if ($destination === null) {
    clear_auth_cookie();
    header('Location: /conscious/account/login', true, 302);
    exit;
}

header('Cache-Control: no-store, private');
header('Location: ' . $destination, true, 302);
exit;
