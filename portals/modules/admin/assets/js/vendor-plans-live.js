(function () {
  'use strict';
  var api = '/conscious/api/admin/vendor-plans.php';
  var state = { csrf: '', plans: [], features: [], busy: false };
  var planGrid = document.getElementById('vpl-plan-grid');
  var featureBody = document.getElementById('vpl-feature-body');
  var comparisonHead = document.getElementById('vpl-comparison-head');
  var comparisonBody = document.getElementById('vpl-comparison-body');
  var statusNode = document.getElementById('vpl-status');
  var planDialog = document.getElementById('vpl-plan-dialog');
  var featureDialog = document.getElementById('vpl-feature-dialog');
  var assignDialog = document.getElementById('vpl-assign-dialog');
  var planForm = document.getElementById('vpl-plan-form');
  var featureForm = document.getElementById('vpl-feature-form');
  var assignForm = document.getElementById('vpl-assign-form');
  if (!planGrid || !featureBody || !planDialog || !featureDialog || !assignDialog) return;

  function el(tag, className, value) { var node = document.createElement(tag); if (className) node.className = className; if (value !== undefined) node.textContent = value; return node; }
  function setStatus(message, error) { statusNode.textContent = message; statusNode.classList.toggle('error', Boolean(error)); }
  function bool(value) { return Number(value) === 1 || value === true || value === '1'; }
  function money(value) { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }).format(Number(value || 0)); }
  function isListingBenefit(value) { return /^(?:up to\s+\d+|unlimited)\s+(?:active\s+)?(?:skus?|product\s+listings?)$/i.test(String(value || '').trim()); }
  function close(dialog) { if (dialog.open && !state.busy) dialog.close(); }
  async function request(method, body) {
    var headers = { Accept: 'application/json' };
    if (method !== 'GET') { headers['Content-Type'] = 'application/json'; headers['X-CSRF-Token'] = state.csrf; }
    var url = method === 'GET' ? api + '?refresh=' + Date.now() : api;
    var response = await fetch(url, { method: method, credentials: 'same-origin', cache: 'no-store', headers: headers, body: body ? JSON.stringify(body) : undefined });
    var data = await response.json().catch(function () { return {}; });
    if (!response.ok || data.success === false) throw new Error(data.message || 'The plan request could not be completed.');
    return data;
  }
  function button(label, className, handler, icon) { var node = el('button', 'ac-btn ' + (className || ''), label); node.type = 'button'; if (icon) { var i = el('i', 'fa-solid ' + icon); node.prepend(i); } node.addEventListener('click', handler); return node; }

  function renderSummary() {
    document.getElementById('vpl-total-plans').textContent = state.plans.length;
    document.getElementById('vpl-active-plans').textContent = state.plans.filter(function (plan) { return bool(plan.is_active); }).length;
    document.getElementById('vpl-active-subscriptions').textContent = state.plans.reduce(function (sum, plan) { return sum + Number(plan.active_subscribers || 0); }, 0);
    document.getElementById('vpl-total-features').textContent = state.features.length;
  }
  function renderPlans() {
    planGrid.replaceChildren();
    if (!state.plans.length) { planGrid.append(el('div', 'ac-card vpl-empty', 'No plans configured. Create the first vendor plan.')); return; }
    state.plans.forEach(function (plan, index) {
      var journey = { aarambh: 'Begin', udaan: 'Grow', vistaar: 'Expand', shikhar: 'Lead' }[plan.code] || 'Plan';
      var cardClass = 'ac-card vpl-plan-card vpl-plan-' + plan.code + (plan.code === 'udaan' ? ' recommended' : '') + (plan.code === 'shikhar' ? ' premium' : '') + (bool(plan.is_active) ? '' : ' is-disabled');
      var card = el('article', cardClass);
      if (plan.code === 'udaan') card.append(el('span', 'vpl-recommended', 'Recommended'));
      var head = el('div', 'vpl-plan-head'); var copy = el('div'); copy.append(el('small', 'vpl-plan-code', String(index + 1).padStart(2, '0') + ' · ' + journey), el('h3', '', plan.name), el('p', '', plan.description));
      var badge = el('span', 'ac-status vpl-active-badge ' + (bool(plan.is_active) ? 'success' : 'danger'), bool(plan.is_active) ? 'Enabled' : 'Disabled'); head.append(copy);
      var price = el('div', 'vpl-plan-price', Number(plan.price_ex_gst) === 0 ? 'Free' : money(plan.price_ex_gst)); price.append(el('small', '', ' · ' + Number(plan.term_months) + ' month' + (Number(plan.term_months) === 1 ? '' : 's')));
      var benefits = el('ul', 'vpl-benefit-list'); (plan.benefits || []).filter(function (benefit) { return !isListingBenefit(benefit); }).slice(0, 4).forEach(function (benefit) { var row = el('li'); row.append(el('i', 'fa-solid fa-check'), el('span', '', benefit)); benefits.append(row); });
      if (!(plan.benefits || []).length) { var emptyBenefit = el('li', 'is-muted'); emptyBenefit.append(el('i', 'fa-solid fa-circle-minus'), el('span', '', 'No standard benefits configured')); benefits.append(emptyBenefit); }
      var metrics = el('div', 'vpl-plan-metrics');
      [['Listings', plan.sku_limit === null ? 'Unlimited' : String(plan.sku_limit)], ['Commission', Number(plan.commission_percent).toFixed(2) + '%'], ['Settlement', Number(plan.settlement_days||0)+' days'], ['Subscribers', String(plan.active_subscribers || 0)]].forEach(function (item) { var box = el('div'); box.append(el('small', '', item[0]), el('strong', '', item[1])); metrics.append(box); });
      var tags = el('div', 'vpl-plan-features'); var customCount = Object.keys(plan.feature_values || {}).length; tags.append(badge, el('span', '', customCount + ' features'), el('span', '', Number(plan.gst_rate).toFixed(2) + '% GST'));
      var actions = el('div', 'vpl-plan-actions'); actions.append(button('Features', '', function () { openAssignments(plan); }, 'fa-puzzle-piece'), button('Edit plan', 'primary', function () { openPlan(plan); }, 'fa-pen'));
      card.append(head, price, benefits, metrics, tags, actions); planGrid.append(card);
    });
  }
  function displayFeatureValue(feature, value) {
    if (value === undefined) return '—';
    if (feature.value_type === 'boolean') return value ? 'Included' : 'Not included';
    if (value === 'Not included') return '—';
    return String(value) + (feature.unit ? ' ' + feature.unit : '');
  }
  function eventAccessValue(plan) { var percent=Number(plan.event_discount_percent||0),limit=plan.event_discount_limit;if(percent<=0)return'Standard rate applies';var value=percent.toFixed(2).replace(/\.00$/,'')+'% off every event';if(limit!==null)value+=', limited to '+Number(limit)+' events';if(bool(plan.event_priority_booth))value+=' + priority booth location throughout the plan term';return value; }
  function settlementValue(plan){return Number(plan.settlement_days||0)+' days'+(bool(plan.priority_payout)?', priority payout':'');}
  function analyticsValue(plan){var labels={basic:'Basic',standard:'Standard',advanced:'Advanced sales + customer insights/month',bi:'Full BI suite'};return(labels[plan.analytics_level]||'Basic')+(plan.analytics_level==='bi'&&bool(plan.analytics_custom_reports)?' + custom reports':'');}
  function featuredValue(plan){var mode=plan.featured_placement_mode||'none',limit=Number(plan.featured_banner_limit||0);if(mode==='none')return'Not included';if(mode==='monthly_week')return Number(plan.featured_days_per_month||0)+' days/month · up to '+limit+' banner'+(limit===1?'':'s');return(mode==='always_on'?'Always-on priority rotation':'Homepage rotation')+' · up to '+limit+' banner'+(limit===1?'':'s');}
  function brandPageValue(plan){var labels={basic:'Basic store profile',standard:'Standard store page',story:'Custom story section',enhanced:'Enhanced store page'};var value=labels[plan.brand_page_level]||labels.basic;if(plan.brand_page_level==='enhanced')value+=(bool(plan.brand_video_enabled)?' + video':'')+' + '+Number(plan.brand_testimonial_limit||0)+' testimonials';return value;}
  function renderComparison() {
    comparisonHead.replaceChildren(); comparisonBody.replaceChildren();
    var heading = el('tr'); heading.append(el('th', '', 'Feature'));
    state.plans.forEach(function (plan) { var cell = el('th', plan.code === 'udaan' ? 'recommended' : ''); cell.append(el('strong', '', plan.name), el('small', '', (Number(plan.price_ex_gst) === 0 ? 'Free' : money(plan.price_ex_gst)) + ' · ' + plan.term_months + ' months')); heading.append(cell); }); comparisonHead.append(heading);
    function addRow(label, values) { var row = el('tr'); row.append(el('th', '', label)); values.forEach(function (value) { row.append(el('td', '', value)); }); comparisonBody.append(row); }
    addRow('SKU listing limit', state.plans.map(function (plan) { return plan.sku_limit === null ? 'Unlimited' : 'Up to ' + plan.sku_limit; }));
    addRow('Commission per sale', state.plans.map(function (plan) { return Number(plan.commission_percent).toFixed(2) + '%'; }));
    state.features.filter(function (feature) { return bool(feature.is_active); }).forEach(function (feature) { addRow(feature.name, state.plans.map(function (plan) { return feature.code==='event_stall_access'?eventAccessValue(plan):(feature.code==='settlement_cycle'?settlementValue(plan):(feature.code==='analytics_dashboard'?analyticsValue(plan):(feature.code==='featured_placement'?featuredValue(plan):(feature.code==='dedicated_brand_page'?brandPageValue(plan):displayFeatureValue(feature, (plan.feature_values || {})[feature.id]))))); })); });
  }
  function renderFeatures() {
    featureBody.replaceChildren();
    if (!state.features.length) { var row = el('tr'); var cell = el('td', 'vpl-empty', 'No custom features yet.'); cell.colSpan = 6; row.append(cell); featureBody.append(row); return; }
    state.features.forEach(function (feature) {
      var row = el('tr');
      var name = el('td'); name.dataset.label = 'Feature'; name.append(el('strong', '', feature.name), el('small', '', feature.description));
      var code = el('td', '', feature.code); code.dataset.label = 'Code';
      var type = el('td', '', String(feature.value_type).replace('_', ' ')); type.dataset.label = 'Value type';
      var unit = el('td', '', feature.unit || '—'); unit.dataset.label = 'Unit';
      var status = el('td'); status.dataset.label = 'Status'; status.append(el('span', 'ac-status ' + (bool(feature.is_active) ? 'success' : 'danger'), bool(feature.is_active) ? 'Active' : 'Inactive'));
      var action = el('td'); action.dataset.label = 'Action'; action.append(button('Edit', 'small', function () { openFeature(feature); }, 'fa-pen'));
      row.append(name, code, type, unit, status, action); featureBody.append(row);
    });
  }
  function render() { renderSummary(); renderPlans(); renderComparison(); renderFeatures(); }

  function configurePlanProtection(plan) {
    var protectedPlan = plan && plan.code === 'aarambh'; document.getElementById('vpl-protected-note').hidden = !protectedPlan;
    ['price_ex_gst', 'gst_rate', 'is_trial', 'is_active', 'sku_unlimited'].forEach(function (name) { planForm.elements[name].disabled = Boolean(protectedPlan); });
    planForm.elements.term_months.max = protectedPlan ? '12' : '120';
  }
  function openPlan(plan) {
    planForm.reset(); document.getElementById('vpl-plan-error').textContent = '';
    document.getElementById('vpl-plan-dialog-title').textContent = plan ? 'Edit ' + plan.name : 'Create vendor plan';
    planForm.elements.plan_id.value = plan ? plan.id : '';
    planForm.elements.code.value = plan ? plan.code : ''; planForm.elements.code.disabled = Boolean(plan);
    planForm.elements.name.value = plan ? plan.name : ''; planForm.elements.description.value = plan ? plan.description : '';
    planForm.elements.price_ex_gst.value = plan ? plan.price_ex_gst : '0'; planForm.elements.gst_rate.value = plan ? plan.gst_rate : '18'; planForm.elements.term_months.value = plan ? plan.term_months : '1';
    planForm.elements.commission_percent.value = plan ? plan.commission_percent : '10'; planForm.elements.sku_unlimited.checked = plan ? plan.sku_limit === null : false; planForm.elements.sku_limit.value = plan && plan.sku_limit !== null ? plan.sku_limit : '5';
    planForm.elements.event_discount_percent.value=plan?plan.event_discount_percent:'0';planForm.elements.event_discount_unlimited.checked=plan?plan.event_discount_limit===null:false;planForm.elements.event_discount_limit.value=plan&&plan.event_discount_limit!==null?plan.event_discount_limit:'0';planForm.elements.event_priority_booth.checked=plan?bool(plan.event_priority_booth):false;
    planForm.elements.settlement_days.value=plan?plan.settlement_days:'15';planForm.elements.priority_payout.checked=plan?bool(plan.priority_payout):false;
    planForm.elements.analytics_level.value=plan?plan.analytics_level:'basic';planForm.elements.analytics_history_unlimited.checked=plan?plan.analytics_history_months===null:false;planForm.elements.analytics_history_months.value=plan&&plan.analytics_history_months!==null?plan.analytics_history_months:'1';planForm.elements.analytics_custom_reports.checked=plan?bool(plan.analytics_custom_reports):false;
    planForm.elements.featured_placement_mode.value=plan?plan.featured_placement_mode:'none';planForm.elements.featured_banner_limit.value=plan?plan.featured_banner_limit:'0';planForm.elements.featured_days_per_month.value=plan&&Number(plan.featured_days_per_month)>0?plan.featured_days_per_month:'7';
    planForm.elements.brand_page_level.value=plan?plan.brand_page_level:'basic';planForm.elements.brand_gallery_limit.value=plan?plan.brand_gallery_limit:'0';planForm.elements.brand_testimonial_limit.value=plan?plan.brand_testimonial_limit:'0';planForm.elements.brand_video_enabled.checked=plan?bool(plan.brand_video_enabled):false;
    planForm.elements.sort_order.value = plan ? plan.sort_order : String((state.plans.length + 1) * 10); planForm.elements.is_trial.checked = plan ? bool(plan.is_trial) : false; planForm.elements.is_active.checked = plan ? bool(plan.is_active) : true;
    planForm.elements.benefits.value = plan ? (plan.benefits || []).filter(function (benefit) { return !isListingBenefit(benefit); }).join('\n') : ''; configurePlanProtection(plan); toggleSku(); toggleEventLimit(); toggleAnalyticsHistory(); toggleFeaturedMode(); toggleBrandPage(); planDialog.showModal();
  }
  function toggleSku() { planForm.elements.sku_limit.disabled = planForm.elements.sku_unlimited.checked; }
  function toggleEventLimit() { planForm.elements.event_discount_limit.disabled = planForm.elements.event_discount_unlimited.checked; }
  function toggleAnalyticsHistory() { planForm.elements.analytics_history_months.disabled = planForm.elements.analytics_history_unlimited.checked; }
  function toggleFeaturedMode(){var disabled=planForm.elements.featured_placement_mode.value==='none',monthly=planForm.elements.featured_placement_mode.value==='monthly_week';planForm.elements.featured_banner_limit.min=disabled?'0':'1';if(disabled)planForm.elements.featured_banner_limit.value='0';else if(Number(planForm.elements.featured_banner_limit.value)<1)planForm.elements.featured_banner_limit.value='1';planForm.elements.featured_days_per_month.disabled=!monthly;}
  function toggleBrandPage(){var level=planForm.elements.brand_page_level.value,story=['story','enhanced'].includes(level),enhanced=level==='enhanced';planForm.elements.brand_gallery_limit.disabled=!story;if(!story)planForm.elements.brand_gallery_limit.value='0';planForm.elements.brand_testimonial_limit.disabled=!enhanced;planForm.elements.brand_video_enabled.disabled=!enhanced;if(!enhanced){planForm.elements.brand_testimonial_limit.value='0';planForm.elements.brand_video_enabled.checked=false;}}
  function openFeature(feature) {
    featureForm.reset(); document.getElementById('vpl-feature-error').textContent = ''; document.getElementById('vpl-feature-dialog-title').textContent = feature ? 'Edit ' + feature.name : 'Create custom feature';
    featureForm.elements.feature_id.value = feature ? feature.id : ''; featureForm.elements.code.value = feature ? feature.code : ''; featureForm.elements.code.disabled = Boolean(feature);
    featureForm.elements.name.value = feature ? feature.name : ''; featureForm.elements.value_type.value = feature ? feature.value_type : 'boolean'; featureForm.elements.value_type.disabled = Boolean(feature);
    featureForm.elements.unit.value = feature ? (feature.unit || '') : ''; featureForm.elements.sort_order.value = feature ? feature.sort_order : '100'; featureForm.elements.is_active.checked = feature ? bool(feature.is_active) : true; featureForm.elements.description.value = feature ? feature.description : '';
    featureDialog.showModal();
  }
  function featureInput(feature, value) {
    var input;
    if (feature.value_type === 'boolean') { input = el('select', 'ac-select vpl-assignment-value'); [['true', 'Included'], ['false', 'Not included']].forEach(function (option) { var o = el('option', '', option[1]); o.value = option[0]; input.append(o); }); input.value = value === false ? 'false' : 'true'; }
    else { input = el('input', 'ac-input vpl-assignment-value'); input.type = feature.value_type === 'text' ? 'text' : 'number'; if (feature.value_type !== 'text') { input.min = '0'; input.max = '1000000000'; input.step = feature.value_type === 'integer' ? '1' : '0.0001'; } input.maxLength = feature.value_type === 'text' ? 500 : 30; input.value = value === undefined || value === null ? '' : String(value); }
    input.dataset.featureValue = feature.id; input.setAttribute('aria-label', feature.name + ' value'); return input;
  }
  function openAssignments(plan) {
    assignForm.reset(); assignForm.elements.plan_id.value = plan.id; document.getElementById('vpl-assign-title').textContent = 'Features for ' + plan.name; document.getElementById('vpl-assign-error').textContent = '';
    var root = document.getElementById('vpl-assignment-list'); root.replaceChildren(); var active = state.features.filter(function (feature) { return bool(feature.is_active)&&!['event_stall_access','settlement_cycle','analytics_dashboard','featured_placement','dedicated_brand_page'].includes(feature.code); });
    if (!active.length) root.append(el('p', 'vpl-empty', 'Create an active custom feature first.'));
    active.forEach(function (feature) { var assigned = Object.prototype.hasOwnProperty.call(plan.feature_values || {}, feature.id); var row = el('label', 'vpl-assignment'); row.dataset.featureId = feature.id; var copy = el('span', 'vpl-assignment-copy'); var check = el('input'); check.type = 'checkbox'; check.checked = assigned; check.dataset.featureEnabled = feature.id; var words = el('span'); words.append(el('strong', '', feature.name), el('small', '', feature.description + (feature.unit ? ' · ' + feature.unit : ''))); copy.append(check, words); var input = featureInput(feature, assigned ? plan.feature_values[feature.id] : undefined); input.disabled = !assigned; input.hidden = !assigned; check.addEventListener('change', function () { input.disabled = !check.checked; input.hidden = !check.checked; if (check.checked) input.focus(); }); row.append(copy, input); root.append(row); });
    assignDialog.showModal();
  }

  function applyState(data, message) { state.csrf = data.csrf_token || state.csrf; state.plans = data.plans || []; state.features = data.features || []; render(); setStatus(message || (state.plans.length + ' vendor plans loaded.')); }
  async function load(message) { var data = await request('GET'); applyState(data, message); }
  async function submitLocked(form, work) { if (state.busy) return; if (!form.reportValidity()) return; state.busy = true; Array.from(form.elements).forEach(function (field) { if (field.type === 'submit') field.disabled = true; }); try { await work(); } finally { state.busy = false; Array.from(form.elements).forEach(function (field) { if (field.type === 'submit') field.disabled = false; }); } }

  planForm.elements.sku_unlimited.addEventListener('change', toggleSku);
  planForm.elements.event_discount_unlimited.addEventListener('change', toggleEventLimit);
  planForm.elements.analytics_history_unlimited.addEventListener('change', toggleAnalyticsHistory);
  planForm.elements.featured_placement_mode.addEventListener('change', toggleFeaturedMode);
  planForm.elements.brand_page_level.addEventListener('change', toggleBrandPage);
  planForm.addEventListener('submit', function (event) { event.preventDefault(); submitLocked(planForm, async function () {
    var f = planForm.elements; var payload = { action: 'save_plan', plan_id: f.plan_id.value, code: f.code.value.trim(), name: f.name.value.trim(), description: f.description.value.trim(), price_ex_gst: f.price_ex_gst.value, gst_rate: f.gst_rate.value, term_months: f.term_months.value, commission_percent: f.commission_percent.value, sku_limit: f.sku_limit.value, sku_unlimited: f.sku_unlimited.checked, event_discount_percent:f.event_discount_percent.value,event_discount_limit:f.event_discount_limit.value,event_discount_unlimited:f.event_discount_unlimited.checked,event_priority_booth:f.event_priority_booth.checked,settlement_days:f.settlement_days.value,priority_payout:f.priority_payout.checked,analytics_level:f.analytics_level.value,analytics_history_months:f.analytics_history_months.value,analytics_history_unlimited:f.analytics_history_unlimited.checked,analytics_custom_reports:f.analytics_custom_reports.checked,featured_placement_mode:f.featured_placement_mode.value,featured_banner_limit:f.featured_banner_limit.value,featured_days_per_month:f.featured_days_per_month.value,brand_page_level:f.brand_page_level.value,brand_gallery_limit:f.brand_gallery_limit.value,brand_testimonial_limit:f.brand_testimonial_limit.value,brand_video_enabled:f.brand_video_enabled.checked, sort_order: f.sort_order.value, is_trial: f.is_trial.checked, is_active: f.is_active.checked, benefits: f.benefits.value.split(/\r?\n/).map(function (item) { return item.trim(); }).filter(Boolean) };
    try { var result = await request('POST', payload); planDialog.close(); applyState(result, result.message); } catch (error) { document.getElementById('vpl-plan-error').textContent = error.message; }
  }); });
  featureForm.addEventListener('submit', function (event) { event.preventDefault(); submitLocked(featureForm, async function () {
    var f = featureForm.elements; var payload = { action: 'save_feature', feature_id: f.feature_id.value, code: f.code.value.trim(), name: f.name.value.trim(), description: f.description.value.trim(), value_type: f.value_type.value, unit: f.unit.value.trim(), sort_order: f.sort_order.value, is_active: f.is_active.checked };
    try { var result = await request('POST', payload); featureDialog.close(); applyState(result, result.message); } catch (error) { document.getElementById('vpl-feature-error').textContent = error.message; }
  }); });
  assignForm.addEventListener('submit', function (event) { event.preventDefault(); submitLocked(assignForm, async function () {
    var assignments = Array.from(document.querySelectorAll('#vpl-assignment-list [data-feature-id]')).map(function (row) { var enabled = row.querySelector('[data-feature-enabled]'); var value = row.querySelector('[data-feature-value]'); return { feature_id: row.dataset.featureId, enabled: enabled.checked, value: value.value }; });
    try { var result = await request('POST', { action: 'sync_plan_features', plan_id: assignForm.elements.plan_id.value, assignments: assignments }); assignDialog.close(); applyState(result, result.message); } catch (error) { document.getElementById('vpl-assign-error').textContent = error.message; }
  }); });

  document.getElementById('vpl-new-plan').addEventListener('click', function () { openPlan(null); });
  document.getElementById('vpl-new-feature').addEventListener('click', function () { openFeature(null); });
  document.getElementById('vpl-new-feature-secondary').addEventListener('click', function () { openFeature(null); });
  document.querySelectorAll('[data-vpl-close]').forEach(function (node) { node.addEventListener('click', function () { close(document.getElementById(node.dataset.vplClose)); }); });
  load().catch(function (error) { setStatus(error.message, true); });
})();
