<?php
declare(strict_types=1);
require_once __DIR__.'/vendor-settlements.php';
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/invoice.php';
require_once __DIR__.'/guest-checkout.php';
require_once __DIR__.'/notifications.php';
function confirm_online_order(int $orderId,string $paymentReference): ?array {
    $db=get_db();$order=$db->prepare('SELECT * FROM orders WHERE id=:id FOR UPDATE');$order->execute(['id'=>$orderId]);$row=$order->fetch();if(!$row)throw new RuntimeException('Order not found.');if($row['payment_status']==='paid')return null;if($row['payment_status']!=='pending')throw new RuntimeException('Order is not awaiting payment.');$reservations=$db->prepare('SELECT r.* FROM inventory_reservations r WHERE r.quote_id=:quote AND r.status="reserved" FOR UPDATE');$reservations->execute(['quote'=>$row['checkout_quote_id']]);$reserved=$reservations->fetchAll();if(!$reserved)throw new RuntimeException('Order stock reservation expired.');foreach($reserved as $reservation){$update=$db->prepare('UPDATE inventory_levels SET stock_quantity=stock_quantity-:qty_sale,reserved_quantity=reserved_quantity-:qty_reserve,updated_at=UTC_TIMESTAMP() WHERE variant_id=:variant AND stock_quantity>=:qty_stock AND reserved_quantity>=:qty_reserved');$update->execute(['qty_sale'=>$reservation['quantity'],'qty_reserve'=>$reservation['quantity'],'qty_stock'=>$reservation['quantity'],'qty_reserved'=>$reservation['quantity'],'variant'=>$reservation['variant_id']]);if(!$update->rowCount())throw new RuntimeException('Reserved stock cannot be converted.');$db->prepare('UPDATE inventory_reservations SET status="converted",released_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$reservation['id']]);}$items=$db->prepare('SELECT oi.id,oi.vendor_id,oi.variant_id,oi.quantity,f.vendor_net_amount FROM order_items oi JOIN order_item_financials f ON f.order_item_id=oi.id WHERE oi.order_id=:order');$items->execute(['order'=>$orderId]);foreach($items->fetchAll() as $item){$level=$db->prepare('SELECT stock_quantity,reserved_quantity FROM inventory_levels WHERE variant_id=:variant');$level->execute(['variant'=>$item['variant_id']]);$after=$level->fetch();$db->prepare('INSERT INTO inventory_movements (variant_id,vendor_id,movement_type,quantity_delta,reserved_delta,stock_after,reserved_after,reference_type,reference_id,note,actor_type,actor_id,created_at) VALUES (:variant_move,:vendor,"sale",-:qty_move,-:qty_reserved,:stock,:reserved,"order_item",:reference,"Online payment confirmed","system",:system,UTC_TIMESTAMP())')->execute(['variant_move'=>$item['variant_id'],'vendor'=>$item['vendor_id'],'qty_move'=>$item['quantity'],'qty_reserved'=>$item['quantity'],'stock'=>$after['stock_quantity'],'reserved'=>$after['reserved_quantity'],'reference'=>(string)$item['id'],'system'=>'00000000-0000-0000-0000-000000000000']);vendor_create_order_earning($db,(string)$item['vendor_id'],(string)$item['id'],(float)$item['vendor_net_amount']);}$db->prepare('UPDATE orders SET status="confirmed",payment_status="paid",updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$orderId]);


$couponStmt = $db->prepare(
    'SELECT q.coupon_id,q.discount_amount,q.pricing_json,c.status,c.starts_at,c.ends_at,c.usage_limit,c.per_customer_limit
     FROM checkout_quotes q
     LEFT JOIN coupons c ON c.id=q.coupon_id
     WHERE q.id=:quote_id
     FOR UPDATE'
);
$couponStmt->execute(['quote_id' => $row['checkout_quote_id']]);
$coupon = $couponStmt->fetch();

if ($coupon && $coupon['coupon_id'] !== null) {
    if ($coupon['status'] !== 'active'
        || strtotime((string)$coupon['starts_at']) > time()
        || strtotime((string)$coupon['ends_at']) < time()) {
        throw new RuntimeException('The applied coupon is no longer active.');
    }
    $usageStmt = $db->prepare(
        'SELECT COUNT(*) AS total_usage,
                SUM(user_id=:usage_user) AS customer_usage
         FROM coupon_redemptions WHERE coupon_id=:usage_coupon AND status="active"'
    );
    $usageStmt->execute(['usage_user' => $row['user_id'], 'usage_coupon' => $coupon['coupon_id']]);
    $usage = $usageStmt->fetch() ?: ['total_usage' => 0, 'customer_usage' => 0];
    if (($coupon['usage_limit'] !== null && (int)$usage['total_usage'] >= (int)$coupon['usage_limit'])
        || (int)$usage['customer_usage'] >= (int)$coupon['per_customer_limit']) {
        throw new RuntimeException('The applied coupon usage limit has been reached.');
    }
    $db->prepare(
        'INSERT INTO coupon_redemptions
         (id, coupon_id, user_id, order_id, discount_amount, created_at)
         VALUES (:id, :coupon_id, :user_id, :order_id, :discount_amount, UTC_TIMESTAMP())'
    )->execute([
        'id' => uuid_string(),
        'coupon_id' => $coupon['coupon_id'],
        'user_id' => $row['user_id'],
        'order_id' => $orderId,
        'discount_amount' => (float)((json_decode((string)($coupon['pricing_json'] ?? '{}'), true)['coupon_discount'] ?? $coupon['discount_amount'])),
    ]);
}


    $db->prepare('UPDATE payment_attempts SET status="paid",provider_payment_id=:reference,updated_at=UTC_TIMESTAMP() WHERE order_id=:order AND status="created"')->execute(['reference'=>$paymentReference,'order'=>$orderId]);record_status_change('order',(string)$orderId,$row['status'],'confirmed','Online payment confirmed');
    $groups=$db->prepare('SELECT id,vendor_id FROM vendor_order_groups WHERE order_id=:order');
    $groups->execute(['order'=>$orderId]);
    foreach($groups->fetchAll() as $group){
        create_notification('vendor',(string)$group['vendor_id'],'new_order','Paid order received','A paid order is waiting for your acceptance.','../orders.php',['order_id'=>$orderId,'group_id'=>$group['id']]);
    }
    $accountResult = finalize_guest_order_account($orderId);
    $notificationUserId=(string)($row['user_id'] ?: ($accountResult['user_id'] ?? ''));
    if($notificationUserId!==''){
        create_notification('customer',$notificationUserId,'order_confirmed','Payment confirmed','Payment for order '.$row['order_number'].' was verified and the order is confirmed.','../orders.php',['order_id'=>$orderId,'order_number'=>$row['order_number']]);
    }
    try { invoice_generate_for_order($orderId); } catch (Throwable $e) { error_log('Invoice generation failed for order '.$orderId.': '.$e->getMessage()); }
    return $accountResult;
}
function fail_online_order(int $orderId,string $message): void {$db=get_db();$stmt=$db->prepare('SELECT * FROM orders WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$orderId]);$order=$stmt->fetch();if(!$order||$order['payment_status']!=='pending')return;release_quote_reservations($order['checkout_quote_id']);$db->prepare('UPDATE orders SET status="payment_failed",payment_status="failed",updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$orderId]);$db->prepare('UPDATE payment_attempts SET status="failed",failure_message=:message,updated_at=UTC_TIMESTAMP() WHERE order_id=:order AND status="created"')->execute(['message'=>mb_substr($message,0,500),'order'=>$orderId]);record_status_change('order',(string)$orderId,$order['status'],'payment_failed',$message);}
