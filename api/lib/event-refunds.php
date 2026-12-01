<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/resend.php';

function event_cancellation_summary(PDO $db, string $eventId): array
{
    $booking = $db->prepare(
        'SELECT
            SUM(status="confirmed") confirmed_bookings,
            SUM(status="payment_pending") pending_payments,
            COALESCE(SUM(CASE WHEN status="confirmed" THEN total_amount ELSE 0 END),0) paid_amount,
            COALESCE(SUM(CASE WHEN status="confirmed" AND total_amount>0 THEN total_amount ELSE 0 END),0) estimated_refunds
         FROM event_bookings WHERE event_id=:event'
    );
    $booking->execute(['event' => $eventId]);
    $summary = $booking->fetch() ?: [];
    $vendors = $db->prepare('SELECT COUNT(*) FROM event_vendor_applications WHERE event_id=:event AND status="approved"');
    $vendors->execute(['event' => $eventId]);
    return [
        'confirmed_bookings' => (int)($summary['confirmed_bookings'] ?? 0),
        'pending_payments' => (int)($summary['pending_payments'] ?? 0),
        'total_paid_amount' => (float)($summary['paid_amount'] ?? 0),
        'approved_vendor_applications' => (int)$vendors->fetchColumn(),
        'estimated_refunds' => (float)($summary['estimated_refunds'] ?? 0),
    ];
}

function event_refund_rows(PDO $db, string $eventId): array
{
    $stmt = $db->prepare(
        'SELECT r.*,b.booking_number,u.first_name,u.last_name,u.email,
                j.status job_status,j.attempts,j.max_attempts,j.last_error
         FROM event_booking_refunds r
         JOIN event_bookings b ON b.id=r.booking_id
         JOIN users u ON u.id=r.user_id
         LEFT JOIN event_refund_jobs j ON j.refund_id=r.id
         WHERE r.event_id=:event ORDER BY r.created_at DESC'
    );
    $stmt->execute(['event' => $eventId]);
    return $stmt->fetchAll();
}

function event_refund_summary(PDO $db, string $eventId): array
{
    $stmt=$db->prepare('SELECT COUNT(*) total,COALESCE(SUM(amount),0) amount,SUM(status="recommended") awaiting_approval,SUM(status IN ("approved","processing")) processing,SUM(status="processed") processed,SUM(status="failed") failed,SUM(status="manual_action_required") manual_action FROM event_booking_refunds WHERE event_id=:event');
    $stmt->execute(['event'=>$eventId]);$row=$stmt->fetch()?:[];
    return ['total'=>(int)($row['total']??0),'amount'=>(float)($row['amount']??0),'awaiting_approval'=>(int)($row['awaiting_approval']??0),'processing'=>(int)($row['processing']??0),'processed'=>(int)($row['processed']??0),'failed'=>(int)($row['failed']??0),'manual_action'=>(int)($row['manual_action']??0)];
}

function cancel_event_safely(PDO $db, string $eventId, string $adminId, string $reason): array
{
    if (mb_strlen(trim($reason)) < 10) {
        throw new InvalidArgumentException('Enter a clear cancellation reason of at least 10 characters.');
    }
    $db->beginTransaction();
    try {
        $eventStmt = $db->prepare('SELECT id,title,status FROM events WHERE id=:id FOR UPDATE');
        $eventStmt->execute(['id' => $eventId]);
        $event = $eventStmt->fetch();
        if (!$event) throw new RuntimeException('Event not found.');
        if ($event['status'] === 'cancelled') throw new DomainException('This event is already cancelled.');

        $bookingsStmt = $db->prepare(
            'SELECT b.*,u.first_name,u.last_name,u.email FROM event_bookings b JOIN users u ON u.id=b.user_id
             WHERE b.event_id=:event AND b.status IN ("confirmed","payment_pending")
             ORDER BY b.created_at FOR UPDATE'
        );
        $bookingsStmt->execute(['event' => $eventId]);
        $bookings = $bookingsStmt->fetchAll();
        $stats = ['cancelled_bookings' => 0, 'recommended_refunds' => 0, 'refund_amount' => 0.0, 'notified_customers' => 0, 'notified_vendors' => 0];
        $customerEmails = [];$vendorEmails = [];

        $db->prepare('UPDATE event_ticket_types SET status="paused",updated_at=UTC_TIMESTAMP() WHERE event_id=:event')->execute(['event' => $eventId]);
        foreach ($bookings as $booking) {
            $column = $booking['status'] === 'confirmed' ? 'sold_quantity' : 'reserved_quantity';
            $db->prepare('UPDATE event_ticket_types SET '.$column.'=GREATEST(0,'.$column.'-:qty),updated_at=UTC_TIMESTAMP() WHERE id=:ticket')
                ->execute(['qty' => $booking['quantity'], 'ticket' => $booking['ticket_type_id']]);
            $db->prepare('UPDATE event_bookings SET status="cancelled",cancelled_at=UTC_TIMESTAMP(),reservation_expires_at=NULL WHERE id=:id')
                ->execute(['id' => $booking['id']]);
            $stats['cancelled_bookings']++;

            if ($booking['status'] === 'confirmed' && (float)$booking['total_amount'] > 0) {
                $refundId = uuid_string();
                $paymentReference = trim((string)($booking['payment_reference'] ?? ''));
                $provider = str_starts_with($paymentReference, 'pay_') ? 'razorpay' : 'manual';
                $db->prepare(
                    'INSERT INTO event_booking_refunds
                     (id,event_id,booking_id,user_id,amount,currency,provider,provider_payment_id,status,reason,recommended_by,recommended_at,created_at)
                     VALUES (:id,:event,:booking,:user,:amount,"INR",:provider,:payment,"recommended",:reason,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP())'
                )->execute([
                    'id' => $refundId, 'event' => $eventId, 'booking' => $booking['id'], 'user' => $booking['user_id'],
                    'amount' => $booking['total_amount'], 'provider' => $provider, 'payment' => $paymentReference ?: null,
                    'reason' => trim($reason), 'admin' => $adminId,
                ]);
                $stats['recommended_refunds']++;
                $stats['refund_amount'] += (float)$booking['total_amount'];
            }

            create_notification(
                'customer', (string)$booking['user_id'], 'event_cancelled', 'Event cancelled',
                (string)$event['title'].' has been cancelled. Your booking '.$booking['booking_number'].' is cancelled. Any paid refund requires administrator approval and its progress will be shown in your account.',
                '/conscious/account/orders', ['event_id' => $eventId, 'booking_id' => $booking['id']]
            );
            $stats['notified_customers']++;
            $customerEmails[]=['email'=>$booking['email'],'name'=>trim((string)$booking['first_name'].' '.(string)$booking['last_name'])?:'Customer','booking'=>$booking['booking_number'],'refund'=>$booking['status']==='confirmed'&&(float)$booking['total_amount']>0,'amount'=>(float)$booking['total_amount']];
        }

        $vendors = $db->prepare('SELECT a.vendor_id,a.id,v.email,v.display_name FROM event_vendor_applications a JOIN vendors v ON v.id=a.vendor_id WHERE a.event_id=:event AND a.status="approved" FOR UPDATE');
        $vendors->execute(['event' => $eventId]);
        foreach ($vendors->fetchAll() as $application) {
            create_notification(
                'vendor', (string)$application['vendor_id'], 'event_cancelled', 'Event cancelled',
                (string)$event['title'].' has been cancelled. The event team will contact you about any applicable exhibitor fee resolution.',
                '/conscious/partner/events', ['event_id' => $eventId, 'application_id' => $application['id']]
            );
            $stats['notified_vendors']++;
            $vendorEmails[]=['email'=>$application['email'],'name'=>$application['display_name']];
        }

        $db->prepare(
            'UPDATE events SET status="cancelled",is_featured=0,participation_enabled=0,cancelled_at=UTC_TIMESTAMP(),
                    cancelled_by=:admin,cancellation_reason=:reason,review_notes=:reason,updated_at=UTC_TIMESTAMP()
             WHERE id=:id'
        )->execute(['admin' => $adminId, 'reason' => trim($reason), 'id' => $eventId]);
        record_status_change('event', $eventId, (string)$event['status'], 'cancelled', trim($reason), $stats);
        audit_event('admin.event_cancelled', 'event', $eventId, $stats);
        $db->commit();
        foreach($customerEmails as $mail){try{[$sent,$mailError]=send_event_cancellation_email((string)$mail['email'],(string)$mail['name'],(string)$event['title'],(string)$mail['booking'],trim($reason),(bool)$mail['refund'],(float)$mail['amount']);if(!$sent)error_log('Event cancellation customer email failed: '.$mailError);}catch(Throwable $mailFailure){error_log('Event cancellation customer email error: '.$mailFailure->getMessage());}}
        foreach($vendorEmails as $mail){try{[$sent,$mailError]=send_event_vendor_cancellation_email((string)$mail['email'],(string)$mail['name'],(string)$event['title'],trim($reason));if(!$sent)error_log('Event cancellation vendor email failed: '.$mailError);}catch(Throwable $mailFailure){error_log('Event cancellation vendor email error: '.$mailFailure->getMessage());}}
        return $stats;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function decide_event_refund(PDO $db, string $refundId, string $adminId, string $decision, ?string $note = null): array
{
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT r.*,b.booking_number FROM event_booking_refunds r JOIN event_bookings b ON b.id=r.booking_id WHERE r.id=:id FOR UPDATE');
        $stmt->execute(['id' => $refundId]);
        $refund = $stmt->fetch();
        if (!$refund) throw new RuntimeException('Event refund record not found.');
        if ($decision === 'approve') {
            if (!in_array($refund['status'], ['recommended','failed'], true)) throw new DomainException('Only recommended or failed refunds can be approved.');
            $next = $refund['provider'] === 'razorpay' ? 'approved' : 'manual_action_required';
            $db->prepare('UPDATE event_booking_refunds SET status=:status,approved_by=:admin,approved_at=UTC_TIMESTAMP(),failure_message=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id')
                ->execute(['status' => $next, 'admin' => $adminId, 'id' => $refundId]);
            if ($refund['provider'] === 'razorpay') {
                $db->prepare(
                    'INSERT INTO event_refund_jobs (id,refund_id,status,attempts,max_attempts,available_at,created_at)
                     VALUES (:id,:refund,"queued",0,5,UTC_TIMESTAMP(),UTC_TIMESTAMP())
                     ON DUPLICATE KEY UPDATE status="queued",available_at=UTC_TIMESTAMP(),locked_at=NULL,last_error=NULL,updated_at=UTC_TIMESTAMP()'
                )->execute(['id' => uuid_string(), 'refund' => $refundId]);
            }
        } elseif ($decision === 'reject') {
            if ($refund['status'] !== 'recommended') throw new DomainException('Only recommended refunds can be rejected.');
            if (mb_strlen(trim((string)$note)) < 10) throw new InvalidArgumentException('Enter a rejection reason of at least 10 characters.');
            $db->prepare('UPDATE event_booking_refunds SET status="rejected",rejected_by=:admin,rejected_at=UTC_TIMESTAMP(),failure_message=:note,updated_at=UTC_TIMESTAMP() WHERE id=:id')
                ->execute(['admin' => $adminId, 'note' => trim((string)$note), 'id' => $refundId]);
        } elseif ($decision === 'complete_manual') {
            if ($refund['status'] !== 'manual_action_required') throw new DomainException('This refund is not awaiting manual completion.');
            if (mb_strlen(trim((string)$note)) < 3) throw new InvalidArgumentException('Enter the bank or payment refund reference.');
            $db->prepare('UPDATE event_booking_refunds SET status="processed",provider_refund_id=:reference,processed_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=:id')
                ->execute(['reference' => trim((string)$note), 'id' => $refundId]);
        } else {
            throw new InvalidArgumentException('Invalid refund decision.');
        }
        audit_event('admin.event_refund_'.$decision, 'event_refund', $refundId, ['booking_number' => $refund['booking_number'], 'note' => $note]);
        $db->commit();
        return ['status' => $next ?? ($decision === 'reject' ? 'rejected' : 'processed')];
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
