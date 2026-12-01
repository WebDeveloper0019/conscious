(function () {
  'use strict';
  var status = document.getElementById('admin-catalog-status');
  var search = document.getElementById('admin-catalog-search');
  var size = document.getElementById('admin-catalog-size');
  var message = document.getElementById('admin-catalog-message');
  var rows = document.getElementById('admin-catalog-rows');
  var count = document.getElementById('admin-catalog-count');
  var pagination = document.getElementById('admin-catalog-pagination');
  var decisionDialog = document.getElementById('admin-catalog-decision');
  var decisionForm = document.getElementById('admin-catalog-decision-form');
  var pendingDecision = null;
  if (!status || !search || !size || !message || !rows || !count || !pagination) return;
  var page = 1;
  var timer = 0;
  function text(tag, value, className) { var node = document.createElement(tag); node.textContent = String(value); if (className) node.className = className; return node; }
  function show(value, error) { message.hidden = false; message.textContent = value; message.classList.toggle('danger', Boolean(error)); }
  function name(value) { return String(value || '').replaceAll('_', ' '); }
  function money(value) { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(Number(value) || 0); }
  function date(value) { if (!value) return 'Not updated'; var parsed = new Date(String(value).replace(' ', 'T') + 'Z'); return Number.isNaN(parsed.getTime()) ? value : parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }); }
  function cell(row, label) { var item = document.createElement('td'); item.dataset.label = label; row.append(item); return item; }
  function iconButton(label, icon, href, style) { var link = document.createElement('a'); link.className = 'ac-icon-action ac-table-icon ' + (style || ''); link.href = href; link.title = label; link.setAttribute('aria-label', label); var glyph = document.createElement('i'); glyph.className = 'fa-solid ' + icon; glyph.setAttribute('aria-hidden', 'true'); link.append(glyph); return link; }
  function decisionButton(product, label, decision, icon, style) { var button = document.createElement('button'); button.type = 'button'; button.className = 'ac-icon-action ac-table-icon ' + (style || ''); button.title = label; button.setAttribute('aria-label', label); var glyph = document.createElement('i'); glyph.className = 'fa-solid ' + icon; glyph.setAttribute('aria-hidden', 'true'); button.append(glyph); button.addEventListener('click', function () { openDecision(product, decision, label, icon); }); return button; }
  function statusBadge(value) { var state = name(value); var tone = ['approved', 'active'].includes(value) ? 'success' : ['rejected', 'suspended'].includes(value) ? 'danger' : ['pending_review', 'changes_requested'].includes(value) ? 'warning' : 'info'; return text('span', state, 'ac-status ' + tone); }
  function renderPagination(meta) {
    pagination.replaceChildren();
    function button(label, target, icon, disabled, current) { var item = document.createElement('button'); item.type = 'button'; item.className = 'ac-page-button' + (current ? ' active' : ''); item.disabled = disabled; item.setAttribute('aria-label', label); if (current) item.setAttribute('aria-current', 'page'); if (icon) { var glyph = document.createElement('i'); glyph.className = 'fa-solid ' + icon; glyph.setAttribute('aria-hidden', 'true'); item.append(glyph); } else item.textContent = String(target); item.addEventListener('click', function () { page = target; load(); }); pagination.append(item); }
    button('Previous page', Math.max(1, meta.page - 1), 'fa-chevron-left', meta.page <= 1, false);
    var first = Math.max(1, meta.page - 2); var last = Math.min(meta.total_pages, first + 4); first = Math.max(1, last - 4);
    for (var number = first; number <= last; number += 1) button('Page ' + number, number, '', false, number === meta.page);
    button('Next page', Math.min(meta.total_pages, meta.page + 1), 'fa-chevron-right', meta.page >= meta.total_pages, false);
  }
  function render(products, meta) {
    rows.replaceChildren();
    if (!products.length) { var empty = document.createElement('tr'); var emptyCell = cell(empty, ''); emptyCell.colSpan = 8; emptyCell.dataset.fullRow = 'true'; emptyCell.className = 'ac-empty'; emptyCell.textContent = 'No products match these filters.'; rows.append(empty); }
    products.forEach(function (product) {
      var row = document.createElement('tr');
      var productCell = cell(row, 'Product'); var productWrap = text('div', '', 'ac-product-cell');
      if (product.featured_file_id) { var image = document.createElement('img'); image.src = '/conscious/api/files.php?id=' + encodeURIComponent(product.featured_file_id); image.alt = ''; productWrap.append(image); } else { var placeholder = text('span', '', 'ac-product-placeholder'); placeholder.innerHTML = '<i class="fa-regular fa-image" aria-hidden="true"></i>'; productWrap.append(placeholder); }
      var productCopy = text('div', ''); productCopy.append(text('strong', product.name), text('small', product.sku + ' · Version ' + product.review_version)); productWrap.append(productCopy); productCell.append(productWrap);
      var vendorCell = cell(row, 'Vendor'); vendorCell.append(text('strong', product.vendor_name));
      var locationCell = cell(row, 'Category & origin'); locationCell.append(text('span', product.category_name || 'Uncategorised'), text('small', product.origin_state || 'Origin not supplied'));
      var priceCell = cell(row, 'Price'); priceCell.append(text('strong', money(product.selling_price))); if (Number(product.mrp) > Number(product.selling_price)) priceCell.append(text('small', 'MRP ' + money(product.mrp)));
      var stockCell = cell(row, 'Stock'); stockCell.append(text('strong', String(product.available_stock || 0)), text('small', 'available'));
      var mediaCell = cell(row, 'Media'); mediaCell.append(text('strong', String(product.image_count || 0)), text('small', Number(product.image_count) === 1 ? 'image' : 'images'));
      var stateCell = cell(row, 'Status'); stateCell.append(statusBadge(product.status), text('small', 'Updated ' + date(product.updated_at)));
      var actionCell = cell(row, 'Actions'); actionCell.className = 'ac-row-actions'; var reviewUrl = '/conscious/admin/catalog/' + encodeURIComponent(product.id); actionCell.append(iconButton('View complete product', 'fa-eye', reviewUrl, 'primary'));
      if (product.status === 'pending_review') actionCell.append(decisionButton(product, 'Start review', 'start_review', 'fa-play'));
      if (product.status === 'under_review') { actionCell.append(decisionButton(product, 'Approve product', 'approve', 'fa-check', 'success')); actionCell.append(decisionButton(product, 'Request corrections', 'request_changes', 'fa-rotate-left', 'warning')); actionCell.append(decisionButton(product, 'Reject product', 'reject', 'fa-ban', 'danger')); }
      if (['approved', 'active', 'paused', 'out_of_stock'].includes(product.status)) actionCell.append(decisionButton(product, 'Suspend product', 'suspend', 'fa-pause', 'danger'));
      rows.append(row);
    });
    count.textContent = meta.total ? 'Showing ' + meta.from + '–' + meta.to + ' of ' + meta.total + ' products' : 'No products found';
    renderPagination(meta);
  }
  async function load() {
    rows.innerHTML = '<tr><td colspan="8" class="ac-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Loading products…</td></tr>';
    var params = new URLSearchParams({ status: status.value, q: search.value.trim(), page: String(page), per_page: size.value });
    var response = await fetch('/conscious/api/admin/products.php?' + params.toString(), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
    var result = await response.json().catch(function () { return {}; });
    if (!response.ok) throw new Error(result.message || 'Unable to load products.');
    render(result.products || [], result.pagination || { page: 1, total_pages: 1, total: 0, from: 0, to: 0 });
    message.hidden = true;
  }
  function openDecision(product, decision, label, icon) {
    pendingDecision = { product: product, decision: decision };
    document.getElementById('admin-catalog-decision-title').textContent = label;
    document.getElementById('admin-catalog-decision-copy').textContent = label + ' for “' + product.name + '” (' + product.sku + ').';
    var noteField = document.getElementById('admin-catalog-decision-note-field'); var note = document.getElementById('admin-catalog-decision-note');
    noteField.hidden = decision === 'start_review'; note.required = decision !== 'start_review'; note.value = '';
    document.getElementById('admin-catalog-decision-error').hidden = true;
    var submit = document.getElementById('admin-catalog-decision-submit'); submit.className = 'ac-btn ' + (['reject', 'suspend'].includes(decision) ? 'danger' : 'primary'); submit.innerHTML = '<i class="fa-solid ' + icon + '" aria-hidden="true"></i> Confirm ' + label.toLowerCase();
    decisionDialog.showModal(); if (!noteField.hidden) setTimeout(function () { note.focus(); }, 0);
  }
  async function submitDecision(event) {
    event.preventDefault(); if (!pendingDecision) return;
    var note = document.getElementById('admin-catalog-decision-note').value.trim(); var error = document.getElementById('admin-catalog-decision-error'); var submit = document.getElementById('admin-catalog-decision-submit');
    if (pendingDecision.decision !== 'start_review' && note.length < 10) { error.textContent = 'Enter a clear reason of at least 10 characters.'; error.hidden = false; return; }
    error.hidden = true; submit.disabled = true;
    try { var response = await fetch('/conscious/api/admin/products.php', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': sessionStorage.getItem('ci_admin_csrf_token') || '' }, body: JSON.stringify({ product_id: pendingDecision.product.id, decision: pendingDecision.decision, notes: note }) }); var result = await response.json().catch(function () { return {}; }); if (!response.ok) throw new Error(result.message || 'Unable to apply this action.'); decisionDialog.close(); show(result.message || 'Product updated.'); await load(); } catch (problem) { error.textContent = problem.message; error.hidden = false; } finally { submit.disabled = false; }
  }
  function reload() { page = 1; load().catch(function (error) { show(error.message, true); }); }
  document.getElementById('admin-catalog-refresh').addEventListener('click', reload);
  status.addEventListener('change', reload); size.addEventListener('change', reload);
  search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(reload, 300); });
  decisionForm.addEventListener('submit', submitDecision);
  document.getElementById('admin-catalog-decision-close').addEventListener('click', function () { decisionDialog.close(); });
  document.getElementById('admin-catalog-decision-cancel').addEventListener('click', function () { decisionDialog.close(); });
  load().catch(function (error) { show(error.message, true); });
})();
