<?php
$navGroups = [
  'Workspace' => [['dashboard.php','dashboard','fa-house','Overview']],
  'Set up your store' => [['store.php','store','fa-store','Store profile'],['dispatch-address.php','dispatch_address','fa-location-dot','Dispatch address'],['account.php','account','fa-shield-halved','Application & account'],['sustainability.php','sustainability','fa-seedling','Claims & evidence']],
  'Sell & fulfil' => [['catalog.php','catalog','fa-box-open','Products'],['inventory.php','inventory','fa-warehouse','Inventory'],['orders.php','orders','fa-bag-shopping','Orders'],['delivery.php','delivery','fa-truck-fast','Shipping & delivery'],['returns.php','returns','fa-rotate-left','Returns']],
  'Grow' => [['promotions.php','promotions','fa-ticket','Offers'],['packages.php','packages','fa-bullhorn','Creator partnerships'],['events.php','events','fa-calendar-days','Events'],['analytics.php','analytics','fa-chart-column','Reports'],['upgrade.php','upgrade','fa-arrow-trend-up','Upgrade your store']],
  'Money' => [['payout-bank.php','payout_bank','fa-building-columns','Payout bank'],['finance.php','finance','fa-indian-rupee-sign','Earnings & payouts']],
  'Support' => [['communication.php','communication','fa-comments','Customer messages'],['support.php','support','fa-headset','Help centre']],
];
if (!empty($vendorOnboardingMode)) {
  $navGroups = ['Your setup' => [['dashboard.php','dashboard','fa-house','Setup overview'],['onboarding.php','account','fa-list-check','Application'],['catalog.php','catalog','fa-box-open','Product drafts']], 'Help' => [['support.php','support','fa-headset','Help centre']]];
} elseif (empty($vendorSellingReady)) {
  $navGroups = ['Your setup' => [['dashboard.php','dashboard','fa-house','Setup overview'],['onboarding.php','account','fa-list-check','Application'],['catalog.php','catalog','fa-box-open','Product drafts']], 'Help' => [['support.php','support','fa-headset','Help centre']]];
}
?>
<aside class="ci-dash-sidebar" id="ci-sidebar" aria-label="Vendor navigation">
  <div class="ci-sidebar-brand"><i class="fa-solid fa-table-columns" aria-hidden="true"></i><div class="ci-sidebar-brand-text"><div class="ci-sidebar-brand-name">Workspace</div><div class="ci-sidebar-brand-role">Seller tools</div></div></div>
  <div class="ci-sidebar-user"><div class="ci-sidebar-avatar"><?= htmlspecialchars($vendorInitials, ENT_QUOTES, 'UTF-8') ?></div><div class="ci-sidebar-user-info"><div class="ci-sidebar-user-name"><?= htmlspecialchars($vendorName, ENT_QUOTES, 'UTF-8') ?></div><div class="ci-sidebar-user-email"><span class="vc-online<?= $vendorView['status'] !== 'active' ? ' pending' : '' ?>"></span> <?= $vendorView['verification_status'] === 'demo_fixture' ? 'Local demo vendor' : ($vendorView['status'] === 'active' ? 'Store active' : 'Application in progress') ?></div></div></div>
  <nav class="ci-sidebar-nav">
    <?php foreach ($navGroups as $group => $items): ?>
      <div class="ci-sidebar-section-label"><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></div>
      <?php foreach ($items as [$href,$key,$icon,$label]): ?>
        <a href="/conscious/partner/<?= htmlspecialchars(pathinfo($href, PATHINFO_FILENAME), ENT_QUOTES, 'UTF-8') ?>" class="ci-sidebar-nav-item<?= $activePage === $key ? ' active' : '' ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>><i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="vc-sidebar-foot"><a href="/conscious/" class="ci-sidebar-nav-item"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><span>View website</span></a></div>
</aside>
