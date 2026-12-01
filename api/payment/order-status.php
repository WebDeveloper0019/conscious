<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/guest-checkout.php';
send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$attemptId = trim((string)($_GET['payment_attempt_id'] ?? ''));
if ($attemptId === '') json_response(422,['success'=>false,'message'=>'Payment attempt is required.']);
$row = payment_attempt_owner($attemptId,false);
$account = $row['order_payment_status']==='paid' ? guest_order_browser_session($row) : null;
json_response(200,[
    'success'=>true,
    'order_id'=>(int)$row['order_id'],
    'order_number'=>$row['order_number'],
    'order_status'=>$row['order_status'],
    'payment_status'=>$row['order_payment_status'],
    'attempt_status'=>$row['status'],
    'local_demo'=>APP_ENV==='local' && str_starts_with((string)($row['provider_order_id'] ?? ''),'mock_'),
    'reservation_expired'=>strtotime((string)$row['expires_at']) <= time(),
    'account'=>$account,
    'csrf_token'=>$account['csrf_token']??null,
]);
