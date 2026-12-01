<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/razorpay.php';
send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_response(405, ['success' => false, 'message' => 'Method not allowed.']);
$context = require_vendor(true);
$vendorId = (string)$context['vendor']['id'];
$body = get_json_body();
$action = trim((string)($body['action'] ?? 'create'));
$applicationId = trim((string)($body['application_id'] ?? ''));
$db = get_db();
$db->beginTransaction();
try {
    $query = $db->prepare('SELECT a.*,e.title FROM event_vendor_applications a JOIN events e ON e.id=a.event_id WHERE a.id=:id AND a.vendor_id=:vendor FOR UPDATE');
    $query->execute(['id' => $applicationId, 'vendor' => $vendorId]);
    $application = $query->fetch();
    if (!$application) json_response(404, ['success' => false, 'message' => 'Event application not found.']);
    if ($application['payment_status'] === 'paid') {
        $db->rollBack();
        json_response(200, ['success' => true, 'message' => 'Application fee is already paid.', 'status' => 'paid']);
    }
    if ($application['status'] !== 'approved' || $application['payment_status'] !== 'pending' || (float)$application['fee_amount'] <= 0) {
        json_response(409, ['success' => false, 'message' => 'This application does not have a payable fee.']);
    }
    if ($action === 'create') {
        $mock = APP_ENV === 'local' && !razorpay_is_configured();
        $providerOrder = trim((string)($application['payment_reference'] ?? ''));
        if ($providerOrder === '' || (!str_starts_with($providerOrder, 'mock_event_application_') && !str_starts_with($providerOrder, 'order_'))) {
            if ($mock) {
                $providerOrder = 'mock_event_application_'.$applicationId;
            } else {
                $remote = razorpay_request('POST', 'orders', [
                    'amount' => (int)round((float)$application['fee_amount'] * 100),
                    'currency' => 'INR',
                    'receipt' => 'EVENT-APP-'.substr($applicationId, 0, 12),
                    'notes' => ['event_application_id' => $applicationId, 'vendor_id' => $vendorId],
                ]);
                $providerOrder = trim((string)($remote['id'] ?? ''));
                if ($providerOrder === '') throw new RuntimeException('Razorpay did not return an order id.');
            }
            $db->prepare('UPDATE event_vendor_applications SET payment_reference=:reference,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['reference' => $providerOrder, 'id' => $applicationId]);
        }
        $db->commit();
        json_response(200, ['success' => true, 'gateway' => $mock ? 'mock' : 'razorpay', 'key_id' => $mock ? null : RAZORPAY_KEY_ID, 'order_id' => $providerOrder, 'amount' => (int)round((float)$application['fee_amount'] * 100), 'currency' => 'INR', 'application_id' => $applicationId, 'name' => $application['title'].' exhibitor fee']);
    }
    if ($action === 'confirm_local') {
        if (APP_ENV !== 'local' || razorpay_is_configured() || $application['payment_reference'] !== 'mock_event_application_'.$applicationId) json_response(404, ['success' => false, 'message' => 'Not found.']);
        $paymentId = 'local_event_application_'.bin2hex(random_bytes(10));
    } elseif ($action === 'verify') {
        $providerOrder = trim((string)($body['razorpay_order_id'] ?? ''));
        $paymentId = trim((string)($body['razorpay_payment_id'] ?? ''));
        $signature = trim((string)($body['razorpay_signature'] ?? ''));
        if ($providerOrder !== $application['payment_reference'] || $paymentId === '' || !hash_equals(razorpay_signature($providerOrder, $paymentId), $signature)) json_response(422, ['success' => false, 'message' => 'Payment verification failed.']);
    } else {
        json_response(422, ['success' => false, 'message' => 'Invalid payment action.']);
    }
    $allocation='EST-'.strtoupper(substr(hash('sha256',$applicationId),0,20));
    $db->prepare('UPDATE event_vendor_applications SET payment_status="paid",provider_payment_id=:reference,paid_at=UTC_TIMESTAMP(),allocation_number=:allocation,allocated_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['reference' => $paymentId,'allocation'=>$allocation,'id' => $applicationId]);
    audit_event('vendor.event_application_fee_paid', 'event_application', $applicationId, ['payment_reference' => $paymentId, 'amount' => (float)$application['fee_amount']]);
    $db->commit();
    json_response(200, ['success' => true, 'message' => 'Event stall paid and allocated successfully.', 'status' => 'paid','allocation_number'=>$allocation]);
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
