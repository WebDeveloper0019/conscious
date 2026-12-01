<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/vendor-settlements.php';

function vendor_payouts_v2(): void
{
    send_cors_headers();
    $context = require_vendor(true);
    $vendorId = $context['vendor']['id'];
    $db = get_db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        vendor_promote_matured_settlements($db,(string)$vendorId);
        $balanceStmt = $db->prepare(
            'SELECT balance_bucket,COALESCE(SUM(amount),0) AS amount
             FROM vendor_ledger_entries WHERE vendor_id=:balance_vendor GROUP BY balance_bucket'
        );
        $balanceStmt->execute(['balance_vendor' => $vendorId]);
        $balance = ['pending' => 0.0, 'eligible' => 0.0, 'held' => 0.0, 'paid' => 0.0, 'reversed' => 0.0];
        foreach ($balanceStmt->fetchAll() as $row) {
            $balance[(string)$row['balance_bucket']] = (float)$row['amount'];
        }
        $heldStmt=$db->prepare('SELECT COALESCE(SUM(a.amount),0) FROM payout_allocations a JOIN payout_requests p ON p.id=a.payout_request_id WHERE p.vendor_id=:vendor AND p.status IN ("requested","maker_approved","processing","failed")');$heldStmt->execute(['vendor'=>$vendorId]);$balance['held']=(float)$heldStmt->fetchColumn();
        $paidStmt=$db->prepare('SELECT COALESCE(SUM(r.amount),0) FROM payout_payment_records r JOIN payout_requests p ON p.id=r.payout_request_id WHERE p.vendor_id=:vendor');$paidStmt->execute(['vendor'=>$vendorId]);$balance['paid']=(float)$paidStmt->fetchColumn();
        $available=vendor_available_payout_balance($db,(string)$vendorId);
        $requestsStmt = $db->prepare(
            'SELECT p.id,p.request_number,p.amount,p.status,p.requested_at,p.payment_reference,p.paid_at,p.priority_snapshot,
                    b.beneficiary_name,b.account_last4,b.bank_name
             FROM payout_requests p JOIN vendor_bank_accounts b ON b.id=p.bank_account_id
             WHERE p.vendor_id=:requests_vendor ORDER BY p.requested_at DESC'
        );
        $requestsStmt->execute(['requests_vendor' => $vendorId]);
        json_response(200, ['success' => true, 'balance' => $balance, 'available' => $available, 'payouts' => $requestsStmt->fetchAll()]);
    }

    if ($method !== 'POST') {
        json_response(405, ['success' => false, 'message' => 'Method not allowed.']);
    }
    $body = get_json_body();
    $amount = round((float)($body['amount'] ?? 0), 2);
    $bankId = trim((string)($body['bank_account_id'] ?? ''));
    if ($amount < 100 || $amount > 100000000) {
        json_response(422, ['success' => false, 'message' => 'Minimum payout request is ₹100 and the amount is invalid.']);
    }
    $idempotency = begin_idempotent_request('payout.request', ['type' => 'vendor', 'id' => $vendorId], $body);
    $db->beginTransaction();
    try {
        $available=vendor_available_payout_balance($db,(string)$vendorId,true);
        $bankStmt = $db->prepare(
            'SELECT id FROM vendor_bank_accounts
             WHERE id=:bank_id AND vendor_id=:bank_vendor AND is_primary=1 AND verification_status="verified" FOR UPDATE'
        );
        $bankStmt->execute(['bank_id' => $bankId, 'bank_vendor' => $vendorId]);
        if (!$bankStmt->fetch()) {
            json_response(422, ['success' => false, 'message' => 'Choose a verified bank account.']);
        }

        if ($amount > $available + 0.0001) {
            json_response(422, ['success' => false, 'message' => 'Payout amount exceeds your available balance.']);
        }

        $payoutId=uuid_string();$settlement=vendor_settlement_entitlement($db,(string)$vendorId,true);$requestNumber='PO-'.strtoupper(substr(hash('sha256',$payoutId),0,16));
        $db->prepare(
            'INSERT INTO payout_requests (id,request_number,vendor_id,bank_account_id,amount,currency,available_balance_snapshot,priority_snapshot,status,requested_at,updated_at)
             VALUES (:payout_id,:number,:payout_vendor,:payout_bank,:payout_amount,"INR",:available,:priority,"requested",UTC_TIMESTAMP(),UTC_TIMESTAMP())'
        )->execute([
            'payout_id'=>$payoutId,'number'=>$requestNumber,'payout_vendor'=>$vendorId,'payout_bank'=>$bankId,'payout_amount'=>$amount,'available'=>$available,'priority'=>$settlement['priority']?1:0,
        ]);
        vendor_allocate_payout($db,$payoutId,(string)$vendorId,$amount);
        audit_event('vendor.payout_requested', 'payout_request', $payoutId, ['amount' => $amount]);
        $response = ['success'=>true,'message'=>'Payout request submitted and funded from specific eligible ledger entries.','payout_id'=>$payoutId,'request_number'=>$requestNumber,'status'=>'requested'];
        finish_idempotent_request((int)$idempotency['id'], 201, $response);
        $db->commit();
        json_response(201, $response);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
