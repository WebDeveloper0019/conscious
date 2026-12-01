<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/resend.php';
require_once __DIR__ . '/../lib/guest-checkout.php';

send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$body = get_json_body();
$email = strtolower(trim((string)($body['email'] ?? '')));
$requestedType = trim((string)($body['account_type'] ?? 'auto'));
if (!is_valid_email($email) || !in_array($requestedType, ['auto', 'customer', 'vendor', 'influencer'], true)) {
    json_response(422, ['success' => false, 'message' => 'Enter a valid account email.']);
}
if (rate_limit('password-reset|' . $email . '|' . request_ip(), 5, 3600)) {
    json_response(429, ['success' => false, 'message' => 'Too many reset attempts. Try again later.']);
}

$tables = ['customer' => 'users', 'vendor' => 'vendors', 'influencer' => 'influencers'];
$resetPages = ['customer' => '/account/reset-password', 'vendor' => '/partner/reset-password', 'influencer' => '/creator/reset-password'];
$labels = ['customer' => 'Customer account', 'vendor' => 'Vendor workspace', 'influencer' => 'Creator studio'];
$types = $requestedType === 'auto' ? array_keys($tables) : [$requestedType];
$scriptPath = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$installationPath = preg_replace('~/api/auth/forgot-password\.php$~', '', $scriptPath);
$siteBase = APP_URL !== '' ? APP_URL : request_origin() . ($installationPath !== $scriptPath ? $installationPath : '');
$links = [];
$activationMessages = [];

foreach ($types as $type) {
    $extra = $type === 'customer' ? ',account_status,first_name' : '';
    $statement = get_db()->prepare('SELECT id,email_verified verified'.$extra.' FROM ' . $tables[$type] . ' WHERE email=:email LIMIT 1');
    $statement->execute(['email' => $email]);
    $account = $statement->fetch();
    if (!$account || (!$account['verified'] && $type !== 'customer')) continue;

    if ($type === 'customer' && ($account['account_status'] ?? '') === 'pending_activation') {
        $orderStmt = get_db()->prepare('SELECT id,order_number FROM orders WHERE user_id=:user ORDER BY id DESC LIMIT 1');
        $orderStmt->execute(['user'=>$account['id']]);
        $order = $orderStmt->fetch();
        if ($order) {
            $raw = new_account_token(get_db(),(string)$account['id'],(int)$order['id'],'account_activation',24);
            $activationMessages[] = [
                'email'=>$email,'name'=>(string)($account['first_name'] ?? 'Customer'),'order_number'=>(string)$order['order_number'],
                'url'=>$siteBase.'/account/reset-password?token='.rawurlencode($raw).'&type=customer',
            ];
        }
        continue;
    }

    $raw = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    get_db()->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE principal_type=:type AND principal_id=:owner AND used_at IS NULL')->execute(['type' => $type, 'owner' => $account['id']]);
    get_db()->prepare('INSERT INTO password_reset_tokens (id,principal_type,principal_id,token_hash,created_at,expires_at) VALUES (:id,:type,:owner,:hash,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))')->execute([
        'id' => uuid_string(), 'type' => $type, 'owner' => $account['id'], 'hash' => hash_hmac('sha256', $raw, APP_KEY),
    ]);
    $links[] = ['label' => $labels[$type], 'url' => $siteBase . $resetPages[$type] . '?token=' . rawurlencode($raw) . '&type=' . rawurlencode($type)];
}

if ($links) {
    send_password_reset_email($email, $links);
}
foreach ($activationMessages as $activation) {
    send_checkout_account_activation_email($activation['email'],$activation['name'],$activation['url'],$activation['order_number']);
}

json_response(200, ['success' => true, 'message' => 'If the account exists, a password reset link has been sent.']);
