<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require_once __DIR__.'/../api/lib/helpers.php';
require_once __DIR__.'/../api/lib/vendor-subscriptions.php';
if (APP_ENV !== 'local') { fwrite(STDERR,"Refusing to run outside the local environment.\n"); exit(1); }

function subscription_check(bool $condition,string $message): void {
    if(!$condition)throw new RuntimeException($message);
    fwrite(STDOUT,"PASS {$message}\n");
}

$db=get_db();$vendorId=uuid_string();$freeVendorId=uuid_string();$pendingVendorId=uuid_string();$purchaseId=uuid_string();$suffix=bin2hex(random_bytes(4));
$db->beginTransaction();
try{
    $db->prepare('INSERT INTO vendors (id,vendor_type,owner_name,display_name,email,mobile,password_hash,email_verified,status,verification_status,onboarding_status,created_at) VALUES (:id,"brand","Plan Test","Plan Test",:email,:mobile,:password,1,"active","approved","completed",UTC_TIMESTAMP())')->execute(['id'=>$vendorId,'email'=>'plan-'.$suffix.'@conscious.test','mobile'=>'9'.str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT),'password'=>password_hash('PlanTest#2026!',PASSWORD_DEFAULT)]);
    $plan=$db->query('SELECT * FROM vendor_subscription_plans WHERE code="udaan"')->fetch();
    subscription_check((bool)$plan,'Udaan plan is seeded');
    $base=(float)$plan['price_ex_gst'];$gst=round($base*(float)$plan['gst_rate']/100,2);
    subscription_check($base===29999.0 && $gst===5399.82,'server plan price produces the expected GST');
    $db->prepare('INSERT INTO vendor_plan_purchases (id,vendor_id,plan_id,purchase_number,base_amount,gst_rate,gst_amount,total_amount,currency,status,provider,provider_order_id,created_at) VALUES (:id,:vendor,:plan,:number,:base,:rate,:gst,:total,"INR","pending_payment","razorpay",:provider_order,UTC_TIMESTAMP())')->execute(['id'=>$purchaseId,'vendor'=>$vendorId,'plan'=>$plan['id'],'number'=>'VSP-TEST-'.strtoupper($suffix),'base'=>$base,'rate'=>$plan['gst_rate'],'gst'=>$gst,'total'=>$base+$gst,'provider_order'=>'order_plan_test_'.$suffix]);
    $purchase=$db->query('SELECT * FROM vendor_plan_purchases WHERE id='.$db->quote($purchaseId))->fetch();
    $subscription=vendor_plan_activate($db,$purchase,'pay_plan_test_'.$suffix);
    subscription_check($subscription['status']==='active','verified payment activates the subscription');
    subscription_check((int)$db->query('SELECT COUNT(*) FROM vendor_subscriptions WHERE purchase_id='.$db->quote($purchaseId))->fetchColumn()===1,'one purchase creates one subscription');
    vendor_plan_activate($db,$purchase,'pay_plan_test_'.$suffix);
    subscription_check((int)$db->query('SELECT COUNT(*) FROM vendor_subscriptions WHERE purchase_id='.$db->quote($purchaseId))->fetchColumn()===1,'subscription activation is idempotent');
    subscription_check((string)$db->query('SELECT status FROM vendor_plan_purchases WHERE id='.$db->quote($purchaseId))->fetchColumn()==='paid','purchase is marked paid only during activation');
    $preserved=vendor_assign_free_plan_after_verification($db,$vendorId);
    subscription_check($preserved['code']==='udaan','automatic assignment preserves an existing active paid plan');
    subscription_check((int)$db->query('SELECT COUNT(*) FROM vendor_plan_purchases WHERE vendor_id='.$db->quote($vendorId).' AND provider="automatic"')->fetchColumn()===0,'existing subscribers do not receive an extra Free Plan purchase');
    $db->prepare('INSERT INTO vendors (id,vendor_type,owner_name,display_name,email,mobile,password_hash,email_verified,status,verification_status,onboarding_status,created_at) VALUES (:id,"artisan","Free Plan Test","Free Plan Test",:email,:mobile,:password,1,"active","approved","completed",UTC_TIMESTAMP())')->execute(['id'=>$freeVendorId,'email'=>'free-plan-'.$suffix.'@conscious.test','mobile'=>'8'.str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT),'password'=>password_hash('PlanTest#2026!',PASSWORD_DEFAULT)]);
    $freeSubscription=vendor_assign_free_plan_after_verification($db,$freeVendorId);
    subscription_check($freeSubscription['code']==='aarambh'&&$freeSubscription['status']==='active','verification automatically activates the Free Plan');
    vendor_assign_free_plan_after_verification($db,$freeVendorId);
    subscription_check((int)$db->query('SELECT COUNT(*) FROM vendor_subscriptions WHERE vendor_id='.$db->quote($freeVendorId))->fetchColumn()===1,'automatic Free Plan assignment is idempotent');
    subscription_check((string)$db->query('SELECT provider FROM vendor_plan_purchases WHERE vendor_id='.$db->quote($freeVendorId))->fetchColumn()==='automatic','automatic Free Plan purchase records its source');
    $productIds=[];
    for($index=1;$index<=5;$index++){
        $productId=uuid_string();$productIds[]=$productId;$productStatus=$index===5?'draft':'approved';
        $db->prepare('INSERT INTO products (id,vendor_id,name,slug,sku,mrp,selling_price,gst_percent,package_weight_grams,status,created_at,updated_at) VALUES (:id,:vendor,:name,:slug,:sku,100,90,5,100,:status,UTC_TIMESTAMP(),UTC_TIMESTAMP())')->execute(['id'=>$productId,'vendor'=>$freeVendorId,'name'=>'Plan Product '.$index,'slug'=>'plan-product-'.$suffix.'-'.$index,'sku'=>'PLAN-'.strtoupper($suffix).'-'.$index,'status'=>$productStatus]);
    }
    $entitlement=vendor_assert_product_listing_capacity($db,$freeVendorId,false);
    subscription_check($entitlement['usage']===5&&$entitlement['remaining']===0,'Free Plan counts drafts in its five product listing limit');
    $creationBlocked=false;try{vendor_assert_product_listing_capacity($db,$freeVendorId,true);}catch(VendorPlanLimitException $error){$creationBlocked=str_contains($error->getMessage(),'including drafts');}
    subscription_check($creationBlocked,'Free Plan blocks creation of a sixth product draft');
    $sixthProductId=uuid_string();$productIds[]=$sixthProductId;
    $db->prepare('INSERT INTO products (id,vendor_id,name,slug,sku,mrp,selling_price,gst_percent,package_weight_grams,status,created_at,updated_at) VALUES (:id,:vendor,:name,:slug,:sku,100,90,5,100,"draft",UTC_TIMESTAMP(),UTC_TIMESTAMP())')->execute(['id'=>$sixthProductId,'vendor'=>$freeVendorId,'name'=>'Plan Product 6','slug'=>'plan-product-'.$suffix.'-6','sku'=>'PLAN-'.strtoupper($suffix).'-6']);
    $skuBlocked=false;try{vendor_assert_sku_capacity($db,$freeVendorId,$sixthProductId);}catch(VendorPlanLimitException $error){$skuBlocked=str_contains($error->getMessage(),'including drafts');}
    subscription_check($skuBlocked,'submission guard also rejects an account above its listing limit');
    $commission=vendor_effective_commission($db,$freeVendorId,$productIds[0]);
    subscription_check($commission['source']==='vendor_plan'&&(float)$commission['percent']===20.0,'active plan commission applies to vendor sales');
    $ruleId=uuid_string();$db->prepare('INSERT INTO commission_rules (id,vendor_id,category_id,commission_percent,fixed_fee,effective_from,status,created_by,created_at) VALUES (:id,:vendor,NULL,3,0,UTC_TIMESTAMP(),"active",:admin,UTC_TIMESTAMP())')->execute(['id'=>$ruleId,'vendor'=>$freeVendorId,'admin'=>uuid_string()]);
    $commission=vendor_effective_commission($db,$freeVendorId,$productIds[0]);
    subscription_check($commission['source']==='vendor_plan'&&(float)$commission['percent']===20.0&&$commission['rule_id']===null,'legacy vendor or category rules cannot override plan commission');
    $db->prepare('INSERT INTO vendors (id,vendor_type,owner_name,display_name,email,mobile,password_hash,email_verified,status,verification_status,onboarding_status,created_at) VALUES (:id,"brand","Pending Plan Test","Pending Plan Test",:email,:mobile,:password,1,"pending","pending","in_progress",UTC_TIMESTAMP())')->execute(['id'=>$pendingVendorId,'email'=>'pending-plan-'.$suffix.'@conscious.test','mobile'=>'7'.str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT),'password'=>password_hash('PlanTest#2026!',PASSWORD_DEFAULT)]);
    $prospective=vendor_product_listing_entitlement($db,$pendingVendorId,true);
    subscription_check($prospective['plan_code']==='aarambh'&&$prospective['limit']===5&&$prospective['provisional']===true,'onboarding vendors receive the Free Plan draft allowance before approval');
    $blocked=false;try{vendor_assign_free_plan_after_verification($db,$pendingVendorId);}catch(RuntimeException $error){$blocked=str_contains($error->getMessage(),'only be assigned after vendor verification');}
    subscription_check($blocked,'unverified vendors cannot receive the automatic Free Plan');
    subscription_check((int)$db->query('SELECT COUNT(*) FROM vendor_plan_purchases WHERE vendor_id='.$db->quote($pendingVendorId))->fetchColumn()===0,'blocked automatic assignment leaves no purchase record');
    $db->rollBack();
    $transactionRequired=false;try{vendor_assign_free_plan_after_verification($db,$freeVendorId);}catch(LogicException $error){$transactionRequired=str_contains($error->getMessage(),'requires an active database transaction');}
    subscription_check($transactionRequired,'automatic Free Plan assignment cannot run outside a transaction');
    fwrite(STDOUT,"Vendor subscription tests passed.\n");
}catch(Throwable $error){if($db->inTransaction())$db->rollBack();fwrite(STDERR,'FAIL '.$error->getMessage()."\n");exit(1);}
