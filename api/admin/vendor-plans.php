<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/admin.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';

send_cors_headers();
$context=require_admin('vendor_plans.manage');
$db=get_db();
$method=$_SERVER['REQUEST_METHOD']??'GET';

function admin_plan_uuid(string $value,string $label): string {
    if(!preg_match('/^[a-f0-9-]{36}$/i',$value))json_response(422,['success'=>false,'message'=>$label.' is invalid.']);
    return $value;
}

function admin_plan_feature_value(string $type,mixed $value): mixed {
    if($type==='boolean')return filter_var($value,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE)??json_response(422,['success'=>false,'message'=>'Boolean feature values must be true or false.']);
    if($type==='integer'){
        $parsed=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000]]);
        if($parsed===false)json_response(422,['success'=>false,'message'=>'Integer feature values must be between 0 and 1,000,000,000.']);
        return $parsed;
    }
    if($type==='decimal'){
        if(!is_numeric($value)||(float)$value<0||(float)$value>1000000000)json_response(422,['success'=>false,'message'=>'Decimal feature values must be between 0 and 1,000,000,000.']);
        return round((float)$value,4);
    }
    $text=trim((string)$value);
    if($text===''||mb_strlen($text)>500)json_response(422,['success'=>false,'message'=>'Text feature values must contain 1 to 500 characters.']);
    return $text;
}

function admin_plan_reserved_listing_benefit(string $benefit): bool {
    return preg_match('/^(?:up to\s+\d+|unlimited)\s+(?:active\s+)?(?:skus?|product\s+listings?)$/i',trim($benefit))===1;
}

function admin_plan_payload(array $body,?array $existing=null): array {
    $name=trim((string)($body['name']??''));$description=trim((string)($body['description']??''));
    if(mb_strlen($name)<2||mb_strlen($name)>80)json_response(422,['success'=>false,'message'=>'Plan name must contain 2 to 80 characters.']);
    if(mb_strlen($description)<10||mb_strlen($description)>300)json_response(422,['success'=>false,'message'=>'Plan description must contain 10 to 300 characters.']);
    foreach(['price_ex_gst','gst_rate','commission_percent','event_discount_percent'] as $field)if(!isset($body[$field])||!is_numeric($body[$field]))json_response(422,['success'=>false,'message'=>'Plan price, GST, commission and event discount must be valid numbers.']);
    $price=round((float)$body['price_ex_gst'],2);$gst=round((float)$body['gst_rate'],2);$commission=round((float)$body['commission_percent'],2);$eventDiscount=round((float)$body['event_discount_percent'],2);
    if($price<0||$price>10000000||$gst<0||$gst>100||$commission<0||$commission>100||$eventDiscount<0||$eventDiscount>100)json_response(422,['success'=>false,'message'=>'Plan price, tax, commission or event discount is outside its allowed range.']);
    $term=filter_var($body['term_months']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>120]]);
    $sort=filter_var($body['sort_order']??100,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>999]]);
    if($term===false||$sort===false)json_response(422,['success'=>false,'message'=>'Plan duration or display order is invalid.']);
    $unlimited=!empty($body['sku_unlimited']);$sku=null;
    if(!$unlimited){$sku=filter_var($body['sku_limit']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);if($sku===false)json_response(422,['success'=>false,'message'=>'SKU limit must be between 1 and 1,000,000, or unlimited.']);}
    $eventUnlimited=!empty($body['event_discount_unlimited']);$eventLimit=null;
    if(!$eventUnlimited){$eventLimit=filter_var($body['event_discount_limit']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000]]);if($eventLimit===false)json_response(422,['success'=>false,'message'=>'Discounted event limit must be between 0 and 1,000, or unlimited.']);}
    $benefits=$body['benefits']??[];if(!is_array($benefits)||count($benefits)>50)json_response(422,['success'=>false,'message'=>'A plan can contain at most 50 standard benefits.']);
    $clean=[];foreach($benefits as $benefit){$benefit=trim((string)$benefit);if($benefit===''||mb_strlen($benefit)>150)json_response(422,['success'=>false,'message'=>'Each benefit must contain 1 to 150 characters.']);if(admin_plan_reserved_listing_benefit($benefit))continue;$clean[]=$benefit;}
    $trial=!empty($body['is_trial']);$active=!empty($body['is_active']);
    if(($existing['code']??$body['code']??'')==='aarambh'&&($price!==0.0||$gst!==0.0||!$trial||!$active||$sku===null||$term>12))json_response(422,['success'=>false,'message'=>'Aarambh is the protected automatic Free Plan: it must stay active, free, trial-enabled, SKU-limited and no longer than 12 months.']);
    $settlementDays=filter_var($body['settlement_days']??15,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>365]]);if($settlementDays===false)json_response(422,['success'=>false,'message'=>'Settlement cycle must be between 0 and 365 days.']);
    $analyticsLevel=trim((string)($body['analytics_level']??'basic'));if(!in_array($analyticsLevel,['basic','standard','advanced','bi'],true))json_response(422,['success'=>false,'message'=>'Choose a valid analytics dashboard level.']);
    $analyticsUnlimited=!empty($body['analytics_history_unlimited']);$analyticsMonths=null;if(!$analyticsUnlimited){$analyticsMonths=filter_var($body['analytics_history_months']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>120]]);if($analyticsMonths===false)json_response(422,['success'=>false,'message'=>'Analytics history must be between 1 and 120 months, or unlimited.']);}
    $featuredMode=trim((string)($body['featured_placement_mode']??'none'));if(!in_array($featuredMode,['none','monthly_week','rotation','always_on'],true))json_response(422,['success'=>false,'message'=>'Choose a valid featured banner placement mode.']);
    $featuredDays=$featuredMode==='monthly_week'?filter_var($body['featured_days_per_month']??7,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>31]]):0;if($featuredDays===false)json_response(422,['success'=>false,'message'=>'Monthly featured banner days must be between 1 and 31.']);
    $featuredLimit=filter_var($body['featured_banner_limit']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10]]);if($featuredLimit===false||($featuredMode==='none'&&$featuredLimit!==0)||($featuredMode!=='none'&&$featuredLimit<1))json_response(422,['success'=>false,'message'=>'Banner limit must be 0 when placement is disabled, or between 1 and 10 when enabled.']);
    $brandLevel=trim((string)($body['brand_page_level']??'basic'));if(!in_array($brandLevel,['basic','standard','story','enhanced'],true))json_response(422,['success'=>false,'message'=>'Choose a valid store page level.']);$galleryLimit=filter_var($body['brand_gallery_limit']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>30]]);$testimonialLimit=filter_var($body['brand_testimonial_limit']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>20]]);if($galleryLimit===false||$testimonialLimit===false)json_response(422,['success'=>false,'message'=>'Store gallery or testimonial limit is invalid.']);$videoEnabled=!empty($body['brand_video_enabled'])?1:0;if($brandLevel!=='enhanced'&&($testimonialLimit>0||$videoEnabled))json_response(422,['success'=>false,'message'=>'Video and testimonials require the Enhanced store page level.']);if(!in_array($brandLevel,['story','enhanced'],true)&&$galleryLimit>0)json_response(422,['success'=>false,'message'=>'Story gallery images require the Story or Enhanced store page level.']);
    return ['name'=>$name,'description'=>$description,'price'=>$price,'gst'=>$gst,'term'=>$term,'sku'=>$sku,'commission'=>$commission,'event_discount'=>$eventDiscount,'event_limit'=>$eventLimit,'event_priority'=>!empty($body['event_priority_booth'])?1:0,'settlement_days'=>$settlementDays,'priority_payout'=>!empty($body['priority_payout'])?1:0,'analytics_level'=>$analyticsLevel,'analytics_months'=>$analyticsMonths,'analytics_custom'=>!empty($body['analytics_custom_reports'])?1:0,'featured_mode'=>$featuredMode,'featured_days'=>$featuredDays,'featured_limit'=>$featuredLimit,'brand_level'=>$brandLevel,'brand_gallery'=>$galleryLimit,'brand_testimonials'=>$testimonialLimit,'brand_video'=>$videoEnabled,'trial'=>$trial?1:0,'sort'=>$sort,'active'=>$active?1:0,'benefits'=>json_encode(array_values($clean),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)];
}

function admin_sync_event_stall_feature(PDO $db,string $planId,array $data,string $adminId): void {
    $feature=$db->query('SELECT id FROM vendor_plan_features WHERE code="event_stall_access" LIMIT 1')->fetch();
    if(!$feature)return;
    $percent=(float)$data['event_discount'];$limit=$data['event_limit'];
    if($percent<=0){$value='Standard rate applies';}
    elseif($limit===null){$value=rtrim(rtrim(number_format($percent,2,'.',''),'0'),'.').'% off every event';}
    else{$value=rtrim(rtrim(number_format($percent,2,'.',''),'0'),'.').'% off every event, limited to '.(int)$limit.' events';}
    if(!empty($data['event_priority']))$value.=' + priority booth location throughout the plan term';
    $db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$feature['id'],'value'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'admin'=>$adminId]);
}
function admin_sync_settlement_feature(PDO $db,string $planId,array $data,string $adminId): void {$feature=$db->query('SELECT id FROM vendor_plan_features WHERE code="settlement_cycle" LIMIT 1')->fetch();if(!$feature)return;$value=(int)$data['settlement_days'].' days'.(!empty($data['priority_payout'])?', priority payout':'');$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$feature['id'],'value'=>json_encode($value),'admin'=>$adminId]);}
function admin_sync_analytics_feature(PDO $db,string $planId,array $data,string $adminId): void {$feature=$db->query('SELECT id FROM vendor_plan_features WHERE code="analytics_dashboard" LIMIT 1')->fetch();if(!$feature)return;$labels=['basic'=>'Basic','standard'=>'Standard','advanced'=>'Advanced sales + customer insights/month','bi'=>'Full BI suite'];$value=$labels[$data['analytics_level']]??'Basic';if($data['analytics_level']==='bi'&&!empty($data['analytics_custom']))$value.=' + custom reports';$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$feature['id'],'value'=>json_encode($value),'admin'=>$adminId]);}
function admin_sync_featured_placement(PDO $db,string $planId,array $data,string $adminId): void {$feature=$db->query('SELECT id FROM vendor_plan_features WHERE code="featured_placement" LIMIT 1')->fetch();if(!$feature)return;$limit=(int)($data['featured_limit']??0);$value=match($data['featured_mode']){'monthly_week'=>(int)$data['featured_days'].' days/month','rotation'=>'Homepage banner rotation','always_on'=>'Always-on homepage banner',default=>'Not included'};if($data['featured_mode']!=='none')$value.=' · up to '.$limit.' product banner'.($limit===1?'':'s');$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$feature['id'],'value'=>json_encode($value),'admin'=>$adminId]);}
function admin_sync_brand_page(PDO $db,string $planId,array $data,string $adminId): void {$feature=$db->query('SELECT id FROM vendor_plan_features WHERE code="dedicated_brand_page" LIMIT 1')->fetch();if(!$feature)return;$value=match($data['brand_level']){'standard'=>'Standard store page','story'=>'Custom story section','enhanced'=>'Enhanced store page'.(!empty($data['brand_video'])?' with video':'').' + up to '.(int)$data['brand_testimonials'].' testimonials',default=>'Basic store profile'};$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$feature['id'],'value'=>json_encode($value),'admin'=>$adminId]);}

function admin_plan_management_state(PDO $db): array {
    $plans=$db->query('SELECT p.*,(SELECT COUNT(*) FROM vendor_subscriptions s WHERE s.plan_id=p.id AND s.status="active" AND s.ends_at>UTC_TIMESTAMP()) AS active_subscribers FROM vendor_subscription_plans p ORDER BY p.sort_order,p.id')->fetchAll();
    foreach($plans as &$plan){$plan['benefits']=json_decode((string)($plan['benefits_json']??'[]'),true)?:[];$plan['features']=[];}unset($plan);
    $features=$db->query('SELECT * FROM vendor_plan_features ORDER BY sort_order,name,id')->fetchAll();
    $values=$db->query('SELECT plan_id,feature_id,value_json FROM vendor_plan_feature_values')->fetchAll();
    $byPlan=[];foreach($values as $value)$byPlan[$value['plan_id']][$value['feature_id']]=json_decode((string)$value['value_json'],true);
    foreach($plans as &$plan)$plan['feature_values']=$byPlan[$plan['id']]??[];unset($plan);
    return ['plans'=>$plans,'features'=>$features,'csrf_token'=>current_csrf_token()];
}

if($method==='GET'){
    json_response(200,['success'=>true]+admin_plan_management_state($db));
}
if($method!=='POST')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$body=get_json_body();$action=trim((string)($body['action']??''));$adminId=(string)$context['admin']['id'];

if($action==='save_plan'){
    $id=trim((string)($body['plan_id']??''));$creating=$id==='';$db->beginTransaction();
    try{
        $existing=null;
        if(!$creating){$id=admin_plan_uuid($id,'Plan');$stmt=$db->prepare('SELECT * FROM vendor_subscription_plans WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$existing=$stmt->fetch();if(!$existing)json_response(404,['success'=>false,'message'=>'Plan not found.']);}
        $data=admin_plan_payload($body,$existing);
        if($creating){
            $code=strtolower(trim((string)($body['code']??'')));if(!preg_match('/^[a-z][a-z0-9_]{2,31}$/',$code)||$code==='aarambh')json_response(422,['success'=>false,'message'=>'Plan code must use 3 to 32 lowercase letters, numbers or underscores and cannot use the protected Aarambh code.']);
            $id=uuid_string();$db->prepare('INSERT INTO vendor_subscription_plans (id,code,name,description,price_ex_gst,gst_rate,term_months,sku_limit,commission_percent,event_discount_percent,event_discount_limit,event_priority_booth,settlement_days,priority_payout,analytics_level,analytics_history_months,analytics_custom_reports,featured_placement_mode,featured_days_per_month,featured_banner_limit,brand_page_level,brand_gallery_limit,brand_testimonial_limit,brand_video_enabled,is_trial,sort_order,is_active,benefits_json,created_at) VALUES (:id,:code,:name,:description,:price,:gst,:term,:sku,:commission,:event_discount,:event_limit,:event_priority,:settlement_days,:priority_payout,:analytics_level,:analytics_months,:analytics_custom,:featured_mode,:featured_days,:featured_limit,:brand_level,:brand_gallery,:brand_testimonials,:brand_video,:trial,:sort,:active,:benefits,UTC_TIMESTAMP())')->execute(['id'=>$id,'code'=>$code]+$data);
        }else{
            $db->prepare('UPDATE vendor_subscription_plans SET name=:name,description=:description,price_ex_gst=:price,gst_rate=:gst,term_months=:term,sku_limit=:sku,commission_percent=:commission,event_discount_percent=:event_discount,event_discount_limit=:event_limit,event_priority_booth=:event_priority,settlement_days=:settlement_days,priority_payout=:priority_payout,analytics_level=:analytics_level,analytics_history_months=:analytics_months,analytics_custom_reports=:analytics_custom,featured_placement_mode=:featured_mode,featured_days_per_month=:featured_days,featured_banner_limit=:featured_limit,brand_page_level=:brand_level,brand_gallery_limit=:brand_gallery,brand_testimonial_limit=:brand_testimonials,brand_video_enabled=:brand_video,is_trial=:trial,sort_order=:sort,is_active=:active,benefits_json=:benefits,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$id]+$data);
        }
        admin_sync_event_stall_feature($db,$id,$data,$adminId);
        admin_sync_settlement_feature($db,$id,$data,$adminId);
        admin_sync_analytics_feature($db,$id,$data,$adminId);
        admin_sync_featured_placement($db,$id,$data,$adminId);
        admin_sync_brand_page($db,$id,$data,$adminId);
        audit_event($creating?'admin.vendor_plan_created':'admin.vendor_plan_updated','vendor_subscription_plan',$id,['code'=>$creating?$code:$existing['code'],'before'=>$existing?:null],['type'=>'admin','id'=>$adminId]);
        $db->commit();json_response($creating?201:200,['success'=>true,'message'=>$creating?'Vendor plan created.':'Vendor plan updated.','plan_id'=>$id]+admin_plan_management_state($db));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();if($error instanceof PDOException&&(string)$error->getCode()==='23000')json_response(409,['success'=>false,'message'=>'That plan code is already in use.']);throw $error;}
}

if($action==='save_feature'){
    $id=trim((string)($body['feature_id']??''));$creating=$id==='';$name=trim((string)($body['name']??''));$description=trim((string)($body['description']??''));$unit=trim((string)($body['unit']??''));$sort=filter_var($body['sort_order']??100,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>999]]);
    if(mb_strlen($name)<2||mb_strlen($name)>100||mb_strlen($description)<5||mb_strlen($description)>300||mb_strlen($unit)>30||$sort===false)json_response(422,['success'=>false,'message'=>'Feature name, description, unit or display order is invalid.']);
    $db->beginTransaction();try{
        if($creating){$code=strtolower(trim((string)($body['code']??'')));$type=trim((string)($body['value_type']??''));if(!preg_match('/^[a-z][a-z0-9_]{2,63}$/',$code)||!in_array($type,['boolean','integer','decimal','text'],true))json_response(422,['success'=>false,'message'=>'Feature code or value type is invalid.']);$id=uuid_string();$db->prepare('INSERT INTO vendor_plan_features (id,code,name,description,value_type,unit,sort_order,is_active,created_by,created_at) VALUES (:id,:code,:name,:description,:type,:unit,:sort,:active,:admin,UTC_TIMESTAMP())')->execute(['id'=>$id,'code'=>$code,'name'=>$name,'description'=>$description,'type'=>$type,'unit'=>$unit?:null,'sort'=>$sort,'active'=>!empty($body['is_active'])?1:0,'admin'=>$adminId]);}
        else{$id=admin_plan_uuid($id,'Feature');$stmt=$db->prepare('SELECT * FROM vendor_plan_features WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$existing=$stmt->fetch();if(!$existing)json_response(404,['success'=>false,'message'=>'Feature not found.']);$db->prepare('UPDATE vendor_plan_features SET name=:name,description=:description,unit=:unit,sort_order=:sort,is_active=:active,updated_by=:admin,updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['id'=>$id,'name'=>$name,'description'=>$description,'unit'=>$unit?:null,'sort'=>$sort,'active'=>!empty($body['is_active'])?1:0,'admin'=>$adminId]);}
        audit_event($creating?'admin.vendor_plan_feature_created':'admin.vendor_plan_feature_updated','vendor_plan_feature',$id,[],['type'=>'admin','id'=>$adminId]);$db->commit();json_response($creating?201:200,['success'=>true,'message'=>$creating?'Custom feature created.':'Custom feature updated.','feature_id'=>$id]+admin_plan_management_state($db));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();if($error instanceof PDOException&&(string)$error->getCode()==='23000')json_response(409,['success'=>false,'message'=>'That feature code is already in use.']);throw $error;}
}

if($action==='set_plan_feature'){
    $planId=admin_plan_uuid(trim((string)($body['plan_id']??'')),'Plan');$featureId=admin_plan_uuid(trim((string)($body['feature_id']??'')),'Feature');$enabled=!empty($body['enabled']);
    $db->beginTransaction();try{
        $planStmt=$db->prepare('SELECT id FROM vendor_subscription_plans WHERE id=:id FOR UPDATE');$planStmt->execute(['id'=>$planId]);if(!$planStmt->fetch())json_response(404,['success'=>false,'message'=>'Plan not found.']);
        $featureStmt=$db->prepare('SELECT * FROM vendor_plan_features WHERE id=:id FOR UPDATE');$featureStmt->execute(['id'=>$featureId]);$feature=$featureStmt->fetch();if(!$feature)json_response(404,['success'=>false,'message'=>'Feature not found.']);
        if(in_array((string)$feature['code'],['event_stall_access','settlement_cycle','analytics_dashboard','featured_placement','dedicated_brand_page'],true))json_response(422,['success'=>false,'message'=>'Use Edit plan to control this built-in plan benefit.']);
        if($enabled){if(!(int)$feature['is_active'])json_response(422,['success'=>false,'message'=>'Inactive custom features cannot be assigned to plans.']);$value=admin_plan_feature_value((string)$feature['value_type'],$body['value']??null);$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()')->execute(['plan'=>$planId,'feature'=>$featureId,'value'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'admin'=>$adminId]);}
        else{$db->prepare('DELETE FROM vendor_plan_feature_values WHERE plan_id=:plan AND feature_id=:feature')->execute(['plan'=>$planId,'feature'=>$featureId]);}
        audit_event('admin.vendor_plan_feature_assignment','vendor_subscription_plan',$planId,['feature_id'=>$featureId,'enabled'=>$enabled,'value'=>$enabled?($value??null):null],['type'=>'admin','id'=>$adminId]);$db->commit();json_response(200,['success'=>true,'message'=>$enabled?'Feature assigned to plan.':'Feature removed from plan.']+admin_plan_management_state($db));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}

if($action==='sync_plan_features'){
    $planId=admin_plan_uuid(trim((string)($body['plan_id']??'')),'Plan');$assignments=$body['assignments']??null;
    if(!is_array($assignments)||count($assignments)>200)json_response(422,['success'=>false,'message'=>'Feature assignments are invalid or exceed the 200-feature limit.']);
    $db->beginTransaction();try{
        $planStmt=$db->prepare('SELECT * FROM vendor_subscription_plans WHERE id=:id FOR UPDATE');$planStmt->execute(['id'=>$planId]);$plan=$planStmt->fetch();if(!$plan)json_response(404,['success'=>false,'message'=>'Plan not found.']);
        $featureStmt=$db->prepare('SELECT * FROM vendor_plan_features WHERE id=:id FOR UPDATE');
        $upsert=$db->prepare('INSERT INTO vendor_plan_feature_values (plan_id,feature_id,value_json,created_by,updated_by,created_at,updated_at) VALUES (:plan,:feature,:value,:admin,:admin,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()');
        $protectedFeatures=$db->query('SELECT id FROM vendor_plan_features WHERE code IN ("event_stall_access","settlement_cycle","analytics_dashboard","featured_placement","dedicated_brand_page")')->fetchAll();$keep=array_map(fn($row)=>(string)$row['id'],$protectedFeatures);
        foreach($assignments as $assignment){
            if(!is_array($assignment)||empty($assignment['enabled']))continue;
            $featureId=admin_plan_uuid(trim((string)($assignment['feature_id']??'')),'Feature');$featureStmt->execute(['id'=>$featureId]);$feature=$featureStmt->fetch();
            if(!$feature||!(int)$feature['is_active'])json_response(422,['success'=>false,'message'=>'Only active custom features can be assigned.']);if(in_array((string)$feature['code'],['event_stall_access','settlement_cycle','analytics_dashboard','featured_placement','dedicated_brand_page'],true))continue;
            $value=admin_plan_feature_value((string)$feature['value_type'],$assignment['value']??null);$keep[]=$featureId;
            $upsert->execute(['plan'=>$planId,'feature'=>$featureId,'value'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'admin'=>$adminId]);
        }
        if($keep){$placeholders=implode(',',array_fill(0,count($keep),'?'));$delete=$db->prepare('DELETE FROM vendor_plan_feature_values WHERE plan_id=? AND feature_id NOT IN ('.$placeholders.')');$delete->execute(array_merge([$planId],$keep));}
        else{$db->prepare('DELETE FROM vendor_plan_feature_values WHERE plan_id=:plan')->execute(['plan'=>$planId]);}
        admin_sync_event_stall_feature($db,$planId,['event_discount'=>(float)$plan['event_discount_percent'],'event_limit'=>$plan['event_discount_limit']===null?null:(int)$plan['event_discount_limit'],'event_priority'=>(int)$plan['event_priority_booth']],$adminId);
        admin_sync_settlement_feature($db,$planId,['settlement_days'=>(int)$plan['settlement_days'],'priority_payout'=>(int)$plan['priority_payout']],$adminId);
        admin_sync_analytics_feature($db,$planId,['analytics_level'=>(string)$plan['analytics_level'],'analytics_custom'=>(int)$plan['analytics_custom_reports']],$adminId);
        admin_sync_featured_placement($db,$planId,['featured_mode'=>(string)$plan['featured_placement_mode'],'featured_days'=>(int)$plan['featured_days_per_month'],'featured_limit'=>(int)$plan['featured_banner_limit']],$adminId);
        admin_sync_brand_page($db,$planId,['brand_level'=>(string)$plan['brand_page_level'],'brand_gallery'=>(int)$plan['brand_gallery_limit'],'brand_testimonials'=>(int)$plan['brand_testimonial_limit'],'brand_video'=>(int)$plan['brand_video_enabled']],$adminId);
        audit_event('admin.vendor_plan_features_synced','vendor_subscription_plan',$planId,['feature_ids'=>$keep],['type'=>'admin','id'=>$adminId]);$db->commit();json_response(200,['success'=>true,'message'=>'Plan features updated.']+admin_plan_management_state($db));
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}

json_response(422,['success'=>false,'message'=>'Unsupported plan management action.']);
