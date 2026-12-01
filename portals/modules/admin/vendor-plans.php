<?php
require_once __DIR__.'/../../../api/lib/helpers.php';
require_once __DIR__.'/../../../api/lib/admin.php';
require_admin('vendor_plans.manage');
$pageTitle='Vendor plans';
$pageSubtitle='Manage pricing, SKU limits, commission and custom plan features';
$activePage='vendor-plans';
$adminPageStyles=['assets/css/vendor-plans-live.css?v=20261129-4'];
$adminPageScript='assets/js/vendor-plans-live.js?v=20261130-4';
require __DIR__.'/layouts/head.php';
require __DIR__.'/pages/vendor-plans-live.php';
require __DIR__.'/layouts/foot.php';
