<?php
declare(strict_types=1);
require_once __DIR__.'/notifications.php';

function vendor_subscription_plan_public(array $plan): array {
    return [
        'id'=>(string)$plan['id'],'code'=>(string)$plan['code'],'name'=>(string)$plan['name'],
        'description'=>(string)$plan['description'],'price_ex_gst'=>(float)$plan['price_ex_gst'],
        'gst_rate'=>(float)$plan['gst_rate'],'term_months'=>(int)$plan['term_months'],
        'sku_limit'=>$plan['sku_limit']===null?null:(int)$plan['sku_limit'],'commission_percent'=>(float)$plan['commission_percent'],
        'event_discount_percent'=>(float)($plan['event_discount_percent']??0),'event_discount_limit'=>$plan['event_discount_limit']===null?null:(int)$plan['event_discount_limit'],'event_priority_booth'=>(bool)($plan['event_priority_booth']??false),'settlement_days'=>(int)($plan['settlement_days']??21),'priority_payout'=>(bool)($plan['priority_payout']??false),'analytics_level'=>(string)($plan['analytics_level']??'basic'),'analytics_history_months'=>($plan['analytics_history_months']??null)===null?null:(int)$plan['analytics_history_months'],'analytics_custom_reports'=>(bool)($plan['analytics_custom_reports']??false),'featured_placement_mode'=>(string)($plan['featured_placement_mode']??'none'),'featured_days_per_month'=>(int)($plan['featured_days_per_month']??0),'featured_banner_limit'=>(int)($plan['featured_banner_limit']??0),'brand_page_level'=>(string)($plan['brand_page_level']??'basic'),'brand_gallery_limit'=>(int)($plan['brand_gallery_limit']??0),'brand_testimonial_limit'=>(int)($plan['brand_testimonial_limit']??0),'brand_video_enabled'=>(bool)($plan['brand_video_enabled']??false),
        'is_trial'=>(bool)$plan['is_trial'],'benefits'=>json_decode((string)($plan['benefits_json'] ?? '[]'),true) ?: [],
        'features'=>$plan['features']??[],
    ];
}

function vendor_current_subscription(PDO $db,string $vendorId,bool $forUpdate=false): ?array {
    $db->prepare('UPDATE vendor_subscriptions SET status="expired",updated_at=UTC_TIMESTAMP() WHERE vendor_id=:vendor AND status="active" AND ends_at<=UTC_TIMESTAMP()')->execute(['vendor'=>$vendorId]);
    $sql='SELECT s.*,p.code,p.name,p.price_ex_gst,p.gst_rate,p.term_months,p.sku_limit,p.commission_percent,p.event_discount_percent,p.event_discount_limit,p.event_priority_booth,p.settlement_days,p.priority_payout,p.analytics_level,p.analytics_history_months,p.analytics_custom_reports,p.featured_placement_mode,p.featured_days_per_month,p.featured_banner_limit,p.brand_page_level,p.brand_gallery_limit,p.brand_testimonial_limit,p.brand_video_enabled FROM vendor_subscriptions s JOIN vendor_subscription_plans p ON p.id=s.plan_id WHERE s.vendor_id=:vendor AND s.status="active" AND s.ends_at>UTC_TIMESTAMP() ORDER BY s.ends_at DESC LIMIT 1'.($forUpdate?' FOR UPDATE':'');
    $stmt=$db->prepare($sql);$stmt->execute(['vendor'=>$vendorId]);$row=$stmt->fetch();return $row ?: null;
}

class VendorPlanLimitException extends RuntimeException {}
class VendorPlanCommissionException extends RuntimeException {}

function vendor_product_listing_entitlement(PDO $db,string $vendorId,bool $forUpdate=false): array {
    $subscription=vendor_current_subscription($db,$vendorId,$forUpdate);
    $provisional=false;
    if(!$subscription){
        $vendorSql='SELECT status,verification_status,onboarding_status FROM vendors WHERE id=:vendor LIMIT 1'.($forUpdate?' FOR UPDATE':'');
        $vendorStmt=$db->prepare($vendorSql);$vendorStmt->execute(['vendor'=>$vendorId]);$vendor=$vendorStmt->fetch();
        $draftingStatuses=['not_submitted','pending','submitted','under_review','changes_requested','demo_fixture'];
        if(!$vendor||in_array((string)$vendor['status'],['suspended','blocked','inactive'],true)||!in_array((string)$vendor['verification_status'],$draftingStatuses,true)){
            throw new VendorPlanLimitException('An active vendor plan is required before creating products.');
        }
        $planSql='SELECT id AS plan_id,code,name,sku_limit FROM vendor_subscription_plans WHERE code="aarambh" AND is_active=1 LIMIT 1'.($forUpdate?' FOR UPDATE':'');
        $planStmt=$db->prepare($planSql);$planStmt->execute();$subscription=$planStmt->fetch();
        if(!$subscription)throw new VendorPlanLimitException('The Free Plan is unavailable, so new onboarding drafts are temporarily disabled.');
        $provisional=true;
    }
    $usageStmt=$db->prepare('SELECT COUNT(*) FROM products WHERE vendor_id=:vendor');
    $usageStmt->execute(['vendor'=>$vendorId]);$usage=(int)$usageStmt->fetchColumn();
    $limit=$subscription['sku_limit']===null?null:(int)$subscription['sku_limit'];
    return [
        'plan_id'=>(string)$subscription['plan_id'],'plan_code'=>(string)$subscription['code'],
        'plan_name'=>(string)$subscription['name'],'limit'=>$limit,'usage'=>$usage,'provisional'=>$provisional,
        'remaining'=>$limit===null?null:max(0,$limit-$usage),
    ];
}

function vendor_assert_product_listing_capacity(PDO $db,string $vendorId,bool $creating=false): array {
    if(!$db->inTransaction())throw new LogicException('Product listing capacity checks require an active database transaction.');
    $entitlement=vendor_product_listing_entitlement($db,$vendorId,true);
    $projected=$entitlement['usage']+($creating?1:0);
    if($entitlement['limit']!==null&&$projected>$entitlement['limit']){
        throw new VendorPlanLimitException('Your '.$entitlement['plan_name'].' plan allows '.$entitlement['limit'].' total product listing'.($entitlement['limit']===1?'':'s').', including drafts. Edit an existing product or upgrade the plan to add another.');
    }
    $entitlement['projected_usage']=$projected;
    return $entitlement;
}

function vendor_assert_sku_capacity(PDO $db,string $vendorId,string $productId): array {
    return vendor_assert_product_listing_capacity($db,$vendorId,false);
}

function vendor_effective_commission(PDO $db,string $vendorId,string $productId): array {
    $subscription=vendor_current_subscription($db,$vendorId);
    if(!$subscription)throw new VendorPlanCommissionException('This product cannot be ordered because its vendor does not have an active plan.');
    return ['percent'=>(float)$subscription['commission_percent'],'fixed_fee'=>0.0,'source'=>'vendor_plan','rule_id'=>null,'plan_id'=>(string)$subscription['plan_id']];
}

function vendor_event_stall_quote(PDO $db,string $vendorId,float $standardFee,bool $forUpdate=false): array {
    $subscription=vendor_current_subscription($db,$vendorId,$forUpdate);
    if(!$subscription)throw new VendorPlanCommissionException('An active vendor plan is required before applying for an event stall.');
    $limit=$subscription['event_discount_limit']===null?null:(int)$subscription['event_discount_limit'];
    $usageStmt=$db->prepare('SELECT COUNT(*) FROM event_vendor_applications WHERE subscription_id=:subscription AND plan_discount_percent>0 AND status="approved" AND payment_status IN ("pending","paid","not_required")');
    $usageStmt->execute(['subscription'=>$subscription['id']]);$used=(int)$usageStmt->fetchColumn();
    $eligible=(float)$subscription['event_discount_percent']>0&&($limit===null||$used<$limit);
    $percent=$eligible?(float)$subscription['event_discount_percent']:0.0;
    $standard=max(0,round($standardFee,2));$discount=round($standard*$percent/100,2);
    return [
        'subscription_id'=>(string)$subscription['id'],'plan_id'=>(string)$subscription['plan_id'],
        'plan_code'=>(string)$subscription['code'],'plan_name'=>(string)$subscription['name'],
        'standard_fee'=>$standard,'discount_percent'=>$percent,'discount_amount'=>$discount,
        'final_fee'=>max(0,round($standard-$discount,2)),'discount_limit'=>$limit,'discount_used'=>$used,
        'discount_remaining'=>$limit===null?null:max(0,$limit-$used),'priority_booth'=>(bool)$subscription['event_priority_booth'],
    ];
}

function vendor_assign_free_plan_after_verification(PDO $db,string $vendorId): array {
    if(!$db->inTransaction())throw new LogicException('Automatic Free Plan assignment requires an active database transaction.');
    $vendorStmt=$db->prepare('SELECT status,verification_status,onboarding_status FROM vendors WHERE id=:vendor LIMIT 1 FOR UPDATE');
    $vendorStmt->execute(['vendor'=>$vendorId]);$vendor=$vendorStmt->fetch();
    if(!$vendor)throw new RuntimeException('The vendor account does not exist.');
    if((string)$vendor['status']!=='active'||(string)$vendor['verification_status']!=='approved'||(string)$vendor['onboarding_status']!=='completed'){
        throw new RuntimeException('The Free Plan can only be assigned after vendor verification is fully approved.');
    }

    $current=vendor_current_subscription($db,$vendorId,true);
    if($current)return $current;

    $planStmt=$db->prepare('SELECT * FROM vendor_subscription_plans WHERE code="aarambh" AND is_active=1 FOR UPDATE');
    $planStmt->execute();$plan=$planStmt->fetch();
    if(!$plan)throw new RuntimeException('The Free Plan is not available. Activate the Aarambh plan before approving vendors.');
    if((float)$plan['price_ex_gst']!==0.0||(float)$plan['gst_rate']!==0.0||(int)$plan['is_trial']!==1||(int)$plan['term_months']<1||(int)$plan['term_months']>12){
        throw new RuntimeException('The Aarambh plan configuration is not safe for automatic Free Plan activation.');
    }

    $purchaseNumber='VSP-FREE-'.strtoupper(substr(hash('sha256',$vendorId),0,30));
    $purchaseStmt=$db->prepare('SELECT * FROM vendor_plan_purchases WHERE purchase_number=:number LIMIT 1 FOR UPDATE');
    $purchaseStmt->execute(['number'=>$purchaseNumber]);$purchase=$purchaseStmt->fetch();
    if(!$purchase){
        $purchaseId=uuid_string();
        $db->prepare('INSERT INTO vendor_plan_purchases (id,vendor_id,plan_id,purchase_number,base_amount,gst_rate,gst_amount,total_amount,currency,status,provider,provider_order_id,created_at) VALUES (:id,:vendor,:plan,:number,0,0,0,0,"INR","pending_payment","automatic",:provider_order,UTC_TIMESTAMP())')->execute([
            'id'=>$purchaseId,'vendor'=>$vendorId,'plan'=>$plan['id'],'number'=>$purchaseNumber,
            'provider_order'=>'verification_'.substr(hash('sha256',$vendorId),0,32),
        ]);
        $purchaseStmt->execute(['number'=>$purchaseNumber]);$purchase=$purchaseStmt->fetch();
    }
    if(!$purchase
        ||(string)$purchase['vendor_id']!==$vendorId
        ||(string)$purchase['plan_id']!==(string)$plan['id']
        ||(string)$purchase['provider']!=='automatic'
        ||!in_array((string)$purchase['status'],['pending_payment','paid'],true)
        ||(float)$purchase['base_amount']!==0.0
        ||(float)$purchase['gst_amount']!==0.0
        ||(float)$purchase['total_amount']!==0.0
        ||strtoupper((string)$purchase['currency'])!=='INR'){
        throw new RuntimeException('The automatic Free Plan purchase record failed its integrity checks.');
    }

    return vendor_plan_activate($db,$purchase,'automatic_verification');
}

function vendor_plan_activate(PDO $db,array $purchase,string $paymentId): array {
    if(!$db->inTransaction())throw new LogicException('Subscription activation requires an active database transaction.');
    $purchaseId=trim((string)($purchase['id'] ?? ''));$paymentId=trim($paymentId);
    if($purchaseId===''||$paymentId===''||mb_strlen($paymentId)>190)throw new RuntimeException('Valid subscription purchase and payment references are required.');
    $purchaseStmt=$db->prepare('SELECT * FROM vendor_plan_purchases WHERE id=:purchase LIMIT 1 FOR UPDATE');
    $purchaseStmt->execute(['purchase'=>$purchaseId]);$purchase=$purchaseStmt->fetch();
    if(!$purchase)throw new RuntimeException('The subscription purchase does not exist.');
    if(!in_array((string)$purchase['status'],['pending_payment','failed','expired','paid'],true))throw new RuntimeException('This subscription purchase cannot be activated from its current status.');
    $base=(float)$purchase['base_amount'];$gst=(float)$purchase['gst_amount'];$total=(float)$purchase['total_amount'];
    if($base<0||$gst<0||$total<0||abs(($base+$gst)-$total)>0.01||strtoupper((string)$purchase['currency'])!=='INR')throw new RuntimeException('The subscription purchase totals failed their integrity checks.');

    $existing=$db->prepare('SELECT s.*,p.code,p.name FROM vendor_subscriptions s JOIN vendor_subscription_plans p ON p.id=s.plan_id WHERE s.purchase_id=:purchase LIMIT 1 FOR UPDATE');
    $existing->execute(['purchase'=>$purchaseId]);
    if($subscription=$existing->fetch())return $subscription;
    $planStmt=$db->prepare('SELECT * FROM vendor_subscription_plans WHERE id=:plan AND is_active=1 FOR UPDATE');
    $planStmt->execute(['plan'=>$purchase['plan_id']]);$plan=$planStmt->fetch();
    if(!$plan)throw new RuntimeException('This subscription plan is no longer available.');
    if((int)$plan['term_months']<1||(int)$plan['term_months']>120)throw new RuntimeException('This subscription plan has an invalid term.');
    $vendorId=(string)$purchase['vendor_id'];
    if((string)$purchase['provider']==='automatic'){
        if((string)$plan['code']!=='aarambh'||$base!==0.0||$gst!==0.0||$total!==0.0||$paymentId!=='automatic_verification')throw new RuntimeException('Automatic activation is restricted to the verified-vendor Free Plan.');
        $vendorStmt=$db->prepare('SELECT status,verification_status,onboarding_status FROM vendors WHERE id=:vendor LIMIT 1 FOR UPDATE');
        $vendorStmt->execute(['vendor'=>$vendorId]);$vendor=$vendorStmt->fetch();
        if(!$vendor||(string)$vendor['status']!=='active'||(string)$vendor['verification_status']!=='approved'||(string)$vendor['onboarding_status']!=='completed')throw new RuntimeException('Automatic Free Plan activation requires a fully approved vendor.');
    }
    $current=vendor_current_subscription($db,$vendorId,true);
    $startsAt=new DateTimeImmutable('now',new DateTimeZone('UTC'));
    if($current && (string)$current['plan_id']===(string)$plan['id']){
        $currentEnd=new DateTimeImmutable((string)$current['ends_at'],new DateTimeZone('UTC'));
        if($currentEnd>$startsAt)$startsAt=$currentEnd;
    }elseif($current){
        $db->prepare('UPDATE vendor_subscriptions SET status="superseded",cancelled_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$current['id']]);
    }
    $endsAt=$startsAt->modify('+'.(int)$plan['term_months'].' months');
    $subscriptionId=uuid_string();
    $db->prepare('INSERT INTO vendor_subscriptions (id,vendor_id,plan_id,purchase_id,status,starts_at,ends_at,created_at) VALUES (:id,:vendor,:plan,:purchase,"active",:starts,:ends,UTC_TIMESTAMP())')->execute(['id'=>$subscriptionId,'vendor'=>$vendorId,'plan'=>$plan['id'],'purchase'=>$purchaseId,'starts'=>$startsAt->format('Y-m-d H:i:s'),'ends'=>$endsAt->format('Y-m-d H:i:s')]);
    $db->prepare('UPDATE vendor_plan_purchases SET status="paid",provider_payment_id=:payment,paid_at=UTC_TIMESTAMP(),failure_reason=NULL,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['payment'=>$paymentId,'id'=>$purchaseId]);
    create_notification('vendor',$vendorId,'subscription_activated',$plan['name'].' plan activated','Your '.$plan['name'].' benefits are active until '.$endsAt->format('d M Y').'.','../upgrade.php',['subscription_id'=>$subscriptionId,'purchase_id'=>$purchaseId]);
    audit_event('vendor.subscription_activated','vendor_subscription',$subscriptionId,['vendor_id'=>$vendorId,'plan_code'=>$plan['code'],'purchase_id'=>$purchaseId,'payment_id'=>$paymentId]);
    return ['id'=>$subscriptionId,'vendor_id'=>$vendorId,'plan_id'=>$plan['id'],'code'=>$plan['code'],'name'=>$plan['name'],'status'=>'active','starts_at'=>$startsAt->format('Y-m-d H:i:s'),'ends_at'=>$endsAt->format('Y-m-d H:i:s')];
}

function process_vendor_subscription_webhook(PDO $db,string $providerOrderId,string $providerPaymentId,string $eventType,?float $amount,string $currency,array $paymentEntity): ?array {
    $stmt=$db->prepare('SELECT * FROM vendor_plan_purchases WHERE provider="razorpay" AND provider_order_id=:provider_order FOR UPDATE');
    $stmt->execute(['provider_order'=>$providerOrderId]);$purchase=$stmt->fetch();
    if(!$purchase)return null;
    if($amount!==null && abs((float)$purchase['total_amount']-$amount)>0.01)throw new RuntimeException('Razorpay payment amount does not match the plan purchase.');
    if(strtoupper($currency)!==strtoupper((string)$purchase['currency']))throw new RuntimeException('Razorpay payment currency does not match the plan purchase.');
    if($eventType==='payment.failed'){
        $reason=mb_substr(trim((string)($paymentEntity['error_description'] ?? $paymentEntity['error_reason'] ?? 'Razorpay payment failed.')),0,500);
        $db->prepare('UPDATE vendor_plan_purchases SET status="failed",failure_reason=:reason,updated_at=UTC_TIMESTAMP() WHERE id=:id AND status<>"paid"')->execute(['reason'=>$reason,'id'=>$purchase['id']]);
        return ['purchase_id'=>$purchase['id'],'status'=>'failed'];
    }
    $subscription=vendor_plan_activate($db,$purchase,$providerPaymentId);
    return ['purchase_id'=>$purchase['id'],'subscription_id'=>$subscription['id'],'status'=>'paid'];
}

function process_event_application_webhook(PDO $db,string $providerOrderId,string $providerPaymentId,string $eventType,?float $amount,string $currency,array $paymentEntity): ?array {
    $stmt=$db->prepare('SELECT * FROM event_vendor_applications WHERE payment_reference=:provider_order FOR UPDATE');$stmt->execute(['provider_order'=>$providerOrderId]);$application=$stmt->fetch();if(!$application)return null;
    if((string)$application['status']!=='approved')throw new RuntimeException('This event application is no longer approved.');
    if($amount!==null&&abs((float)$application['fee_amount']-$amount)>0.01)throw new RuntimeException('Razorpay payment amount does not match the event stall fee.');
    if(strtoupper($currency)!=='INR')throw new RuntimeException('Event stall payments must use INR.');
    if($eventType==='payment.failed')return ['application_id'=>$application['id'],'status'=>'failed'];
    if((string)$application['payment_status']==='paid')return ['application_id'=>$application['id'],'status'=>'paid'];
    if((string)$application['payment_status']!=='pending')throw new RuntimeException('This event stall payment is not pending.');
    $allocation='EST-'.strtoupper(substr(hash('sha256',(string)$application['id']),0,20));
    $db->prepare('UPDATE event_vendor_applications SET payment_status="paid",provider_payment_id=:payment,paid_at=UTC_TIMESTAMP(),allocation_number=:allocation,allocated_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['payment'=>$providerPaymentId,'allocation'=>$allocation,'id'=>$application['id']]);
    return ['application_id'=>$application['id'],'status'=>'paid','allocation_number'=>$allocation];
}
