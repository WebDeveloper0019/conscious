<?php
declare(strict_types=1);

if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/../api/lib/helpers.php';
if(APP_ENV!=='local'){fwrite(STDERR,"Refusing to run outside the local environment.\n");exit(1);}

function plan_management_check(bool $condition,string $message): void {
    if(!$condition)throw new RuntimeException($message);
    fwrite(STDOUT,"PASS {$message}\n");
}

$db=get_db();$featureId=uuid_string();
$db->beginTransaction();
try{
    plan_management_check((int)$db->query('SELECT COUNT(*) FROM permissions WHERE code="vendor_plans.manage"')->fetchColumn()===1,'dedicated vendor plan permission exists');
    plan_management_check((int)$db->query('SELECT COUNT(*) FROM role_permissions rp JOIN roles r ON r.id=rp.role_id JOIN permissions p ON p.id=rp.permission_id WHERE r.code="admin_super" AND p.code="vendor_plans.manage"')->fetchColumn()===1,'super admin receives vendor plan permission');
    $free=$db->query('SELECT * FROM vendor_subscription_plans WHERE code="aarambh"')->fetch();
    plan_management_check((bool)$free&&(int)$free['sku_limit']===5&&(float)$free['commission_percent']===20.0,'Free Plan has managed listing and commission values');
    $duplicateListingBenefits=0;foreach($db->query("SELECT benefits_json FROM vendor_subscription_plans WHERE code IN ('aarambh','udaan','vistaar','shikhar')")->fetchAll(PDO::FETCH_COLUMN) as $benefitsJson){foreach(json_decode((string)$benefitsJson,true)?:[] as $benefit){if(preg_match('/^(?:up to\s+\d+|unlimited)\s+(?:active\s+)?(?:skus?|product\s+listings?)$/i',(string)$benefit))$duplicateListingBenefits++;}}
    plan_management_check($duplicateListingBenefits===0,'SKU limit is not duplicated as a standard plan benefit');
    $matrixFeatureCount=(int)$db->query("SELECT COUNT(*) FROM vendor_plan_features WHERE code IN ('event_stall_access','creator_shop_collaborations','featured_placement','manager_ai_assistant','product_photoshoot','dedicated_brand_page','training_skill_development','global_exposure','marketing_social_promotion','b2b_seasonal_gifting_priority','conscious_store_smart_vending','analytics_dashboard','settlement_cycle','customer_support')")->fetchColumn();
    plan_management_check($matrixFeatureCount===14,'complete 14-row support feature matrix is managed by admin');
    $matrixValueCount=(int)$db->query("SELECT COUNT(*) FROM vendor_plan_feature_values v JOIN vendor_plan_features f ON f.id=v.feature_id JOIN vendor_subscription_plans p ON p.id=v.plan_id WHERE f.code IN ('event_stall_access','creator_shop_collaborations','featured_placement','manager_ai_assistant','product_photoshoot','dedicated_brand_page','training_skill_development','global_exposure','marketing_social_promotion','b2b_seasonal_gifting_priority','conscious_store_smart_vending','analytics_dashboard','settlement_cycle','customer_support') AND p.code IN ('aarambh','udaan','vistaar','shikhar')")->fetchColumn();
    plan_management_check($matrixValueCount===56,'all four plans have values for every support feature');
    $db->prepare('INSERT INTO vendor_plan_features (id,code,name,description,value_type,unit,sort_order,is_active,created_at) VALUES (:id,:code,"Meta Help","Managed metadata assistance","boolean",NULL,100,1,UTC_TIMESTAMP())')->execute(['id'=>$featureId,'code'=>'meta_help_test_'.bin2hex(random_bytes(3))]);
    $db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_at) VALUES (:plan,:feature,:value,UTC_TIMESTAMP())')->execute(['plan'=>$free['id'],'feature'=>$featureId,'value'=>json_encode(true)]);
    $value=$db->prepare('SELECT value_json FROM vendor_plan_feature_values WHERE plan_id=:plan AND feature_id=:feature');$value->execute(['plan'=>$free['id'],'feature'=>$featureId]);
    plan_management_check(json_decode((string)$value->fetchColumn(),true)===true,'custom feature values can be assigned per plan');
    $api=(string)file_get_contents(__DIR__.'/../api/admin/vendor-plans.php');
    plan_management_check(str_contains($api,"require_admin('vendor_plans.manage')")&&str_contains($api,"admin.vendor_plan_features_synced"),'plan management API is permission-protected and audited');
    plan_management_check(str_contains($api,'if(admin_plan_reserved_listing_benefit($benefit))continue'),'legacy SKU benefit text is removed without blocking other plan changes');
    $adminUi=(string)file_get_contents(__DIR__.'/../portals/modules/admin/assets/js/vendor-plans-live.js');
    plan_management_check(str_contains($api,'admin_plan_management_state($db)')&&str_contains($adminUi,'applyState(result, result.message)'),'admin plan saves return and render committed values immediately');
    $vendorReview=(string)file_get_contents(__DIR__.'/../api/vendor/product-review.php');$adminReview=(string)file_get_contents(__DIR__.'/../api/admin/products.php');$vendorProducts=(string)file_get_contents(__DIR__.'/../api/vendor/products.php');$vendorCatalog=(string)file_get_contents(__DIR__.'/../portals/modules/vendor/assets/js/catalog-live.js');
    plan_management_check(str_contains($vendorProducts,'vendor_assert_product_listing_capacity($db,$vendorId,true)')&&str_contains($vendorReview,'vendor_assert_sku_capacity')&&str_contains($adminReview,'vendor_assert_sku_capacity'),'product listing limits are enforced at draft creation, submission and approval');
    plan_management_check(str_contains($vendorProducts,"'plan_listing'=>vendor_product_listing_entitlement")&&str_contains($vendorCatalog,'drafts included')&&str_contains($vendorCatalog,'canCreateProduct'),'vendor catalog displays and applies the plan listing allowance');
    $checkout=(string)file_get_contents(__DIR__.'/../api/user/checkout-place-v2.php');
    plan_management_check(str_contains($checkout,'vendor_effective_commission')&&str_contains($checkout,"'plan_id'=>\$commission['plan_id']"),'checkout snapshots plan commission provenance');
    $subscriptions=(string)file_get_contents(__DIR__.'/../api/lib/vendor-subscriptions.php');
    plan_management_check(!str_contains(substr($subscriptions,strpos($subscriptions,'function vendor_effective_commission'),strpos($subscriptions,'function vendor_assign_free_plan_after_verification')-strpos($subscriptions,'function vendor_effective_commission')),'commission_rules'),'commission calculation is controlled only by the active vendor plan');
    $upgrade=(string)file_get_contents(__DIR__.'/../portals/modules/vendor/assets/js/upgrade.js');
    plan_management_check(str_contains($upgrade,'renderCatalogue(state.plans)')&&str_contains($upgrade,'renderComparison(plans)'),'vendor plan catalogue and comparison use managed API data');
    $db->rollBack();fwrite(STDOUT,"Vendor plan management tests passed.\n");
}catch(Throwable $error){if($db->inTransaction())$db->rollBack();fwrite(STDERR,'FAIL '.$error->getMessage()."\n");exit(1);}
