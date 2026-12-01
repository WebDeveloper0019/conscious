<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/payment.php';
require_once __DIR__.'/../lib/razorpay.php';
require_once __DIR__.'/../lib/guest-checkout.php';
send_cors_headers();
if (APP_ENV !== 'local' || razorpay_is_configured()) json_response(404,['success'=>false,'message'=>'Not found.']);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$identity = checkout_request_identity(false);
require_checkout_write_access($identity);
$attemptId = trim((string)(get_json_body()['payment_attempt_id'] ?? ''));
if ($attemptId === '') json_response(422,['success'=>false,'message'=>'Payment attempt is required.']);
$db = get_db();
$db->beginTransaction();
try {
    $attempt = payment_attempt_owner($attemptId,true);
    if ($attempt['provider']==='online' && $attempt['status']==='paid' && $attempt['order_payment_status']==='paid') {
        $db->commit();
        $account = guest_order_browser_session($attempt);
        json_response(200,['success'=>true,'message'=>'This local demo payment was already confirmed.','order_id'=>(int)$attempt['order_id'],'order_number'=>$attempt['order_number'],'account'=>$account,'csrf_token'=>$account['csrf_token']??null]);
    }
    if ($attempt['provider']!=='online' || $attempt['provider_order_id']!=='mock_'.$attemptId || $attempt['status']!=='created' || $attempt['order_payment_status']!=='pending' || $attempt['order_status']!=='payment_pending') json_response(409,['success'=>false,'message'=>'This order is not awaiting a local demo payment.']);
    if (strtotime((string)$attempt['expires_at']) <= time()) json_response(409,['success'=>false,'message'=>'Payment reservation expired. Place a new order.']);
    $reference = 'local_demo_'.bin2hex(random_bytes(12));
    $accountResult = confirm_online_order((int)$attempt['order_id'],$reference);
    audit_event('payment.local_demo_confirmed','order',(string)$attempt['order_id'],['payment_attempt_id'=>$attemptId]);
    $db->commit();
    $emailSent = deliver_guest_order_account_message($accountResult);
    $refreshed = payment_attempt_owner($attemptId,false);
    $account = guest_order_browser_session($refreshed);
    if ($account) {
        $account['email_sent']=$emailSent;
        if (($accountResult['kind'] ?? '') === 'activation') $account['activation_url']=$accountResult['activation_url'];
    }
    json_response(200,['success'=>true,'message'=>'Local demo payment simulated; no money was charged.','order_id'=>(int)$attempt['order_id'],'order_number'=>$attempt['order_number'],'account'=>$account,'csrf_token'=>$account['csrf_token']??null]);
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
