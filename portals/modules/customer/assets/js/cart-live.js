(function () {
  'use strict';
  var root = document.querySelector('[data-cart-items]');
  if (!root) return;

  var endpoint = '/conscious/api/user/cart.php';
  var note = root.querySelector('.cp-delivery-note');
  var checkout = document.querySelector('[data-cart-checkout]');
  var updateButton = document.querySelector('[data-cart-update]');
  var updateStatus = document.querySelector('[data-cart-update-status]');
  var formatter = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 });
  function node(tag, className, value) {
    var element = document.createElement(tag);
    if (className) element.className = className;
    if (value !== undefined) element.textContent = value;
    return element;
  }
  function money(value) { return formatter.format(Number(value) || 0); }
  function message(value) {
    var alert = document.getElementById('cc-alert');
    if (alert) alert.textContent = value;
  }
  function refreshUpdateState() {
    if (!updateButton) return;
    var inputs = Array.prototype.slice.call(root.querySelectorAll('.cp-cart-quantity'));
    var invalid = inputs.some(function (input) { return !input.checkValidity(); });
    var changed = inputs.some(function (input) { return Number(input.value) !== Number(input.dataset.original); });
    updateButton.disabled = invalid || !changed;
    if (updateStatus) updateStatus.textContent = invalid ? 'Enter a valid quantity within the available stock.' : (changed ? 'Quantity changed. Select Update cart to recalculate totals.' : 'Your cart quantities are up to date.');
  }
  async function request(method, url, body) {
    var headers = { Accept: 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    var cookie = document.cookie.match(/(?:^|;\s*)ci_csrf=([^;]+)/);
    var token = sessionStorage.getItem('ci_csrf_token') || (cookie ? decodeURIComponent(cookie[1]) : '');
    if (token) headers['X-CSRF-Token'] = token;
    var response = await fetch(url, { method: method, credentials: 'same-origin', headers: headers, body: body ? JSON.stringify(body) : undefined, cache: 'no-store' });
    var result = await response.json().catch(function () { return {}; });
    if (!response.ok) throw new Error(result.message || 'Could not update your bag. Please try again.');
    return result;
  }
  function render(cart) {
    root.replaceChildren();
    var items = Array.isArray(cart.items) ? cart.items : [];
    var count = Number(cart.item_count) || 0;
    document.querySelector('[data-cart-count]').textContent = count + (count === 1 ? ' item' : ' items');
    var summaryCount = document.querySelector('[data-summary-count]');
    if (summaryCount) summaryCount.textContent = count + (count === 1 ? ' item' : ' items');
    document.querySelectorAll('.cc-cart b,.bc-action-badge').forEach(function (badge) {
      badge.textContent = String(count);
      badge.setAttribute('aria-label', count + (count === 1 ? ' item in cart' : ' items in cart'));
      var cartLink = badge.closest('a[href*="/cart"]');
      if (cartLink) cartLink.setAttribute('aria-label', 'Cart (' + count + (count === 1 ? ' item)' : ' items)'));
    });
    document.querySelector('[data-cart-subtotal]').textContent = money(cart.subtotal);
    document.querySelector('[data-cart-reward]').textContent = 'Calculated at checkout';
    document.querySelector('[data-cart-total]').textContent = money(cart.subtotal);
    checkout.setAttribute('aria-disabled', items.length ? 'false' : 'true');
    if (!items.length) {
      var empty = node('div', 'cc-card cp-cart-empty');
      empty.append(node('h2', '', 'Your shopping bag is empty'), node('p', '', 'Explore handmade products and add one to continue.'));
      var link = node('a', 'cc-btn primary', 'Explore products');
      link.href = 'shop.php'; empty.append(link); root.append(empty);
    }
    items.forEach(function (item) {
      var article = node('article', 'cp-cart-item');
      var product = node('div', 'cp-cart-product');
      var link = node('a', 'cp-cart-image'); link.href = '/conscious/product-detail?id=' + encodeURIComponent(item.product_id || '');
      if (item.image_url) {
        var image = node('img'); image.src = new URL(item.image_url, new URL(endpoint, location.href)).href;
        image.alt = item.name || 'Product'; link.append(image);
      }
      var copy = node('div', 'cp-cart-copy');
      copy.append(node('p', 'cp-cart-vendor', item.vendor_name || 'Conscious India seller'));
      var title = node('a', 'cp-cart-title', item.name || 'Product'); title.href = link.href; copy.append(title);
      copy.append(node('small', 'cp-cart-variant', item.variant_name || 'Standard'));
      if (Number(item.available_quantity) > 0) copy.append(node('span', 'cp-stock-state', 'In stock'));
      else copy.append(node('span', 'cp-stock-state unavailable', 'Out of stock'));
      product.append(link, copy);
      var unitPrice = node('div', 'cp-cart-unit'); unitPrice.setAttribute('data-label', 'Unit price');
      unitPrice.append(node('strong', '', money(item.unit_price)));
      if (Number(item.mrp) > Number(item.unit_price)) unitPrice.append(node('del', '', money(item.mrp)));
      var controls = node('div', 'cp-cart-controls'); controls.setAttribute('data-label', 'Quantity');
      var quantityInput = node('input', 'cc-input cp-cart-quantity'); quantityInput.type = 'number'; quantityInput.inputMode = 'numeric';
      quantityInput.min = '1'; quantityInput.max = String(Math.min(20, Math.max(1, Number(item.available_quantity) || 1))); quantityInput.step = '1';
      quantityInput.value = String(item.quantity); quantityInput.dataset.original = String(item.quantity); quantityInput.dataset.itemId = item.id; quantityInput.dataset.variantId = item.variant_id;
      quantityInput.setAttribute('aria-label', 'Quantity for ' + (item.name || 'product'));
      quantityInput.addEventListener('input', refreshUpdateState); controls.append(quantityInput);
      var remove = node('button', 'cp-cart-remove'); remove.type = 'button';
      remove.setAttribute('aria-label', 'Remove ' + (item.name || 'product'));
      remove.title = 'Remove item';
      var removeIcon = node('i', 'fa-regular fa-trash-can'); remove.append(removeIcon);
      remove.addEventListener('click', async function () {
        remove.disabled = true;
        try { render((await request('DELETE', endpoint + '?item_id=' + encodeURIComponent(item.id))).cart); message('Item removed from your bag.'); }
        catch (error) { message(error.message); remove.disabled = false; }
      });
      var price = node('div', 'cp-cart-price'); price.setAttribute('data-label', 'Total');
      price.append(node('strong', '', money(item.line_subtotal)));
      var action = node('div', 'cp-cart-action'); action.setAttribute('data-label', 'Action'); action.append(remove);
      article.append(product, unitPrice, controls, price, action); root.append(article);
    });
    refreshUpdateState();
  }
  if (updateButton) updateButton.addEventListener('click', async function () {
    var changed = Array.prototype.slice.call(root.querySelectorAll('.cp-cart-quantity')).filter(function (input) { return Number(input.value) !== Number(input.dataset.original); });
    if (!changed.length) return;
    updateButton.disabled = true;
    if (updateStatus) updateStatus.textContent = 'Updating cart totals…';
    try {
      var latestCart = null;
      for (var index = 0; index < changed.length; index += 1) {
        var input = changed[index];
        var result = await request('PATCH', endpoint, { item_id: input.dataset.itemId, variant_id: input.dataset.variantId, quantity: Number(input.value) });
        latestCart = result.cart;
      }
      render(latestCart || {}); message('Your cart has been updated.');
    } catch (error) { message(error.message); if (updateStatus) updateStatus.textContent = error.message; refreshUpdateState(); }
  });
  checkout.addEventListener('click', function (event) {
    if (checkout.getAttribute('aria-disabled') === 'true') { event.preventDefault(); message('Add a product before checkout.'); }
  });
  request('GET', endpoint).then(function (result) { render(result.cart || {}); }).catch(function (error) {
    root.replaceChildren(node('p', '', 'Your bag could not be loaded. Please refresh the page.'));
    checkout.setAttribute('aria-disabled', 'true');
    message(error.message);
  });
})();
