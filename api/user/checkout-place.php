<?php
declare(strict_types=1);

require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/commerce.php';
require_once __DIR__.'/../lib/idempotency.php';
require_once __DIR__.'/../lib/notifications.php';
require_once __DIR__.'/checkout-place-v2.php';

checkout_place_v2();
