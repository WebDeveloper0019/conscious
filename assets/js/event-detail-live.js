(function () {
  'use strict';

  var status = document.getElementById('el-status');
  var statusWrap = document.getElementById('el-status-wrap');
  var page = document.getElementById('el-event');
  if (!status || !page) return;

  function byId(id) { return document.getElementById(id); }
  function setText(id, value) { var node = byId(id); if (node) node.textContent = value || '—'; }
  function make(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function money(value) {
    return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(Number(value || 0));
  }
  function asDate(value) {
    if (!value) return null;
    var normalized = String(value).replace(' ', 'T');
    if (!/[zZ]|[+-]\d\d:\d\d$/.test(normalized)) normalized += 'Z';
    var parsed = new Date(normalized);
    return Number.isNaN(parsed.getTime()) ? null : parsed;
  }
  function datePart(value, timezone, options) {
    var parsed = asDate(value);
    if (!parsed) return 'To be announced';
    try { return new Intl.DateTimeFormat('en-IN', Object.assign({ timeZone: timezone || 'Asia/Kolkata' }, options)).format(parsed); }
    catch (_) { return new Intl.DateTimeFormat('en-IN', options).format(parsed); }
  }
  function cleanType(value) {
    return String(value || 'Event').replace(/[_-]+/g, ' ').replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
  }
  function addressFrom(event) {
    var parts = [];
    if (event.address_json) {
      try {
        var address = typeof event.address_json === 'string' ? JSON.parse(event.address_json) : event.address_json;
        ['line1', 'line2', 'city', 'state', 'postal_code', 'country'].forEach(function (key) {
          if (address && address[key]) parts.push(address[key]);
        });
      } catch (_) { /* Optional malformed address: fall back to the venue name. */ }
    }
    return parts.join(', ') || event.venue_name || (event.venue_type === 'online' ? 'Online event' : 'Access details will be shared by the organizer.');
  }
  function showError(message) {
    status.textContent = message || 'Event details are unavailable right now.';
    status.classList.add('ed-loading-error');
  }

  var id = new URLSearchParams(window.location.search).get('id') || '';
  if (!/^[a-f0-9-]{8,64}$/i.test(id)) {
    showError('This event link is not valid. Return to the event calendar and choose an event again.');
    return;
  }

  fetch('/conscious/api/public/events.php?id=' + encodeURIComponent(id), { headers: { Accept: 'application/json' } })
    .then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (data) {
        if (!response.ok || !data.event) throw new Error(data.message || 'Event details are unavailable.');
        return data.event;
      });
    })
    .then(function (event) {
      var timezone = event.timezone || 'Asia/Kolkata';
      var start = asDate(event.starts_at);
      var end = asDate(event.ends_at);
      var typeName = cleanType(event.event_type_name || event.event_type);
      var venueName = event.venue_type === 'online' ? 'Online event' : (event.venue_name || 'Venue to be announced');
      var address = addressFrom(event);
      var bookingUrl = '/conscious/portals/modules/customer/events.php?event_id=' + encodeURIComponent(event.id);

      document.title = event.title + ' — Conscious India Events';
      setText('eld-breadcrumb', event.title);
      setText('eld-title', event.title);
      setText('eld-type', typeName);
      setText('eld-format', event.venue_type === 'online' ? 'Online experience' : 'In-person experience');
      setText('eld-summary', event.short_description || 'Discover this curated Conscious India experience and review the participation details below.');
      setText('eld-day', datePart(event.starts_at, timezone, { day: '2-digit' }));
      setText('eld-month', datePart(event.starts_at, timezone, { month: 'short' }));
      setText('eld-date', datePart(event.starts_at, timezone, { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }));
      setText('eld-time', datePart(event.starts_at, timezone, { hour: 'numeric', minute: '2-digit' }) + ' – ' + datePart(event.ends_at, timezone, { hour: 'numeric', minute: '2-digit' }));
      setText('eld-venue', venueName);
      setText('eld-host', event.host_name || 'Conscious India');
      setText('eld-rail-title', 'Attend ' + event.title);
      setText('eld-rail-date', datePart(event.starts_at, timezone, { day: 'numeric', month: 'long', year: 'numeric' }));
      setText('eld-rail-venue', venueName);
      setText('eld-image-caption', (event.host_name || 'Verified host') + ' · ' + venueName);
      setText('eld-about-heading', 'Discover ' + event.title);
      setText('eld-start-time', datePart(event.starts_at, timezone, { hour: 'numeric', minute: '2-digit' }));
      setText('eld-end-time', datePart(event.ends_at, timezone, { hour: 'numeric', minute: '2-digit' }));
      setText('eld-start-detail', datePart(event.starts_at, timezone, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + '. Please arrive early for check-in.');
      setText('eld-end-detail', (end && start && end.toDateString() !== start.toDateString() ? datePart(event.ends_at, timezone, { weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' : 'The experience concludes at ') + datePart(event.ends_at, timezone, { hour: 'numeric', minute: '2-digit' }) + '.');
      setText('eld-venue-name', venueName);
      setText('eld-address', address);
      setText('eld-map-address', address);

      var mapPanel = byId('eld-map-panel');
      var mapFrame = byId('eld-map-frame');
      var mapLink = byId('eld-map-link');
      if (event.venue_type === 'online') {
        if (mapPanel) mapPanel.hidden = true;
      } else {
        if (mapFrame) mapFrame.src = 'https://www.google.com/maps?q=' + encodeURIComponent(address) + '&output=embed';
        if (mapLink) mapLink.href = 'https://maps.google.com/?q=' + encodeURIComponent(address);
      }

      var description = byId('eld-description');
      description.replaceChildren();
      String(event.description || event.short_description || 'Full event information will be shared by the organizer.').split(/\r?\n+/).filter(Boolean).forEach(function (paragraph) {
        description.append(make('p', '', paragraph));
      });

      var media = byId('eld-media');
      var imageId = event.cover_file_asset_id || event.primary_file_asset_id || '';
      var gallery = byId('eld-gallery');
      var eventMedia = Array.isArray(event.media) ? event.media : [];
      if (imageId) {
        var image = make('img');
        image.src = '/conscious/api/files.php?id=' + encodeURIComponent(imageId);
        image.alt = event.title;
        image.addEventListener('error', function () { image.remove(); media.classList.add('ed-media-placeholder'); });
        media.prepend(image);
      } else {
        media.classList.add('ed-media-placeholder');
      }
      if (gallery && eventMedia.length) {
        gallery.replaceChildren();
        eventMedia.forEach(function (item, index) {
          var button = make('button', index === 0 ? 'active' : '');
          button.type = 'button';
          button.setAttribute('aria-label', 'Show image ' + (index + 1));
          var thumb = make('img');
          thumb.src = new URL(item.image_url, new URL('/conscious/api/public/events.php', location.origin)).href;
          thumb.alt = item.alt_text || '';
          button.append(thumb);
          button.addEventListener('click', function () {
            var mainImage = media.querySelector(':scope > img');
            if (mainImage) { mainImage.src = thumb.src; mainImage.alt = item.alt_text || event.title; }
            gallery.querySelectorAll('button').forEach(function (node) { node.classList.toggle('active', node === button); });
          });
          gallery.append(button);
        });
      }

      var sessions = Array.isArray(event.sessions) ? event.sessions : [];
      var sessionList = byId('eld-sessions');
      if (sessionList && sessions.length) {
        sessionList.replaceChildren();
        sessions.forEach(function (session) {
          var row = make('article', 'ed-agenda');
          row.append(make('div', 'ed-agenda-time', datePart(session.starts_at, timezone, { hour: 'numeric', minute: '2-digit' })), make('div', 'ed-agenda-marker'));
          var copy = make('div');
          copy.append(make('h3', '', session.title), make('p', '', [session.speaker_name, session.venue_label, session.description].filter(Boolean).join(' · ') || 'Scheduled event session'));
          row.append(copy); sessionList.append(row);
        });
      }

      byId('eld-book').href = '#tickets';
      byId('eld-register').href = bookingUrl;
      byId('eld-register-rail').href = bookingUrl;
      var ticketList = byId('eld-tickets');
      ticketList.replaceChildren();
      var tickets = Array.isArray(event.ticket_types) ? event.ticket_types : [];
      var prices = tickets.map(function (ticket) { return Number(ticket.price || 0); }).filter(function (price) { return Number.isFinite(price); });
      if (prices.length) setText('eld-rail-price', Math.min.apply(Math, prices) > 0 ? 'Tickets from ' + money(Math.min.apply(Math, prices)) : 'Free registration available');
      if (!tickets.length) {
        ticketList.append(make('p', 'ed-ticket-empty', 'Ticket options have not been published yet. You can still open the booking area for updates.'));
      } else {
        tickets.forEach(function (ticket, index) {
          var row = make('label', 'ed-ticket-option');
          var radio = make('input');
          radio.type = 'radio';
          radio.name = 'event-ticket-preview';
          radio.value = ticket.id;
          radio.checked = index === 0;
          var copy = make('span', 'ed-ticket-option-copy');
          copy.append(make('strong', '', ticket.name), make('small', '', ticket.description || Math.max(0, Number(ticket.available_quantity || 0)) + ' places available'));
          row.append(radio, copy, make('b', '', Number(ticket.price) > 0 ? money(ticket.price) : 'Free'));
          ticketList.append(row);
        });
      }

      var participants = Array.isArray(event.participants) ? event.participants : [];
      var participantSection = byId('eld-participant-section');
      var participantGrid = byId('eld-participants');
      if (participantSection && participantGrid && participants.length) {
        participantGrid.replaceChildren();
        participants.forEach(function (participant) {
          var card = make('article', 'ed-participant-card');
          var visual = make('div', 'ed-participant-logo');
          if (participant.logo_file_id) {
            var logo = make('img');
            logo.src = '/conscious/api/files.php?id=' + encodeURIComponent(participant.logo_file_id);
            logo.alt = (participant.store_name || participant.display_name) + ' logo';
            visual.append(logo);
          } else visual.append(make('i', 'fa-solid fa-store'));
          var copy = make('div', 'ed-participant-copy');
          copy.append(make('span', 'ed-participant-type', String(participant.participant_type).toLowerCase() === 'artisan' ? 'Artisan' : 'Brand'));
          copy.append(make('h3', '', participant.store_name || participant.display_name));
          copy.append(make('p', '', participant.tagline || participant.description || 'Meet them at this event.'));
          card.append(visual, copy);participantGrid.append(card);
        });
        participantSection.hidden = false;
      }

      if (statusWrap) statusWrap.hidden = true;
      page.hidden = false;
    })
    .catch(function (error) { showError(error.message); });
}());
