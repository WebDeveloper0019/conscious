<?php
require_once __DIR__.'/../../../api/lib/helpers.php';require_once __DIR__.'/../../../api/lib/admin.php';require_admin('vendor_plans.manage');
$pageTitle='Featured product banners';$pageSubtitle='Review and schedule vendor homepage banners';$activePage='featured-placements';$adminPageScript='assets/js/featured-placements-live.js?v=20261130-1';require __DIR__.'/layouts/head.php';require __DIR__.'/pages/featured-placements-live.php';require __DIR__.'/layouts/foot.php';
