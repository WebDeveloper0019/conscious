<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/commerce.php';
require_once __DIR__ . '/../lib/guest-checkout.php';
send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_response(405, ['success'=>false,'message'=>'Method not allowed.']);

$body = get_json_body();
$identifier = strtolower(trim((string)($body['identifier'] ?? $body['email'] ?? '')));
$password = (string)($body['password'] ?? '');
$remember = filter_var($body['remember'] ?? $body['rememberMe'] ?? false, FILTER_VALIDATE_BOOL);
if ($identifier === '' || $password === '') json_response(422, ['success'=>false,'message'=>'Enter your email or mobile number and password.']);

$db = get_db();
$digits = preg_replace('/\D+/', '', $identifier);
$stmt = $db->prepare(str_contains($identifier, '@') ? 'SELECT * FROM users WHERE email=:value LIMIT 1' : 'SELECT * FROM users WHERE mobile=:value LIMIT 1');
$stmt->execute(['value'=>str_contains($identifier, '@') ? $identifier : $digits]);
$user = $stmt->fetch();
$passwordHash = $user ? (string)($user['password_hash'] ?? '') : '';
if (!$user || $passwordHash === '' || !password_verify($password, $passwordHash)) {
    if (rate_limit('login|' . request_ip() . '|' . $identifier, 10, 900)) json_response(429, ['success'=>false,'message'=>'Too many attempts. Try again in 15 minutes.']);
    json_response(401, ['success'=>false,'message'=>'The sign-in details are incorrect.']);
}
if (APP_ENV !== 'local' && preg_match('/^customer\.demo[0-9]{2}@conscious\.test$/', $user['email'])) json_response(403, ['success'=>false,'message'=>'Demo accounts are available only in the local test environment.']);
if (empty($user['email_verified'])) json_response(403, ['success'=>false,'message'=>'Verify your email before signing in.','code'=>'EMAIL_NOT_VERIFIED','email'=>$user['email']]);
if (($user['status'] ?? 'active') !== 'active') json_response(403, ['success'=>false,'message'=>'This customer account is not currently permitted to sign in.','code'=>'CUSTOMER_ACCOUNT_RESTRICTED']);
if (($user['account_status'] ?? 'active') === 'deleted') json_response(403, ['success'=>false,'message'=>'This account has been deleted.','code'=>'ACCOUNT_DELETED']);
if (in_array(($user['account_status'] ?? 'active'), ['deactivated', 'pending_deletion'], true)) {
    $db->prepare('UPDATE users SET account_status="active",deactivated_at=NULL,deletion_requested_at=NULL,deletion_scheduled_for=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$user['id']]);
    $user['account_status']='active';
    $user['deactivated_at']=null;
    $user['deletion_requested_at']=null;
    $user['deletion_scheduled_for']=null;
}

$guestToken=guest_cart_token(false);
$db->beginTransaction();
try {
    if ($guestToken) merge_guest_cart_into_user(guest_cart_hash($guestToken),(string)$user['id']);
    link_guest_orders_after_login((string)$user['id'],(string)$user['email']);
    $db->commit();
    if ($guestToken) clear_guest_cart_cookie();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
$session=create_auth_session('customer',$user['id'],$remember);
get_db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$user['id']]);
audit_event('customer.login','customer',$user['id']);
$csrf=$session['csrf_token'];
json_response(200, ['success'=>true,'message'=>'Signed in successfully.','user'=>public_user($user),'csrf_token'=>$csrf,'redirect'=>'../index.php']);
