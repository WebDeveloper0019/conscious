<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/razorpay.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';
send_cors_headers();
$method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
$context=require_vendor(true);$vendorId=(string)$context['vendor']['id'];$db=get_db();
if($method!=='GET')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$db->prepare('UPDATE vendor_plan_purchases SET status="expired",updated_at=UTC_TIMESTAMP() WHERE vendor_id=:vendor AND status="pending_payment" AND expires_at<=UTC_TIMESTAMP()')->execute(['vendor'=>$vendorId]);
$plans=$db->query('SELECT * FROM vendor_subscription_plans WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
$featureRows=$db->query('SELECT v.plan_id,f.code,f.name,f.description,f.value_type,f.unit,v.value_json FROM vendor_plan_feature_values v JOIN vendor_plan_features f ON f.id=v.feature_id WHERE f.is_active=1 ORDER BY f.sort_order,f.name')->fetchAll();
$featuresByPlan=[];foreach($featureRows as $feature){$featuresByPlan[$feature['plan_id']][]=['code'=>$feature['code'],'name'=>$feature['name'],'description'=>$feature['description'],'value_type'=>$feature['value_type'],'unit'=>$feature['unit'],'value'=>json_decode((string)$feature['value_json'],true)];}
foreach($plans as &$plan)$plan['features']=$featuresByPlan[$plan['id']]??[];unset($plan);
$current=vendor_current_subscription($db,$vendorId);
$history=$db->prepare('SELECT b.id,b.purchase_number,b.base_amount,b.gst_amount,b.total_amount,b.currency,b.status,b.paid_at,b.created_at,p.code,p.name FROM vendor_plan_purchases b JOIN vendor_subscription_plans p ON p.id=b.plan_id WHERE b.vendor_id=:vendor ORDER BY b.created_at DESC LIMIT 12');
$history->execute(['vendor'=>$vendorId]);
json_response(200,['success'=>true,'plans'=>array_map('vendor_subscription_plan_public',$plans),'current'=>$current ?: null,'purchases'=>$history->fetchAll(),'csrf_token'=>current_csrf_token(),'gateway_available'=>(APP_ENV==='local'||razorpay_is_configured())]);
