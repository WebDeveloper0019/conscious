<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/notifications.php';

function process_event_payment_webhook(
    PDO $db,
    string $providerOrderId,
    string $providerPaymentId,
    string $eventType,
    ?float $amount,
    string $currency,
    array $paymentEntity
): ?array {
    $stmt = $db->prepare(
        'SELECT b.*,e.title event_title,e.status event_status,e.cancelled_by,e.cancellation_reason,
                t.status ticket_status
         FROM event_bookings b
         JOIN events e ON e.id=b.event_id
         JOIN event_ticket_types t ON t.id=b.ticket_type_id
         WHERE b.payment_reference=:provider_order OR b.payment_reference=:provider_payment
         ORDER BY b.created_at DESC LIMIT 1 FOR UPDATE'
    );
    $stmt->execute(['provider_order' => $providerOrderId, 'provider_payment' => $providerPaymentId]);
    $booking = $stmt->fetch();
    if (!$booking) return null;
    if ($amount !== null && abs((float)$booking['total_amount'] - $amount) > 0.01) {
        throw new RuntimeException('Razorpay payment amount does not match the event booking.');
    }
    if ($currency !== 'INR') throw new RuntimeException('Razorpay payment currency does not match the event booking.');

    if ($eventType === 'payment.failed') {
        if ($booking['status'] === 'payment_pending') {
            $db->prepare('UPDATE event_bookings SET status="payment_failed",cancelled_at=UTC_TIMESTAMP(),reservation_expires_at=NULL WHERE id=:id')
                ->execute(['id' => $booking['id']]);
            $db->prepare('UPDATE event_ticket_types SET reserved_quantity=GREATEST(0,reserved_quantity-:qty),updated_at=UTC_TIMESTAMP() WHERE id=:ticket')
                ->execute(['qty' => $booking['quantity'], 'ticket' => $booking['ticket_type_id']]);
            record_status_change('event_booking',(string)$booking['id'],'payment_pending','payment_failed',mb_substr(trim((string)($paymentEntity['error_description'] ?? 'Razorpay payment failed.')),0,500));
        }
        return ['booking_id' => $booking['id'], 'status' => 'payment_failed'];
    }

    if ($booking['event_status'] === 'cancelled' || $booking['status'] === 'cancelled') {
        $refundId = uuid_string();
        $existingRefundStmt = $db->prepare('SELECT id FROM event_booking_refunds WHERE booking_id=:booking LIMIT 1');
        $existingRefundStmt->execute(['booking'=>$booking['id']]);
        $existingRefundId = (string)($existingRefundStmt->fetchColumn() ?: '');
        $db->prepare(
            'INSERT INTO event_booking_refunds
             (id,event_id,booking_id,user_id,amount,currency,provider,provider_payment_id,status,reason,recommended_by,recommended_at,created_at)
             VALUES (:id,:event,:booking,:user,:amount,"INR","razorpay",:payment,"recommended",:reason,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE provider="razorpay",provider_payment_id=VALUES(provider_payment_id),amount=VALUES(amount),updated_at=UTC_TIMESTAMP()'
        )->execute([
            'id'=>$refundId,'event'=>$booking['event_id'],'booking'=>$booking['id'],'user'=>$booking['user_id'],
            'amount'=>$booking['total_amount'],'payment'=>$providerPaymentId,
            'reason'=>$booking['cancellation_reason'] ?: 'Payment captured after the event booking was cancelled.',
            'admin'=>$booking['cancelled_by'] ?: null,
        ]);
        if ($existingRefundId === '') create_notification('customer',(string)$booking['user_id'],'event_refund_recommended','Event payment received after cancellation','A payment for '.$booking['event_title'].' was received after cancellation. A refund recommendation has been created and is awaiting administrator approval.','/conscious/account/events',['event_id'=>$booking['event_id'],'booking_id'=>$booking['id']]);
        audit_event('razorpay.cancelled_event_payment_captured','event_booking',(string)$booking['id'],['provider_payment_id'=>$providerPaymentId,'refund_requires_admin_approval'=>true],['type'=>'system','id'=>'00000000-0000-0000-0000-000000000000']);
        return ['booking_id' => $booking['id'], 'status' => 'refund_recommended'];
    }

    if ($booking['status'] === 'confirmed') return ['booking_id' => $booking['id'], 'status' => 'confirmed'];
    if ($booking['status'] !== 'payment_pending' || $booking['event_status'] !== 'published' || $booking['ticket_status'] !== 'active') {
        throw new RuntimeException('Event booking cannot accept this captured payment.');
    }
    $db->prepare('UPDATE event_bookings SET status="confirmed",payment_reference=:payment,reservation_expires_at=NULL,confirmed_at=UTC_TIMESTAMP() WHERE id=:id')
        ->execute(['payment'=>$providerPaymentId,'id'=>$booking['id']]);
    $db->prepare('UPDATE event_ticket_types SET reserved_quantity=GREATEST(0,reserved_quantity-:reserved),sold_quantity=sold_quantity+:sold,updated_at=UTC_TIMESTAMP() WHERE id=:ticket')
        ->execute(['reserved'=>$booking['quantity'],'sold'=>$booking['quantity'],'ticket'=>$booking['ticket_type_id']]);
    record_status_change('event_booking',(string)$booking['id'],'payment_pending','confirmed','Razorpay webhook confirmed event payment.');
    create_notification('customer',(string)$booking['user_id'],'event_booking_confirmed','Event booking confirmed','Payment for '.$booking['event_title'].' was confirmed. Booking '.$booking['booking_number'].' is ready in your account.','/conscious/account/events',['event_id'=>$booking['event_id'],'booking_id'=>$booking['id']]);
    return ['booking_id' => $booking['id'], 'status' => 'confirmed'];
}
