<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/idempotency.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';
send_cors_headers();

$context=require_vendor(true);$vendorId=(string)$context['vendor']['id'];$db=get_db();$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='GET'){
    $stmt=$db->prepare('SELECT a.*,e.title,e.starts_at,e.venue_name,e.slug FROM event_vendor_applications a JOIN events e ON e.id=a.event_id WHERE a.vendor_id=:vendor ORDER BY a.submitted_at DESC');$stmt->execute(['vendor'=>$vendorId]);$applications=$stmt->fetchAll();
    try{$baseQuote=vendor_event_stall_quote($db,$vendorId,0);}catch(VendorPlanCommissionException $error){json_response(409,['success'=>false,'message'=>$error->getMessage()]);}
    $events=$db->query('SELECT e.id,e.title,e.slug,e.short_description,e.starts_at,e.ends_at,e.venue_type,e.venue_name,e.vendor_application_closes_at,e.vendor_stall_price,e.vendor_stall_capacity,COALESCE(t.name,e.event_type) event_type_name,h.display_name host_name,(SELECT COUNT(*) FROM event_vendor_applications a WHERE a.event_id=e.id AND a.status="approved" AND a.payment_status IN ("pending","paid","not_required")) allocated_stalls,(SELECT CONCAT("../files.php?id=",f.id) FROM event_media em JOIN file_assets f ON f.id=em.file_asset_id WHERE em.event_id=e.id AND f.deleted_at IS NULL AND f.visibility="public" AND f.scan_status IN ("clean","bypassed") ORDER BY em.sort_order LIMIT 1) image_url FROM events e JOIN event_hosts h ON h.id=e.host_id LEFT JOIN event_types t ON t.id=e.event_type_id WHERE e.status="published" AND e.participation_enabled=1 AND e.starts_at>UTC_TIMESTAMP() AND (e.vendor_application_closes_at IS NULL OR e.vendor_application_closes_at>=UTC_TIMESTAMP()) ORDER BY e.starts_at')->fetchAll();
    foreach($events as &$event){$quote=vendor_event_stall_quote($db,$vendorId,(float)$event['vendor_stall_price']);$event['plan_price']=$quote['final_fee'];$event['discount_percent']=$quote['discount_percent'];$event['discount_amount']=$quote['discount_amount'];$event['discount_remaining']=$quote['discount_remaining'];$event['priority_booth']=$quote['priority_booth'];$event['remaining_stalls']=max(0,(int)$event['vendor_stall_capacity']-(int)$event['allocated_stalls']);}unset($event);
    json_response(200,['success'=>true,'applications'=>$applications,'events'=>$events,'plan'=>['id'=>$baseQuote['plan_id'],'code'=>$baseQuote['plan_code'],'name'=>$baseQuote['plan_name'],'discount_percent'=>$baseQuote['discount_percent'],'discount_limit'=>$baseQuote['discount_limit'],'discount_used'=>$baseQuote['discount_used'],'discount_remaining'=>$baseQuote['discount_remaining'],'priority_booth'=>$baseQuote['priority_booth']]]);
}
if($method==='POST'){
    $body=get_json_body();$eventId=trim((string)($body['event_id']??''));$text=trim((string)($body['application_text']??''));$requirements=trim((string)($body['stall_requirements']??''));
    if(mb_strlen($text)<40||mb_strlen($text)>3000||mb_strlen($requirements)>1000)json_response(422,['success'=>false,'message'=>'Describe what you will exhibit in 40 to 3,000 characters.']);
    $db->beginTransaction();
    try{
        $event=$db->prepare('SELECT * FROM events WHERE id=:id AND status="published" AND participation_enabled=1 AND starts_at>UTC_TIMESTAMP() AND (vendor_application_closes_at IS NULL OR vendor_application_closes_at>=UTC_TIMESTAMP()) FOR UPDATE');$event->execute(['id'=>$eventId]);$eventRow=$event->fetch();if(!$eventRow)json_response(404,['success'=>false,'message'=>'Event is not accepting applications.']);
        vendor_event_stall_quote($db,$vendorId,(float)$eventRow['vendor_stall_price'],true);if((int)$eventRow['vendor_stall_capacity']<1)json_response(409,['success'=>false,'message'=>'No stall allocations are configured for this event.']);
        $reserved=$db->prepare('SELECT COUNT(*) FROM event_vendor_applications WHERE event_id=:event AND status="approved" AND payment_status IN ("pending","paid","not_required")');$reserved->execute(['event'=>$eventId]);if((int)$reserved->fetchColumn()>=(int)$eventRow['vendor_stall_capacity'])json_response(409,['success'=>false,'message'=>'All stall allocations for this event are currently reserved.']);
        $idem=begin_idempotent_request('event.vendor_apply',['type'=>'vendor','id'=>$vendorId],$body);$id=uuid_string();$db->prepare('INSERT INTO event_vendor_applications (id,event_id,vendor_id,application_text,stall_requirements,status,fee_amount,payment_status,submitted_at,updated_at) VALUES (:id,:event,:vendor,:text,:requirements,"submitted",0,"not_required",UTC_TIMESTAMP(),UTC_TIMESTAMP())')->execute(['id'=>$id,'event'=>$eventId,'vendor'=>$vendorId,'text'=>$text,'requirements'=>$requirements?:null]);
        $response=['success'=>true,'message'=>'Application submitted. Admin approval is required before payment.','application_id'=>$id];finish_idempotent_request((int)$idem['id'],201,$response);$db->commit();json_response(201,$response);
    }catch(PDOException $error){if($db->inTransaction())$db->rollBack();if((string)$error->getCode()==='23000')json_response(409,['success'=>false,'message'=>'You already applied to this event.']);throw $error;}catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
json_response(405,['success'=>false,'message'=>'Method not allowed.']);
