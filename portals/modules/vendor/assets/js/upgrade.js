(function () {
  'use strict';
  const dialog = document.getElementById('vu-plan-dialog');
  if (!dialog) return;
  const apiBase = '/conscious/api/';
  const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
  const state = { csrf: '', plans: [], selected: null, current: null, busy: false };
  const selectedPlan = document.getElementById('vu-selected-plan');
  const selectedPrice = document.getElementById('vu-selected-price');
  const basePrice = document.getElementById('vu-base-price');
  const gstPrice = document.getElementById('vu-gst-price');
  const totalPrice = document.getElementById('vu-total-price');
  const accept = document.getElementById('vu-accept-terms');
  const message = document.getElementById('vu-payment-message');
  const buy = document.getElementById('vu-buy-plan');

  async function request(path, method = 'GET', body) {
    const headers = { Accept: 'application/json' };
    if (method !== 'GET') headers['X-CSRF-Token'] = state.csrf;
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    const response = await fetch(apiBase + path, { method, credentials: 'same-origin', cache: 'no-store', headers, body: body === undefined ? undefined : JSON.stringify(body) });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.success === false) throw Error(data.message || 'The request could not be completed.');
    return data;
  }
  function loadRazorpay() {
    if (window.Razorpay) return Promise.resolve();
    return new Promise((resolve, reject) => {
      const script = document.createElement('script'); script.src = 'https://checkout.razorpay.com/v1/checkout.js'; script.async = true;
      script.onload = () => window.Razorpay ? resolve() : reject(Error('Razorpay checkout did not load.'));
      script.onerror = () => reject(Error('Secure payment could not be loaded. Please retry.')); document.head.append(script);
    });
  }
  function formatDate(value) { return value ? new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(String(value).replace(' ', 'T') + 'Z')) : '—'; }
  function planValue(feature) {
    if (feature.value_type === 'boolean') return feature.value ? 'Included' : 'Not included';
    if (feature.value === 'Not included') return '—';
    return String(feature.value) + (feature.unit ? ' ' + feature.unit : '');
  }
  function isListingBenefit(value) { return /^(?:up to\s+\d+|unlimited)\s+(?:active\s+)?(?:skus?|product\s+listings?)$/i.test(String(value || '').trim()); }
  function renderCatalogue(plans) {
    const root = document.querySelector('.vu-plans');
    if (!root) return;
    root.replaceChildren();
    plans.forEach((plan, index) => {
      const card = document.createElement('article'); card.className = 'vu-plan' + (plan.code === 'udaan' ? ' recommended' : '') + (plan.code === 'shikhar' ? ' premium' : '');
      if (plan.code === 'udaan') { const recommended = document.createElement('div'); recommended.className = 'vu-recommended'; recommended.textContent = 'Recommended'; card.append(recommended); }
      const top = document.createElement('div'); top.className = 'vu-plan-top'; const step = document.createElement('span'); step.className = 'vu-plan-step'; step.textContent = String(index + 1).padStart(2, '0') + ' · Plan'; const title = document.createElement('h3'); title.textContent = plan.name; const description = document.createElement('p'); description.textContent = plan.description; top.append(step, title, description);
      const price = document.createElement('div'); price.className = 'vu-price'; const amount = document.createElement('strong'); amount.textContent = Number(plan.price_ex_gst) === 0 ? 'Free' : money.format(Number(plan.price_ex_gst)); const term = document.createElement('span'); term.textContent = plan.term_months + ' month' + (Number(plan.term_months) === 1 ? '' : 's') + (Number(plan.gst_rate) > 0 ? ' · GST extra' : ''); price.append(amount, term);
      const benefits = document.createElement('ul'); const listing = document.createElement('li'); const listingIcon = document.createElement('i'); listingIcon.className = 'fa-solid fa-check'; listing.append(listingIcon, document.createTextNode(plan.sku_limit === null ? 'Unlimited active SKUs' : 'Up to ' + plan.sku_limit + ' active SKUs')); benefits.append(listing);
      (plan.benefits || []).filter(benefit => !isListingBenefit(benefit)).slice(0, 3).forEach(benefit => { const item = document.createElement('li'); const icon = document.createElement('i'); icon.className = 'fa-solid fa-check'; item.append(icon, document.createTextNode(benefit)); benefits.append(item); });
      const meta = document.createElement('div'); meta.className = 'vu-meta'; const commission = document.createElement('span'); commission.textContent = Number(plan.commission_percent).toFixed(2) + '% commission'; meta.append(commission);
      const choose = document.createElement('button'); choose.className = 'vc-btn vu-plan-button' + (plan.code === 'udaan' ? ' primary' : ''); choose.type = 'button'; choose.dataset.planCode = plan.code; choose.textContent = Number(plan.price_ex_gst) === 0 ? 'Choose ' + plan.name : 'Buy ' + plan.name; choose.addEventListener('click', () => openPlan(plan.code));
      card.append(top, price, benefits, meta, choose); root.append(card);
    });
    renderComparison(plans);
  }
  function renderComparison(plans) {
    const table = document.querySelector('.vu-table'); if (!table) return;
    const head = document.createElement('thead'); const headRow = document.createElement('tr'); const featureHead = document.createElement('th'); featureHead.textContent = 'Feature'; headRow.append(featureHead);
    plans.forEach(plan => { const cell = document.createElement('th'); const name = document.createTextNode(plan.name); const small = document.createElement('small'); small.textContent = (Number(plan.price_ex_gst) === 0 ? 'Free' : money.format(Number(plan.price_ex_gst))) + ' · ' + plan.term_months + ' months'; cell.append(name, small); if (plan.code === 'udaan') cell.className = 'recommended'; headRow.append(cell); }); head.append(headRow);
    const body = document.createElement('tbody');
    function row(label, values) { const tr = document.createElement('tr'); const th = document.createElement('th'); th.textContent = label; tr.append(th); values.forEach(value => { const td = document.createElement('td'); td.textContent = value; tr.append(td); }); body.append(tr); }
    row('Product listing limit', plans.map(plan => plan.sku_limit === null ? 'Unlimited' : 'Up to ' + plan.sku_limit));
    row('Commission per sale', plans.map(plan => Number(plan.commission_percent).toFixed(2) + '%'));
    const featureCodes = new Map(); plans.forEach(plan => (plan.features || []).forEach(feature => featureCodes.set(feature.code, feature.name)));
    featureCodes.forEach((name, code) => row(name, plans.map(plan => { const feature = (plan.features || []).find(item => item.code === code); return feature ? planValue(feature) : '—'; })));
    table.replaceChildren(head, body);
  }
  function renderStatus(data) {
    state.current = data.current || null;
    const title = document.getElementById('vu-current-title'); const copy = document.getElementById('vu-current-copy'); const badge = document.getElementById('vu-current-status');
    if (state.current) { title.textContent = state.current.name + ' is active'; copy.textContent = 'Your benefits remain active until ' + formatDate(state.current.ends_at) + '.'; badge.textContent = 'Active'; }
    else { title.textContent = 'No active paid plan'; copy.textContent = 'Choose a plan below. Eligible stores can use the Aarambh trial once.'; badge.textContent = 'Choose a plan'; }
    document.querySelectorAll('.vu-plan-button').forEach(button => { const active = state.current && state.current.code === button.dataset.planCode; button.disabled = !!active; if (active) button.textContent = 'Current plan'; });
  }
  function renderHistory(items) {
    const root = document.getElementById('vu-purchase-history'); root.replaceChildren();
    if (!items.length) { const empty = document.createElement('p'); empty.textContent = 'No plan purchases yet.'; root.append(empty); return; }
    items.forEach(item => { const row = document.createElement('div'); row.className = 'vu-history-row'; const info = document.createElement('div'); const name = document.createElement('strong'); name.textContent = item.name; const number = document.createElement('span'); number.textContent = item.purchase_number + ' · ' + formatDate(item.paid_at || item.created_at); info.append(name, number); const amount = document.createElement('div'); const value = document.createElement('strong'); value.textContent = money.format(Number(item.total_amount)); const status = document.createElement('span'); status.className = 'vu-history-status ' + item.status; status.textContent = String(item.status).replaceAll('_', ' '); amount.append(value, status); row.append(info, amount); root.append(row); });
  }
  function openPlan(code) {
    state.selected = state.plans.find(plan => plan.code === code);
    if (!state.selected) { message.textContent = 'This plan is currently unavailable.'; return; }
    const base = Number(state.selected.price_ex_gst); const gst = Math.round(base * Number(state.selected.gst_rate)) / 100; const total = base + gst;
    selectedPlan.textContent = state.selected.name; selectedPrice.textContent = state.selected.is_trial ? 'Free for ' + state.selected.term_months + ' month' : money.format(base) + ' + GST · ' + state.selected.term_months + ' months';
    basePrice.textContent = money.format(base); gstPrice.textContent = money.format(gst) + (state.selected.gst_rate ? ' (' + state.selected.gst_rate + '%)' : ''); totalPrice.textContent = money.format(total);
    accept.checked = false; buy.textContent = state.selected.is_trial ? 'Activate free plan' : 'Pay securely'; message.textContent = state.selected.is_trial ? 'No payment is required. This one-time trial activates immediately.' : 'The amount is calculated by the server. Your plan activates only after verified payment.';
    dialog.showModal();
  }
  async function refresh() { const data = await request('vendor/subscription-plans.php'); state.csrf = data.csrf_token || ''; state.plans = data.plans || []; renderCatalogue(state.plans); renderStatus(data); renderHistory(data.purchases || []); }
  async function completeLocal(setup) { if (!window.confirm('LOCAL DEMO ONLY: no real money will be charged. Activate this demonstration purchase?')) throw Error('Demo payment cancelled.'); await request('vendor/subscription-payment.php', 'POST', { action: 'confirm_local', purchase_id: setup.purchase_id }); }
  async function checkout(setup) {
    if (setup.gateway === 'free') return;
    if (setup.gateway === 'mock') return completeLocal(setup);
    await loadRazorpay();
    await new Promise((resolve, reject) => new window.Razorpay({ key: setup.key_id, amount: setup.amount, currency: setup.currency, name: 'Conscious India', description: state.selected.name + ' vendor plan', order_id: setup.order_id, handler: response => request('vendor/subscription-payment.php', 'POST', { action: 'verify', purchase_id: setup.purchase_id, razorpay_order_id: response.razorpay_order_id, razorpay_payment_id: response.razorpay_payment_id, razorpay_signature: response.razorpay_signature }).then(resolve).catch(reject), modal: { ondismiss: () => reject(Error('Payment was cancelled. Your plan was not activated.')) } }).open());
  }
  document.querySelectorAll('[data-vu-close]').forEach(button => button.addEventListener('click', () => { if (!state.busy) dialog.close(); }));
  buy.addEventListener('click', async () => {
    if (state.busy || !state.selected) return;
    if (!accept.checked) { message.textContent = 'Accept the subscription terms to continue.'; accept.focus(); return; }
    state.busy = true; buy.disabled = true; message.textContent = 'Preparing secure payment…';
    try { const setup = await request('vendor/subscription-payment.php', 'POST', { action: 'create', plan_code: state.selected.code }); await checkout(setup); message.textContent = setup.gateway === 'free' ? 'Your free plan is active.' : 'Payment verified. Your plan is active.'; await refresh(); window.setTimeout(() => dialog.close(), 900); }
    catch (error) { message.textContent = error.message + (error.message.includes('verified') ? '' : ' Your plan remains unchanged.'); }
    finally { state.busy = false; buy.disabled = false; }
  });
  refresh().catch(error => { document.getElementById('vu-current-title').textContent = 'Could not load subscription'; document.getElementById('vu-current-copy').textContent = error.message; });
})();
