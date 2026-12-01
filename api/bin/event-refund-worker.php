<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only.\n"); exit(1); }
require_once __DIR__ . '/../config.php';
restore_error_handler();
restore_exception_handler();
$_SERVER['REQUEST_METHOD'] ??= 'CLI';
$_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
$_SERVER['HTTP_HOST'] ??= 'localhost';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/razorpay.php';
require_once __DIR__ . '/../lib/notifications.php';
require_once __DIR__ . '/../lib/resend.php';

if (!razorpay_is_configured()) { fwrite(STDERR, "Razorpay is not configured; no event refund jobs were claimed.\n"); exit(2); }
$db = get_db();
$processed = 0;

for ($index = 0; $index < 20; $index++) {
    $db->beginTransaction();
    $jobStmt = $db->query(
        'SELECT j.*,r.event_id,r.booking_id,r.user_id,r.amount,r.provider_payment_id,r.status refund_status,b.booking_number,e.title event_title,u.email,u.first_name,u.last_name
         FROM event_refund_jobs j
         JOIN event_booking_refunds r ON r.id=j.refund_id
         JOIN event_bookings b ON b.id=r.booking_id
         JOIN users u ON u.id=r.user_id
         JOIN events e ON e.id=r.event_id
         WHERE j.status IN ("queued","retry") AND j.available_at<=UTC_TIMESTAMP()
           AND r.status="approved" AND r.approved_by IS NOT NULL AND r.approved_at IS NOT NULL
         ORDER BY j.available_at,j.created_at LIMIT 1 FOR UPDATE SKIP LOCKED'
    );
    $job = $jobStmt->fetch();
    if (!$job) { $db->commit(); break; }
    $attempt = (int)$job['attempts'] + 1;
    $db->prepare('UPDATE event_refund_jobs SET status="processing",attempts=:attempt,locked_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=:id')
        ->execute(['attempt' => $attempt, 'id' => $job['id']]);
    $db->prepare('UPDATE event_booking_refunds SET status="processing",updated_at=UTC_TIMESTAMP() WHERE id=:id AND status="approved"')
        ->execute(['id' => $job['refund_id']]);
    $db->commit();

    try {
        $paymentId = trim((string)$job['provider_payment_id']);
        if (!str_starts_with($paymentId, 'pay_')) throw new RuntimeException('A valid Razorpay payment id is required.');
        $providerRefundId = '';
        $remote = razorpay_request('GET', 'payments/'.$paymentId.'/refunds?count=100');
        foreach (($remote['items'] ?? []) as $item) {
            if ((string)($item['notes']['conscious_event_refund_id'] ?? '') === (string)$job['refund_id'] && !empty($item['id'])) {
                $providerRefundId = (string)$item['id'];
                break;
            }
        }
        if ($providerRefundId === '') {
            $response = razorpay_request('POST', 'payments/'.$paymentId.'/refund', [
                'amount' => (int)round((float)$job['amount'] * 100),
                'notes' => [
                    'source' => 'event_refund_worker',
                    'booking_number' => (string)$job['booking_number'],
                    'conscious_event_refund_id' => (string)$job['refund_id'],
                ],
            ]);
            $providerRefundId = trim((string)($response['id'] ?? ''));
            if ($providerRefundId === '') throw new RuntimeException('Razorpay returned no refund id.');
        }
        $db->beginTransaction();
        $db->prepare('UPDATE event_booking_refunds SET status="processed",provider_refund_id=:provider,processed_at=UTC_TIMESTAMP(),failure_message=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id AND status="processing"')
            ->execute(['provider' => $providerRefundId, 'id' => $job['refund_id']]);
        $db->prepare('UPDATE event_refund_jobs SET status="completed",locked_at=NULL,last_error=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id')
            ->execute(['id' => $job['id']]);
        create_notification('customer',(string)$job['user_id'],'event_refund_processed','Event refund processed','Your refund for '.$job['event_title'].' (booking '.$job['booking_number'].') has been sent to the original payment method.','/conscious/account/orders',['refund_id'=>$job['refund_id'],'provider_refund_id'=>$providerRefundId]);
        audit_event('system.event_refund_processed','event_refund',(string)$job['refund_id'],['provider_refund_id'=>$providerRefundId],['type'=>'system','id'=>'00000000-0000-0000-0000-000000000000']);
        $db->commit();
        [$mailSent,$mailError]=send_event_refund_processed_email((string)$job['email'],trim((string)$job['first_name'].' '.(string)$job['last_name'])?:'Customer',(string)$job['event_title'],(string)$job['booking_number'],(float)$job['amount'],$providerRefundId);if(!$mailSent)error_log('Event refund email failed: '.$mailError);
        $processed++;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        $permanent = $attempt >= (int)$job['max_attempts'];
        $db->beginTransaction();
        $delayMinutes = min(60, 2 ** $attempt);
        $db->prepare('UPDATE event_refund_jobs SET status=:status,available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.$delayMinutes.' MINUTE),locked_at=NULL,last_error=:error,updated_at=UTC_TIMESTAMP() WHERE id=:id')
            ->execute(['status'=>$permanent?'failed':'retry','error'=>mb_substr($error->getMessage(),0,1000),'id'=>$job['id']]);
        $db->prepare('UPDATE event_booking_refunds SET status=:status,failure_message=:error,updated_at=UTC_TIMESTAMP() WHERE id=:id')
            ->execute(['status'=>$permanent?'failed':'approved','error'=>mb_substr($error->getMessage(),0,1000),'id'=>$job['refund_id']]);
        audit_event('system.event_refund_'.($permanent?'failed':'retry_scheduled'),'event_refund',(string)$job['refund_id'],['attempt'=>$attempt,'error'=>$error->getMessage()],['type'=>'system','id'=>'00000000-0000-0000-0000-000000000000']);
        $db->commit();
    }
}

echo "Processed {$processed} event refund(s).\n";
