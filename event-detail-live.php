<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#244532">
  <meta name="description" content="Event details, tickets and venue information from Conscious India.">
  <title>Event details — Conscious India</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="/conscious/assets/css/bharatcraft.css?v=20261114">
  <link rel="stylesheet" href="/conscious/assets/css/event-detail-redesign.css?v=20261128-2">
  <link rel="stylesheet" href="/conscious/assets/css/event-detail-live.css?v=20261130-1">
  <link rel="stylesheet" href="/conscious/assets/css/event-detail-tabs.css?v=20261129-1">
</head>
<body>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/conscious/includes/public-header.php'; ?>
<main id="main-content" class="ed-page">
  <div class="ed-breadcrumb"><div class="ed-shell"><nav aria-label="Breadcrumb"><ol><li><a href="/conscious/">Home</a></li><li aria-hidden="true">/</li><li><a href="/conscious/events/">Events</a></li><li aria-hidden="true">/</li><li id="eld-breadcrumb" aria-current="page">Event details</li></ol></nav></div></div>

  <div id="el-status-wrap" class="ed-shell ed-live-status"><p id="el-status" class="ed-loading" role="status">Loading current event details…</p></div>

  <article id="el-event" hidden>
    <section class="ed-hero" aria-labelledby="eld-title">
      <div class="ed-shell ed-hero-grid">
        <div class="ed-media" id="eld-media">
          <time class="ed-date-card"><strong id="eld-day">—</strong><span id="eld-month">—</span></time>
          <div class="ed-image-caption"><strong>Conscious India experience</strong><span id="eld-image-caption">Verified host · Curated participation</span></div>
          <div class="eld-gallery" id="eld-gallery" aria-label="Event gallery"></div>
        </div>
        <div class="ed-copy">
          <div class="ed-tags"><span class="ed-tag" id="eld-type">Event</span><span class="ed-tag warm" id="eld-format">In person</span></div>
          <span class="ed-kicker">Conscious experiences across India</span>
          <h1 id="eld-title">Event details</h1>
          <p class="ed-summary" id="eld-summary"></p>
          <div class="ed-facts">
            <div class="ed-fact"><i class="fa-regular fa-calendar" aria-hidden="true"></i><div><small>Date</small><strong id="eld-date">—</strong></div></div>
            <div class="ed-fact"><i class="fa-regular fa-clock" aria-hidden="true"></i><div><small>Time</small><strong id="eld-time">—</strong></div></div>
            <div class="ed-fact"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><div><small>Venue</small><strong id="eld-venue">—</strong></div></div>
            <div class="ed-fact"><i class="fa-solid fa-user-group" aria-hidden="true"></i><div><small>Hosted by</small><strong id="eld-host">Conscious India</strong></div></div>
          </div>
          <div class="ed-actions"><a class="ed-primary" id="eld-book" href="#tickets" data-ed-open-tab="tickets"><i class="fa-solid fa-ticket" aria-hidden="true"></i>Choose tickets</a><a class="ed-secondary" href="#overview" data-ed-open-tab="overview"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Event information</a></div>
        </div>
      </div>
    </section>

    <div class="ed-tabbar"><div class="ed-shell ed-tabbar-row"><div class="ed-tabs" role="tablist" aria-label="Event information">
      <button class="ed-tab" type="button" role="tab" id="tab-overview" aria-controls="panel-overview" aria-selected="true" data-ed-tab="overview"><i class="fa-regular fa-compass" aria-hidden="true"></i>Overview</button>
      <button class="ed-tab" type="button" role="tab" id="tab-timing" aria-controls="panel-timing" aria-selected="false" data-ed-tab="timing"><i class="fa-regular fa-calendar" aria-hidden="true"></i>Timing</button>
      <button class="ed-tab" type="button" role="tab" id="tab-venue" aria-controls="panel-venue" aria-selected="false" data-ed-tab="venue"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>Venue</button>
      <button class="ed-tab" type="button" role="tab" id="tab-tickets" aria-controls="panel-tickets" aria-selected="false" data-ed-tab="tickets"><i class="fa-solid fa-ticket" aria-hidden="true"></i>Tickets</button>
    </div><button class="ed-tab-cta" type="button" data-ed-open-tab="tickets"><i class="fa-solid fa-ticket" aria-hidden="true"></i><span>Book this event</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button></div></div>

    <section class="ed-content"><div class="ed-shell">
      <section class="ed-tab-panel" id="panel-overview" role="tabpanel" aria-labelledby="tab-overview" data-ed-panel="overview"><div class="ed-section ed-overview-layout"><div class="ed-overview-copy"><span class="ed-kicker">About the experience</span><h2 id="eld-about-heading">A thoughtfully curated experience</h2><div class="ed-rich-copy" id="eld-description"></div></div><div class="ed-highlights"><div class="ed-highlight"><i class="fa-solid fa-shield-heart" aria-hidden="true"></i><div><strong>Verified host</strong><span>Published through the Conscious India event programme.</span></div></div><div class="ed-highlight"><i class="fa-solid fa-ticket" aria-hidden="true"></i><div><strong>Clear ticket choices</strong><span>Availability and price are shown before you continue.</span></div></div><div class="ed-highlight"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><div><strong>Venue details</strong><span>Timing and access information stay together.</span></div></div><div class="ed-highlight"><i class="fa-solid fa-users" aria-hidden="true"></i><div><strong>Community-led</strong><span>Meet people building more thoughtful ways to live.</span></div></div></div></div><div class="ed-participant-section" id="eld-participant-section" hidden><span class="ed-kicker">Meet them at the event</span><h2>Participating Artisans &amp; Brands</h2><p>Only confirmed, fully allocated participants are shown here.</p><div class="ed-participant-grid" id="eld-participants"></div></div></section>

      <section class="ed-tab-panel" id="panel-timing" role="tabpanel" aria-labelledby="tab-timing" data-ed-panel="timing" hidden><div class="ed-section"><span class="ed-kicker">Event timing</span><h2>Plan your visit</h2><div class="ed-timeline" id="eld-sessions"><article class="ed-agenda"><div class="ed-agenda-time" id="eld-start-time">—</div><div class="ed-agenda-marker"></div><div><h3>Event begins</h3><p id="eld-start-detail">Doors open at the published start time.</p></div></article><article class="ed-agenda"><div class="ed-agenda-time" id="eld-end-time">—</div><div class="ed-agenda-marker"></div><div><h3>Event concludes</h3><p id="eld-end-detail">Please complete check-in before the closing time.</p></div></article></div></div></section>

      <section class="ed-tab-panel" id="panel-venue" role="tabpanel" aria-labelledby="tab-venue" data-ed-panel="venue" hidden><div class="ed-section"><span class="ed-kicker">Arrival information</span><h2>Everything you need before you travel</h2><div class="ed-venue-experience"><div class="ed-venue-lead"><span class="ed-venue-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span><div><strong id="eld-venue-name">Venue to be announced</strong><span id="eld-address">The organizer will share access details.</span></div></div><div class="ed-access-grid"><div class="ed-access-card"><i class="fa-regular fa-clock" aria-hidden="true"></i><strong>Recommended arrival</strong><span>Arrive 20–30 minutes early for entry, check-in and orientation.</span></div><div class="ed-access-card"><i class="fa-solid fa-wheelchair-move" aria-hidden="true"></i><strong>Accessibility</strong><span>Contact the host in advance if you need step-free access or assistance.</span></div><div class="ed-access-card"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><strong>Final instructions</strong><span>Venue-specific requirements are shared with registered attendees.</span></div></div></div><div class="ed-map-panel" id="eld-map-panel"><div class="ed-map-frame"><iframe id="eld-map-frame" title="Event location map" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div><div class="ed-map-footer"><div><strong>Location map</strong><span id="eld-map-address">Venue address</span></div><a class="ed-secondary" id="eld-map-link" href="#" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>Open in Google Maps</a></div></div></div></section>

      <section class="ed-tab-panel" id="panel-tickets" role="tabpanel" aria-labelledby="tab-tickets" data-ed-panel="tickets" hidden><div class="ed-panel-heading"><div><span class="ed-kicker">Registration</span><h2>Select the right entry option</h2></div><p>Availability and pricing come directly from the event listing. Review your choice before continuing.</p></div><div class="ed-participation-grid"><section class="ed-panel ed-ticket"><span class="ed-kicker">Ticket options</span><h2>Choose your ticket</h2><p>Select an available option before continuing to the secure booking flow.</p><div class="ed-ticket-list" id="eld-tickets"></div><a class="ed-primary" id="eld-register" href="#"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i>Continue to booking</a><p class="ed-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Your place is confirmed only after the booking flow is completed.</p></section><section class="ed-panel"><span class="ed-kicker">Need help?</span><h2>Before you attend</h2><p>Review the chosen ticket, date, venue and attendee details carefully before confirming.</p><a class="ed-secondary ed-full-button" href="/conscious/events/"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Browse all events</a></section></div></section>
      <aside class="ed-booking-rail" aria-label="Quick event booking"><span class="ed-kicker">Reserve your place</span><h2 id="eld-rail-title">Book this event</h2><div class="ed-rail-price" id="eld-rail-price">View ticket options</div><div class="ed-rail-facts"><span><i class="fa-regular fa-calendar" aria-hidden="true"></i><b id="eld-rail-date">Date to be announced</b></span><span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><b id="eld-rail-venue">Venue to be announced</b></span></div><a class="ed-primary" id="eld-register-rail" href="#"><i class="fa-solid fa-ticket" aria-hidden="true"></i>Continue to booking</a><button class="ed-rail-link" type="button" data-ed-open-tab="tickets"><i class="fa-solid fa-list" aria-hidden="true"></i>Compare ticket options</button><p><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Your place is confirmed only after booking is completed.</p></aside>
    </div></section>

    <section class="ed-related" aria-labelledby="eld-more-title"><div class="ed-shell"><div class="ed-related-head"><div><span class="ed-kicker">Keep exploring</span><h2 id="eld-more-title">Find another conscious experience</h2></div><a class="ed-secondary" href="/conscious/events/">View event calendar</a></div></div></section>
  </article>
</main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/conscious/includes/public-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/conscious/assets/js/bharatcraft.js?v=20261024-2"></script>
<script src="/conscious/assets/js/event-detail-live.js?v=20261130-1"></script>
<script src="/conscious/assets/js/event-detail-tabs.js?v=20261129-1"></script>
</body>
</html>
