<?php
declare(strict_types=1);

require_once __DIR__.'/resend.php';
require_once __DIR__.'/invoice.php';
require_once __DIR__.'/notifications.php';

const GUEST_CART_COOKIE = 'ci_guest_cart';

function guest_cart_hash(string $token): string { return hash_hmac('sha256', $token, APP_KEY); }
function guest_cart_token(bool $create = true): ?string {
    $token = (string)($_COOKIE[GUEST_CART_COOKIE] ?? '');
    if (preg_match('/^[A-Za-z0-9_-]{40,100}$/', $token)) return $token;
    if (!$create) return null;
    $token = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    setcookie(GUEST_CART_COOKIE, $token, ['expires'=>time()+2592000,'path'=>'/','secure'=>secure_cookie(),'httponly'=>true,'samesite'=>'Lax']);
    $_COOKIE[GUEST_CART_COOKIE] = $token;
    return $token;
}
function clear_guest_cart_cookie(): void {
    setcookie(GUEST_CART_COOKIE, '', ['expires'=>time()-3600,'path'=>'/','secure'=>secure_cookie(),'httponly'=>true,'samesite'=>'Lax']);
    unset($_COOKIE[GUEST_CART_COOKIE]);
}
function optional_customer_id(): ?string {
    $session = current_auth_session(false);
    return $session && $session['principal_type'] === 'customer' ? (string)$session['principal_id'] : null;
}
function current_cart_owner(bool $createGuest = true): array {
    $userId = optional_customer_id();
    if ($userId !== null) return ['user_id'=>$userId,'guest_token_hash'=>null];
    $token = guest_cart_token($createGuest);
    if ($token === null) return ['user_id'=>null,'guest_token_hash'=>null];
    return ['user_id'=>null,'guest_token_hash'=>guest_cart_hash($token)];
}
function require_guest_same_origin(): void {
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET','HEAD','OPTIONS'], true)) return;
    $source = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($source === '' || $host === '' || strcasecmp((string)parse_url($source, PHP_URL_HOST), preg_replace('/:\d+$/', '', $host)) !== 0) {
        json_response(403, ['success'=>false,'message'=>'Refresh the page and try again.']);
    }
}
function safe_return_path(string $value, string $fallback='/conscious/account'): string {
    if ($value === '' || !str_starts_with($value, '/conscious/') || str_starts_with($value, '//') || str_contains($value, "\r") || str_contains($value, "\n")) return $fallback;
    return $value;
}

function masked_email(string $email): string {
    [$local,$domain] = array_pad(explode('@',$email,2),2,'');
    if ($domain === '') return 'your registered email';
    return substr($local,0,1).str_repeat('*',max(3,strlen($local)-1)).'@'.$domain;
}

function checkout_request_identity(bool $requireGuest = true): array {
    $session = current_auth_session(false);
    if ($session && $session['principal_type'] === 'customer') {
        return ['user_id'=>(string)$session['principal_id'],'guest_token_hash'=>null,'session'=>$session];
    }
    $token = guest_cart_token($requireGuest);
    return ['user_id'=>null,'guest_token_hash'=>$token ? guest_cart_hash($token) : null,'session'=>null];
}

function require_checkout_write_access(array $identity): void {
    if ($identity['session']) verify_session_csrf();
    else require_guest_same_origin();
}

function payment_attempt_owner(int|string $attemptId, bool $forUpdate = false): array {
    $identity = checkout_request_identity(false);
    if (!$identity['user_id'] && !$identity['guest_token_hash']) {
        json_response(404, ['success'=>false,'message'=>'Payment attempt not found.']);
    }
    $sql = 'SELECT p.*,o.user_id,o.guest_token_hash,o.guest_email,o.account_resolution,o.order_number,'
        .'o.payment_status AS order_payment_status,o.status AS order_status,q.expires_at '
        .'FROM payment_attempts p JOIN orders o ON o.id=p.order_id '
        .'JOIN checkout_quotes q ON q.id=o.checkout_quote_id WHERE p.id=:attempt AND ('
        .'(o.user_id IS NOT NULL AND o.user_id=:owner_user) OR '
        .'(o.guest_token_hash IS NOT NULL AND o.guest_token_hash=:owner_guest)) LIMIT 1'.($forUpdate?' FOR UPDATE':'');
    $stmt = get_db()->prepare($sql);
    $stmt->execute([
        'attempt'=>(string)$attemptId,
        'owner_user'=>$identity['user_id'] ?? '',
        'owner_guest'=>$identity['guest_token_hash'] ?? '',
    ]);
    $row = $stmt->fetch();
    if (!$row) json_response(404, ['success'=>false,'message'=>'Payment attempt not found.']);
    return $row;
}

function guest_order_browser_session(array $attempt): ?array {
    if (current_auth_session(false) || empty($attempt['guest_token_hash'])) return null;
    if (($attempt['account_resolution'] ?? '') === 'activation_pending' && !empty($attempt['user_id'])) {
        $session = create_auth_session('customer',(string)$attempt['user_id'],false);
        clear_guest_cart_cookie();
        return [
            'kind'=>'activation','email'=>(string)$attempt['guest_email'],
            'csrf_token'=>$session['csrf_token'],'message'=>'Your account is ready. Set a password from the secure email we sent you.',
        ];
    }
    if (($attempt['account_resolution'] ?? '') === 'awaiting_login') {
        return [
            'kind'=>'existing_account','email'=>masked_email((string)$attempt['guest_email']),
            'login_url'=>'/conscious/account/login?return_to='.rawurlencode('/conscious/account/orders'),
            'message'=>'This email already has an account. Sign in to securely attach this order.',
        ];
    }
    return null;
}

function new_account_token(PDO $db, ?string $userId, int $orderId, string $purpose, int $hours): string {
    if (!in_array($purpose, ['account_activation','order_link'], true)) {
        throw new InvalidArgumentException('Unsupported account token purpose.');
    }
    if ($userId !== null) {
        $db->prepare('UPDATE account_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=:user AND purpose=:purpose AND used_at IS NULL')
            ->execute(['user'=>$userId,'purpose'=>$purpose]);
    }
    $raw = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $db->prepare('INSERT INTO account_tokens (id,user_id,order_id,purpose,token_hash,expires_at,created_at) VALUES (:id,:user,:order,:purpose,:hash,:expires,UTC_TIMESTAMP())')
        ->execute(['id'=>uuid_string(),'user'=>$userId,'order'=>$orderId,'purpose'=>$purpose,'hash'=>hash_hmac('sha256',$raw,APP_KEY),'expires'=>gmdate('Y-m-d H:i:s',time()+$hours*3600)]);
    return $raw;
}

function finalize_guest_order_account(int $orderId): ?array {
    $db = get_db();
    $stmt = $db->prepare('SELECT * FROM orders WHERE id=:id FOR UPDATE');
    $stmt->execute(['id'=>$orderId]);
    $order = $stmt->fetch();
    if (!$order || $order['user_id'] !== null || empty($order['guest_email'])) return null;
    if (($order['account_resolution'] ?? '') !== 'pending') return null;

    $email = strtolower((string)$order['guest_email']);
    $mobile = (string)$order['guest_mobile'];
    $existing = $db->prepare('SELECT * FROM users WHERE email=:email OR mobile=:mobile LIMIT 1 FOR UPDATE');
    $existing->execute(['email'=>$email,'mobile'=>$mobile]);
    $user = $existing->fetch();
    if ($user) {
        $accountEmail = strtolower((string)$user['email']);
        $db->prepare('UPDATE orders SET guest_email=:email,account_resolution="awaiting_login",updated_at=UTC_TIMESTAMP() WHERE id=:id')
            ->execute(['email'=>$accountEmail,'id'=>$orderId]);
        return [
            'kind'=>'existing_account','email'=>$accountEmail,'order_id'=>$orderId,
            'order_number'=>(string)$order['order_number'],
            'login_url'=>email_base_url().'/account/login?return_to='.rawurlencode('/conscious/account/orders'),
        ];
    }

    $address = json_decode((string)$order['address_snapshot_json'], true) ?: [];
    $fullName = trim((string)($address['full_name'] ?? 'Customer'));
    $parts = preg_split('/\s+/', $fullName, 2) ?: ['Customer'];
    $userId = uuid_string();
    $db->prepare('INSERT INTO users (id,first_name,last_name,email,mobile,password_hash,email_verified,account_status,status,marketing_opt_in,created_at,updated_at) VALUES (:id,:first,:last,:email,:mobile,NULL,0,"pending_activation","active",0,UTC_TIMESTAMP(),UTC_TIMESTAMP())')
        ->execute(['id'=>$userId,'first'=>$parts[0] ?: 'Customer','last'=>$parts[1] ?? '','email'=>$email,'mobile'=>$mobile]);
    $db->prepare('INSERT INTO user_addresses (id,user_id,label,full_name,phone,pincode,address_line1,address_line2,city,state,landmark,is_default,created_at,updated_at) VALUES (:id,:user,"Home",:name,:phone,:pincode,:line1,:line2,:city,:state,:landmark,1,UTC_TIMESTAMP(),UTC_TIMESTAMP())')
        ->execute([
            'id'=>uuid_string(),'user'=>$userId,'name'=>$fullName,'phone'=>$mobile,
            'pincode'=>(string)($address['pincode'] ?? ''),'line1'=>(string)($address['address_line1'] ?? ''),
            'line2'=>(string)($address['address_line2'] ?? ''),'city'=>(string)($address['city'] ?? ''),
            'state'=>(string)($address['state'] ?? ''),'landmark'=>(string)($address['landmark'] ?? ''),
        ]);
    $db->prepare('UPDATE orders SET user_id=:user,account_resolution="activation_pending",updated_at=UTC_TIMESTAMP() WHERE id=:id')
        ->execute(['user'=>$userId,'id'=>$orderId]);
    $token = new_account_token($db,$userId,$orderId,'account_activation',24);
    return [
        'kind'=>'activation','email'=>$email,'name'=>$parts[0] ?: 'Customer','user_id'=>$userId,
        'order_id'=>$orderId,'order_number'=>(string)$order['order_number'],'token'=>$token,
        'activation_url'=>email_base_url().'/account/reset-password?token='.rawurlencode($token).'&type=customer',
    ];
}

function deliver_guest_order_account_message(?array $result): bool {
    if (!$result) return true;
    require_once __DIR__.'/resend.php';
    if ($result['kind'] === 'activation') {
        [$sent,$error] = send_checkout_account_activation_email($result['email'],$result['name'],$result['activation_url'],$result['order_number']);
    } else {
        [$sent,$error] = send_checkout_existing_account_email($result['email'],$result['order_number'],$result['login_url']);
    }
    if (!$sent) error_log('Guest order account email failed for order '.$result['order_number'].': '.$error);
    return $sent;
}

function link_guest_orders_after_login(string $userId, string $email): int {
    $db=get_db();
    $pending=$db->prepare('SELECT id,order_number FROM orders WHERE user_id IS NULL AND guest_email=:email AND account_resolution="awaiting_login" FOR UPDATE');
    $pending->execute(['email'=>strtolower($email)]);
    $orders=$pending->fetchAll();
    if(!$orders)return 0;
    $stmt=$db->prepare('UPDATE orders SET user_id=:user,account_resolution="linked",updated_at=UTC_TIMESTAMP() WHERE user_id IS NULL AND guest_email=:email AND account_resolution="awaiting_login"');
    $stmt->execute(['user'=>$userId,'email'=>strtolower($email)]);
    foreach($orders as $order){
        try{invoice_generate_for_order((int)$order['id']);}catch(Throwable $error){error_log('Invoice generation failed after guest order link '.$order['id'].': '.$error->getMessage());}
        create_notification('customer',$userId,'order_linked','Guest order linked','Order '.$order['order_number'].' is now available in your account.','../orders.php',['order_id'=>(int)$order['id'],'order_number'=>$order['order_number']]);
    }
    return $stmt->rowCount();
}
