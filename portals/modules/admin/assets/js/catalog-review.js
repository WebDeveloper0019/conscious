(function () {
  'use strict';
  var root = document.getElementById('admin-catalog-detail');
  var message = document.getElementById('admin-catalog-message');
  if (!root || !message) return;
  var productId = root.dataset.recordId;
  var selected = null;
  var base = '/conscious/api/admin/';
  function text(tag, value, className) { var node = document.createElement(tag); node.textContent = String(value); if (className) node.className = className; return node; }
  function show(value, error) { message.textContent = value; message.classList.toggle('danger', Boolean(error)); }
  function name(value) { return String(value || '').replaceAll('_', ' '); }
  function money(value) { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }).format(Number(value) || 0); }
  function date(value) { if (!value) return 'Not recorded'; var parsed = new Date(String(value).replace(' ', 'T') + 'Z'); return Number.isNaN(parsed.getTime()) ? value : parsed.toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }); }
  function empty(target, value) { target.replaceChildren(text('p', value, 'ac-empty-inline')); }
  function table(target, headings, records) { target.replaceChildren(); if (!records.length) { empty(target, 'No records supplied.'); return; } var wrap = text('div', '', 'ac-table-wrap'); var node = text('table', '', 'ac-table ac-table-responsive'); var head = document.createElement('thead'); var headRow = document.createElement('tr'); headings.forEach(function (heading) { headRow.append(text('th', heading.label)); }); head.append(headRow); var body = document.createElement('tbody'); records.forEach(function (record) { var row = document.createElement('tr'); headings.forEach(function (heading) { var cell = text('td', heading.value(record)); cell.dataset.label = heading.label; row.append(cell); }); body.append(row); }); node.append(head, body); wrap.append(node); target.append(wrap); }
  async function request(path, method, body) {
    method = method || 'GET';
    var headers = { Accept: 'application/json' };
    if (method !== 'GET') { headers['Content-Type'] = 'application/json'; headers['X-CSRF-Token'] = sessionStorage.getItem('ci_admin_csrf_token') || ''; }
    var response = await fetch(base + path, { method: method, credentials: 'same-origin', cache: 'no-store', headers: headers, body: body === undefined ? undefined : JSON.stringify(body) });
    var result = await response.json().catch(function () { return {}; });
    if (!response.ok) throw new Error(result.message || 'Review action failed.');
    return result;
  }
  async function load() {
    if (!productId) throw new Error('Product reference is missing.');
    var result = await request('products.php?id=' + encodeURIComponent(productId));
    selected = result.product;
    document.getElementById('admin-catalog-name').textContent = selected.name + ' · ' + selected.vendor_name;
    document.getElementById('admin-catalog-state').textContent = name(selected.status);
    var summary = document.getElementById('admin-catalog-summary');
    summary.replaceChildren();
    [['SKU', selected.sku], ['Category', selected.category_name || 'Not supplied'], ['Subcategory', selected.subcategory_name || 'Not supplied'], ['Short description', selected.short_description || 'Not supplied'], ['Product description', selected.description], ['Product story', selected.product_story || 'Not supplied'], ['Material', selected.material || 'Not supplied'], ['Craft technique', selected.craft_technique || 'Not supplied'], ['Dimensions', selected.dimensions || 'Not supplied'], ['Origin state or UT', selected.origin_state || 'Not supplied'], ['GI tag', selected.gi_tag || 'Not claimed'], ['Care instructions', selected.care_instructions || 'Not supplied'], ['MRP', money(selected.mrp)], ['Selling price', money(selected.selling_price)], ['GST', selected.gst_percent + '%'], ['Packed weight', selected.package_weight_grams + ' g'], ['Package size', [selected.package_length_cm, selected.package_width_cm, selected.package_height_cm].filter(Boolean).join(' × ') + (selected.package_length_cm ? ' cm' : 'Not supplied')], ['Processing time', selected.processing_min_days + '–' + selected.processing_max_days + ' days'], ['Review version', selected.review_version], ['Created', date(selected.created_at)], ['Last updated', date(selected.updated_at)], ['Vendor-visible reason', selected.rejection_reason || 'None']].forEach(function (item) { var fact = text('div', ''); fact.append(text('small', item[0]), text('strong', item[1])); summary.append(fact); });
    var images = document.getElementById('admin-catalog-images');
    images.replaceChildren();
    document.getElementById('admin-catalog-image-count').textContent = result.images.length + ' uploaded';
    if (!result.images.length) images.append(text('p', 'No images uploaded.', 'ac-empty-inline'));
    result.images.forEach(function (image) { var card = text('article', '', 'ac-media-card'); var preview = document.createElement('img'); preview.src = '/conscious/api/files.php?id=' + encodeURIComponent(image.file_id); preview.alt = image.alt_text || selected.name; var copy = text('div', ''); copy.append(text('strong', image.alt_text || 'Product image'), text('small', (image.is_primary ? 'Featured · ' : '') + name(image.scan_status) + ' · ' + (image.mime_type || 'image'))); var link = text('a', 'View full image', 'ac-icon-action'); link.href = preview.src; link.target = '_blank'; link.rel = 'noopener'; link.innerHTML = '<i class="fa-solid fa-expand" aria-hidden="true"></i><span>View full image</span>'; card.append(preview, copy, link); images.append(card); });
    table(document.getElementById('admin-catalog-variants'), [{ label: 'Variant', value: function (row) { return row.name || 'Default'; } }, { label: 'SKU', value: function (row) { return row.sku || '—'; } }, { label: 'Adjustment', value: function (row) { return money(row.price_adjustment); } }, { label: 'Stock', value: function (row) { return String(row.stock_quantity || 0); } }, { label: 'Reserved', value: function (row) { return String(row.reserved_quantity || 0); } }, { label: 'Available', value: function (row) { return String(row.available_quantity || 0); } }], result.variants || []);
    table(document.getElementById('admin-catalog-claims'), [{ label: 'Claim', value: function (row) { return name(row.claim_type); } }, { label: 'Statement', value: function (row) { return row.claim_statement; } }, { label: 'Evidence', value: function (row) { return row.evidence_type + ' · ' + row.issuer; } }, { label: 'Valid until', value: function (row) { return row.valid_until || '—'; } }, { label: 'Status', value: function (row) { return name(row.review_status); } }], result.claims || []);
    table(document.getElementById('admin-catalog-versions'), [{ label: 'Version', value: function (row) { return String(row.version_number); } }, { label: 'Review status', value: function (row) { return name(row.review_status); } }, { label: 'Submitted', value: function (row) { return date(row.submitted_at); } }, { label: 'Reviewed', value: function (row) { return date(row.reviewed_at); } }, { label: 'Review note', value: function (row) { return row.review_notes || '—'; } }], result.versions || []);
    table(document.getElementById('admin-catalog-history'), [{ label: 'Change', value: function (row) { return name(row.from_status || 'new') + ' → ' + name(row.to_status); } }, { label: 'Actor', value: function (row) { return name(row.actor_type); } }, { label: 'Reason', value: function (row) { return row.reason || 'No reason recorded'; } }, { label: 'Date', value: function (row) { return date(row.created_at); } }], result.history || []);
    var actions = document.getElementById('admin-catalog-actions');
    actions.replaceChildren();
    var possible = selected.status === 'pending_review' ? ['start_review'] : selected.status === 'under_review' ? ['approve', 'request_changes', 'reject'] : ['approved', 'active', 'paused', 'out_of_stock'].includes(selected.status) ? ['suspend'] : [];
    var icons = { start_review: 'fa-play', approve: 'fa-check', request_changes: 'fa-rotate-left', reject: 'fa-ban', suspend: 'fa-pause' };
    possible.forEach(function (decision) { var button = text('button', '', 'ac-btn ' + (decision === 'approve' ? 'primary' : decision === 'reject' ? 'danger' : '')); button.type = 'button'; button.innerHTML = '<i class="fa-solid ' + icons[decision] + '" aria-hidden="true"></i><span>' + name(decision) + '</span>'; button.disabled = decision === 'approve' && !result.images.some(function (image) { return Boolean(image.scan_reviewable); }); button.addEventListener('click', function () { decide(decision, button); }); actions.append(button); });
    if (!possible.length) actions.append(text('p', 'No review action is available in this state.'));
    show('Product submission loaded.');
  }
  async function decide(decision, button) {
    var notes = document.getElementById('admin-catalog-notes').value.trim();
    if (decision !== 'start_review' && notes.length < 10) { show('Write a review note of at least 10 characters.', true); return; }
    if (!confirm('Apply ' + name(decision) + ' to ' + selected.name + '?')) return;
    button.disabled = true;
    try { var result = await request('products.php', 'POST', { product_id: selected.id, decision: decision, notes: notes }); show(result.message); await load(); }
    catch (error) { show(error.message, true); button.disabled = false; }
  }
  load().catch(function (error) { show(error.message, true); });
})();
