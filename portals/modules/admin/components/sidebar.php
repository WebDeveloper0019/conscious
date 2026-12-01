<?php
$groups = [
    'Overview' => ['icon' => 'fa-table-columns', 'items' => [
        ['index.php', 'dashboard', 'fa-house', 'Operations overview'],
        ['queue.php', 'queue', 'fa-list-check', 'Unified work queue'],
    ]],
    'Review & approval' => ['icon' => 'fa-circle-check', 'items' => [
        ['vendors.php', 'vendors', 'fa-store', 'Vendor applications'],
        ['catalog.php', 'catalog', 'fa-box', 'Products & claims'],
        ['brand-pages.php', 'brand-pages', 'fa-store', 'Store page reviews'],
        ['influencers.php', 'influencers', 'fa-bullhorn', 'Creator reviews'],
        ['moderation.php', 'moderation', 'fa-star', 'Content moderation'],
    ]],
    'Operations' => ['icon' => 'fa-gears', 'items' => [
        ['orders.php', 'orders', 'fa-bag-shopping', 'Orders & delivery'],
        ['returns.php', 'returns', 'fa-rotate-left', 'Returns & refunds'],
        ['customers.php', 'customers', 'fa-users', 'Customers'],
        ['support.php', 'support', 'fa-headset', 'Support & disputes'],
    ]],
    'Finance & risk' => ['icon' => 'fa-chart-line', 'items' => [
        ['finance.php', 'finance', 'fa-indian-rupee-sign', 'Payouts & reconciliation'],
        ['vendor-plans.php', 'vendor-plans', 'fa-layer-group', 'Vendor plans'],
        ['bank-accounts.php', 'banks', 'fa-building-columns', 'Vendor bank review'],
        ['reports.php', 'reports', 'fa-chart-column', 'Reports'],
    ]],
    'Growth & content' => ['icon' => 'fa-seedling', 'items' => [
        ['events.php', 'events', 'fa-calendar-days', 'Events', [
            ['events.php', 'events', 'fa-list-ul', 'Event records', 'events'],
            ['events/new', 'event-create', 'fa-plus', 'Create event', 'create'],
            ['event-types.php', 'event-types', 'fa-tags', 'Event types', 'event-types'],
        ]],
        ['marketing.php', 'marketing', 'fa-ticket', 'Marketing'],
        ['featured-placements.php', 'featured-placements', 'fa-rectangle-ad', 'Featured product banners'],
        ['blogs.php', 'blogs', 'fa-newspaper', 'Blog & journal', [
            ['blogs.php', 'blogs', 'fa-list-ul', 'Blog posts', 'posts'],
            ['blogs/new', 'blog-create', 'fa-plus', 'Create story', 'create'],
        ]],
        ['banners.php', 'banners', 'fa-images', 'Home hero banners'],
    ]],
    'Governance' => ['icon' => 'fa-shield-halved', 'items' => [
        ['access.php', 'access', 'fa-user-shield', 'Roles & access'],
        ['audit.php', 'audit', 'fa-clock-rotate-left', 'Audit logs'],
        ['settings.php', 'settings', 'fa-gears', 'System settings'],
    ]],
];
?>
<aside class="ci-dash-sidebar" id="ac-sidebar" aria-label="Admin navigation">
  <a class="ci-sidebar-brand" href="/conscious/admin/" aria-label="Admin operations home">
    <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
    <div class="ci-sidebar-brand-text"><div class="ci-sidebar-brand-name">Workspace</div><div class="ci-sidebar-brand-role">Admin tools</div></div>
  </a>
  <div class="ci-sidebar-user">
    <div class="ci-sidebar-avatar"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></div>
    <div class="ci-sidebar-user-info"><div class="ci-sidebar-user-name"><?= htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8') ?></div><div class="ci-sidebar-user-email">Protected admin session</div></div>
  </div>
  <nav class="ci-sidebar-nav">
    <?php foreach ($groups as $group => $groupData): ?>
      <?php
      $groupIsActive = false;
      foreach ($groupData['items'] as $item) {
          if ($activePage === $item[1]) { $groupIsActive = true; break; }
          foreach (($item[4] ?? []) as $childItem) {
              if ($activePage === ($childItem[1] ?? null)) { $groupIsActive = true; break 2; }
          }
      }
      $groupId = 'admin-nav-' . strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $group));
      ?>
      <section class="ac-nav-group<?= $groupIsActive ? ' is-open' : '' ?>" data-nav-group>
        <button class="ac-nav-group-toggle" type="button" data-nav-group-toggle aria-expanded="<?= $groupIsActive ? 'true' : 'false' ?>" aria-controls="<?= $groupId ?>">
          <i class="fa-solid <?= htmlspecialchars($groupData['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
          <span><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></span>
          <i class="fa-solid fa-chevron-down ac-nav-chevron" aria-hidden="true"></i>
        </button>
        <div class="ac-nav-group-items" id="<?= $groupId ?>"<?= $groupIsActive ? '' : ' hidden' ?>>
          <?php foreach ($groupData['items'] as $item): ?>
            <?php [$href, $key, $icon, $label] = $item; $children = $item[4] ?? []; ?>
            <?php $route = pathinfo($href, PATHINFO_FILENAME) === 'index' ? '' : pathinfo($href, PATHINFO_FILENAME); ?>
            <?php if ($children): ?>
              <?php
              $subId = 'admin-subnav-' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
              $subOpen = $activePage === $key;
              foreach ($children as $childItem) { if ($activePage === ($childItem[1] ?? null)) { $subOpen = true; break; } }
              ?>
              <section class="ac-nav-subgroup<?= $subOpen ? ' is-open' : '' ?>" data-nav-group>
                <button class="ci-sidebar-nav-item ac-nav-subgroup-toggle<?= $subOpen ? ' active' : '' ?>" type="button" data-nav-group-toggle aria-expanded="<?= $subOpen ? 'true' : 'false' ?>" aria-controls="<?= $subId ?>">
                  <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span><i class="fa-solid fa-chevron-down ac-nav-chevron" aria-hidden="true"></i>
                </button>
                <div class="ac-nav-subitems" id="<?= $subId ?>"<?= $subOpen ? '' : ' hidden' ?>>
                  <?php foreach ($children as [$childHref, $childKey, $childIcon, $childLabel, $childFragment]): ?>
                    <?php $childUrl = '/conscious/admin/' . preg_replace('/\.php(?=#|$)/', '', $childHref); ?>
                    <a class="ci-sidebar-nav-item ac-nav-child<?= $activePage === $childKey ? ' active' : '' ?>" href="<?= htmlspecialchars($childUrl, ENT_QUOTES, 'UTF-8') ?>" data-event-nav="<?= htmlspecialchars($childFragment, ENT_QUOTES, 'UTF-8') ?>"<?= $activePage === $childKey ? ' aria-current="page"' : '' ?>>
                      <i class="fa-solid <?= htmlspecialchars($childIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><span><?= htmlspecialchars($childLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php else: ?>
              <a class="ci-sidebar-nav-item<?= $activePage === $key ? ' active' : '' ?>" href="/conscious/admin/<?= htmlspecialchars($route, ENT_QUOTES, 'UTF-8') ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </nav>
  <div class="ac-side-foot">
    <a class="ci-sidebar-nav-item" href="/conscious/"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>View public website</span></a>
    <a class="ci-sidebar-nav-item" href="/conscious/admin/login"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>Sign out</span></a>
  </div>
</aside>
