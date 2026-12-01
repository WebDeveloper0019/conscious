<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/admin.php';
require_once __DIR__.'/../lib/notifications.php';
require_once __DIR__.'/../lib/malware-scan.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';
send_cors_headers();
$context = require_admin('products.review');
$db = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $id = trim((string)($_GET['id'] ?? ''));
    if ($id !== '') {
        $query = $db->prepare('SELECT p.*,v.display_name AS vendor_name,c.name AS category_name,sc.name AS subcategory_name FROM products p JOIN vendors v ON v.id=p.vendor_id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN categories sc ON sc.id=p.subcategory_id WHERE p.id=:id');
        $query->execute(['id'=>$id]);
        $product = $query->fetch();
        if (!$product) json_response(404,['success'=>false,'message'=>'Product not found.']);
        $versions = $db->prepare('SELECT * FROM product_versions WHERE product_id=:id ORDER BY version_number DESC');
        $versions->execute(['id'=>$id]);
        $images = $db->prepare('SELECT pi.*,f.scan_status,f.mime_type,f.id AS file_id FROM product_images pi JOIN file_assets f ON f.id=pi.file_asset_id WHERE pi.product_id=:id AND f.deleted_at IS NULL ORDER BY pi.is_primary DESC,pi.sort_order');
        $images->execute(['id'=>$id]);
        $imageRows=$images->fetchAll();
        foreach($imageRows as &$image){$image['scan_reviewable']=malware_scan_status_is_reviewable((string)$image['scan_status'],$db);}unset($image);
        $variants = $db->prepare('SELECT pv.*,il.stock_quantity,il.reserved_quantity,(il.stock_quantity-il.reserved_quantity) AS available_quantity,il.low_stock_threshold FROM product_variants pv LEFT JOIN inventory_levels il ON il.variant_id=pv.id WHERE pv.product_id=:id ORDER BY pv.created_at,pv.name');
        $variants->execute(['id'=>$id]);
        $claims = $db->prepare('SELECT id,claim_type,scope,claim_statement,evidence_type,issuer,reference_number,valid_until,limitations,review_status,public_status,created_at FROM sustainability_claims WHERE product_id=:id ORDER BY created_at DESC');
        $claims->execute(['id'=>$id]);
        $history = $db->prepare('SELECT from_status,to_status,actor_type,reason,created_at FROM status_history WHERE entity_type="product" AND entity_id=:id ORDER BY created_at DESC');
        $history->execute(['id'=>$id]);
        json_response(200,['success'=>true,'product'=>$product,'versions'=>$versions->fetchAll(),'images'=>$imageRows,'variants'=>$variants->fetchAll(),'claims'=>$claims->fetchAll(),'history'=>$history->fetchAll()]);
    }
    $status = trim((string)($_GET['status'] ?? 'pending_review'));
    $search = trim((string)($_GET['q'] ?? ''));
    $page = max(1,(int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['per_page'] ?? 20);
    if (!in_array($perPage,[10,20,50],true)) $perPage=20;
    $params = [];
    $conditions = [];
    if ($status !== '') {$conditions[]='p.status=:status';$params['status']=$status;}
    if ($search !== '') {$conditions[]='(p.name LIKE :search OR p.sku LIKE :search OR v.display_name LIKE :search)';$params['search']='%'.$search.'%';}
    $where = $conditions ? ' WHERE '.implode(' AND ',$conditions) : '';
    $count = $db->prepare('SELECT COUNT(*) FROM products p JOIN vendors v ON v.id=p.vendor_id'.$where);
    $count->execute($params);
    $total=(int)$count->fetchColumn();
    $pages=max(1,(int)ceil($total/$perPage));
    $page=min($page,$pages);
    $offset=($page-1)*$perPage;
    $sql='SELECT p.id,p.name,p.sku,p.status,p.review_version,p.updated_at,p.mrp,p.selling_price,p.origin_state,v.display_name AS vendor_name,c.name AS category_name,
      (SELECT COALESCE(SUM(il.stock_quantity-il.reserved_quantity),0) FROM product_variants pv JOIN inventory_levels il ON il.variant_id=pv.id WHERE pv.product_id=p.id) AS available_stock,
      (SELECT COUNT(*) FROM product_images pi JOIN file_assets f ON f.id=pi.file_asset_id WHERE pi.product_id=p.id AND f.deleted_at IS NULL) AS image_count,
      (SELECT f.id FROM product_images pi JOIN file_assets f ON f.id=pi.file_asset_id WHERE pi.product_id=p.id AND f.deleted_at IS NULL ORDER BY pi.is_primary DESC,pi.sort_order LIMIT 1) AS featured_file_id
      FROM products p JOIN vendors v ON v.id=p.vendor_id LEFT JOIN categories c ON c.id=p.category_id'.$where.' ORDER BY p.updated_at ASC LIMIT :limit OFFSET :offset';
    $query = $db->prepare($sql);
    foreach($params as $key=>$value)$query->bindValue(':'.$key,$value,PDO::PARAM_STR);
    $query->bindValue(':limit',$perPage,PDO::PARAM_INT);
    $query->bindValue(':offset',$offset,PDO::PARAM_INT);
    $query->execute();
    json_response(200,['success'=>true,'products'=>$query->fetchAll(),'pagination'=>['page'=>$page,'per_page'=>$perPage,'total'=>$total,'total_pages'=>$pages,'from'=>$total?($offset+1):0,'to'=>min($offset+$perPage,$total)]]);
}

if ($method === 'POST') {
    $body = get_json_body();
    $id = trim((string)($body['product_id'] ?? ''));
    $decision = trim((string)($body['decision'] ?? ''));
    $notes = trim((string)($body['notes'] ?? ''));
    $nextByDecision = ['start_review'=>'under_review','approve'=>'approved','request_changes'=>'changes_requested','reject'=>'rejected','suspend'=>'suspended'];
    if (!isset($nextByDecision[$decision]) || ($decision !== 'start_review' && mb_strlen($notes)<10)) json_response(422,['success'=>false,'message'=>'Select a review decision and provide a note of at least 10 characters.']);
    $db->beginTransaction();
    try {
        $query = $db->prepare('SELECT * FROM products WHERE id=:id FOR UPDATE');
        $query->execute(['id'=>$id]);
        $product = $query->fetch();
        if (!$product) json_response(404,['success'=>false,'message'=>'Product not found.']);
        $next = $nextByDecision[$decision];
        $map = ['pending_review'=>['under_review'],'under_review'=>['approved','changes_requested','rejected'],'approved'=>['suspended'],'active'=>['suspended'],'paused'=>['suspended'],'out_of_stock'=>['suspended']];
        assert_transition($product['status'],$next,$map);
        if ($decision === 'approve') {
            vendor_assert_sku_capacity($db,(string)$product['vendor_id'],$id);
            $seller=$db->prepare('SELECT status,verification_status,onboarding_status FROM vendors WHERE id=:id FOR UPDATE');
            $seller->execute(['id'=>$product['vendor_id']]);
            $seller=$seller->fetch();
            if(!$seller||$seller['status']!=='active'||!in_array($seller['verification_status'],APP_ENV==='local'?['approved','demo_fixture']:['approved'],true)||$seller['onboarding_status']!=='completed') json_response(422,['success'=>false,'message'=>'Approve the seller account before approving this product.']);
            $store=$db->prepare('SELECT COUNT(*) FROM vendor_store_profiles WHERE vendor_id=:id AND description IS NOT NULL AND description<>"" AND support_email IS NOT NULL AND support_email<>""');
            $store->execute(['id'=>$product['vendor_id']]);
            if((int)$store->fetchColumn()<1) json_response(422,['success'=>false,'message'=>'The seller must complete the public store profile before product approval.']);
            $delivery=$db->prepare('SELECT COUNT(*) FROM vendor_shipping_settings WHERE vendor_id=:id');
            $delivery->execute(['id'=>$product['vendor_id']]);
            if((int)$delivery->fetchColumn()<1) json_response(422,['success'=>false,'message'=>'The seller must complete delivery setup before product approval.']);
            $check = $db->prepare('SELECT f.id,f.scan_status FROM product_images pi JOIN file_assets f ON f.id=pi.file_asset_id WHERE pi.product_id=:id AND f.deleted_at IS NULL');
            $check->execute(['id'=>$id]);
            $reviewableFiles=[];
            foreach($check->fetchAll() as $image){if(malware_scan_status_is_reviewable((string)$image['scan_status'],$db))$reviewableFiles[]=(string)$image['id'];}
            if (!$reviewableFiles) json_response(422,['success'=>false,'message'=>'Product cannot be approved without an available image.']);
            $publish=$db->prepare('UPDATE file_assets SET visibility="public" WHERE id=:id');
            foreach($reviewableFiles as $fileId)$publish->execute(['id'=>$fileId]);
        }
        $db->prepare('UPDATE products SET status=:status,rejection_reason=:notes,published_at=IF(:is_approved_at=1,COALESCE(published_at,UTC_TIMESTAMP()),published_at),published_version=IF(:is_approved_version=1,review_version,published_version),published_snapshot_json=IF(:is_approved_snapshot=1,(SELECT snapshot_json FROM product_versions WHERE product_id=products.id AND version_number=products.review_version),published_snapshot_json),updated_at=UTC_TIMESTAMP() WHERE id=:id')->execute(['status'=>$next,'notes'=>$decision==='approve'?null:$notes,'is_approved_at'=>$decision==='approve'?1:0,'is_approved_version'=>$decision==='approve'?1:0,'is_approved_snapshot'=>$decision==='approve'?1:0,'id'=>$id]);
        $db->prepare('UPDATE product_versions SET review_status=:status,reviewed_at=IF(:final=1,UTC_TIMESTAMP(),reviewed_at),reviewed_by=:admin,review_notes=:notes WHERE product_id=:id AND version_number=:version')->execute(['status'=>$next,'final'=>in_array($next,['approved','changes_requested','rejected'],true)?1:0,'admin'=>$context['admin']['id'],'notes'=>$notes?:null,'id'=>$id,'version'=>$product['review_version']]);
        record_status_change('product',$id,$product['status'],$next,$notes);
        create_notification('vendor',$product['vendor_id'],'product_review','Product review update',"{$product['name']} is now {$next}.",'../products.php',['product_id'=>$id]);
        audit_event('admin.product_'.$decision,'product',$id,['notes'=>$notes]);
        $db->commit();
    } catch (VendorPlanLimitException $error) {
        if ($db->inTransaction()) $db->rollBack();
        json_response(409,['success'=>false,'message'=>$error->getMessage(),'code'=>'VENDOR_PLAN_SKU_LIMIT']);
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
    json_response(200,['success'=>true,'message'=>'Product review status updated.','status'=>$next]);
}
json_response(405,['success'=>false,'message'=>'Method not allowed.']);
