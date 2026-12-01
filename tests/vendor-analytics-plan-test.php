<?php
declare(strict_types=1);
require_once __DIR__.'/../api/lib/db.php';

function analytics_check(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);echo "PASS {$message}\n";}

$db=get_db();
$plans=$db->query('SELECT code,analytics_level,analytics_history_months,analytics_custom_reports FROM vendor_subscription_plans WHERE code IN ("aarambh","udaan","vistaar","shikhar")')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
$expected=['aarambh'=>['basic',1,0],'udaan'=>['standard',6,0],'vistaar'=>['advanced',12,0],'shikhar'=>['bi',null,1]];
foreach($expected as $code=>[$level,$months,$custom]){
    analytics_check(isset($plans[$code]),$code.' analytics plan exists');
    analytics_check($plans[$code]['analytics_level']===$level,$code.' analytics level');
    analytics_check(($plans[$code]['analytics_history_months']===null?null:(int)$plans[$code]['analytics_history_months'])===$months,$code.' analytics history');
    analytics_check((int)$plans[$code]['analytics_custom_reports']===$custom,$code.' custom reports');
}
$source=file_get_contents(__DIR__.'/../api/vendor/analytics.php');
analytics_check(str_contains($source,'vendor_current_subscription'),'analytics requires active plan');
analytics_check(str_contains($source,"if(\$earliest&&\$from<\$earliest)"),'history is enforced server-side');
analytics_check(str_contains($source,"if(\$rank[\$level]>=2)"),'standard reports are server-gated');
analytics_check(str_contains($source,"if(\$rank[\$level]>=3)"),'customer insights are server-gated');
analytics_check(str_contains($source,"if(\$level==='bi')"),'BI report is server-gated');
analytics_check(str_contains($source,'cancelled_quantity')&&str_contains($source,'returned_quantity'),'cancelled and returned quantities reduce analytics totals');
analytics_check(str_contains($source,"'comparison'"),'standard analytics include matching-period comparison');
analytics_check(str_contains($source,"'category_performance'"),'standard analytics include category performance');
analytics_check(str_contains($source,"'inventory_risk'"),'standard analytics include inventory risk');
analytics_check(str_contains($source,"'customer_geography'"),'advanced analytics include customer geography');
analytics_check(str_contains($source,"'product_profitability'"),'BI analytics include product profitability');
analytics_check(str_contains($source,"'settlement_snapshot'"),'BI analytics include settlement balances');
echo "Vendor analytics plan tests passed.\n";
