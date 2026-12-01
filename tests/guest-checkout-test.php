<?php
declare(strict_types=1);
require_once __DIR__.'/../api/lib/commerce.php';
require_once __DIR__.'/../api/lib/guest-checkout.php';

function guest_assert(bool $condition,string $message): void { if(!$condition)throw new RuntimeException($message); }

$db=get_db();
guest_assert((bool)$db->query('SHOW COLUMNS FROM carts LIKE "guest_token_hash"')->fetch(),'Guest cart migration is missing.');
guest_assert((bool)$db->query('SHOW COLUMNS FROM orders LIKE "account_resolution"')->fetch(),'Secure guest order migration is missing.');
guest_assert((bool)$db->query('SHOW TABLES LIKE "account_tokens"')->fetch(),'Account token table is missing.');
guest_assert(safe_return_path('https://example.test/checkout')==='/conscious/account','External return URL was accepted.');
guest_assert(safe_return_path('/conscious/checkout')==='/conscious/checkout','Internal checkout return URL was rejected.');
guest_assert(!str_contains((string)file_get_contents(__DIR__.'/../api/user/checkout-quote.php'),'INSERT INTO users'),'Guest account is still created while calculating a quote.');
guest_assert(str_contains((string)file_get_contents(__DIR__.'/../api/lib/payment.php'),'finalize_guest_order_account'),'Verified online payment does not finalize the guest account.');
guest_assert(str_contains((string)file_get_contents(__DIR__.'/../api/user/checkout-place-v2.php'),'$paymentMethod === \'cod\' && $guest'),'COD order success does not finalize the guest account.');
$homeCart=(string)file_get_contents(__DIR__.'/../assets/js/home-maker.js');
guest_assert(!str_contains($homeCart,'api/auth/me.php'),'Homepage add-to-cart still requires a signed-in session.');
guest_assert(str_contains($homeCart,'api/user/cart.php'),'Homepage add-to-cart is not connected to the guest cart endpoint.');
$cartEndpoint=(string)file_get_contents(__DIR__.'/../api/user/cart.php');
guest_assert(!str_contains($cartEndpoint,'Use a customer account to shop.'),'Vendor or creator sessions are still blocked from guest shopping.');
guest_assert(str_contains($cartEndpoint,'require_guest_same_origin'),'Guest cart writes are missing same-origin protection.');

$userId=(string)$db->query('SELECT id FROM users ORDER BY created_at LIMIT 1')->fetchColumn();
if($userId!==''){
    $db->beginTransaction();
    try{
        $hash=hash('sha256',random_bytes(24));$cartId=uuid_string();
        $db->prepare('INSERT INTO carts (id,user_id,guest_token_hash,status,currency,created_at,updated_at) VALUES (:id,NULL,:hash,"active","INR",UTC_TIMESTAMP(),UTC_TIMESTAMP())')->execute(['id'=>$cartId,'hash'=>$hash]);
        $public=cart_details_for_owner(['user_id'=>null,'guest_token_hash'=>$hash]);
        guest_assert(!isset($public['guest_token_hash'])&&!isset($public['active_guest_token']),'Guest token hash leaked in cart response.');
        merge_guest_cart_into_user($hash,$userId);
        $status=$db->prepare('SELECT status FROM carts WHERE id=:id');$status->execute(['id'=>$cartId]);
        guest_assert($status->fetchColumn()==='merged','Guest cart did not merge into the customer cart.');
    }finally{$db->rollBack();}
}

function guest_test_order(PDO $db,string $email,string $mobile): int {
    $db->prepare('INSERT INTO orders (user_id,guest_token_hash,guest_email,guest_mobile,account_resolution,checkout_quote_id,order_number,status,payment_status,payment_method,currency,subtotal,shipping_amount,discount_amount,tax_amount,total_amount,address_snapshot_json,placed_at,created_at,updated_at) VALUES (NULL,:guest,:email,:mobile,"pending",NULL,:number,"confirmed","paid","online","INR",100,0,0,5,105,:address,UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP())')->execute([
        'guest'=>hash('sha256',random_bytes(24)),'email'=>$email,'mobile'=>$mobile,
        'number'=>'TEST-'.strtoupper(bin2hex(random_bytes(5))),
        'address'=>json_encode(['full_name'=>'Guest Tester','phone'=>$mobile,'pincode'=>'560001','address_line1'=>'1 Test Street','address_line2'=>'','city'=>'Bengaluru','state'=>'Karnataka','landmark'=>'']),
    ]);
    return (int)$db->lastInsertId();
}

$db->beginTransaction();
try {
    $suffix=bin2hex(random_bytes(5));
    $email='guest-'.$suffix.'@example.test';
    $mobile='8'.str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT);
    $orderId=guest_test_order($db,$email,$mobile);
    $result=finalize_guest_order_account($orderId);
    guest_assert(($result['kind']??'')==='activation','New guest order did not create an activation account.');
    $user=$db->prepare('SELECT password_hash,email_verified,account_status FROM users WHERE id=:id');$user->execute(['id'=>$result['user_id']]);$created=$user->fetch();
    guest_assert($created&&$created['password_hash']===null,'Guest account received a password before activation.');
    guest_assert((int)$created['email_verified']===0&&$created['account_status']==='pending_activation','Guest account is not pending secure activation.');
    $token=$db->prepare('SELECT purpose,used_at,expires_at FROM account_tokens WHERE user_id=:user');$token->execute(['user'=>$result['user_id']]);$token=$token->fetch();
    guest_assert($token&&$token['purpose']==='account_activation'&&$token['used_at']===null,'Single-use activation token was not created.');
} finally { $db->rollBack(); }

$existing=$db->query('SELECT id,email,mobile FROM users WHERE email IS NOT NULL AND mobile IS NOT NULL ORDER BY created_at LIMIT 1')->fetch();
if($existing){
    $db->beginTransaction();
    try {
        $orderId=guest_test_order($db,(string)$existing['email'],(string)$existing['mobile']);
        $result=finalize_guest_order_account($orderId);
        guest_assert(($result['kind']??'')==='existing_account','Existing account was not detected after guest order.');
        $order=$db->prepare('SELECT user_id,account_resolution FROM orders WHERE id=:id');$order->execute(['id'=>$orderId]);$order=$order->fetch();
        guest_assert($order['user_id']===null&&$order['account_resolution']==='awaiting_login','Existing account order linked before ownership proof.');
        guest_assert(link_guest_orders_after_login((string)$existing['id'],(string)$existing['email'])===1,'Verified login did not link the guest order.');
    } finally { $db->rollBack(); }
}

echo "Guest checkout regression checks passed.\n";
