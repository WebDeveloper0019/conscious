<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/vendor-settlements.php';
require_once __DIR__ . '/../lib/rewards.php';
require_once __DIR__ . '/../lib/invoice.php';

require_once __DIR__ . '/../lib/coupon.php';
require_once __DIR__ . '/../lib/razorpay.php';
require_once __DIR__ . '/../lib/guest-checkout.php';
require_once __DIR__ . '/../lib/vendor-subscriptions.php';

function checkout_place_v2(): void
{
    send_cors_headers();
    $identity = checkout_request_identity(true);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_response(405, ['success' => false, 'message' => 'Method not allowed.']);
    }
    require_checkout_write_access($identity);

    $body = get_json_body();
    $quoteId = trim((string)($body['quote_id'] ?? ''));
    $paymentMethod = trim((string)($body['payment_method'] ?? ''));
    if ($quoteId === '' || !in_array($paymentMethod,['online','cod'],true)) {
        json_response(422, ['success' => false, 'message' => 'Choose an available payment method and calculate a valid checkout quote.']);
    }
    if ($paymentMethod === 'online' && APP_ENV !== 'local' && !razorpay_is_configured()) {
        json_response(503, ['success' => false, 'message' => 'Online payment is temporarily unavailable.']);
    }

    $userId = $identity['user_id'];
    $guest = $userId === null;
    $owner = current_cart_owner(true);
    $cartIdentity = active_cart_for_owner($owner, true);
    $principal = ['type' => $guest ? 'guest' : 'customer', 'id' => $guest ? (string)$cartIdentity['id'] : (string)$userId];
    $db = get_db();
    $db->beginTransaction();

    try {
        // Keep the retry key in the same transaction as the order. A failed
        // checkout must not leave behind a permanently "processing" key.
        $idempotency = begin_idempotent_request('checkout.place', $principal, $body);
        if (!$guest) {
            $userLock=$db->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');
            $userLock->execute(['id'=>$userId]);
            if (!$userLock->fetch()) json_response(401,['success'=>false,'message'=>'Sign in again to continue.']);
        }
        $quoteStmt = $db->prepare(
            'SELECT q.*,a.full_name,a.phone,a.pincode,a.address_line1,a.address_line2,a.city,a.state,a.landmark '
            .'FROM checkout_quotes q LEFT JOIN user_addresses a ON a.id=q.address_id '
            .'WHERE q.id=:quote_id AND ((q.user_id IS NOT NULL AND q.user_id=:quote_user) OR '
            .'(q.user_id IS NULL AND q.guest_token_hash=:quote_guest)) FOR UPDATE'
        );
        $quoteStmt->execute(['quote_id'=>$quoteId,'quote_user'=>$userId ?? '','quote_guest'=>$identity['guest_token_hash'] ?? '']);
        $quote = $quoteStmt->fetch();
        if (!$quote || $quote['status'] !== 'open' || strtotime((string)$quote['expires_at']) <= time()) {
            json_response(409, ['success' => false, 'message' => 'Checkout quote expired. Please calculate checkout again.']);
        }

        $pricing = json_decode((string)$quote['pricing_json'], true);
        if (!is_array($pricing)) {
            json_response(409, ['success' => false, 'message' => 'Checkout pricing is no longer valid.']);
        }
        if ($paymentMethod === 'cod') {
            foreach (array_keys((array)($pricing['groups'] ?? [])) as $vendorId) {
                $codQuery = $db->prepare('SELECT cod_enabled FROM vendor_shipping_settings WHERE vendor_id=:vendor');
                $codQuery->execute(['vendor' => $vendorId]);
                if ((int)$codQuery->fetchColumn() !== 1) json_response(422, ['success' => false, 'message' => 'Cash on delivery is not available for every vendor in this order. Choose online payment.']);
            }
        }
        $cart = cart_details_for_owner($owner);
        if (!$cart['items']) {
            json_response(409, ['success' => false, 'message' => 'Your cart is empty.']);
        }
        $quotedItems=array_column((array)($pricing['items']??[]),null,'variant_id');
        if($cart['id']!==$quote['cart_id']||count($quotedItems)!==count($cart['items']))json_response(409,['success'=>false,'message'=>'Your bag changed. Calculate delivery and total again before placing your order.']);
        foreach($cart['items'] as $item){
            $quoted=$quotedItems[$item['variant_id']]??null;
            if(!$item['can_purchase']||!$quoted||(int)$quoted['quantity']!==(int)$item['quantity']||abs((float)$quoted['unit_price']-(float)$item['unit_price'])>0.001||abs((float)$quoted['tax_percent']-(float)$item['gst_percent'])>0.001){
                json_response(409,['success'=>false,'message'=>'A product, price or quantity changed. Calculate delivery and total again to review the latest amount.']);
            }
        }
        $vendorIds = array_values(array_unique(array_map(fn($item) => (string)$item['vendor_id'], $cart['items'])));
        if (!$guest && $quote['coupon_id'] !== null) {
            find_customer_coupon_by_id($db, (string)$quote['coupon_id'], $userId, $vendorIds, (float)$quote['subtotal']);
        }

        $reservationStmt = $db->prepare(
            'SELECT * FROM inventory_reservations WHERE quote_id=:reservation_quote AND status="reserved" FOR UPDATE'
        );
        $reservationStmt->execute(['reservation_quote' => $quoteId]);
        $reserved = array_column($reservationStmt->fetchAll(), null, 'variant_id');
        foreach ($cart['items'] as $item) {
            $reservation = $reserved[$item['variant_id']] ?? null;
            if (!$reservation || (int)$reservation['quantity'] !== (int)$item['quantity']) {
                json_response(409, ['success' => false, 'message' => 'Reserved stock no longer matches your cart.']);
            }
        }

        $orderNumber = order_number();
        $addressSnapshot = $guest ? (json_decode((string)$quote['guest_address_json'],true) ?: []) : [
            'full_name' => $quote['full_name'], 'phone' => $quote['phone'], 'pincode' => $quote['pincode'],
            'address_line1' => $quote['address_line1'], 'address_line2' => $quote['address_line2'],
            'city' => $quote['city'], 'state' => $quote['state'], 'landmark' => $quote['landmark'],
        ];
        if (!$addressSnapshot) json_response(409,['success'=>false,'message'=>'Delivery details are no longer available. Calculate checkout again.']);
        $addressSnapshot['billing']=(array)($pricing['billing_address']??$addressSnapshot);
        $paymentStatus = $paymentMethod === 'cod' ? 'cod_pending' : 'pending';
        $orderStatus = $paymentMethod === 'cod' ? 'confirmed' : 'payment_pending';

        $db->prepare(
            'INSERT INTO orders
             (user_id,guest_token_hash,guest_email,guest_mobile,account_resolution,checkout_quote_id,order_number,status,payment_status,payment_method,currency,subtotal,shipping_amount,discount_amount,tax_amount,total_amount,address_snapshot_json,placed_at,created_at,updated_at)
             VALUES (:order_user,:guest_hash,:guest_email,:guest_mobile,:account_resolution,:order_quote,:order_number,:order_status,:order_payment,:payment_method,"INR",:order_subtotal,:order_shipping,:order_discount,:order_tax,:order_total,:order_address,UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP())'
        )->execute([
            'order_user' => $userId,'guest_hash'=>$guest ? $identity['guest_token_hash'] : null,
            'guest_email'=>$guest ? $quote['guest_email'] : null,'guest_mobile'=>$guest ? $quote['guest_mobile'] : null,
            'account_resolution'=>$guest ? 'pending' : 'linked',
            'order_quote' => $quoteId, 'order_number' => $orderNumber,
            'order_status' => $orderStatus, 'order_payment' => $paymentStatus,
            'payment_method' => $paymentMethod,
            'order_subtotal' => $quote['subtotal'], 'order_shipping' => $quote['shipping_amount'],
            'order_discount' => $quote['discount_amount'], 'order_tax' => $quote['tax_amount'],
            'order_total' => $quote['total_amount'], 'order_address' => json_encode($addressSnapshot, JSON_UNESCAPED_SLASHES),
        ]);
        $orderId = (int)$db->lastInsertId();


        // Redeem reward points atomically
        // ── Redeem reward points atomically ──
        // Uses the canonical reward_redeem_for_order() helper.
        // Called after order creation, inside the same transaction,
        // so a failed redeem rolls back the whole order.
        $rewardPoints = (int)($pricing['reward_points_redeem'] ?? 0);
        if (!$guest && $rewardPoints > 0) {
            try {
                $applied = reward_redeem_for_order(
                    $userId,
                    $orderId,
                    $rewardPoints,
                    (float)$quote['subtotal'],
                    (string)$orderNumber
                );
                if ($applied !== $rewardPoints) {
                    throw new RuntimeException('Reward points changed. Please try again.');
                }
            } catch (Throwable $e) {
                throw new RuntimeException('Reward redemption failed: ' . $e->getMessage());
            }
        }

        $groupsByVendor = [];
        foreach ($cart['items'] as $item) {
            $groupsByVendor[(string)$item['vendor_id']][] = $item;
        }
        $itemSubtotal = (float)$quote['subtotal'];
        $groupIndex = 0;

        foreach ($groupsByVendor as $vendorId => $items) {
            $groupIndex++;
            $groupSubtotal = round(array_sum(array_column($items, 'line_subtotal')), 2);
            $ratio = $itemSubtotal > 0 ? $groupSubtotal / $itemSubtotal : 0;
            $groupShipping = (float)($pricing['groups'][$vendorId]['shipping'] ?? 0);
            $groupDiscount = round((float)$quote['discount_amount'] * $ratio, 2);
            $groupTax = 0.0;
            foreach ($items as $item) {
                $groupTax += round((float)$item['line_subtotal'] * ((float)$item['gst_percent'] / 100), 2);
            }
            $groupTotal = round($groupSubtotal + $groupShipping + $groupTax - $groupDiscount, 2);
            $groupId = uuid_string();
            $groupNumber = $orderNumber . '-' . str_pad((string)$groupIndex, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(substr($vendorId, 0, 4));

            $policyStmt = $db->prepare(
                'SELECT return_policy,cancellation_policy,damage_policy,handmade_policy FROM vendor_settings WHERE vendor_id=:policy_vendor'
            );
            $policyStmt->execute(['policy_vendor' => $vendorId]);
            $policy = $policyStmt->fetch() ?: [
                'return_policy' => null, 'cancellation_policy' => null, 'damage_policy' => null, 'handmade_policy' => null,
            ];
            $maxProcessingDays = 0;
            foreach ($items as $item) {
                $maxProcessingDays = max($maxProcessingDays, (int)$item['processing_max_days']);
            }

            $db->prepare(
                'INSERT INTO vendor_order_groups
                 (id,order_id,vendor_id,group_number,status,subtotal,shipping_amount,discount_amount,tax_amount,total_amount,policy_snapshot_json,dispatch_due_at,created_at,updated_at)
                 VALUES (:group_id,:group_order,:group_vendor,:group_number,"awaiting_acceptance",:group_subtotal,:group_shipping,:group_discount,:group_tax,:group_total,:group_policy,DATE_ADD(UTC_TIMESTAMP(),INTERVAL :processing_days DAY),UTC_TIMESTAMP(),UTC_TIMESTAMP())'
            )->execute([
                'group_id' => $groupId, 'group_order' => $orderId, 'group_vendor' => $vendorId, 'group_number' => $groupNumber,
                'group_subtotal' => $groupSubtotal, 'group_shipping' => $groupShipping,
                'group_discount' => $groupDiscount, 'group_tax' => $groupTax, 'group_total' => $groupTotal,
                'group_policy' => json_encode($policy, JSON_UNESCAPED_SLASHES), 'processing_days' => $maxProcessingDays,
            ]);

            foreach ($items as $item) {
                $lineTax = round((float)$item['line_subtotal'] * ((float)$item['gst_percent'] / 100), 2);
                $lineDiscount = round($groupDiscount * ($groupSubtotal > 0 ? (float)$item['line_subtotal'] / $groupSubtotal : 0), 2);
                $lineTotal = round((float)$item['line_subtotal'] + $lineTax - $lineDiscount, 2);
                $productSnapshot = [
                    'name' => $item['name'], 'slug' => $item['slug'], 'sku' => $item['variant_sku'],
                    'variant_name' => $item['variant_name'], 'unit_price' => $item['unit_price'],
                    'gst_percent' => (float)$item['gst_percent'], 'image' => $item['image_url'],
                ];

                $db->prepare(
                    'INSERT INTO order_items
                     (order_id,vendor_group_id,vendor_id,product_id,variant_id,product_name,sku,quantity,status,unit_price,mrp,discount_amount,tax_amount,line_total,image,product_snapshot_json,policy_snapshot_json)
                     VALUES (:item_order,:item_group,:item_vendor,:item_product,:item_variant,:item_name,:item_sku,:item_quantity,"awaiting_acceptance",:item_price,:item_mrp,:item_discount,:item_tax,:item_total,:item_image,:item_snapshot,:item_policy)'
                )->execute([
                    'item_order' => $orderId, 'item_group' => $groupId, 'item_vendor' => $vendorId,
                    'item_product' => $item['product_id'], 'item_variant' => $item['variant_id'],
                    'item_name' => $item['name'], 'item_sku' => $item['variant_sku'], 'item_quantity' => $item['quantity'],
                    'item_price' => $item['unit_price'], 'item_mrp' => $item['mrp'], 'item_discount' => $lineDiscount,
                    'item_tax' => $lineTax, 'item_total' => $lineTotal, 'item_image' => $item['image_url'],
                    'item_snapshot' => json_encode($productSnapshot, JSON_UNESCAPED_SLASHES),
                    'item_policy' => json_encode($policy, JSON_UNESCAPED_SLASHES),
                ]);
                $orderItemId = (int)$db->lastInsertId();

                $commission = vendor_effective_commission($db,(string)$vendorId,(string)$item['product_id']);
                $commissionPercent = (float)$commission['percent'];
                $fixedFee = (float)$commission['fixed_fee'];
                $commissionAmount = round(((float)$item['line_subtotal'] - $lineDiscount) * $commissionPercent / 100 + $fixedFee, 2);
                $vendorNet = round($lineTotal - $commissionAmount, 2);
                $db->prepare(
                    'INSERT INTO order_item_financials
                     (order_item_id,gross_amount,discount_amount,tax_amount,commission_percent,commission_amount,fixed_fee,vendor_net_amount,snapshot_json,created_at)
                     VALUES (:financial_item,:financial_gross,:financial_discount,:financial_tax,:financial_percent,:financial_commission,:financial_fixed,:financial_net,:financial_snapshot,UTC_TIMESTAMP())'
                )->execute([
                    'financial_item' => $orderItemId, 'financial_gross' => $item['line_subtotal'],
                    'financial_discount' => $lineDiscount, 'financial_tax' => $lineTax,
                    'financial_percent' => $commissionPercent, 'financial_commission' => $commissionAmount,
                    'financial_fixed' => $fixedFee, 'financial_net' => $vendorNet,
                    'financial_snapshot' => json_encode(['source'=>$commission['source'],'rule_id'=>$commission['rule_id'],'plan_id'=>$commission['plan_id'],'payment_method'=>$paymentMethod]),
                ]);

                if ($paymentMethod === 'cod') {
                    $inventory = $db->prepare(
                        'UPDATE inventory_levels
                         SET stock_quantity=stock_quantity-:sale_qty,reserved_quantity=reserved_quantity-:reserve_qty,updated_at=UTC_TIMESTAMP()
                         WHERE variant_id=:inventory_variant AND stock_quantity>=:stock_guard AND reserved_quantity>=:reserved_guard'
                    );
                    $inventory->execute([
                        'sale_qty' => $item['quantity'], 'reserve_qty' => $item['quantity'], 'inventory_variant' => $item['variant_id'],
                        'stock_guard' => $item['quantity'], 'reserved_guard' => $item['quantity'],
                    ]);
                    if (!$inventory->rowCount()) {
                        throw new RuntimeException('Reserved stock cannot be converted.');
                    }
                    $db->prepare(
                        'UPDATE inventory_reservations SET status="converted",released_at=UTC_TIMESTAMP()
                         WHERE quote_id=:converted_quote AND variant_id=:converted_variant'
                    )->execute(['converted_quote' => $quoteId, 'converted_variant' => $item['variant_id']]);

                    $levelStmt = $db->prepare('SELECT stock_quantity,reserved_quantity FROM inventory_levels WHERE variant_id=:level_variant');
                    $levelStmt->execute(['level_variant' => $item['variant_id']]);
                    $level = $levelStmt->fetch() ?: ['stock_quantity' => 0, 'reserved_quantity' => 0];
                    $db->prepare(
                        'INSERT INTO inventory_movements
                         (variant_id,vendor_id,movement_type,quantity_delta,reserved_delta,stock_after,reserved_after,reference_type,reference_id,note,actor_type,actor_id,created_at)
                         VALUES (:movement_variant,:movement_vendor,"sale",:movement_qty,:movement_reserved,:movement_stock,:movement_reserved_after,"order_item",:movement_reference,"Cash-on-delivery order placed",:movement_actor_type,:movement_actor,UTC_TIMESTAMP())'
                    )->execute([
                        'movement_variant' => $item['variant_id'], 'movement_vendor' => $vendorId,
                        'movement_qty' => -(int)$item['quantity'], 'movement_reserved' => -(int)$item['quantity'],
                        'movement_stock' => $level['stock_quantity'], 'movement_reserved_after' => $level['reserved_quantity'],
                        'movement_reference' => (string)$orderItemId,
                        'movement_actor_type' => $guest ? 'system' : 'customer',
                        'movement_actor' => $guest ? '00000000-0000-0000-0000-000000000000' : $userId,
                    ]);
                    vendor_create_order_earning($db,(string)$vendorId,(string)$orderItemId,(float)$vendorNet);
                }
            }

            if ($paymentMethod === 'cod') {
                $db->prepare(
                    'INSERT INTO cod_collections (id,order_id,vendor_group_id,vendor_id,amount,status,created_at,updated_at)
                     VALUES (:cod_id,:cod_order,:cod_group,:cod_vendor,:cod_amount,"pending",UTC_TIMESTAMP(),UTC_TIMESTAMP())'
                )->execute([
                    'cod_id' => uuid_string(), 'cod_order' => $orderId, 'cod_group' => $groupId,
                    'cod_vendor' => $vendorId, 'cod_amount' => $groupTotal,
                ]);
            }
            // Online orders become actionable only after the gateway confirms
            // payment. Sending the vendor alert here would expose an unpaid
            // order in their work queue. COD is confirmed immediately.
            if ($paymentMethod === 'cod') {
                create_notification('vendor', $vendorId, 'new_order', 'New order received', 'A cash-on-delivery order is waiting for your acceptance.', '../orders.php', ['order_id' => $orderId, 'group_id' => $groupId]);
            }
        }

        $db->prepare('UPDATE checkout_quotes SET status="converted" WHERE id=:converted_quote_id')->execute(['converted_quote_id' => $quoteId]);
        $db->prepare('UPDATE carts SET status="converted",updated_at=UTC_TIMESTAMP() WHERE id=:converted_cart_id')->execute(['converted_cart_id' => $cart['id']]);
        if($paymentMethod==='cod'&&$quote['coupon_id']!==null){
            $db->prepare('INSERT INTO coupon_redemptions (id,coupon_id,user_id,order_id,discount_amount,created_at) VALUES (:id,:coupon,:user,:order,:amount,UTC_TIMESTAMP())')->execute([
                'id'=>uuid_string(),'coupon'=>$quote['coupon_id'],'user'=>$userId,'order'=>$orderId,
                'amount'=>(float)($pricing['coupon_discount']??$quote['discount_amount']),
            ]);
        }

        $paymentAttemptId = uuid_string();
        $db->prepare(
            'INSERT INTO payment_attempts (id,order_id,provider,amount,currency,status,created_at)
             VALUES (:payment_id,:payment_order,:payment_provider,:payment_amount,"INR",:payment_status,UTC_TIMESTAMP())'
        )->execute([
            'payment_id' => $paymentAttemptId, 'payment_order' => $orderId, 'payment_provider' => $paymentMethod,
            'payment_amount' => $quote['total_amount'], 'payment_status' => $paymentMethod === 'cod' ? 'cod_pending' : 'created',
        ]);
        record_status_change('order', (string)$orderId, null, $orderStatus);
        if (!$guest) attribute_influencer_order($orderId, (string)$userId, (float)$quote['total_amount']);
        audit_event('customer.order_placed', 'order', (string)$orderId, ['order_number' => $orderNumber, 'payment_method' => $paymentMethod]);

        $accountResult = $paymentMethod === 'cod' && $guest ? finalize_guest_order_account($orderId) : null;
        if ($paymentMethod === 'cod') {
            $notificationUserId = $userId ?: ($accountResult['user_id'] ?? null);
            if ($notificationUserId) {
                create_notification('customer', (string)$notificationUserId, 'order_confirmed', 'Order confirmed', 'Your cash-on-delivery order '.$orderNumber.' has been confirmed.', '../orders.php', ['order_id'=>$orderId,'order_number'=>$orderNumber]);
            }
        }
        if ($paymentMethod === 'cod') {
            try {
                invoice_generate_for_order($orderId);
            } catch (Throwable $e) {
                error_log('COD invoice generation failed for order ' . $orderId . ': ' . $e->getMessage());
            }
        }
        $accountPublic = null;
        $accountCsrf = null;
        if ($accountResult) {
            if ($accountResult['kind'] === 'activation') {
                $session = create_auth_session('customer',(string)$accountResult['user_id'],false);
                clear_guest_cart_cookie();
                $accountCsrf = $session['csrf_token'];
                $accountPublic = ['kind'=>'activation','email'=>$accountResult['email'],'email_sent'=>null,'activation_url'=>$accountResult['activation_url'],'csrf_token'=>$accountCsrf];
            } else {
                $accountPublic = ['kind'=>'existing_account','email'=>masked_email($accountResult['email']),'email_sent'=>null,'login_url'=>$accountResult['login_url']];
            }
        }

        $response = [
            'success' => true,
            'message' => $paymentMethod === 'cod' ? 'Order placed successfully.' : 'Order created. Continue to the payment provider.',
            'order' => [
                'id' => $orderId, 'order_number' => $orderNumber, 'status' => $orderStatus,
                'payment_status' => $paymentStatus, 'total_amount' => (float)$quote['total_amount'],
            ],
            'payment' => [
                'attempt_id' => $paymentAttemptId, 'provider' => $paymentMethod,
                'status' => $paymentMethod === 'cod' ? 'cod_pending' : 'created',
            ],
            'guest' => $guest,
            'account' => $accountPublic,
            'csrf_token' => $accountCsrf,
        ];
        finish_idempotent_request((int)$idempotency['id'], 201, $response);
        $db->commit();
        if ($accountResult) {
            $sent = deliver_guest_order_account_message($accountResult);
            $response['account']['email_sent'] = $sent;
        }
        json_response(201, $response);
    } catch (VendorPlanCommissionException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        json_response(409, ['success'=>false,'code'=>'VENDOR_ACTIVE_PLAN_REQUIRED','message'=>$e->getMessage()]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
