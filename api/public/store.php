<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/vendor-brand-pages.php';
require_once __DIR__.'/../lib/malware-scan.php';
send_cors_headers();
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$slug=trim((string)($_GET['slug']??''));
if(!preg_match('/^[a-z0-9][a-z0-9-]{1,179}$/',$slug))json_response(404,['success'=>false,'message'=>'Store page not found.']);
$db=get_db();$scan=malware_scan_bypass_enabled($db)?'f.scan_status IN ("clean","bypassed")':'f.scan_status="clean"';
$storeStmt=$db->prepare('SELECT sp.*,v.id vendor_id,v.display_name,v.vendor_type,v.verification_status,a.city,a.state FROM vendor_store_profiles sp JOIN vendors v ON v.id=sp.vendor_id AND v.status="active" AND v.verification_status="approved" LEFT JOIN vendor_addresses a ON a.vendor_id=v.id AND a.address_type="dispatch" AND a.is_primary=1 WHERE sp.store_slug=:slug AND sp.is_public=1 LIMIT 1');
$storeStmt->execute(['slug'=>$slug]);$store=$storeStmt->fetch();if(!$store)json_response(404,['success'=>false,'message'=>'Store page not found.']);
$subscription=vendor_current_subscription($db,(string)$store['vendor_id']);if(!$subscription)json_response(404,['success'=>false,'message'=>'Store page is unavailable.']);$entitlement=brand_page_entitlement($subscription);
$revision=$db->prepare('SELECT * FROM vendor_brand_page_revisions WHERE vendor_id=:vendor AND status="approved" ORDER BY reviewed_at DESC LIMIT 1');$revision->execute(['vendor'=>$store['vendor_id']]);$approved=$revision->fetch();if(!$approved)json_response(404,['success'=>false,'message'=>'Store page is awaiting approval.']);
$content=brand_page_filter_for_level(json_decode((string)$approved['content_json'],true)?:[],$entitlement);$fileIds=array_values(array_unique(array_filter(array_merge([(string)($content['logo_file_id']??''),(string)($content['banner_file_id']??'')],(array)($content['gallery_file_ids']??[])))));$visible=[];
if($fileIds){$marks=implode(',',array_fill(0,count($fileIds),'?'));$files=$db->prepare('SELECT id FROM file_assets f WHERE id IN ('.$marks.') AND visibility="public" AND deleted_at IS NULL AND '.$scan);$files->execute($fileIds);$visible=array_flip($files->fetchAll(PDO::FETCH_COLUMN));}
$url=fn(?string $id)=>$id&&isset($visible[$id])?'/conscious/api/files.php?id='.rawurlencode($id):null;$content['logo_url']=$url($content['logo_file_id']??null);$content['banner_url']=$url($content['banner_file_id']??null);$content['gallery_urls']=array_values(array_filter(array_map($url,(array)($content['gallery_file_ids']??[]))));unset($content['logo_file_id'],$content['banner_file_id'],$content['gallery_file_ids']);
$products=$db->prepare('SELECT p.id,p.name,p.slug,p.short_description,p.mrp,p.selling_price,c.name category_name,(SELECT CONCAT("/conscious/api/files.php?id=",f.id) FROM product_images pi JOIN file_assets f ON f.id=pi.file_asset_id WHERE pi.product_id=p.id AND f.visibility="public" AND f.deleted_at IS NULL AND '.$scan.' ORDER BY pi.is_primary DESC,pi.sort_order LIMIT 1) image_url FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.vendor_id=:vendor AND p.published_snapshot_json IS NOT NULL AND p.status NOT IN ("suspended","archived") ORDER BY p.published_at DESC LIMIT 60');$products->execute(['vendor'=>$store['vendor_id']]);
$policies=[];if(brand_page_rank($entitlement['level'])>=2){$policy=$db->prepare('SELECT return_policy,cancellation_policy,handmade_policy,materials_sourcing,packaging_approach FROM vendor_settings WHERE vendor_id=:vendor');$policy->execute(['vendor'=>$store['vendor_id']]);$policies=$policy->fetch()?:[];}
json_response(200,['success'=>true,'store'=>$content+['vendor_type'=>$store['vendor_type'],'city'=>$store['city'],'state'=>$store['state'],'level'=>$entitlement['level']],'products'=>$products->fetchAll(),'policies'=>$policies]);
