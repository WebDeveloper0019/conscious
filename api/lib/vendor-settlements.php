<?php
declare(strict_types=1);
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/vendor-subscriptions.php';

function vendor_settlement_entitlement(PDO $db,string $vendorId,bool $forUpdate=false): array {
    $subscription=vendor_current_subscription($db,$vendorId,$forUpdate);
    if(!$subscription)return ['plan_id'=>null,'subscription_id'=>null,'plan_name'=>'Protected fallback','days'=>21,'priority'=>false];
    return ['plan_id'=>(string)$subscription['plan_id'],'subscription_id'=>(string)$subscription['id'],'plan_name'=>(string)$subscription['name'],'days'=>max(0,min(365,(int)($subscription['settlement_days']??21))),'priority'=>(bool)($subscription['priority_payout']??false)];
}

function vendor_create_order_earning(PDO $db,string $vendorId,string $orderItemId,float $amount): void {
    $settlement=vendor_settlement_entitlement($db,$vendorId);
    $db->prepare('INSERT INTO vendor_ledger_entries (id,vendor_id,plan_id,subscription_id,settlement_days_snapshot,entry_type,amount,currency,balance_bucket,reference_type,reference_id,description,available_at,delivered_at,metadata_json,created_at) VALUES (:id,:vendor,:plan,:subscription,:days,"order_earning",:amount,"INR","pending","order_item",:reference,"Order earning pending delivery",NULL,NULL,:metadata,UTC_TIMESTAMP())')->execute(['id'=>uuid_string(),'vendor'=>$vendorId,'plan'=>$settlement['plan_id'],'subscription'=>$settlement['subscription_id'],'days'=>$settlement['days'],'amount'=>round($amount,2),'reference'=>$orderItemId,'metadata'=>json_encode(['plan_name'=>$settlement['plan_name'],'settlement_days'=>$settlement['days']],JSON_UNESCAPED_SLASHES)]);
}

function vendor_schedule_group_settlement(PDO $db,string $groupId): int {
    $stmt=$db->prepare('UPDATE vendor_ledger_entries le JOIN order_items oi ON le.reference_type="order_item" AND le.reference_id=CAST(oi.id AS CHAR) SET le.delivered_at=COALESCE(le.delivered_at,UTC_TIMESTAMP()),le.available_at=COALESCE(le.available_at,DATE_ADD(UTC_TIMESTAMP(),INTERVAL COALESCE(le.settlement_days_snapshot,21) DAY)),le.description=CONCAT("Delivered · available after ",COALESCE(le.settlement_days_snapshot,21)," day settlement") WHERE oi.vendor_group_id=:group AND le.entry_type="order_earning" AND le.balance_bucket="pending"');$stmt->execute(['group'=>$groupId]);return $stmt->rowCount();
}

function vendor_promote_matured_settlements(PDO $db,?string $vendorId=null): int {
    $sql='UPDATE vendor_ledger_entries SET balance_bucket="eligible",description="Settlement matured and available for payout" WHERE entry_type="order_earning" AND balance_bucket="pending" AND delivered_at IS NOT NULL AND available_at IS NOT NULL AND available_at<=UTC_TIMESTAMP()';$params=[];if($vendorId!==null){$sql.=' AND vendor_id=:vendor';$params['vendor']=$vendorId;}$stmt=$db->prepare($sql);$stmt->execute($params);return $stmt->rowCount();
}

function vendor_available_payout_balance(PDO $db,string $vendorId,bool $lock=false): float {
    vendor_promote_matured_settlements($db,$vendorId);
    if($lock){$vendor=$db->prepare('SELECT id FROM vendors WHERE id=:vendor FOR UPDATE');$vendor->execute(['vendor'=>$vendorId]);if(!$vendor->fetch())throw new RuntimeException('Vendor account not found.');}
    $earned=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM vendor_ledger_entries WHERE vendor_id=:vendor AND balance_bucket IN ("eligible","reversed")');$earned->execute(['vendor'=>$vendorId]);
    $allocated=$db->prepare('SELECT COALESCE(SUM(a.amount),0) FROM payout_allocations a JOIN payout_requests p ON p.id=a.payout_request_id WHERE p.vendor_id=:vendor AND p.status IN ("requested","maker_approved","processing","failed","paid")');$allocated->execute(['vendor'=>$vendorId]);
    return max(0,round((float)$earned->fetchColumn()-(float)$allocated->fetchColumn(),2));
}

function vendor_allocate_payout(PDO $db,string $payoutId,string $vendorId,float $amount): void {
    $remaining=round($amount,2);$stmt=$db->prepare('SELECT le.id,le.amount-COALESCE((SELECT SUM(a.amount) FROM payout_allocations a JOIN payout_requests p ON p.id=a.payout_request_id WHERE a.ledger_entry_id=le.id AND p.status IN ("requested","maker_approved","processing","failed","paid")),0) remaining FROM vendor_ledger_entries le WHERE le.vendor_id=:vendor AND le.balance_bucket="eligible" HAVING remaining>0 ORDER BY le.available_at,le.created_at,le.id FOR UPDATE');$stmt->execute(['vendor'=>$vendorId]);
    foreach($stmt->fetchAll() as $entry){if($remaining<=0)break;$use=min($remaining,(float)$entry['remaining']);$db->prepare('INSERT INTO payout_allocations (id,payout_request_id,ledger_entry_id,amount,created_at) VALUES (:id,:payout,:ledger,:amount,UTC_TIMESTAMP())')->execute(['id'=>uuid_string(),'payout'=>$payoutId,'ledger'=>$entry['id'],'amount'=>$use]);$remaining=round($remaining-$use,2);}
    if($remaining>0.001)throw new RuntimeException('Available ledger entries could not fully fund this payout request.');
}
