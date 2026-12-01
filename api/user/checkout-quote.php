<?php
declare(strict_types=1);

require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/commerce.php';
require_once __DIR__.'/../lib/coupon.php';
require_once __DIR__.'/../lib/rewards.php';
require_once __DIR__.'/../lib/guest-checkout.php';

send_cors_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_response(405, ['success'=>false,'message'=>'Method not allowed.']);

$identity = checkout_request_identity(true);
require_checkout_write_access($identity);
$body = get_json_body();
$db = get_db();
$guest = $identity['user_id'] === null;
$userId = $identity['user_id'];
$owner = current_cart_owner(true);
$addressId = trim((string)($body['address_id'] ?? ''));
$couponCode = strtoupper(trim((string)($body['coupon_code'] ?? '')));
$requestedPoints = max(0, (int)($body['reward_points_redeem'] ?? 0));
$guestData = ['email'=>null,'mobile'=>null,'name'=>null,'address'=>null];
$billingSame = !array_key_exists('billing_same_as_shipping',$body) || filter_var($body['billing_same_as_shipping'],FILTER_VALIDATE_BOOL);

$db->beginTransaction();
try {
    if ($guest) {
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $mobile = preg_replace('/\D+/', '', (string)($body['mobile'] ?? $body['phone'] ?? ''));
        $input = (array)($body['address'] ?? []);
        $fullName = trim((string)($input['fullName'] ?? ''));
        $errors = [];
        if (!is_valid_email($email)) $errors['email'] = 'Enter a valid email address.';
        if (!is_valid_indian_mobile($mobile)) $errors['mobile'] = 'Enter a valid 10-digit Indian mobile number.';
        foreach (['fullName','pincode','addressLine1','city','state'] as $field) {
            if (trim((string)($input[$field] ?? '')) === '') $errors['address.'.$field] = 'This field is required.';
        }
        if (!preg_match('/^[1-9][0-9]{5}$/', (string)($input['pincode'] ?? ''))) $errors['address.pincode'] = 'Enter a valid 6-digit PIN code.';
        if ($errors) json_response(422, ['success'=>false,'message'=>'Please correct the highlighted checkout fields.','errors'=>$errors]);
        $address = [
            'full_name'=>$fullName,'phone'=>$mobile,'pincode'=>(string)$input['pincode'],
            'address_line1'=>trim((string)$input['addressLine1']),'address_line2'=>trim((string)($input['addressLine2'] ?? '')),
            'city'=>trim((string)$input['city']),'state'=>trim((string)$input['state']),'landmark'=>trim((string)($input['landmark'] ?? '')),
        ];
        $guestData = ['email'=>$email,'mobile'=>$mobile,'name'=>$fullName,'address'=>$address];
        $addressId = null;
        $couponCode = '';
        $requestedPoints = 0;
    } else {
        $addressStmt = $db->prepare('SELECT * FROM user_addresses WHERE id=:id AND user_id=:user');
        $addressStmt->execute(['id'=>$addressId,'user'=>$userId]);
        $address = $addressStmt->fetch();
        if (!$address) json_response(404, ['success'=>false,'message'=>'Delivery address not found.']);
        $lock = $db->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');
        $lock->execute(['id'=>$userId]);
        if (!$lock->fetch()) json_response(401, ['success'=>false,'message'=>'Sign in again to continue.']);
    }

    $shippingAddress = [
        'full_name'=>(string)($address['full_name']??''),'phone'=>(string)($address['phone']??''),
        'pincode'=>(string)($address['pincode']??''),'address_line1'=>(string)($address['address_line1']??''),
        'address_line2'=>(string)($address['address_line2']??''),'city'=>(string)($address['city']??''),
        'state'=>(string)($address['state']??''),'landmark'=>(string)($address['landmark']??''),
    ];
    $billingAddress = $shippingAddress;
    if (!$billingSame) {
        $billingInput=(array)($body['billing_address']??[]);$billingErrors=[];
        foreach(['fullName','pincode','addressLine1','city','state'] as $field)if(trim((string)($billingInput[$field]??''))==='')$billingErrors['billing_address.'.$field]='This field is required.';
        if(!preg_match('/^[1-9][0-9]{5}$/',(string)($billingInput['pincode']??'')))$billingErrors['billing_address.pincode']='Enter a valid 6-digit PIN code.';
        if($billingErrors)json_response(422,['success'=>false,'message'=>'Please correct the billing address.','errors'=>$billingErrors]);
        $billingAddress=['full_name'=>trim((string)$billingInput['fullName']),'phone'=>trim((string)($billingInput['phone']??$shippingAddress['phone'])),'pincode'=>(string)$billingInput['pincode'],'address_line1'=>trim((string)$billingInput['addressLine1']),'address_line2'=>trim((string)($billingInput['addressLine2']??'')),'city'=>trim((string)$billingInput['city']),'state'=>trim((string)$billingInput['state']),'landmark'=>trim((string)($billingInput['landmark']??''))];
    }

    $cart = active_cart_for_owner($owner, true);
    expire_cart_quotes((string)$cart['id']);
    $cart = cart_details_for_owner($owner);
    if (!$cart['items']) json_response(422, ['success'=>false,'message'=>'Your bag is empty. Add a product before checkout.']);

    $groups = [];
    foreach ($cart['items'] as $item) {
        if (!$item['can_purchase'] || (int)$item['available_quantity'] < (int)$item['quantity']) json_response(409, ['success'=>false,'message'=>$item['name'].' is no longer available in the requested quantity.']);
        $vendorId = (string)$item['vendor_id'];
        if (!isset($groups[$vendorId])) $groups[$vendorId] = ['value'=>0.0,'weight'=>0,'vendor_name'=>$item['vendor_name']];
        $groups[$vendorId]['value'] += (float)$item['line_subtotal'];
        $groups[$vendorId]['weight'] += (int)$item['package_weight_grams'] * (int)$item['quantity'];
    }

    $shipping = 0.0;
    $pricingGroups = [];
    foreach ($groups as $vendorId=>$group) {
        $shippingQuote = shipping_for_vendor($vendorId,$address,$group['value'],$group['weight']);
        if (!$shippingQuote['serviceable']) json_response(422, ['success'=>false,'message'=>$group['vendor_name'].': '.$shippingQuote['reason'],'code'=>'ADDRESS_NOT_SERVICEABLE']);
        $cod = $db->prepare('SELECT cod_enabled FROM vendor_shipping_settings WHERE vendor_id=:vendor');
        $cod->execute(['vendor'=>$vendorId]);
        $shipping += (float)$shippingQuote['amount'];
        $pricingGroups[$vendorId] = ['vendor_name'=>$group['vendor_name'],'subtotal'=>round($group['value'],2),'shipping'=>$shippingQuote['amount'],'cod_enabled'=>(int)$cod->fetchColumn()===1,'rule'=>$shippingQuote['rule']];
    }

    $couponDiscount = 0.0;
    $couponId = null;
    if (!$guest && $couponCode !== '') {
        $coupon = find_customer_coupon($db,$couponCode,(string)$userId,array_keys($groups),(float)$cart['subtotal'],true);
        $base = $coupon['vendor_id'] !== null ? $groups[$coupon['vendor_id']]['value'] : (float)$cart['subtotal'];
        $couponDiscount = $coupon['discount_type'] === 'percent' ? $base*((float)$coupon['discount_value']/100) : (float)$coupon['discount_value'];
        if ($coupon['max_discount_amount'] !== null) $couponDiscount = min($couponDiscount,(float)$coupon['max_discount_amount']);
        $couponDiscount = round(min($couponDiscount,$base),2);
        $couponId = $coupon['id'];
    }

    $rewardPoints = 0;
    $rewardDiscount = 0.0;
    if (!$guest && $requestedPoints > 0) {
        $minimum = max(1,(int)reward_config('min_redeem_points',100));
        $balance = reward_balance((string)$userId,true);
        $pointValue = max(.01,reward_config('point_value_rupees',1.0));
        $cap = (int)floor(((float)$cart['subtotal']*reward_config('redeem_max_percent',20.0)/100)/$pointValue);
        if ($requestedPoints < $minimum || $requestedPoints > (int)$balance['balance_points'] || $requestedPoints > $cap) json_response(422, ['success'=>false,'message'=>'Reward balance or redemption limit is not sufficient.']);
        $rewardPoints = $requestedPoints;
        $rewardDiscount = round($rewardPoints*$pointValue,2);
    }

    $tax = 0.0;
    foreach ($cart['items'] as $item) $tax += round((float)$item['line_subtotal']*((float)$item['gst_percent']/100),2);
    $totalDiscount = round($couponDiscount+$rewardDiscount,2);
    $total = round((float)$cart['subtotal']+$shipping+$tax-$totalDiscount,2);
    $quoteId = uuid_string();
    $pricing = [
        'groups'=>$pricingGroups,
        'items'=>array_map(static fn($item)=>['variant_id'=>$item['variant_id'],'quantity'=>(int)$item['quantity'],'unit_price'=>$item['unit_price'],'tax_percent'=>(float)$item['gst_percent'],'line_subtotal'=>$item['line_subtotal']],$cart['items']),
        'coupon_discount'=>$couponDiscount,'reward_points_redeem'=>$rewardPoints,'reward_discount'=>$rewardDiscount,
        'billing_same_as_shipping'=>$billingSame,'billing_address'=>$billingAddress,
    ];
    $db->prepare('INSERT INTO checkout_quotes (id,user_id,cart_id,address_id,guest_token_hash,guest_email,guest_mobile,guest_name,guest_address_json,coupon_id,pricing_json,subtotal,shipping_amount,discount_amount,tax_amount,total_amount,currency,status,expires_at,created_at) VALUES (:id,:user,:cart,:address,:guest_hash,:guest_email,:guest_mobile,:guest_name,:guest_address,:coupon,:pricing,:subtotal,:shipping,:discount,:tax,:total,"INR","open",DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),UTC_TIMESTAMP())')->execute([
        'id'=>$quoteId,'user'=>$userId,'cart'=>$cart['id'],'address'=>$addressId,'guest_hash'=>$identity['guest_token_hash'],
        'guest_email'=>$guestData['email'],'guest_mobile'=>$guestData['mobile'],'guest_name'=>$guestData['name'],
        'guest_address'=>$guestData['address'] ? json_encode($guestData['address'],JSON_UNESCAPED_SLASHES) : null,
        'coupon'=>$couponId,'pricing'=>json_encode($pricing,JSON_UNESCAPED_SLASHES),'subtotal'=>$cart['subtotal'],
        'shipping'=>$shipping,'discount'=>$totalDiscount,'tax'=>round($tax,2),'total'=>$total,
    ]);

    foreach ($cart['items'] as $item) {
        $lock = $db->prepare('SELECT stock_quantity,reserved_quantity FROM inventory_levels WHERE variant_id=:variant FOR UPDATE');
        $lock->execute(['variant'=>$item['variant_id']]);
        $level = $lock->fetch();
        if (!$level || (int)$level['stock_quantity']-(int)$level['reserved_quantity'] < (int)$item['quantity']) throw new RuntimeException('Stock changed while creating the quote.');
        $db->prepare('UPDATE inventory_levels SET reserved_quantity=reserved_quantity+:qty,updated_at=UTC_TIMESTAMP() WHERE variant_id=:variant')->execute(['qty'=>$item['quantity'],'variant'=>$item['variant_id']]);
        $db->prepare('INSERT INTO inventory_reservations (id,quote_id,variant_id,quantity,status,expires_at,created_at) VALUES (:id,:quote,:variant,:qty,"reserved",DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),UTC_TIMESTAMP())')->execute(['id'=>uuid_string(),'quote'=>$quoteId,'variant'=>$item['variant_id'],'qty'=>$item['quantity']]);
    }

    $db->commit();
    json_response(201, ['success'=>true,'guest'=>$guest,'quote'=>[
        'id'=>$quoteId,'subtotal'=>$cart['subtotal'],'shipping_amount'=>round($shipping,2),'coupon_discount'=>$couponDiscount,
        'reward_discount'=>$rewardDiscount,'reward_points_redeem'=>$rewardPoints,'discount_amount'=>$totalDiscount,
        'tax_amount'=>round($tax,2),'total_amount'=>$total,'currency'=>'INR','expires_in'=>900,'vendors'=>$pricingGroups,
    ]]);
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
