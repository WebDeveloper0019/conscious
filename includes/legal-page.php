<?php
declare(strict_types=1);

function render_legal_page(array $page): void
{
    $title = (string)$page['title'];
    $description = (string)$page['description'];
    $eyebrow = (string)($page['eyebrow'] ?? 'Policies & disclosures');
    $icon = (string)($page['icon'] ?? 'fa-file-shield');
    $updated = (string)($page['updated'] ?? '29 November 2026');
    $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];
    $links = is_array($page['links'] ?? null) ? $page['links'] : [];
    ?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#A63D24">
  <meta name="robots" content="index,follow">
  <meta name="description" content="<?= htmlspecialchars($description,ENT_QUOTES,'UTF-8') ?>">
  <title><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?> — Conscious India</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="/conscious/assets/css/bharatcraft.css?v=20261114">
  <link rel="stylesheet" href="/conscious/assets/css/legal-pages.css?v=20261129-1">
  <link rel="stylesheet" href="/conscious/assets/css/legal-facts.css?v=20261129-1">
</head>
<body>
<?php require $_SERVER['DOCUMENT_ROOT'].'/conscious/includes/public-header.php'; ?>
<main id="main-content" class="lp-page">
  <nav class="lp-breadcrumb" aria-label="Breadcrumb"><div class="lp-shell"><a href="/conscious/">Home</a><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><span><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?></span></div></nav>
  <header class="lp-hero"><div class="lp-shell lp-hero-grid"><div><span class="lp-eyebrow"><?= htmlspecialchars($eyebrow,ENT_QUOTES,'UTF-8') ?></span><h1><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?></h1><p><?= htmlspecialchars($description,ENT_QUOTES,'UTF-8') ?></p></div><div class="lp-icon" aria-hidden="true"><i class="fa-solid <?= htmlspecialchars($icon,ENT_QUOTES,'UTF-8') ?>"></i></div></div></header>
  <div class="lp-shell lp-layout">
    <aside class="lp-nav" aria-label="On this page"><strong>On this page</strong><?php foreach($sections as $index=>$section): ?><a href="#section-<?= $index+1 ?>"><?= htmlspecialchars((string)$section['title'],ENT_QUOTES,'UTF-8') ?></a><?php endforeach; ?></aside>
    <article class="lp-document">
      <div class="lp-updated"><i class="fa-regular fa-calendar-check"></i><span>Last updated <?= htmlspecialchars($updated,ENT_QUOTES,'UTF-8') ?></span></div>
      <?php foreach($sections as $index=>$section): ?><section id="section-<?= $index+1 ?>"><h2><?= htmlspecialchars((string)$section['title'],ENT_QUOTES,'UTF-8') ?></h2><div class="lp-copy"><?= (string)$section['html'] ?></div></section><?php endforeach; ?>
      <?php if($links): ?><div class="lp-related"><strong>Related information</strong><div><?php foreach($links as $link): ?><a href="<?= htmlspecialchars((string)$link['href'],ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars((string)$link['label'],ENT_QUOTES,'UTF-8') ?><i class="fa-solid fa-arrow-right"></i></a><?php endforeach; ?></div></div><?php endif; ?>
    </article>
  </div>
</main>
<?php require $_SERVER['DOCUMENT_ROOT'].'/conscious/includes/public-footer.php'; ?>
<script src="/conscious/assets/js/bharatcraft.js?v=20261017-1"></script>
</body>
</html>
<?php
}
