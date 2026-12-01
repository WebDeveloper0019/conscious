(() => {
  'use strict';

  const grid = document.querySelector('.bc-shop-product-grid');
  if (!grid) return;

  const filters = document.getElementById('bc-shop-filters');
  const backdrop = document.getElementById('bc-filter-backdrop');
  const filterToggle = document.getElementById('bc-filter-toggle');
  const filterCount = document.getElementById('bc-filter-count');
  const activeFilters = document.getElementById('bc-active-filters');
  const summary = document.querySelector('.bc-shop-result-count strong');
  const sort = document.getElementById('bc-shop-sort');
  const pageSizeControl = document.getElementById('bc-shop-page-size');
  const pagination = document.querySelector('.bc-shop-pagination');
  const params = new URLSearchParams(location.search);
  const state = {
    products: [],
    filtered: [],
    category: params.get('category') || '',
    q: params.get('q') || '',
    vendor: params.get('vendor_id') || '',
    page: Math.max(1, Number(params.get('page')) || 1),
    pageSize: 6,
    view: 'grid'
  };

  const money = value => new Intl.NumberFormat('en-IN', {style: 'currency', currency: 'INR', maximumFractionDigits: 0}).format(Number(value) || 0);
  const el = (tag, className, text) => { const item = document.createElement(tag); if (className) item.className = className; if (text !== undefined) item.textContent = text; return item; };
  const imageUrl = raw => { if (!raw) return ''; try { const url = new URL(raw, new URL('api/public/catalog.php', location.href)); if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return ''; if (url.pathname.endsWith('/api/files.php')) url.searchParams.set('v', '20261026-images1'); return url.href; } catch { return ''; } };
  const checked = selector => [...filters.querySelectorAll(selector + ':checked')].map(input => input.value);

  const toast = el('div', 'bc-shop-toast');
  toast.setAttribute('role', 'status');
  toast.hidden = true;
  document.body.append(toast);
  let toastTimer;
  function updateCartBadge(cart) {
    const total = Number(cart && cart.item_count) || 0;
    const link = document.querySelector('.bc-header-action-link[aria-label^="Cart"]');
    const badge = link && link.querySelector('.bc-action-badge');
    if (badge) { badge.textContent = String(total); badge.setAttribute('aria-label', total + (total === 1 ? ' item in cart' : ' items in cart')); }
    if (link) link.setAttribute('aria-label', 'Cart (' + total + (total === 1 ? ' item)' : ' items)'));
  }
  function notify(message, needsLogin = false) {
    toast.replaceChildren(document.createTextNode(message));
    if (needsLogin) { const link = el('a', '', ' Sign in'); link.href = '/conscious/account/login'; toast.append(link); }
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 7000);
  }

  async function api(path, method = 'GET', body, requiresAccount = false) {
    const headers = {Accept: 'application/json'};
    if (method !== 'GET' && requiresAccount) {
      const response = await fetch('api/auth/me.php', {credentials: 'same-origin', headers});
      if (!response.ok) { const error = Error('Sign in to use cart and wishlist.'); error.login = true; throw error; }
      const me = await response.json();
      headers['X-CSRF-Token'] = me.csrf_token || '';
    }
    if (method !== 'GET') headers['Content-Type'] = 'application/json';
    const response = await fetch(path, {method, credentials: 'same-origin', cache: 'no-store', headers, body: body === undefined ? undefined : JSON.stringify(body)});
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.success) throw Error(data.message || 'Request failed.');
    return data;
  }

  async function addToCart(product, button) {
    const detail = await api('api/public/catalog.php?id=' + encodeURIComponent(product.id));
    const variant = (detail.variants || []).find(item => Number(item.available_quantity) > 0);
    if (!variant) throw Error('This product is currently out of stock.');
    const result = await api('api/user/cart.php', 'POST', {variant_id: variant.id, quantity: 1});
    button.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i><span class="bc-action-label">Added to cart</span>';
    button.setAttribute('aria-label', 'Added to cart'); button.title = 'Added to cart';
    notify(product.name + ' was added to your cart.');
    updateCartBadge(result.cart);
  }
  async function save(product, button) {
    await api('api/user/wishlist.php', 'POST', {productId: product.id}, true);
    button.innerHTML = '<i class="fa-solid fa-heart" aria-hidden="true"></i>';
    notify(product.name + ' was saved to your wishlist.');
  }
  function action(className, label, icon, handler) {
    const button = el('button', className); button.type = 'button'; button.setAttribute('aria-label', label); button.title = label;
    button.innerHTML = '<i class="fa-solid ' + icon + '" aria-hidden="true"></i> ';
    if (className.includes('bc-live-add')) button.append(el('span', 'bc-action-label', label));
    button.addEventListener('click', async event => { event.preventDefault(); event.stopPropagation(); button.disabled = true; try { await handler(button); } catch (error) { notify(error.message, Boolean(error.login)); button.disabled = false; } });
    return button;
  }

  function openFilters() {
    if (!matchMedia('(max-width: 980px)').matches) return;
    filters.classList.add('open'); backdrop.classList.add('open'); document.body.classList.add('bc-filter-open');
    filters.setAttribute('aria-hidden', 'false'); filterToggle.setAttribute('aria-expanded', 'true');
    filters.querySelector('.bc-filter-close').focus();
  }
  function closeFilters(returnFocus = true) {
    const mobile = matchMedia('(max-width: 980px)').matches;
    filters.classList.remove('open'); backdrop.classList.remove('open'); document.body.classList.remove('bc-filter-open');
    filters.setAttribute('aria-hidden', mobile ? 'true' : 'false'); filterToggle.setAttribute('aria-expanded', 'false');
    if (returnFocus && mobile) filterToggle.focus();
  }

  function filterValues() {
    return {
      types: checked('[data-seller-type]'),
      materials: checked('[data-material]'),
      origins: checked('[data-origin]'),
      min: Number(filters.querySelector('[aria-label="Minimum price"]').value || 0),
      max: Number(filters.querySelector('[aria-label="Maximum price"]').value || 0)
    };
  }
  function activeCount(values) {
    return (state.category ? 1 : 0) + values.types.length + values.materials.length + values.origins.length + (values.min ? 1 : 0) + (values.max ? 1 : 0);
  }
  function syncUrl() {
    const url = new URL(location.href);
    state.category ? url.searchParams.set('category', state.category) : url.searchParams.delete('category');
    state.page > 1 ? url.searchParams.set('page', String(state.page)) : url.searchParams.delete('page');
    history.replaceState(null, '', url);
  }

  function addChip(text, remove) {
    const chip = el('span', 'bc-filter-chip', text);
    const button = el('button'); button.type = 'button'; button.setAttribute('aria-label', 'Remove ' + text); button.innerHTML = '<i class="fa-solid fa-xmark"></i>';
    button.addEventListener('click', remove); chip.append(button); activeFilters.append(chip);
  }
  function renderChips(values) {
    activeFilters.replaceChildren();
    if (state.category) addChip(state.category, () => { state.category = ''; const all = filters.querySelector('[name="shop_category"][value=""]'); if (all) all.checked = true; applyFilters(); });
    const groups = [[values.types, '[data-seller-type]'], [values.materials, '[data-material]'], [values.origins, '[data-origin]']];
    groups.forEach(([items, selector]) => items.forEach(value => addChip(value, () => { const input = [...filters.querySelectorAll(selector)].find(item => item.value === value); if (input) input.checked = false; applyFilters(); })));
    if (values.min) addChip('From ' + money(values.min), () => { filters.querySelector('[aria-label="Minimum price"]').value = ''; applyFilters(); });
    if (values.max) addChip('Up to ' + money(values.max), () => { filters.querySelector('[aria-label="Maximum price"]').value = ''; applyFilters(); });
    if (activeCount(values)) { const clear = el('button', 'bc-clear-chips', 'Clear all'); clear.type = 'button'; clear.addEventListener('click', clearFilters); activeFilters.append(clear); }
  }

  function productCard(product) {
    const card = el('article', 'bc-product-card bc-live-card bc-reveal visible');
    const visual = el('div', 'bc-product-img-wrap');
    const link = el('a'); link.href = '/conscious/product-detail?id=' + encodeURIComponent(product.id);
    const image = el('img'), source = imageUrl(product.image_url); image.src = source; image.alt = product.name; image.loading = 'lazy'; visual.style.setProperty('--product-image', 'url("' + source + '")'); link.append(image); visual.append(link);
    const discount = Number(product.mrp) > Number(product.selling_price) ? Math.round((Number(product.mrp) - Number(product.selling_price)) * 100 / Number(product.mrp)) : 0;
    if (discount > 0) visual.append(el('span', 'bc-discount-badge', '-' + discount + '%'));
    visual.append(action('bc-live-save', 'Save ' + product.name, 'fa-heart', button => save(product, button)));
    const body = el('div', 'bc-product-body');
    body.append(el('span', 'bc-live-category', product.category_name || 'Craft'));
    const maker=product.store_slug?el('a','bc-product-artisan','by '+product.vendor_name):el('div','bc-product-artisan','by '+product.vendor_name);if(product.store_slug)maker.href='/conscious/brand/'+encodeURIComponent(product.store_slug);if(product.vendor_verification_status==='demo_fixture')maker.append(document.createTextNode(' · Demo'));body.append(maker);
    const title = el('h2', 'bc-product-title'), titleLink = el('a', '', product.name); titleLink.href = link.href; title.append(titleLink); body.append(title);
    body.append(el('div', 'bc-product-origin', product.origin_state ? 'Made in ' + product.origin_state : 'Origin not provided'));
    const price = el('div', 'bc-product-price-row'); price.append(el('span', 'bc-product-price', money(product.selling_price))); if (Number(product.mrp) > Number(product.selling_price)) price.append(el('del', 'bc-product-price-original', money(product.mrp))); body.append(price);
    body.append(action('bc-live-add', 'Add to cart', 'fa-bag-shopping', button => addToCart(product, button)));
    card.append(visual, body); return card;
  }

  function pageButton(label, page, options = {}) {
    const button = el('button', options.className || '', label); button.type = 'button'; button.disabled = Boolean(options.disabled);
    if (options.active) { button.classList.add('active'); button.setAttribute('aria-current', 'page'); }
    button.setAttribute('aria-label', options.ariaLabel || ('Page ' + page));
    button.addEventListener('click', () => { state.page = page; renderProducts(); document.querySelector('.bc-shop-sortbar').scrollIntoView({behavior: 'smooth', block: 'start'}); });
    return button;
  }
  function renderPagination(totalPages) {
    pagination.replaceChildren();
    if (totalPages <= 1) return;
    pagination.append(pageButton('‹', Math.max(1, state.page - 1), {disabled: state.page === 1, ariaLabel: 'Previous page'}));
    const pages = [];
    for (let page = 1; page <= totalPages; page++) if (page === 1 || page === totalPages || Math.abs(page - state.page) <= 1) pages.push(page);
    let previous = 0;
    pages.forEach(page => { if (page - previous > 1) pagination.append(el('span', '', '…')); pagination.append(pageButton(String(page), page, {active: page === state.page})); previous = page; });
    pagination.append(pageButton('›', Math.min(totalPages, state.page + 1), {disabled: state.page === totalPages, ariaLabel: 'Next page'}));
  }
  function renderProducts() {
    const total = state.filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
    state.page = Math.min(Math.max(1, state.page), totalPages);
    const start = (state.page - 1) * state.pageSize;
    const items = state.filtered.slice(start, start + state.pageSize);
    summary.textContent = total ? (start + 1) + '–' + Math.min(start + state.pageSize, total) + ' of ' + total + ' products' : '0 products';
    grid.replaceChildren(); grid.dataset.liveReady = '1'; grid.setAttribute('aria-busy', 'false');
    if (!items.length) grid.append(el('p', 'bc-shop-empty', state.products.length ? 'No products match these filters. Try removing one or more filters.' : 'No published products with approved images are available yet.'));
    else items.forEach(product => grid.append(productCard(product)));
    renderPagination(totalPages); syncUrl();
  }
  function applyFilters(options = {}) {
    const values = filterValues();
    if (values.min < 0 || values.max < 0 || (values.max && values.max < values.min)) { notify('Enter a valid price range.'); return; }
    let items = state.products.filter(product => (!state.category || product.category_name === state.category) && (!values.types.length || values.types.includes(product.vendor_type)) && (!values.materials.length || values.materials.includes(String(product.material || '').trim())) && (!values.origins.length || values.origins.includes(String(product.origin_state || '').trim())) && (!values.min || Number(product.selling_price) >= values.min) && (!values.max || Number(product.selling_price) <= values.max));
    if (sort.value === 'Price: Low to High') items.sort((a, b) => Number(a.selling_price) - Number(b.selling_price));
    if (sort.value === 'Price: High to Low') items.sort((a, b) => Number(b.selling_price) - Number(a.selling_price));
    if (sort.value === 'Newest First') items.sort((a, b) => Date.parse(b.published_at || b.created_at || 0) - Date.parse(a.published_at || a.created_at || 0));
    state.filtered = items;
    if (!options.keepPage) state.page = 1;
    const count = activeCount(values); filterCount.textContent = String(count); filterCount.hidden = count === 0;
    renderChips(values); renderProducts();
  }

  function optionLabel(input, value, count) { const label = el('label'); label.append(input, document.createTextNode(' ' + value), el('small', '', String(count))); return label; }
  function renderCategories() {
    const slot = filters.querySelector('[data-category-options]'); slot.replaceChildren();
    const categories = [...new Set(state.products.map(product => product.category_name).filter(Boolean))].sort();
    const allInput = el('input'); allInput.type = 'radio'; allInput.name = 'shop_category'; allInput.value = ''; allInput.checked = !state.category; allInput.addEventListener('change', () => { state.category = ''; }); slot.append(optionLabel(allInput, 'All products', state.products.length));
    categories.forEach(category => { const input = el('input'); input.type = 'radio'; input.name = 'shop_category'; input.value = category; input.checked = state.category === category; input.addEventListener('change', () => { state.category = category; }); slot.append(optionLabel(input, category, state.products.filter(product => product.category_name === category).length)); });
  }
  function renderFacet(sectionId, slotSelector, field, attribute) {
    const section = document.getElementById(sectionId), slot = section.querySelector(slotSelector); slot.replaceChildren();
    const values = [...new Set(state.products.map(product => String(product[field] || '').trim()).filter(Boolean))].sort(); section.hidden = values.length === 0;
    values.forEach(value => { const input = el('input'); input.type = 'checkbox'; input.value = value; input.setAttribute(attribute, ''); slot.append(optionLabel(input, value, state.products.filter(product => String(product[field] || '').trim() === value).length)); });
  }
  function clearFilters() {
    filters.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = false; });
    filters.querySelectorAll('input[type="number"]').forEach(input => { input.value = ''; });
    state.category = ''; const all = filters.querySelector('[name="shop_category"][value=""]'); if (all) all.checked = true;
    applyFilters();
  }

  async function load() {
    try {
      const request = new URLSearchParams({limit: '60', offset: '0'}); if (state.q) request.set('q', state.q); if (state.vendor) request.set('vendor_id', state.vendor);
      const data = await api('api/public/catalog.php?' + request); state.products = (data.products || []).filter(product => imageUrl(product.image_url));
      renderCategories(); renderFacet('bc-live-materials', '[data-material-options]', 'material', 'data-material'); renderFacet('bc-live-origins', '[data-origin-options]', 'origin_state', 'data-origin'); applyFilters({keepPage: true});
      const demo = state.products.some(product => product.vendor_verification_status === 'demo_fixture'), note = document.getElementById('bc-shop-demo-note'); if (note) { note.textContent = demo ? 'Local testing catalogue — demo listings are clearly identified.' : ''; note.hidden = !demo; }
    } catch (error) { summary.textContent = 'Products unavailable'; grid.replaceChildren(el('p', 'bc-shop-empty', error.message)); grid.dataset.liveReady = '1'; grid.setAttribute('aria-busy', 'false'); }
  }

  filterToggle.addEventListener('click', openFilters); filters.querySelector('.bc-filter-close').addEventListener('click', () => closeFilters()); backdrop.addEventListener('click', () => closeFilters());
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && filters.classList.contains('open')) closeFilters(); });
  filters.querySelector('[data-apply-filters]').addEventListener('click', () => { applyFilters(); if (matchMedia('(max-width: 980px)').matches) closeFilters(); }); filters.querySelector('[data-clear-filters]').addEventListener('click', clearFilters);
  const categorySearch = filters.querySelector('[aria-label="Find a category"]');
  if (categorySearch) categorySearch.addEventListener('input', () => { const term = categorySearch.value.trim().toLowerCase(); filters.querySelectorAll('[data-category-options] label').forEach(label => { label.hidden = Boolean(term) && !label.textContent.toLowerCase().includes(term); }); });
  addEventListener('resize', () => { if (!matchMedia('(max-width: 980px)').matches) closeFilters(false); });
  sort.addEventListener('change', () => applyFilters());
  if (pageSizeControl) pageSizeControl.addEventListener('change', () => { state.pageSize = Number(pageSizeControl.value) || 6; state.page = 1; renderProducts(); });
  document.querySelectorAll('[data-shop-view]').forEach(button => button.addEventListener('click', () => { state.view = button.dataset.shopView; grid.classList.toggle('list-view', state.view === 'list'); document.querySelectorAll('[data-shop-view]').forEach(item => { const active = item === button; item.classList.toggle('active', active); item.setAttribute('aria-pressed', String(active)); }); }));
  const search = document.getElementById('bc-search-input'); if (search && state.q) search.value = state.q;
  load();
})();
