<?php
declare(strict_types=1);
require_once __DIR__.'/../../../api/lib/helpers.php';
$session=current_auth_session(false);
if(!$session){header('Location: /conscious/creator/login');exit;}
if($session['principal_type']!=='influencer'){header('Location: /conscious/account');exit;}
$check=get_db()->prepare('SELECT status FROM influencers WHERE id=:id LIMIT 1');$check->execute(['id'=>$session['principal_id']]);
if(in_array($check->fetchColumn(),[false,'suspended','blocked','inactive'],true)){header('Location: /conscious/creator/login');exit;}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Creator Studio — Conscious India</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><link rel="stylesheet" href="/conscious/assets/css/bharatcraft.css?v=20261114"><link rel="stylesheet" href="assets/css/influencer.css?v=20261024"><link rel="stylesheet" href="/conscious/shared/assets/css/customer-inspired-workspace.css?v=20261031-1"><link rel="stylesheet" href="/conscious/shared/assets/css/brand-typography.css?v=20261026"></head><body class="ci-role-influencer"><a class="if-skip" href="#if-content">Skip to main content</a><div class="if-app"><aside class="if-sidebar" id="if-sidebar" aria-label="Creator Studio navigation"><a class="if-brand" href="/conscious/"><img src="/conscious/assets/images/logo-square.png" alt=""><span><b>Conscious India</b><small>Creator Studio</small></span></a><nav aria-label="Creator Studio"><span class="if-nav-label">Start</span><a href="#overview" data-nav="overview" class="active"><i class="fa-solid fa-house"></i> Overview</a><a href="#application" data-nav="application"><i class="fa-solid fa-id-card"></i> Profile & verification</a><span class="if-nav-label">Partnerships</span><a href="#packages" data-nav="packages"><i class="fa-solid fa-box-open"></i> Service packages</a><a href="#campaigns" data-nav="campaigns"><i class="fa-solid fa-link"></i> Campaign links</a><a href="#curations" data-nav="curations"><i class="fa-solid fa-bag-shopping"></i> Curated products</a><a href="#inquiries" data-nav="inquiries"><i class="fa-regular fa-envelope"></i> Partnership inquiries</a><span class="if-nav-label">Performance</span><a href="#analytics" data-nav="analytics"><i class="fa-solid fa-chart-line"></i> Analytics</a><span class="if-nav-label">Money</span><a href="#earnings" data-nav="earnings"><i class="fa-solid fa-indian-rupee-sign"></i> Earnings</a><a href="#withdrawals" data-nav="withdrawals"><i class="fa-solid fa-wallet"></i> Withdrawals</a><span class="if-nav-label">Account</span><a href="#notifications" data-nav="notifications"><i class="fa-regular fa-bell"></i> Notifications</a><a href="#settings" data-nav="settings"><i class="fa-solid fa-gear"></i> Settings</a></nav><div class="if-sidebar-foot"><a href="/conscious/creators"><i class="fa-solid fa-arrow-left"></i> Public creator directory</a><a href="#" id="if-logout"><i class="fa-solid fa-right-from-bracket"></i> Sign out</a></div></aside><div class="if-sidebar-overlay" id="if-sidebar-overlay"></div><main class="if-main" id="if-content"><header class="if-top"><div><button class="if-button if-mobile-menu" id="if-menu" type="button" aria-label="Open navigation" aria-expanded="false"><i class="fa-solid fa-bars"></i></button><span class="if-kicker">Creator Studio</span><h1 id="if-title">Overview</h1><small id="if-identity"></small></div><span class="if-status" id="if-account-status">Loading account…</span></header><p id="if-message" class="if-message" role="status" aria-live="polite" hidden></p>
<section id="overview" class="if-section active"><div class="if-overview-hero"><div><span class="if-kicker">YOUR CREATOR STUDIO</span><h2>Build trust first. Then grow meaningful partnerships.</h2><p>Keep your public profile accurate, share assigned campaign links with disclosure, and track verified results.</p></div><div class="if-overview-actions"><a class="if-button" href="#application"><i class="fa-solid fa-id-card"></i> Review profile</a><a class="if-button secondary" href="#campaigns"><i class="fa-solid fa-link"></i> Campaign links</a></div></div><nav class="ci-workspace-shortcuts" aria-label="Creator quick actions"><a href="#application"><i class="fa-solid fa-id-card" aria-hidden="true"></i><span><b>Profile</b><small>Complete verification</small></span></a><a href="#packages"><i class="fa-solid fa-box-open" aria-hidden="true"></i><span><b>Packages</b><small>Publish your services</small></span></a><a href="#inquiries"><i class="fa-regular fa-envelope" aria-hidden="true"></i><span><b>Inquiries</b><small>Respond to partners</small></span></a><a href="#earnings"><i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i><span><b>Earnings</b><small>Track your balance</small></span></a></nav><ol class="if-journey" aria-label="Creator partnership workflow"><li><span>1</span><div><b>Verify your profile</b><small>Bio, social accounts and documents</small></div></li><li><span>2</span><div><b>Publish services</b><small>Submit packages for admin review</small></div></li><li><span>3</span><div><b>Work with brands</b><small>Campaigns and partnership inquiries</small></div></li><li><span>4</span><div><b>Track earnings</b><small>Verified results and eligible withdrawals</small></div></li></ol><div class="if-grid"><article class="if-card"><small><i class="fa-solid fa-arrow-pointer"></i> Link clicks</small><strong class="if-value" id="if-clicks">—</strong></article><article class="if-card"><small><i class="fa-solid fa-cart-shopping"></i> Conversions</small><strong class="if-value" id="if-conversions">—</strong></article><article class="if-card"><small><i class="fa-solid fa-indian-rupee-sign"></i> Attributed sales</small><strong class="if-value" id="if-revenue">—</strong></article><article class="if-card"><small><i class="fa-solid fa-wallet"></i> Commission</small><strong class="if-value" id="if-commission">—</strong></article></div><div class="if-two if-overview-lower"><article class="if-card"><h2>Your next step</h2><p id="if-next-step">Loading your application…</p><a class="if-button" href="#application">Open profile</a></article><article class="if-card"><h2>Active campaigns</h2><div id="if-overview-campaigns" class="if-empty">Loading…</div></article></div></section>
<section id="application" class="if-section"><div class="if-stack">
<div class="if-card"><h2>Creator application</h2><p class="if-notice">Complete your public bio and social platforms, then upload identity, PAN and social ownership evidence. Documents are private and must pass a security scan before submission. Admin reviews the application before it appears publicly.</p><p id="if-application-status"></p><form id="if-profile-form" class="if-form-grid"><label class="if-field full">About Your Creative Work<textarea name="bio" required minlength="40" maxlength="2000" placeholder="Tell buyers and brands about your niche, audience, and why you support conscious Indian makers."></textarea></label><div class="full"><div id="if-platforms" class="if-platforms"></div><button class="if-text-button" id="if-add-platform" type="button">+ Add another platform</button><p class="if-muted">Add one to five accounts that you own. Follower counts are self-reported and reviewed by the team.</p></div><label class="if-field full">Audience City or Region<input name="audience_region" maxlength="100" placeholder="India-wide, Mumbai…"></label><div class="full"><button class="if-button" type="submit">Save profile</button></div></form></div><div class="if-two"><article class="if-card"><h2>Verification documents</h2><div id="if-documents"></div><form id="if-document-form" class="if-form"><label>Document Type<select name="document_type" required><option value="identity">Government identity</option><option value="pan">PAN card</option><option value="social_ownership">Social account ownership proof</option><option value="address">Address proof</option></select></label><label>PDF, JPEG or PNG (max 5 MB)<input name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required></label><button class="if-button" type="submit">Upload securely</button></form></article><article class="if-card"><h2>Payout verification</h2><p class="if-muted">Bank and PAN details are encrypted by the backend and shown here only as masked values.</p><p id="if-payout-status"></p><form id="if-payout-form" class="if-form"><label>Beneficiary Name<input name="beneficiary_name" required maxlength="150"></label><label>Account Number<input name="account_number" inputmode="numeric" pattern="[0-9]{9,18}" required autocomplete="off"></label><label>IFSC<input name="ifsc" pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" maxlength="11" required></label><label>PAN<input name="pan" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" maxlength="10" required></label><button class="if-button" type="submit">Save for verification</button></form></article></div><div class="if-card"><h2>Submit for admin review</h2><p>Submit only after the required files show a clean scan status. You can continue checking this page while review is pending.</p><button class="if-button" id="if-submit-application" type="button">Submit application</button></div></div></section>
<section id="campaigns" class="if-section"><div class="if-card"><h2>Assigned campaign links</h2><p>Only admin-assigned, active links appear here. Include the campaign disclosure in every promotional post.</p><div id="if-campaign-list" class="if-empty">Loading…</div></div>
</section>
<section id="packages" class="if-section">
    <div class="if-stack">
        <div class="if-card">
            <h2>Your Service Packages</h2>
            <p class="if-muted">Create clear service packages for approved brands to discover and purchase. Packages must pass admin review before they become active.</p>
            <div id="if-package-list" class="if-stack" style="margin-top: 16px;">
                <!-- Packages will load here -->
            </div>
        </div>

        <div class="if-card">
            <h2>Paid Collaborations</h2>
            <p class="if-muted">Only verified paid orders appear here. The Conscious India team coordinates contact, schedules, cancellations and disputes.</p>
            <div id="if-service-orders" class="if-stack" style="margin-top: 16px;">Loading paid collaborations.</div>
        </div>

        <div class="if-card" id="if-create-package-card">
            <h2>Create a New Package</h2>
            <form id="if-package-form" class="if-form-grid">
                <label class="if-field full">Package Title
                    <input name="title" required minlength="3" placeholder="e.g., 1x Instagram Reel + 2 Stories">
                </label>
                <label class="if-field full">Description
                    <textarea name="description" required placeholder="Describe exactly what the brand gets..."></textarea>
                </label>

                <label class="if-field">Price (₹ INR)
                    <input name="price_inr" type="number" min="100" required>
                </label>
                <label class="if-field">Turnaround (Days)
                    <input name="turnaround_days" type="number" min="1" required>
                </label>
                <label class="if-field">Max Revisions
                    <input name="revisions" type="number" min="0" value="1" required>
                </label>
                <label class="if-field">Capacity (Per Month)
                    <input name="capacity" type="number" min="1" value="1" required>
                </label>

                <label class="if-field full">Deliverables (Comma-separated)
                    <input name="deliverables" required placeholder="1x Reel, 2x Story, 1x Raw footage">
                </label>
                <label class="if-field full">Platforms (Comma-separated)
                    <input name="platforms" required placeholder="Instagram, YouTube">
                </label>
                <label class="if-field full">Usage Rights
                    <input name="usage_rights" required placeholder="e.g., 30 days organic repost rights">
                </label>
                <label class="if-field full">Vendor Requirements
                    <input name="vendor_requirements" required placeholder="e.g., Product must be shipped 7 days prior">
                </label>
                <label class="if-field full">Tax Treatment
                    <input name="tax_treatment" required value="Inclusive of GST">
                </label>
                <label class="if-field full">Cancellation Terms
                    <input name="cancellation_terms" required placeholder="e.g., 50% refund if cancelled 3 days prior">
                </label>

                <div class="full" style="margin-top: 12px;">
                    <button class="if-button" type="submit">Save as Draft</button>
                </div>
            </form>
        </div>
    </div>
</section>
<section id="analytics" class="if-section"><div class="if-card"><h2>Clicks and conversions</h2><label class="if-field">Period<select id="if-period"><option value="7">Last 7 days</option><option value="30" selected>Last 30 days</option><option value="90">Last 90 days</option><option value="365">Last year</option></select></label><div id="if-analytics" class="if-empty">Loading…</div></div></section>
<section id="earnings" class="if-section"><div class="if-grid"><article class="if-card"><small>Eligible balance</small><strong class="if-value" id="if-eligible">—</strong></article><article class="if-card"><small>Pending</small><strong class="if-value" id="if-pending">—</strong></article><article class="if-card"><small>Held / flagged</small><strong class="if-value" id="if-held">—</strong></article><article class="if-card"><small>Total commission</small><strong class="if-value" id="if-total-commission">—</strong></article></div><div class="if-card" style="margin-top:16px"><h2>Commission history</h2><div id="if-ledger" class="if-empty">Loading…</div></div></section>
<section id="withdrawals" class="if-section"><div class="if-two"><article class="if-card"><h2>Request a withdrawal</h2><p>Minimum ₹100. Your payout profile must be verified and funds must be eligible.</p><form id="if-withdraw-form" class="if-form"><label>Amount (₹)<input name="amount" type="number" min="100" step="0.01" required></label><button class="if-button" type="submit">Request withdrawal</button></form></article><article class="if-card"><h2>Withdrawal history</h2><div id="if-withdraw-list" class="if-empty">Loading…</div></article></div></section>
<section id="notifications" class="if-section"><div class="if-card"><h2>Updates</h2><div id="if-notification-list" class="if-empty">Loading…</div></div></section>
<section id="settings" class="if-section"><div class="if-two"><article class="if-card"><h2>Account security</h2><p>Your creator account uses a secure, revocable session. Never share verification codes or your password.</p><form id="if-password-form" class="if-form"><label>Current Password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New Password<input name="new_password" type="password" minlength="12" required autocomplete="new-password"></label><button class="if-button" type="submit">Change password</button></form></article><article class="if-card"><h2>Public visibility</h2><p>Your profile is shown publicly only after admin approval. Claims, links and disclosures must remain truthful and current.</p><p id="if-visibility"></p></article></div></section>
<section id="curations" class="if-section"><div class="if-stack"><div class="if-card"><h2>Curate approved products</h2><p class="if-muted">Feature up to 24 published products from approved makers on your public creator page. Products automatically disappear from your page if their listing is withdrawn.</p><form id="if-product-search" class="if-form"><label>Search the Marketplace<input name="query" minlength="2" maxlength="80" placeholder="Try bamboo, handloom, pottery…" required></label><button class="if-button" type="submit">Find products</button></form><div id="if-product-results" class="if-stack" style="margin-top:16px"></div></div><div class="if-card"><h2>Your featured products</h2><div id="if-curated-products" class="if-stack">Loading…</div></div></div></section>
<section id="inquiries" class="if-section"><div class="if-card"><h2>Partnership inquiries</h2><p class="if-muted">Contact details shared with you are for responding to these requests only. Do not publish or reuse them for marketing without consent.</p><div id="if-inquiry-list" class="if-stack">Loading…</div></div></section>
</main></div><script src="/conscious/assets/js/inline-form-feedback.js?v=20261031" defer></script><script src="assets/js/app.js?v=20261024" defer></script></body></html>
