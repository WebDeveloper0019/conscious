<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/commerce.php';
require_once __DIR__ . '/../lib/guest-checkout.php';
require_once __DIR__ . '/../lib/customer-otp.php';

send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$body = get_json_body();
$email = strtolower(trim((string)($body['email'] ?? $body['identifier'] ?? '')));
$password = (string)($body['password'] ?? '');
$remember = filter_var($body['remember'] ?? false, FILTER_VALIDATE_BOOL);
$returnTo = safe_return_path(trim((string)($body['return_to'] ?? '')));
if (!is_valid_email($email) || $password === '') {
    json_response(422, ['success' => false, 'message' => 'Enter a valid email address and password.']);
}

$db = get_db();
$definitions = [
    'customer' => ['table' => 'users', 'order' => 1],
    'vendor' => ['table' => 'vendors', 'order' => 2],
    'influencer' => ['table' => 'influencers', 'order' => 3],
];
$matches = [];
foreach ($definitions as $type => $definition) {
    $query = $db->prepare('SELECT * FROM ' . $definition['table'] . ' WHERE email=:email LIMIT 1');
    $query->execute(['email' => $email]);
    $record = $query->fetch();
    $passwordHash = $record ? (string)($record['password_hash'] ?? '') : '';
    if ($record && $passwordHash !== '' && password_verify($password, $passwordHash)) {
        $matches[] = ['type' => $type, 'record' => $record, 'order' => $definition['order']];
    }
}

// Preserve roughly constant password work when no account exists for an email.
if (!$matches) {
    password_verify($password, '$2y$10$7xFeMS1zVVUscxg6mS7ukurnbUeTOhwpeyvBJa/HLDwnjwxxDoc92');
    if (rate_limit('account-login|' . request_ip() . '|' . $email, 10, 900)) {
        json_response(429, ['success' => false, 'message' => 'Too many attempts. Try again in 15 minutes.']);
    }
    json_response(401, ['success' => false, 'message' => 'The sign-in details are incorrect.']);
}

// Resolve the role only after a password match. Separate role tables remain
// authoritative, and the most recently used workspace wins only when legacy
// data contains identical credentials in more than one role.
usort($matches, static function (array $left, array $right): int {
    $leftSeen = strtotime((string)($left['record']['last_login_at'] ?? '')) ?: 0;
    $rightSeen = strtotime((string)($right['record']['last_login_at'] ?? '')) ?: 0;
    return $rightSeen <=> $leftSeen ?: $right['order'] <=> $left['order'];
});
$match = $matches[0];
$type = $match['type'];
$account = $match['record'];

if (APP_ENV !== 'local' && (($account['verification_status'] ?? '') === 'demo_fixture' || ($type === 'customer' && preg_match('/^customer\.demo[0-9]{2}@conscious\.test$/', $email)))) {
    json_response(403, ['success' => false, 'message' => 'Demo accounts are available only in the local test environment.']);
}
if (empty($account['email_verified'])) {
    if($type==='customer')set_customer_verification_ticket($email);
    json_response(403, ['success' => false, 'message' => 'Verify your email before signing in.', 'code' => 'EMAIL_NOT_VERIFIED', 'email' => $email]);
}

if ($type === 'customer') {
    if (($account['status'] ?? 'active') !== 'active') {
        json_response(403, ['success' => false, 'message' => 'This customer account is not currently permitted to sign in.', 'code' => 'CUSTOMER_ACCOUNT_RESTRICTED']);
    }
    $accountStatus = (string)($account['account_status'] ?? 'active');
    if ($accountStatus === 'deleted') {
        json_response(403, ['success' => false, 'message' => 'This account has been deleted.', 'code' => 'ACCOUNT_DELETED']);
    }
    if (in_array($accountStatus, ['deactivated', 'pending_deletion'], true)) {
        $db->prepare('UPDATE users SET account_status="active",deactivated_at=NULL,deletion_requested_at=NULL,deletion_scheduled_for=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id' => $account['id']]);
    }
} elseif (in_array((string)($account['status'] ?? ''), ['suspended', 'blocked', 'inactive'], true)) {
    json_response(403, ['success' => false, 'message' => 'This account is not currently permitted to sign in.', 'code' => 'ACCOUNT_RESTRICTED']);
}

if($type==='customer'){
    $db->beginTransaction();
    try{
        if($guestToken=guest_cart_token(false)) merge_guest_cart_into_user(guest_cart_hash($guestToken),(string)$account['id']);
        link_guest_orders_after_login((string)$account['id'],$email);
        $db->commit();
        if($guestToken) clear_guest_cart_cookie();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
$session = create_auth_session($type, (string)$account['id'], $remember);
$db->prepare('UPDATE ' . $definitions[$type]['table'] . ' SET last_login_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id' => $account['id']]);
audit_event($type . '.login', $type, (string)$account['id'], ['entry' => 'public_account']);

json_response(200, [
    'success' => true,
    'message' => 'Signed in successfully.',
    'account_type' => $type,
    'csrf_token' => $session['csrf_token'],
    'redirect' => $type === 'customer'
        ? ($returnTo !== '' ? $returnTo : '/conscious/account/dashboard')
        : ($type === 'vendor' ? '/conscious/partner/dashboard' : '/conscious/creator'),
]);
