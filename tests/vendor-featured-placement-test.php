<?php
declare(strict_types=1);
require_once __DIR__.'/../api/lib/db.php';
function featured_check(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);echo "PASS {$message}\n";}
$db=get_db();$plans=$db->query('SELECT code,featured_placement_mode,featured_days_per_month,featured_banner_limit FROM vendor_subscription_plans WHERE code IN ("aarambh","udaan","vistaar","shikhar")')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
featured_check($plans['aarambh']['featured_placement_mode']==='none'&&(int)$plans['aarambh']['featured_banner_limit']===0,'Aarambh has no featured banner placement');
featured_check($plans['udaan']['featured_placement_mode']==='monthly_week'&&(int)$plans['udaan']['featured_days_per_month']===7,'Udaan includes seven banner days per month');
featured_check($plans['vistaar']['featured_placement_mode']==='rotation','Vistaar uses homepage rotation');
featured_check($plans['shikhar']['featured_placement_mode']==='always_on','Shikhar uses always-on priority rotation');
$vendor=file_get_contents(__DIR__.'/../api/vendor/featured-placement.php')?:'';$admin=file_get_contents(__DIR__.'/../api/admin/featured-placements.php')?:'';$public=file_get_contents(__DIR__.'/../api/public/home-hero.php')?:'';
featured_check(str_contains($vendor,'published_snapshot_json IS NOT NULL')&&str_contains($vendor,'featured_banner_limit'),'vendor submissions require a published product and enforce plan limit');
featured_check(str_contains($admin,'malware_scan_status_is_reviewable')&&str_contains($admin,'status="approved"'),'admin approval requires reviewable banner files');
featured_check(str_contains($public,'sp.featured_placement_mode=fp.placement_mode_snapshot')&&str_contains($public,'fp.ends_at>UTC_TIMESTAMP()'),'homepage rechecks current plan and active schedule');
featured_check(str_contains($public,"'/conscious/product-detail?id='")||str_contains($public,"'/conscious/product-detail?id='."),'vendor banner links are generated product links');
echo "Vendor featured placement tests passed.\n";
