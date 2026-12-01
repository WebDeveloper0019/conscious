<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/malware-scan.php';
send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$db=get_db();
$platform=$db->query('SELECT id,eyebrow,title,description,button_label,button_url,image_url,image_alt,NULL AS mobile_image_url,"platform" AS source FROM home_hero_banners WHERE is_active=1 ORDER BY sort_order ASC,created_at ASC,id ASC LIMIT 8')->fetchAll();
// Local development runs below /conscious, while production is mounted at the
// domain root. Database content can be moved between those environments, so
// normalize legacy local paths at the response boundary instead of returning
// broken production URLs.
if (APP_ENV === 'production') {
    foreach ($platform as &$banner) {
        foreach (['button_url', 'image_url', 'mobile_image_url'] as $field) {
            $value = (string)($banner[$field] ?? '');
            if ($value === '/conscious') {
                $banner[$field] = '/';
            } elseif (str_starts_with($value, '/conscious/')) {
                $banner[$field] = substr($value, strlen('/conscious'));
            }
        }
    }
    unset($banner);
}
$scan=malware_scan_bypass_enabled($db)?'f.scan_status IN ("clean","bypassed")':'f.scan_status="clean"';$mobileScan=str_replace('f.','mf.',$scan);
$sql='SELECT fp.id,fp.vendor_id,fp.headline AS title,fp.subheading AS description,fp.button_label,fp.image_alt,fp.placement_mode_snapshot,sp.featured_banner_limit,v.display_name,p.id AS product_id,CONCAT("/conscious/api/files.php?id=",fp.banner_file_id) AS image_url,IF(fp.mobile_banner_file_id IS NULL,NULL,CONCAT("/conscious/api/files.php?id=",fp.mobile_banner_file_id)) AS mobile_image_url FROM vendor_featured_placements fp JOIN vendor_subscriptions s ON s.id=fp.subscription_id AND s.status="active" AND s.ends_at>UTC_TIMESTAMP() JOIN vendor_subscription_plans sp ON sp.id=s.plan_id AND sp.featured_placement_mode=fp.placement_mode_snapshot AND sp.featured_placement_mode<>"none" AND sp.featured_banner_limit>0 JOIN vendors v ON v.id=fp.vendor_id AND v.status="active" AND v.verification_status="approved" JOIN products p ON p.id=fp.product_id AND p.vendor_id=fp.vendor_id AND p.published_snapshot_json IS NOT NULL AND p.status NOT IN ("suspended","archived") JOIN file_assets f ON f.id=fp.banner_file_id AND f.visibility="public" AND f.deleted_at IS NULL LEFT JOIN file_assets mf ON mf.id=fp.mobile_banner_file_id AND mf.visibility="public" AND mf.deleted_at IS NULL WHERE fp.status="approved" AND fp.starts_at<=UTC_TIMESTAMP() AND fp.ends_at>UTC_TIMESTAMP() AND '.$scan.' AND (fp.mobile_banner_file_id IS NULL OR (mf.id IS NOT NULL AND '.$mobileScan.')) ORDER BY FIELD(fp.placement_mode_snapshot,"always_on","rotation","monthly_week"),CRC32(CONCAT(UTC_DATE(),fp.id)) LIMIT 100';
$vendorRows=$db->query($sql)->fetchAll();$counts=[];$vendorBanners=[];foreach($vendorRows as $row){$vendor=(string)$row['vendor_id'];$counts[$vendor]=($counts[$vendor]??0)+1;if($counts[$vendor]>(int)$row['featured_banner_limit'])continue;$vendorBanners[]=['id'=>$row['id'],'eyebrow'=>'FEATURED · '.mb_strtoupper((string)$row['display_name']),'title'=>$row['title'],'description'=>$row['description'],'button_label'=>$row['button_label'],'button_url'=>'/conscious/product-detail?id='.rawurlencode((string)$row['product_id']),'image_url'=>$row['image_url'],'mobile_image_url'=>$row['mobile_image_url'],'image_alt'=>$row['image_alt'],'source'=>'vendor','placement_mode'=>$row['placement_mode_snapshot']];if(count($vendorBanners)>=12)break;}
json_response(200,['success'=>true,'banners'=>array_slice(array_merge($vendorBanners,$platform),0,20)]);
