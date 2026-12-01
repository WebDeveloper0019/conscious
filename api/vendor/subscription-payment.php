<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/razorpay.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';
send_cors_headers();
if(($_SERVER['REQUEST_METHOD'] ?? '')!=='POST')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$context=require_vendor(true);require_csrf();$vendorId=(string)$context['vendor']['id'];$body=get_json_body();$action=trim((string)($body['action'] ?? 'create'));
$db=get_db();$db->beginTransaction();
try{
    if($action==='create'){
        $db->prepare('UPDATE vendor_plan_purchases SET status="expired",updated_at=UTC_TIMESTAMP() WHERE vendor_id=:vendor AND status="pending_payment" AND expires_at<=UTC_TIMESTAMP()')->execute(['vendor'=>$vendorId]);
        $planCode=strtolower(trim((string)($body['plan_code'] ?? '')));
        $planStmt=$db->prepare('SELECT * FROM vendor_subscription_plans WHERE code=:code AND is_active=1 FOR UPDATE');$planStmt->execute(['code'=>$planCode]);$plan=$planStmt->fetch();
        if(!$plan)json_response(404,['success'=>false,'message'=>'Subscription plan not found.']);
        $pending=$db->prepare('SELECT b.* FROM vendor_plan_purchases b WHERE b.vendor_id=:vendor AND b.status="pending_payment" AND b.expires_at>UTC_TIMESTAMP() LIMIT 1 FOR UPDATE');$pending->execute(['vendor'=>$vendorId]);
        if($pendingPurchase=$pending->fetch()){
            if((string)$pendingPurchase['plan_id']!==(string)$plan['id'])json_response(409,['success'=>false,'message'=>'Payment '.$pendingPurchase['purchase_number'].' for another plan is awaiting completion. Try again after it expires.']);
            $db->commit();
            json_response(200,['success'=>true,'message'=>'Continue your existing secure payment.','purchase_id'=>$pendingPurchase['id'],'purchase_number'=>$pendingPurchase['purchase_number'],'gateway'=>$pendingPurchase['provider']==='local_demo'?'mock':'razorpay','key_id'=>$pendingPurchase['provider']==='local_demo'?null:RAZORPAY_KEY_ID,'order_id'=>$pendingPurchase['provider_order_id'],'amount'=>(int)round((float)$pendingPurchase['total_amount']*100),'currency'=>$pendingPurchase['currency'],'base_amount'=>(float)$pendingPurchase['base_amount'],'gst_amount'=>(float)$pendingPurchase['gst_amount'],'total_amount'=>(float)$pendingPurchase['total_amount']]);
        }
        $current=vendor_current_subscription($db,$vendorId,true);
        if($current && (string)$current['plan_id']===(string)$plan['id'])json_response(409,['success'=>false,'message'=>'This is already your active plan. You can renew it closer to the expiry date.']);
        if((bool)$plan['is_trial']){
            $used=$db->prepare('SELECT 1 FROM vendor_plan_purchases WHERE vendor_id=:vendor AND plan_id=:plan AND status="paid" LIMIT 1 FOR UPDATE');$used->execute(['vendor'=>$vendorId,'plan'=>$plan['id']]);
            if($used->fetchColumn())json_response(409,['success'=>false,'message'=>'The free trial has already been used for this store.']);
        }
        $base=round((float)$plan['price_ex_gst'],2);$gstRate=round((float)$plan['gst_rate'],2);$gst=round($base*$gstRate/100,2);$total=round($base+$gst,2);
        $purchaseId=uuid_string();$number='VSP-'.gmdate('Ymd').'-'.strtoupper(substr(str_replace('-','',$purchaseId),0,10));
        $mock=APP_ENV==='local'&&!razorpay_is_configured();$providerOrder=null;
        if($total>0){
            if($mock)$providerOrder='mock_vendor_plan_'.$purchaseId;
            else{
                if(!razorpay_is_configured())json_response(503,['success'=>false,'message'=>'Secure plan payment is temporarily unavailable.']);
                $remote=razorpay_request('POST','orders',['amount'=>(int)round($total*100),'currency'=>'INR','receipt'=>$number,'notes'=>['vendor_plan_purchase_id'=>$purchaseId,'vendor_id'=>$vendorId,'plan_code'=>$planCode]]);
                $providerOrder=trim((string)($remote['id'] ?? ''));if($providerOrder==='')throw new RuntimeException('Razorpay did not return an order id.');
            }
        }
        $status=$total>0?'pending_payment':'paid';$paymentId=$total>0?null:'free_trial_'.$purchaseId;
        $db->prepare('INSERT INTO vendor_plan_purchases (id,vendor_id,plan_id,purchase_number,base_amount,gst_rate,gst_amount,total_amount,currency,status,provider,provider_order_id,provider_payment_id,expires_at,paid_at,created_at) VALUES (:id,:vendor,:plan,:number,:base,:gst_rate,:gst,:total,"INR",:status,:provider,:provider_order,:provider_payment,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE),:paid_at,UTC_TIMESTAMP())')->execute(['id'=>$purchaseId,'vendor'=>$vendorId,'plan'=>$plan['id'],'number'=>$number,'base'=>$base,'gst_rate'=>$gstRate,'gst'=>$gst,'total'=>$total,'status'=>$status,'provider'=>$total<=0?'free':($mock?'local_demo':'razorpay'),'provider_order'=>$providerOrder,'provider_payment'=>$paymentId,'paid_at'=>$total>0?null:gmdate('Y-m-d H:i:s')]);
        $purchase=$db->prepare('SELECT * FROM vendor_plan_purchases WHERE id=:id FOR UPDATE');$purchase->execute(['id'=>$purchaseId]);$purchase=$purchase->fetch();
        $subscription=null;if($total<=0)$subscription=vendor_plan_activate($db,$purchase,$paymentId);
        $db->commit();
        json_response(200,['success'=>true,'message'=>$total<=0?'Your free plan is active.':'Secure payment is ready.','purchase_id'=>$purchaseId,'purchase_number'=>$number,'gateway'=>$total<=0?'free':($mock?'mock':'razorpay'),'key_id'=>$mock?null:RAZORPAY_KEY_ID,'order_id'=>$providerOrder,'amount'=>(int)round($total*100),'currency'=>'INR','base_amount'=>$base,'gst_amount'=>$gst,'total_amount'=>$total,'subscription'=>$subscription]);
    }
    $purchaseId=trim((string)($body['purchase_id'] ?? ''));$stmt=$db->prepare('SELECT * FROM vendor_plan_purchases WHERE id=:id AND vendor_id=:vendor FOR UPDATE');$stmt->execute(['id'=>$purchaseId,'vendor'=>$vendorId]);$purchase=$stmt->fetch();
    if(!$purchase)json_response(404,['success'=>false,'message'=>'Plan purchase not found.']);
    if($purchase['status']==='paid'){ $db->rollBack();json_response(200,['success'=>true,'message'=>'This plan payment is already confirmed.']); }
    if($action==='confirm_local'){
        if(APP_ENV!=='local'||razorpay_is_configured()||!str_starts_with((string)$purchase['provider_order_id'],'mock_vendor_plan_'))json_response(404,['success'=>false,'message'=>'Not found.']);
        $paymentId='local_vendor_plan_'.bin2hex(random_bytes(10));
    }elseif($action==='verify'){
        $order=trim((string)($body['razorpay_order_id'] ?? ''));$paymentId=trim((string)($body['razorpay_payment_id'] ?? ''));$signature=trim((string)($body['razorpay_signature'] ?? ''));
        if($order!==$purchase['provider_order_id']||$paymentId===''||!preg_match('/^[a-f0-9]{64}$/i',$signature)||!hash_equals(razorpay_signature($order,$paymentId),strtolower($signature)))json_response(422,['success'=>false,'message'=>'Payment verification failed.']);
        $remote=razorpay_request('GET','payments/'.rawurlencode($paymentId));
        if((string)($remote['order_id'] ?? '')!==$order||!in_array((string)($remote['status'] ?? ''),['authorized','captured'],true)||(int)($remote['amount'] ?? 0)!==(int)round((float)$purchase['total_amount']*100)||strtoupper((string)($remote['currency'] ?? ''))!=='INR')throw new RuntimeException('Razorpay payment details do not match this purchase.');
    }else json_response(422,['success'=>false,'message'=>'Invalid payment action.']);
    $subscription=vendor_plan_activate($db,$purchase,$paymentId);$db->commit();json_response(200,['success'=>true,'message'=>'Payment verified and your plan is active.','subscription'=>$subscription]);
}catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
