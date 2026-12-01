<?php
declare(strict_types=1);

require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/vendor-subscriptions.php';
require_once __DIR__.'/../lib/vendor-settlements.php';

send_cors_headers();
$context=require_vendor(true);
$vendorId=(string)$context['vendor']['id'];
$db=get_db();
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')json_response(405,['success'=>false,'message'=>'Method not allowed.']);

$subscription=vendor_current_subscription($db,$vendorId);
if(!$subscription)json_response(409,['success'=>false,'message'=>'An active vendor plan is required to view analytics.']);
$level=(string)($subscription['analytics_level']??'basic');
if(!in_array($level,['basic','standard','advanced','bi'],true))$level='basic';
$rank=['basic'=>1,'standard'=>2,'advanced'=>3,'bi'=>4];
$history=$subscription['analytics_history_months']===null?null:max(1,(int)$subscription['analytics_history_months']);

$utc=new DateTimeZone('UTC');
$today=new DateTimeImmutable('today',$utc);
$earliest=$history===null?null:$today->modify('-'.$history.' months')->modify('+1 day');
$defaultDays=['basic'=>30,'standard'=>90,'advanced'=>180,'bi'=>365][$level];
$fromRaw=trim((string)($_GET['from']??$today->modify('-'.($defaultDays-1).' days')->format('Y-m-d')));
$toRaw=trim((string)($_GET['to']??$today->format('Y-m-d')));
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$fromRaw)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$toRaw))json_response(422,['success'=>false,'message'=>'Use valid report dates.']);
$from=DateTimeImmutable::createFromFormat('!Y-m-d',$fromRaw,$utc);
$to=DateTimeImmutable::createFromFormat('!Y-m-d',$toRaw,$utc);
if(!$from||!$to||$from>$to||$to>$today)json_response(422,['success'=>false,'message'=>'The report date range is invalid or extends into the future.']);
if($earliest&&$from<$earliest)json_response(403,['success'=>false,'message'=>'Your '.$subscription['name'].' plan allows '.$history.' month'.($history===1?'':'s').' of analytics history.','earliest_date'=>$earliest->format('Y-m-d')]);
if($from->diff($to)->days>1826)json_response(422,['success'=>false,'message'=>'A single report can cover at most five years.']);

$params=['vendor'=>$vendorId,'from'=>$fromRaw,'to'=>$toRaw];
$retained='GREATEST(CAST(oi.quantity AS SIGNED)-CAST(oi.cancelled_quantity AS SIGNED)-CAST(oi.returned_quantity AS SIGNED),0)';
$ratio='(CASE WHEN oi.quantity>0 THEN '.$retained.'/oi.quantity ELSE 0 END)';
$gross='(CASE WHEN f.order_item_id IS NOT NULL THEN f.gross_amount-f.discount_amount+f.tax_amount ELSE oi.line_total END)*'.$ratio;
$commission='COALESCE(f.commission_amount,0)*'.$ratio;
$vendorNet='COALESCE(f.vendor_net_amount,0)*'.$ratio;
$customerKey="COALESCE(o.user_id,IF(o.guest_email IS NOT NULL,CONCAT('guest:',SHA2(LOWER(o.guest_email),256)),CONCAT('order:',o.id)))";
$paid='(o.payment_status IN ("paid","cod_pending") OR EXISTS (SELECT 1 FROM cod_collections cc WHERE cc.vendor_group_id=g.id AND cc.status="collected"))';

$summarySql="SELECT COUNT(DISTINCT CASE WHEN {$retained}>0 THEN g.id END) orders,ROUND(COALESCE(SUM({$gross}),0),2) gross_sales,ROUND(COALESCE(SUM({$commission}),0),2) commission,ROUND(COALESCE(SUM({$vendorNet}),0),2) vendor_net,COALESCE(SUM({$retained}),0) units,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN {$customerKey} END) customers,COALESCE(SUM(oi.cancelled_quantity),0) cancelled_units,COALESCE(SUM(oi.returned_quantity),0) returned_units,ROUND(COALESCE(SUM((CASE WHEN f.order_item_id IS NOT NULL THEN f.gross_amount-f.discount_amount+f.tax_amount ELSE oi.line_total END)*(oi.cancelled_quantity+oi.returned_quantity)/NULLIF(oi.quantity,0)),0),2) reversed_sales FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid}";
$runSummary=static function(array $queryParams)use($db,$summarySql):array{$stmt=$db->prepare($summarySql);$stmt->execute($queryParams);$row=$stmt->fetch()?:[];$orders=(int)($row['orders']??0);$row['average_order_value']=$orders>0?round((float)$row['gross_sales']/$orders,2):0;return $row;};
$totals=$runSummary($params);

$days=$from->diff($to)->days+1;
$granularity=$days>120?'month':'day';
$periodSql=$granularity==='month'?"DATE_FORMAT(g.created_at,'%Y-%m')":"DATE(g.created_at)";
$trend=$db->prepare("SELECT {$periodSql} period,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN g.id END) orders,ROUND(COALESCE(SUM({$gross}),0),2) gross_sales,ROUND(COALESCE(SUM({$vendorNet}),0),2) vendor_net,COALESCE(SUM({$retained}),0) units FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY {$periodSql} ORDER BY period");
$trend->execute($params);
$statuses=$db->prepare('SELECT g.status,COUNT(*) orders FROM vendor_order_groups g WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) GROUP BY g.status ORDER BY orders DESC');
$statuses->execute($params);

$result=[
    'success'=>true,
    'plan'=>['name'=>$subscription['name'],'code'=>$subscription['code'],'analytics_level'=>$level,'history_months'=>$history,'custom_reports'=>(bool)($subscription['analytics_custom_reports']??false)],
    'range'=>['from'=>$fromRaw,'to'=>$toRaw,'earliest'=>$earliest?->format('Y-m-d'),'days'=>$days,'granularity'=>$granularity],
    'summary'=>$totals,
    'trend'=>$trend->fetchAll(),
    'statuses'=>$statuses->fetchAll(),
    'calculation_note'=>'Sales include the captured product value after discount and GST. Sales, commission and earnings use immutable order snapshots and are reduced proportionally for cancelled or returned quantities.',
];

if($rank[$level]>=2){
    $previousTo=$from->modify('-1 day');
    $previousFrom=$previousTo->modify('-'.($days-1).' days');
    if(!$earliest||$previousFrom>=$earliest){
        $previous=$runSummary(['vendor'=>$vendorId,'from'=>$previousFrom->format('Y-m-d'),'to'=>$previousTo->format('Y-m-d')]);
        $changes=[];
        foreach(['gross_sales','orders','vendor_net','customers'] as $metric){$current=(float)($totals[$metric]??0);$prior=(float)($previous[$metric]??0);$changes[$metric]=$prior==0?null:round((($current-$prior)/abs($prior))*100,1);}
        $result['comparison']=['available'=>true,'from'=>$previousFrom->format('Y-m-d'),'to'=>$previousTo->format('Y-m-d'),'summary'=>$previous,'change_percent'=>$changes];
    }else{$result['comparison']=['available'=>false,'reason'=>'The previous matching period is outside your plan history.'];}

    $top=$db->prepare("SELECT oi.product_id,oi.product_name,COALESCE(SUM({$retained}),0) units,ROUND(COALESCE(SUM({$gross}),0),2) sales,ROUND(COALESCE(SUM({$vendorNet}),0),2) vendor_net FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY oi.product_id,oi.product_name ORDER BY sales DESC LIMIT 10");
    $top->execute($params);$result['top_products']=$top->fetchAll();
    $categories=$db->prepare("SELECT COALESCE(c.name,'Uncategorised') category,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN g.id END) orders,COALESCE(SUM({$retained}),0) units,ROUND(COALESCE(SUM({$gross}),0),2) sales FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id LEFT JOIN products p ON p.id=oi.product_id LEFT JOIN categories c ON c.id=p.category_id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY COALESCE(c.name,'Uncategorised') ORDER BY sales DESC LIMIT 10");
    $categories->execute($params);$result['category_performance']=$categories->fetchAll();
    $inventory=$db->prepare('SELECT p.id product_id,p.name product_name,pv.sku,pv.name variant_name,GREATEST(i.stock_quantity-i.reserved_quantity,0) available_stock,i.low_stock_threshold FROM products p JOIN product_variants pv ON pv.product_id=p.id AND pv.is_active=1 JOIN inventory_levels i ON i.variant_id=pv.id WHERE p.vendor_id=:vendor AND p.status NOT IN ("archived","suspended") AND (i.stock_quantity-i.reserved_quantity)<=i.low_stock_threshold ORDER BY available_stock,p.name LIMIT 20');
    $inventory->execute(['vendor'=>$vendorId]);$risk=$inventory->fetchAll();$result['inventory_risk']=['items'=>$risk,'out_of_stock'=>count(array_filter($risk,fn($row)=>(int)$row['available_stock']===0)),'low_stock'=>count(array_filter($risk,fn($row)=>(int)$row['available_stock']>0))];
}

if($rank[$level]>=3){
    $paidPrior='(po.payment_status IN ("paid","cod_pending") OR EXISTS (SELECT 1 FROM cod_collections pcc WHERE pcc.vendor_group_id=pg.id AND pcc.status="collected"))';
    $customers=$db->prepare("SELECT COUNT(*) customers,SUM(had_prior) returning_customers,SUM(1-had_prior) new_customers,ROUND(AVG(order_value),2) average_customer_value,ROUND(SUM(order_value),2) customer_revenue FROM (SELECT {$customerKey} customer_key,ROUND(SUM({$gross}),2) order_value,EXISTS(SELECT 1 FROM vendor_order_groups pg JOIN orders po ON po.id=pg.order_id WHERE pg.vendor_id=:prior_vendor AND pg.created_at<:prior_from AND {$paidPrior} AND COALESCE(po.user_id,IF(po.guest_email IS NOT NULL,CONCAT('guest:',SHA2(LOWER(po.guest_email),256)),CONCAT('order:',po.id)))={$customerKey}) had_prior FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} AND {$retained}>0 GROUP BY {$customerKey}) customer_rollup");
    $customers->execute($params+['prior_vendor'=>$vendorId,'prior_from'=>$fromRaw]);$customerInsights=$customers->fetch()?:[];$customerCount=(int)($customerInsights['customers']??0);$customerInsights['returning_rate']=$customerCount?round((int)$customerInsights['returning_customers']*100/$customerCount,1):0;$result['customer_insights']=$customerInsights;
    $geography=$db->prepare("SELECT COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(o.address_snapshot_json,'$.state')),''),'Unknown') state,COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(o.address_snapshot_json,'$.city')),''),'Unknown') city,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN g.id END) orders,ROUND(COALESCE(SUM({$gross}),0),2) sales FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY state,city ORDER BY sales DESC LIMIT 15");
    $geography->execute($params);$result['customer_geography']=$geography->fetchAll();
}

if($level==='bi'){
    $monthly=$db->prepare("SELECT DATE_FORMAT(g.created_at,'%Y-%m') period,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN g.id END) orders,COUNT(DISTINCT CASE WHEN {$retained}>0 THEN {$customerKey} END) customers,COALESCE(SUM({$retained}),0) units,ROUND(COALESCE(SUM({$gross}),0),2) gross_sales,ROUND(COALESCE(SUM({$commission}),0),2) commission,ROUND(COALESCE(SUM({$vendorNet}),0),2) vendor_net FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY DATE_FORMAT(g.created_at,'%Y-%m') ORDER BY period");
    $monthly->execute($params);$result['bi_report']=$monthly->fetchAll();
    $profitability=$db->prepare("SELECT oi.product_id,oi.product_name,COALESCE(SUM({$retained}),0) units,ROUND(COALESCE(SUM({$gross}),0),2) gross_sales,ROUND(COALESCE(SUM({$commission}),0),2) commission,ROUND(COALESCE(SUM({$vendorNet}),0),2) vendor_net,ROUND(CASE WHEN SUM({$gross})>0 THEN SUM({$vendorNet})*100/SUM({$gross}) ELSE 0 END,1) net_margin_percent FROM vendor_order_groups g JOIN orders o ON o.id=g.order_id JOIN order_items oi ON oi.vendor_group_id=g.id LEFT JOIN order_item_financials f ON f.order_item_id=oi.id WHERE g.vendor_id=:vendor AND g.created_at>=:from AND g.created_at<DATE_ADD(:to,INTERVAL 1 DAY) AND {$paid} GROUP BY oi.product_id,oi.product_name ORDER BY gross_sales DESC LIMIT 25");
    $profitability->execute($params);$rows=$profitability->fetchAll();$topSales=array_sum(array_map(fn($row)=>(float)$row['gross_sales'],array_slice($rows,0,5)));$result['product_profitability']=$rows;$result['sales_concentration_percent']=(float)$totals['gross_sales']>0?round($topSales*100/(float)$totals['gross_sales'],1):0;
    $ledger=$db->prepare('SELECT balance_bucket,ROUND(COALESCE(SUM(amount),0),2) amount FROM vendor_ledger_entries WHERE vendor_id=:vendor GROUP BY balance_bucket');$ledger->execute(['vendor'=>$vendorId]);$buckets=array_column($ledger->fetchAll(),'amount','balance_bucket');$paid=$db->prepare('SELECT ROUND(COALESCE(SUM(r.amount),0),2) FROM payout_payment_records r JOIN payout_requests p ON p.id=r.payout_request_id WHERE p.vendor_id=:vendor');$paid->execute(['vendor'=>$vendorId]);$result['settlement_snapshot']=['pending'=>(float)($buckets['pending']??0),'available'=>vendor_available_payout_balance($db,$vendorId),'paid'=>(float)$paid->fetchColumn()];
}

json_response(200,$result);
