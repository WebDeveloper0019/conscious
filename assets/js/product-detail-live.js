(() => {
  'use strict';

  const root = document.getElementById('pd-live');
  if (!root) return;

  const productId = new URLSearchParams(location.search).get('id');
  const money = value => new Intl.NumberFormat('en-IN', {style: 'currency', currency: 'INR', maximumFractionDigits: 0}).format(Number(value) || 0);
  const node = (tag, className, text) => {
    const item = document.createElement(tag);
    if (className) item.className = className;
    if (text !== undefined) item.textContent = text;
    return item;
  };
  const imageUrl = raw => {
    if (!raw) return '';
    try {
      const url = new URL(raw, new URL('api/public/catalog.php', location.href));
      return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.href : '';
    } catch {
      return '';
    }
  };
  const parseJson = (value, fallback) => {
    if (!value) return fallback;
    if (typeof value === 'object') return value;
    try { return JSON.parse(value); } catch { return fallback; }
  };
  const textValue = value => value === null || value === undefined ? '' : String(value).trim();
  const initials = value => textValue(value).split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0]).join('').toUpperCase() || 'CI';
  function updateCartBadge(cart) {
    const total = Number(cart && cart.item_count) || 0;
    const link = document.querySelector('.bc-header-action-link[aria-label^="Cart"]');
    const badge = link && link.querySelector('.bc-action-badge');
    if (badge) { badge.textContent = String(total); badge.setAttribute('aria-label', total + (total === 1 ? ' item in cart' : ' items in cart')); }
    if (link) link.setAttribute('aria-label', 'Cart (' + total + (total === 1 ? ' item)' : ' items)'));
  }

  async function request(path, method = 'GET', body, requiresAccount = false) {
    const headers = {Accept: 'application/json'};
    if (method !== 'GET' && requiresAccount) {
      const session = await fetch('api/auth/me.php', {credentials: 'same-origin', cache: 'no-store', headers});
      if (!session.ok) {
        const error = Error('Sign in to add products to your cart or wishlist.');
        error.login = true;
        throw error;
      }
      const account = await session.json();
      headers['X-CSRF-Token'] = account.csrf_token || '';
    }
    if (method !== 'GET') headers['Content-Type'] = 'application/json';
    const response = await fetch(path, {
      method,
      credentials: 'same-origin',
      cache: 'no-store',
      headers,
      body: body === undefined ? undefined : JSON.stringify(body)
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.success) throw Error(data.message || 'The request could not be completed.');
    return data;
  }

  let notice;
  function showNotice(message, needsLogin = false) {
    if (!notice) return;
    notice.replaceChildren(document.createTextNode(message));
    if (needsLogin) {
      const link = node('a', '', ' Sign in');
      link.href = '/conscious/account/login';
      notice.append(link);
    }
    notice.hidden = false;
  }

  function addSpec(list, label, value) {
    const clean = textValue(value);
    if (!clean) return;
    const row = node('div', 'pd-spec-row');
    row.append(node('dt', '', label), node('dd', '', clean));
    list.append(row);
  }

  function service(icon, title, copy) {
    const item = node('div', 'pd-service');
    const symbol = node('i', 'fa-solid ' + icon);
    symbol.setAttribute('aria-hidden', 'true');
    const body = node('div');
    body.append(node('strong', '', title), node('span', '', copy));
    item.append(symbol, body);
    return item;
  }

  function renderGallery(images, product) {
    const gallery = node('div', 'pd-gallery');
    const thumbs = node('div', 'pd-thumbs');
    const media = node('div', 'pd-media');
    const hero = node('img', 'pd-main-image');
    const available = images.length ? images : [{src: 'assets/images/placeholder-product.svg', alt_text: product.name}];

    hero.src = available[0].src;
    hero.alt = available[0].alt_text || product.name;
    media.append(hero);

    const discount = Number(product.mrp) > Number(product.selling_price)
      ? Math.round((Number(product.mrp) - Number(product.selling_price)) * 100 / Number(product.mrp))
      : 0;
    if (discount > 0) media.append(node('span', 'pd-discount', '-' + discount + '%'));

    const zoom = node('button', 'pd-zoom');
    zoom.type = 'button';
    zoom.setAttribute('aria-label', 'View larger product image');
    zoom.innerHTML = '<i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i>';
    media.append(zoom);

    const dialog = node('dialog', 'pd-lightbox');
    const dialogImage = node('img');
    const close = node('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close image preview');
    close.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
    dialog.append(dialogImage, close);
    document.body.append(dialog);

    const openPreview = () => {
      dialogImage.src = hero.src;
      dialogImage.alt = hero.alt;
      if (typeof dialog.showModal === 'function') dialog.showModal();
    };
    hero.addEventListener('click', openPreview);
    zoom.addEventListener('click', openPreview);
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });

    available.forEach((item, index) => {
      const button = node('button', 'pd-thumb' + (index === 0 ? ' active' : ''));
      button.type = 'button';
      button.setAttribute('aria-label', 'Show product image ' + (index + 1));
      const image = node('img');
      image.src = item.src;
      image.alt = item.alt_text || product.name;
      button.append(image);
      button.addEventListener('click', () => {
        hero.src = item.src;
        hero.alt = image.alt;
        thumbs.querySelectorAll('.pd-thumb').forEach(control => control.classList.toggle('active', control === button));
      });
      thumbs.append(button);
    });

    gallery.append(thumbs, media);
    return gallery;
  }

  function renderVariantTable(variants) {
    const table = node('table', 'pd-variant-table');
    const head = node('thead');
    const row = node('tr');
    ['Option', 'Attributes', 'Price adjustment', 'Weight', 'Available'].forEach(label => row.append(node('th', '', label)));
    head.append(row);
    const body = node('tbody');
    variants.forEach(variant => {
      const attributes = parseJson(variant.attributes_json, {});
      const attrText = Object.entries(attributes).map(([key, value]) => key + ': ' + value).join(' · ') || 'Default option';
      const item = node('tr');
      item.append(
        node('td', '', variant.name || 'Default'),
        node('td', '', attrText),
        node('td', '', Number(variant.price_adjustment) ? money(variant.price_adjustment) : '—'),
        node('td', '', variant.weight_grams ? variant.weight_grams + ' g' : '—'),
        node('td', '', String(Number(variant.available_quantity) || 0))
      );
      body.append(item);
    });
    table.append(head, body);
    return table;
  }

  async function renderRelated(product) {
    const section = document.querySelector('.pd-related');
    const grid = section && section.querySelector('.pd-related-grid');
    if (!section || !grid) return;
    try {
      const data = await request('api/public/catalog.php?limit=24&offset=0');
      const products = (data.products || [])
        .filter(item => item.id !== product.id && imageUrl(item.image_url))
        .sort((a, b) => Number(b.category_id === product.category_id) - Number(a.category_id === product.category_id))
        .slice(0, 4);
      if (!products.length) { section.hidden = true; return; }
      products.forEach(item => {
        const card = node('a', 'pd-related-card');
        card.href = '/conscious/product-detail?id=' + encodeURIComponent(item.id);
        const image = node('img');
        image.src = imageUrl(item.image_url);
        image.alt = item.name;
        image.loading = 'lazy';
        const body = node('div', 'pd-related-body');
        body.append(node('h3', '', item.name), node('strong', '', money(item.selling_price)));
        card.append(image, body);
        grid.append(card);
      });
    } catch {
      section.hidden = true;
    }
  }

  function render(data) {
    const product = data.product || {};
    const images = (data.images || []).map(item => ({...item, src: imageUrl(item.url)})).filter(item => item.src);
    const variants = data.variants || [];
    const availableVariants = variants.filter(item => Number(item.available_quantity) > 0);
    let selectedVariant = availableVariants[0] || variants[0] || null;

    root.replaceChildren();
    root.removeAttribute('aria-busy');
    document.title = (product.name || 'Product') + ' — Conscious India';

    const breadcrumb = node('nav', 'pd-breadcrumb');
    breadcrumb.setAttribute('aria-label', 'Breadcrumb');
    const home = node('a', '', 'Home'); home.href = '/conscious/';
    const shop = node('a', '', 'Shop'); shop.href = '/conscious/shop';
    const separator = () => { const icon = node('i', 'fa-solid fa-chevron-right'); icon.setAttribute('aria-hidden', 'true'); return icon; };
    breadcrumb.append(home, separator(), shop);
    if (product.category_name) {
      breadcrumb.append(separator(), node('span', '', product.category_name));
    }
    breadcrumb.append(separator(), node('strong', '', product.name || 'Product'));
    root.append(breadcrumb);

    const productGrid = node('div', 'pd-product-grid');
    productGrid.append(renderGallery(images, product));
    const summary = node('section', 'pd-summary');
    productGrid.append(summary);
    root.append(productGrid);

    summary.append(node('p', 'pd-eyebrow', [product.category_name || 'Handcrafted product', product.origin_state].filter(Boolean).join(' · ')));
    summary.append(node('h1', '', product.name || 'Product'));

    const seller = node('div', 'pd-seller-line');
    seller.append(document.createTextNode('by ' + (product.vendor_name || 'Independent seller')));
    if (product.vendor_verification_status === 'approved') {
      const verified = node('span', 'pd-verified');
      verified.innerHTML = '<i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified seller';
      seller.append(verified);
    }
    summary.append(seller);
    if (product.short_description) summary.append(node('p', 'pd-short', product.short_description));

    const price = node('div', 'pd-price');
    const livePrice = node('strong', '', money(product.selling_price));
    price.append(livePrice);
    if (Number(product.mrp) > Number(product.selling_price)) {
      price.append(node('del', '', money(product.mrp)));
      const saved = Number(product.mrp) - Number(product.selling_price);
      price.append(node('span', 'pd-saving', 'Save ' + money(saved)));
    }
    summary.append(price);
    summary.append(node('p', 'pd-tax', product.gst_percent ? 'Price includes applicable ' + Number(product.gst_percent) + '% GST.' : 'Taxes are calculated according to the seller listing.'));

    summary.append(node('div', 'pd-divider'));
    if (variants.length) {
      summary.append(node('span', 'pd-option-label', 'Choose an option'));
      const choices = node('div', 'pd-variant-grid');
      variants.forEach(variant => {
        const button = node('button', 'pd-variant', variant.name || 'Default');
        button.type = 'button';
        button.disabled = Number(variant.available_quantity) < 1;
        button.classList.toggle('active', selectedVariant && selectedVariant.id === variant.id);
        button.addEventListener('click', () => {
          selectedVariant = variant;
          choices.querySelectorAll('.pd-variant').forEach(control => control.classList.toggle('active', control === button));
          updateSelection();
        });
        choices.append(button);
      });
      summary.append(choices);
    }

    const stock = node('div', 'pd-stock');
    const stockState = node('span');
    const stockDetail = node('span');
    stock.append(stockState, stockDetail);
    summary.append(stock);

    const purchase = node('div', 'pd-purchase');
    const quantityBox = node('div', 'pd-quantity');
    const minus = node('button', '', '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Decrease quantity');
    const quantity = node('input'); quantity.type = 'number'; quantity.min = '1'; quantity.value = '1'; quantity.setAttribute('aria-label', 'Quantity');
    const plus = node('button', '', '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Increase quantity');
    quantityBox.append(minus, quantity, plus);
    const add = node('button', 'pd-add'); add.type = 'button'; add.innerHTML = '<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Add to cart';
    const save = node('button', 'pd-save'); save.type = 'button'; save.setAttribute('aria-label', 'Save to wishlist'); save.innerHTML = '<i class="fa-regular fa-heart" aria-hidden="true"></i>';
    purchase.append(quantityBox, add, save);
    summary.append(purchase);
    const buy = node('button', 'pd-buy-now', 'Buy now'); buy.type = 'button'; summary.append(buy);

    notice = node('p', 'pd-feedback'); notice.hidden = true; notice.setAttribute('role', 'status'); summary.append(notice);

    const selectedPayload = () => {
      if (!selectedVariant || Number(selectedVariant.available_quantity) < 1) throw Error('This product is currently out of stock.');
      const amount = Number(quantity.value);
      const maximum = Math.min(20, Number(selectedVariant.available_quantity));
      if (!Number.isInteger(amount) || amount < 1 || amount > maximum) throw Error('Choose a quantity from 1 to ' + maximum + '.');
      return {variant_id: selectedVariant.id, quantity: amount};
    };
    function updateSelection() {
      const available = selectedVariant ? Number(selectedVariant.available_quantity) : 0;
      const adjustment = selectedVariant ? Number(selectedVariant.price_adjustment) || 0 : 0;
      livePrice.textContent = money(Number(product.selling_price) + adjustment);
      quantity.max = String(Math.min(20, Math.max(1, available)));
      if (Number(quantity.value) > available) quantity.value = available ? '1' : '0';
      stockState.textContent = available ? '● In stock' : 'Out of stock';
      stockDetail.textContent = available ? available + ' available' : 'Unavailable';
      add.disabled = buy.disabled = !available;
    }
    minus.addEventListener('click', () => { quantity.value = String(Math.max(1, Number(quantity.value) - 1)); });
    plus.addEventListener('click', () => { const max = Number(quantity.max) || 1; quantity.value = String(Math.min(max, Number(quantity.value) + 1)); });
    add.addEventListener('click', async () => {
      add.disabled = true;
      try {
        const result = await request('api/user/cart.php', 'POST', selectedPayload());
        updateCartBadge(result.cart);
        showNotice('Added to your cart.');
        add.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Added';
      } catch (error) {
        showNotice(error.message, Boolean(error.login));
      } finally {
        if (selectedVariant && Number(selectedVariant.available_quantity)) add.disabled = false;
      }
    });
    buy.addEventListener('click', async () => {
      buy.disabled = true;
      try {
        const result = await request('api/user/cart.php', 'POST', selectedPayload());
        updateCartBadge(result.cart);
        location.href = '/conscious/checkout';
      } catch (error) {
        showNotice(error.message, Boolean(error.login));
        buy.disabled = false;
      }
    });
    save.addEventListener('click', async () => {
      save.disabled = true;
      try {
        await request('api/user/wishlist.php', 'POST', {productId: product.id}, true);
        save.innerHTML = '<i class="fa-solid fa-heart" aria-hidden="true"></i>';
        showNotice('Saved to your wishlist.');
      } catch (error) {
        showNotice(error.message, Boolean(error.login));
      } finally {
        save.disabled = false;
      }
    });
    updateSelection();

    const processing = product.processing_min_days && product.processing_max_days
      ? product.processing_min_days + '–' + product.processing_max_days + ' business days'
      : product.processing_max_days ? 'Up to ' + product.processing_max_days + ' business days' : 'Confirmed at checkout';

    const craftFacts = node('div', 'pd-craft-facts');
    const craftFact = (icon, label, value) => {
      const fact = node('div', 'pd-craft-fact');
      const symbol = node('i', 'fa-solid ' + icon);
      symbol.setAttribute('aria-hidden', 'true');
      const copy = node('div');
      copy.append(node('span', '', label), node('strong', '', value));
      fact.append(symbol, copy);
      return fact;
    };
    craftFacts.append(
      craftFact('fa-mound', 'Material', product.material || 'Seller supplied material'),
      craftFact('fa-hand', 'Craft', product.craft_technique || 'Made by hand'),
      craftFact('fa-location-dot', 'Origin', product.origin_state || 'India')
    );
    summary.append(craftFacts);

    const storySource = textValue(product.product_story || product.store_description);
    if (storySource || product.vendor_name) {
      const storyPreview = node('section', 'pd-story-preview');
      const makerAvatar = node('div', 'pd-story-avatar', initials(product.vendor_name));
      const storyBody = node('div', 'pd-story-preview-copy');
      storyBody.append(node('p', 'pd-kicker', 'Why this piece is special'));
      storyBody.append(node('h2', '', product.vendor_name ? 'Made by ' + product.vendor_name : 'Made with purpose'));
      const preview = storySource || 'This product comes from an independent seller on the Conscious India marketplace.';
      storyBody.append(node('p', '', preview.length > 220 ? preview.slice(0, 217).trimEnd() + '…' : preview));
      storyPreview.append(makerAvatar, storyBody);
      summary.append(storyPreview);
    }

    const services = node('div', 'pd-service-grid');
    services.append(
      service('fa-truck-fast', 'Vendor-managed delivery', 'Charges and coverage at checkout'),
      service('fa-clock', 'Processing time', processing),
      service('fa-rotate-left', 'Returns by product policy', 'Eligibility shown before payment'),
      service('fa-lock', 'Secure checkout', 'Protected payment flow')
    );
    summary.append(services);

    const guided = node('section', 'pd-guided');
    guided.setAttribute('aria-label', 'Product information');
    const guidedNav = node('div', 'pd-guided-nav');
    guidedNav.setAttribute('role', 'tablist');
    guidedNav.setAttribute('aria-label', 'Choose product information');
    const guidedContent = node('div', 'pd-guided-content');
    const guidedItems = [];
    const guidedPanel = (kicker, title, id) => {
      const panel = node('section', 'pd-guided-panel');
      panel.id = id;
      panel.setAttribute('role', 'tabpanel');
      panel.append(node('p', 'pd-kicker', kicker), node('h2', '', title));
      return panel;
    };
    const addGuidedItem = (label, iconClass, panel) => {
      const button = node('button', 'pd-guided-tab');
      button.type = 'button';
      button.id = panel.id + '-tab';
      button.setAttribute('role', 'tab');
      button.setAttribute('aria-controls', panel.id);
      button.setAttribute('aria-selected', 'false');
      const icon = node('i', 'fa-solid ' + iconClass);
      icon.setAttribute('aria-hidden', 'true');
      const arrow = node('i', 'fa-solid fa-chevron-right');
      arrow.setAttribute('aria-hidden', 'true');
      button.append(icon, node('span', '', label), arrow);
      panel.setAttribute('aria-labelledby', button.id);
      panel.hidden = true;
      guidedNav.append(button);
      guidedContent.append(panel);
      guidedItems.push({button, panel});
    };

    const overview = guidedPanel('Product details', 'Description', 'pd-description');
    overview.append(node('p', 'pd-copy', product.description || product.short_description || 'The seller has not supplied a detailed description.'));
    const highlights = node('div', 'pd-highlight-grid');
    [
      ['Material', product.material],
      ['Dimensions', product.dimensions],
      ['Origin', product.origin_state]
    ].filter(([, value]) => textValue(value)).forEach(([label, value]) => {
      const highlight = node('div', 'pd-highlight');
      highlight.append(node('span', '', label), node('strong', '', value));
      highlights.append(highlight);
    });
    if (highlights.childElementCount) overview.append(highlights);
    addGuidedItem('Description', 'fa-align-left', overview);

    const maker = guidedPanel('Maker narrative', 'The story behind this product', 'pd-maker-story');
    maker.append(node('p', 'pd-copy', product.product_story || 'The seller has not added a separate product story yet.'));
    const sellerCard = node('div', 'pd-seller-card');
    const avatar = node('div', 'pd-seller-avatar', initials(product.vendor_name));
    const sellerCopy = node('div', 'pd-seller-copy');
    sellerCopy.append(node('h3', '', product.vendor_name || 'Independent seller'));
    if (product.tagline) sellerCopy.append(node('strong', '', product.tagline));
    sellerCopy.append(node('p', '', product.store_description || 'This seller has not added a public store description yet.'));
    sellerCard.append(avatar, sellerCopy);
    maker.append(sellerCard);
    addGuidedItem('Maker story', 'fa-hands', maker);

    const specifications = guidedPanel('Complete listing', 'Specifications', 'pd-specifications');
    const specs = node('dl', 'pd-spec-list');
    const packageDimensions = [product.package_length_cm, product.package_width_cm, product.package_height_cm].some(Boolean)
      ? [product.package_length_cm || '—', product.package_width_cm || '—', product.package_height_cm || '—'].join(' × ') + ' cm'
      : '';
    addSpec(specs, 'SKU', product.sku);
    addSpec(specs, 'Category', product.category_name);
    addSpec(specs, 'Material', product.material);
    addSpec(specs, 'Craft technique', product.craft_technique);
    addSpec(specs, 'Product dimensions', product.dimensions);
    addSpec(specs, 'Origin', product.origin_state);
    addSpec(specs, 'GI / certification', product.gi_tag);
    addSpec(specs, 'GST', product.gst_percent ? Number(product.gst_percent) + '%' : '');
    addSpec(specs, 'Packed weight', product.package_weight_grams ? product.package_weight_grams + ' g' : '');
    addSpec(specs, 'Package size', packageDimensions);
    addSpec(specs, 'Processing time', processing);
    addSpec(specs, 'Care instructions', product.care_instructions);
    specifications.append(specs);
    if (variants.length) {
      specifications.append(node('h3', 'pd-subheading', 'Available options'), renderVariantTable(variants));
    }
    const tags = parseJson(product.tags_json, []);
    if (Array.isArray(tags) && tags.length) {
      const tagList = node('div', 'pd-tags');
      tags.forEach(tag => tagList.append(node('span', 'pd-tag', String(tag))));
      specifications.append(node('h3', 'pd-subheading', 'Product tags'), tagList);
    }
    addGuidedItem('Specifications', 'fa-list-check', specifications);

    const care = guidedPanel('Keep it at its best', 'Care instructions', 'pd-care');
    care.append(node('p', 'pd-copy', product.care_instructions || 'The seller has not supplied special care instructions for this product.'));
    const handmadeNote = node('div', 'pd-handmade-note');
    handmadeNote.innerHTML = '<i class="fa-solid fa-hand-sparkles" aria-hidden="true"></i><div><strong>Handmade character</strong><span>Small differences in colour, texture and finish may be natural signs of the making process.</span></div>';
    care.append(handmadeNote);
    addGuidedItem('Care', 'fa-leaf', care);

    const delivery = guidedPanel('Fulfilment', 'Delivery and returns', 'pd-delivery');
    delivery.append(node('p', 'pd-copy', 'This seller manages dispatch. Your postcode determines serviceability, delivery charge, COD availability and estimated arrival. Return eligibility is displayed before payment and recorded with your order.'));
    const deliveryFacts = node('dl', 'pd-spec-list pd-delivery-facts');
    addSpec(deliveryFacts, 'Processing time', processing);
    addSpec(deliveryFacts, 'Packed weight', product.package_weight_grams ? product.package_weight_grams + ' g' : '');
    addSpec(deliveryFacts, 'Package size', packageDimensions);
    delivery.append(deliveryFacts);
    addGuidedItem('Delivery & returns', 'fa-truck-fast', delivery);

    const activateGuidedItem = index => {
      guidedItems.forEach((item, itemIndex) => {
        const active = itemIndex === index;
        item.button.classList.toggle('active', active);
        item.button.setAttribute('aria-selected', active ? 'true' : 'false');
        item.panel.hidden = !active;
      });
    };
    guidedItems.forEach((item, index) => item.button.addEventListener('click', () => activateGuidedItem(index)));
    activateGuidedItem(0);

    guided.append(guidedNav, guidedContent);
    root.append(guided);

    const related = node('section', 'pd-related');
    const relatedHead = node('div', 'pd-related-head');
    relatedHead.append(node('div', '', ''), node('a', '', 'View all products →'));
    relatedHead.firstChild.append(node('p', 'pd-kicker', 'More to explore'), node('h2', '', 'You may also like'));
    relatedHead.lastChild.href = '/conscious/shop';
    related.append(relatedHead, node('div', 'pd-related-grid'));
    root.append(related);
    renderRelated(product);
  }

  if (!productId) {
    root.removeAttribute('aria-busy');
    root.replaceChildren(node('p', 'pd-feedback', 'Choose a product from the marketplace.'));
    const link = node('a', 'bc-btn bc-btn-primary', 'Browse products');
    link.href = '/conscious/shop';
    root.append(link);
    return;
  }

  request('api/public/catalog.php?id=' + encodeURIComponent(productId))
    .then(render)
    .catch(error => {
      root.removeAttribute('aria-busy');
      root.replaceChildren(node('p', 'pd-feedback', error.message));
      const link = node('a', 'bc-btn bc-btn-primary', 'Browse products');
      link.href = '/conscious/shop';
      root.append(link);
    });
})();
