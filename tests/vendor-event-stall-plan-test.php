<?php
declare(strict_types=1);
require_once __DIR__.'/../api/lib/db.php';
require_once __DIR__.'/../api/lib/vendor-subscriptions.php';

$db=get_db();$failures=[];
function event_plan_check(bool $ok,string $label): void {global $failures;echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;if(!$ok)$failures[]=$label;}
$columns=$db->query('SHOW COLUMNS FROM event_vendor_applications')->fetchAll(PDO::FETCH_COLUMN);
foreach(['standard_fee_amount','plan_discount_percent','plan_discount_amount','plan_id','subscription_id','priority_booth','allocation_number','allocated_at','payment_due_at','provider_payment_id'] as $column)event_plan_check(in_array($column,$columns,true),'application snapshot column '.$column.' exists');
$plans=$db->query('SELECT id,code,event_discount_percent,event_discount_limit,event_priority_booth FROM vendor_subscription_plans WHERE code IN ("aarambh","udaan","vistaar","shikhar")')->fetchAll(PDO::FETCH_ASSOC);$byCode=[];foreach($plans as $plan)$byCode[$plan['code']]=$plan;
event_plan_check((float)$byCode['aarambh']['event_discount_percent']===0.0&&(int)$byCode['aarambh']['event_discount_limit']===0,'Aarambh uses the standard event stall price');
event_plan_check((float)$byCode['udaan']['event_discount_percent']===10.0&&(int)$byCode['udaan']['event_discount_limit']===3,'Udaan provides 10% for three events per term');
event_plan_check((float)$byCode['vistaar']['event_discount_percent']===25.0&&(int)$byCode['vistaar']['event_discount_limit']===5,'Vistaar provides 25% for five events per term');
event_plan_check((float)$byCode['shikhar']['event_discount_percent']===35.0&&$byCode['shikhar']['event_discount_limit']===null&&(int)$byCode['shikhar']['event_priority_booth']===1,'Shikhar provides unlimited 35% and priority booth');
$subscription=$db->query('SELECT id,vendor_id,plan_id FROM vendor_subscriptions WHERE status="active" AND ends_at>UTC_TIMESTAMP() LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if($subscription){$db->beginTransaction();try{foreach(['udaan'=>9000.0,'vistaar'=>7500.0,'shikhar'=>6500.0] as $code=>$expected){$db->prepare('UPDATE vendor_subscriptions SET plan_id=:plan WHERE id=:id')->execute(['plan'=>$byCode[$code]['id'],'id'=>$subscription['id']]);$quote=vendor_event_stall_quote($db,$subscription['vendor_id'],10000);event_plan_check(abs($quote['final_fee']-$expected)<0.01,$code.' quote is calculated server-side from the active plan');} $db->rollBack();}catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}}
$publicSource=file_get_contents(__DIR__.'/../api/public/events.php')?:'';$adminSource=file_get_contents(__DIR__.'/../api/admin/events.php')?:'';
event_plan_check(str_contains($publicSource,"unset(\$event['online_url_encrypted'],\$event['vendor_stall_price'],\$event['vendor_stall_capacity'])"),'public event API removes private stall pricing');
event_plan_check(str_contains($publicSource,'a.allocated_at IS NOT NULL')&&str_contains($publicSource,'a.payment_status IN ("paid","not_required")'),'public participants require a paid or no-fee allocation');
event_plan_check(str_contains($adminSource,'vendor_event_stall_quote')&&str_contains($adminSource,"'fee'=>\$quote['final_fee']")&&!str_contains($adminSource,"body['fee_amount']"),'admin approval cannot accept a browser-supplied stall fee');
if($failures){fwrite(STDERR,count($failures).' event stall plan checks failed.'.PHP_EOL);exit(1);}echo 'Vendor event stall plan tests passed.'.PHP_EOL;
