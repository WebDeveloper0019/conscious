<?php
$pageTitle = $pageTitle ?? 'Customer access';
$authPage = $authPage ?? 'login';
$authReferrerPolicy = $authReferrerPolicy ?? 'strict-origin-when-cross-origin';
$isRegister = $authPage === 'register';
$storyTitle = $isRegister ? 'A more thoughtful way to shop starts here.' : 'One secure entry to your workspace.';
$storyCopy = $isRegister ? 'Create one account to discover verified makers, understand product claims and follow every order clearly.' : 'Open your customer account, vendor workspace or creator studio from one place. Administration remains securely separate.';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="<?= htmlspecialchars($authReferrerPolicy, ENT_QUOTES, 'UTF-8') ?>"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#30391B"><meta name="csrf-token" content="">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — Conscious India</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/conscious/assets/css/bharatcraft.css?v=20261114"><link rel="stylesheet" href="/conscious/assets/css/conscious-pages.css"><link rel="stylesheet" href="/conscious/shared/assets/css/tokens.css"><link rel="stylesheet" href="/conscious/portals/modules/customer/assets/css/app.css"><link rel="stylesheet" href="/conscious/portals/modules/customer/assets/css/auth.css"><link rel="stylesheet" href="/conscious/shared/assets/css/brand-typography.css?v=20261026">
</head><body class="ca-auth-page" data-auth-page="<?= htmlspecialchars($authPage, ENT_QUOTES, 'UTF-8') ?>"><a class="cc-skip" href="#customer-auth-form">Skip to form</a>
<main class="ca-shell"><section class="ca-story" aria-label="About Conscious India"><div class="ca-story-orb ca-story-orb-one" aria-hidden="true"></div><div class="ca-story-orb ca-story-orb-two" aria-hidden="true"></div>
<a class="ca-logo" href="/conscious/" aria-label="Conscious India home"><span class="ca-logo-mark"><i class="fa-solid fa-leaf"></i></span><span>Conscious India</span></a>
<div class="ca-story-content"><span class="ca-eyebrow">Crafted with purpose</span><h1><?= htmlspecialchars($storyTitle, ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($storyCopy, ENT_QUOTES, 'UTF-8') ?></p>
<div class="ca-trust-list"><div class="ca-trust-item"><i class="fa-solid fa-shield-heart"></i><span><strong>Verified makers</strong><small>Clear seller and claim review</small></span></div><div class="ca-trust-item"><i class="fa-solid fa-route"></i><span><strong>Transparent delivery</strong><small>Manual updates directly from vendors</small></span></div><div class="ca-trust-item"><i class="fa-solid fa-seedling"></i><span><strong>Evidence-led impact</strong><small>Understand materials and practices</small></span></div></div></div>
<p class="ca-story-foot">Made for India's conscious commerce community.</p></section>
<section class="ca-panel"><div class="ca-panel-top"><a href="/conscious/"><i class="fa-solid fa-arrow-left"></i> Back to shop</a><span><i class="fa-solid fa-lock"></i> Secure access</span></div><div class="ca-card-wrap">
