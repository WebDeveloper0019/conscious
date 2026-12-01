<section class="vpl-hero" aria-labelledby="vpl-page-title">
  <div><span class="vpl-eyebrow">PARTNER PACKAGE CONTROL</span><h2 id="vpl-page-title">Shape how vendors grow on the marketplace.</h2><p>Manage the same plans vendors see, with direct control over pricing, product listings, commission and included support.</p></div>
  <div class="ac-actions"><button class="ac-btn vpl-hero-feature" id="vpl-new-feature" type="button"><i class="fa-solid fa-puzzle-piece"></i> Add custom feature</button><button class="ac-btn primary" id="vpl-new-plan" type="button"><i class="fa-solid fa-plus"></i> Create plan</button></div>
</section>

<div class="vpl-notice" role="note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><p><strong>Live plan controls.</strong> Listing limits, commission and features affect current subscribers on future actions. Prices affect future purchases, while completed order snapshots remain unchanged.</p></div>

<section class="ac-grid four vpl-summary" aria-label="Plan summary">
  <article class="ac-card ac-stat"><small>Total plans</small><strong id="vpl-total-plans">—</strong><span>Configured vendor packages</span></article>
  <article class="ac-card ac-stat"><small>Active plans</small><strong id="vpl-active-plans">—</strong><span>Available for selection</span></article>
  <article class="ac-card ac-stat"><small>Active subscriptions</small><strong id="vpl-active-subscriptions">—</strong><span>Across all plans</span></article>
  <article class="ac-card ac-stat"><small>Custom features</small><strong id="vpl-total-features">—</strong><span>Reusable plan capabilities</span></article>
</section>

<section class="vpl-toolbar mt-3">
  <div><span class="vpl-eyebrow">PLAN CATALOGUE</span><h2>Vendor growth packages</h2><p>The cards below mirror the visual hierarchy vendors see on their Plans page.</p></div>
</section>
<p id="vpl-status" class="vpl-status" role="status">Loading vendor plans…</p>
<section class="vpl-plan-grid" id="vpl-plan-grid" aria-live="polite"></section>

<section class="ac-card mt-3 vpl-comparison-card" aria-labelledby="vpl-comparison-title">
  <div class="ac-head"><div><span class="vpl-eyebrow">FULL COMPARISON</span><h2 id="vpl-comparison-title">See how support grows with each plan</h2><p>All managed values are listed here. Scroll horizontally on smaller screens.</p></div></div>
  <div class="vpl-comparison-wrap"><table class="vpl-comparison"><thead id="vpl-comparison-head"></thead><tbody id="vpl-comparison-body"></tbody></table></div>
</section>

<section class="ac-card mt-3">
  <div class="ac-head"><div><h2>Custom feature catalogue</h2><p>Create typed features once, then assign different values to each plan.</p></div><button class="ac-btn primary" id="vpl-new-feature-secondary" type="button"><i class="fa-solid fa-plus"></i> Add feature</button></div>
  <div class="ac-table-wrap"><table class="ac-table ac-table-responsive"><thead><tr><th>Feature</th><th>Code</th><th>Value type</th><th>Unit</th><th>Status</th><th>Action</th></tr></thead><tbody id="vpl-feature-body"></tbody></table></div>
</section>

<dialog class="ac-dialog vpl-dialog" id="vpl-plan-dialog">
  <form id="vpl-plan-form" novalidate>
    <div class="ac-dialog-head"><div><span class="ac-kicker">AUDITED PLAN CONFIGURATION</span><h2 id="vpl-plan-dialog-title">Create vendor plan</h2></div><button class="ac-btn small" type="button" data-vpl-close="vpl-plan-dialog">Close</button></div>
    <div class="ac-body">
      <input type="hidden" name="plan_id">
      <div class="ac-callout warning" id="vpl-protected-note" hidden>Aarambh is the automatic post-verification plan. Its code, free price, active status and trial protection cannot be removed.</div>
      <div class="ac-form-grid mt-3">
        <label class="ac-field"><span>Plan code *</span><input class="ac-input" name="code" maxlength="32" pattern="[a-z][a-z0-9_]{2,31}" required><small>Permanent system key; it cannot be changed later.</small></label>
        <label class="ac-field"><span>Plan name *</span><input class="ac-input" name="name" minlength="2" maxlength="80" required></label>
        <label class="ac-field full"><span>Description *</span><textarea class="ac-textarea" name="description" minlength="10" maxlength="300" required></textarea></label>
        <label class="ac-field"><span>Base price before GST (₹) *</span><input class="ac-input" name="price_ex_gst" type="number" min="0" max="10000000" step="0.01" required></label>
        <label class="ac-field"><span>GST rate (%) *</span><input class="ac-input" name="gst_rate" type="number" min="0" max="100" step="0.01" required></label>
        <label class="ac-field"><span>Term (months) *</span><input class="ac-input" name="term_months" type="number" min="1" max="120" required></label>
        <label class="ac-field"><span>Commission (%) *</span><input class="ac-input" name="commission_percent" type="number" min="0" max="100" step="0.01" required><small>Applied to future orders for every vendor on this plan.</small></label>
        <label class="ac-field"><span>Event stall discount (%) *</span><input class="ac-input" name="event_discount_percent" type="number" min="0" max="100" step="0.01" required></label>
        <label class="ac-field"><span>Discounted events per plan term *</span><input class="ac-input" name="event_discount_limit" type="number" min="0" max="1000" required></label>
        <label class="ac-check vpl-check"><input name="event_discount_unlimited" type="checkbox"> Unlimited discounted events</label>
        <label class="ac-check vpl-check"><input name="event_priority_booth" type="checkbox"> Priority booth allocation</label>
        <label class="ac-field"><span>Settlement cycle after delivery (days) *</span><input class="ac-input" name="settlement_days" type="number" min="0" max="365" required><small>Delivered earnings become available only after this many days.</small></label>
        <label class="ac-check vpl-check"><input name="priority_payout" type="checkbox"> Priority payout queue</label>
        <label class="ac-field"><span>Analytics dashboard level *</span><select class="ac-select" name="analytics_level" required><option value="basic">Basic</option><option value="standard">Standard</option><option value="advanced">Advanced + customer insights</option><option value="bi">Full BI suite</option></select><small>Controls which reports the server returns.</small></label>
        <label class="ac-field"><span>Analytics history (months) *</span><input class="ac-input" name="analytics_history_months" type="number" min="1" max="120" required></label>
        <label class="ac-check vpl-check"><input name="analytics_history_unlimited" type="checkbox"> Unlimited analytics history</label>
        <label class="ac-check vpl-check"><input name="analytics_custom_reports" type="checkbox"> Custom BI reports</label>
        <label class="ac-field"><span>Homepage product-banner placement *</span><select class="ac-select" name="featured_placement_mode" required><option value="none">Not included</option><option value="monthly_week">Fixed days each month</option><option value="rotation">Homepage rotation</option><option value="always_on">Always-on priority rotation</option></select><small>Controls how approved vendor product banners enter the homepage slider.</small></label>
        <label class="ac-field"><span>Maximum product banners per vendor *</span><input class="ac-input" name="featured_banner_limit" type="number" min="0" max="10" required><small>Set 0 only when featured placement is disabled.</small></label>
        <label class="ac-field"><span>Display days per month *</span><input class="ac-input" name="featured_days_per_month" type="number" min="1" max="31" required><small>Used only for fixed monthly placement.</small></label>
        <label class="ac-field"><span>Public store / brand page level *</span><select class="ac-select" name="brand_page_level" required><option value="basic">Basic profile</option><option value="standard">Standard store page</option><option value="story">Custom story section</option><option value="enhanced">Enhanced page</option></select></label>
        <label class="ac-field"><span>Story gallery image limit *</span><input class="ac-input" name="brand_gallery_limit" type="number" min="0" max="30" required></label>
        <label class="ac-field"><span>Testimonial limit *</span><input class="ac-input" name="brand_testimonial_limit" type="number" min="0" max="20" required></label>
        <label class="ac-check vpl-check"><input name="brand_video_enabled" type="checkbox"> Allow approved brand video</label>
        <label class="ac-field"><span>Product listing (SKU) limit *</span><input class="ac-input" name="sku_limit" type="number" min="1" max="1000000" required><small>One product listing counts as one SKU for plan limits.</small></label>
        <label class="ac-check vpl-check"><input name="sku_unlimited" type="checkbox"> Unlimited product listings</label>
        <label class="ac-field"><span>Display order *</span><input class="ac-input" name="sort_order" type="number" min="0" max="999" required></label>
        <label class="ac-check vpl-check"><input name="is_trial" type="checkbox"> Trial plan</label>
        <label class="ac-check vpl-check"><input name="is_active" type="checkbox"> Enabled for vendors</label>
        <label class="ac-field full"><span>Standard benefits</span><textarea class="ac-textarea" name="benefits" maxlength="7550" placeholder="One benefit per line"></textarea></label>
      </div>
      <p class="ac-field-error" id="vpl-plan-error" role="alert"></p>
      <div class="ac-form-actions"><button class="ac-btn" type="button" data-vpl-close="vpl-plan-dialog">Cancel</button><button class="ac-btn primary" type="submit">Save plan</button></div>
    </div>
  </form>
</dialog>

<dialog class="ac-dialog vpl-dialog" id="vpl-feature-dialog">
  <form id="vpl-feature-form" novalidate>
    <div class="ac-dialog-head"><div><span class="ac-kicker">REUSABLE CAPABILITY</span><h2 id="vpl-feature-dialog-title">Create custom feature</h2></div><button class="ac-btn small" type="button" data-vpl-close="vpl-feature-dialog">Close</button></div>
    <div class="ac-body">
      <input type="hidden" name="feature_id">
      <div class="ac-form-grid">
        <label class="ac-field"><span>Feature code *</span><input class="ac-input" name="code" maxlength="64" pattern="[a-z][a-z0-9_]{2,63}" required><small>Example: meta_help. Permanent after creation.</small></label>
        <label class="ac-field"><span>Feature name *</span><input class="ac-input" name="name" minlength="2" maxlength="100" required></label>
        <label class="ac-field"><span>Value type *</span><select class="ac-select" name="value_type" required><option value="boolean">Yes / No</option><option value="integer">Whole number</option><option value="decimal">Decimal number</option><option value="text">Text</option></select></label>
        <label class="ac-field"><span>Unit</span><input class="ac-input" name="unit" maxlength="30" placeholder="calls, %, reports…"></label>
        <label class="ac-field"><span>Display order *</span><input class="ac-input" name="sort_order" type="number" min="0" max="999" value="100" required></label>
        <label class="ac-check vpl-check"><input name="is_active" type="checkbox" checked> Active feature</label>
        <label class="ac-field full"><span>Description *</span><textarea class="ac-textarea" name="description" minlength="5" maxlength="300" required></textarea></label>
      </div>
      <p class="ac-field-error" id="vpl-feature-error" role="alert"></p>
      <div class="ac-form-actions"><button class="ac-btn" type="button" data-vpl-close="vpl-feature-dialog">Cancel</button><button class="ac-btn primary" type="submit">Save feature</button></div>
    </div>
  </form>
</dialog>

<dialog class="ac-dialog vpl-dialog" id="vpl-assign-dialog">
  <form id="vpl-assign-form" novalidate>
    <div class="ac-dialog-head"><div><span class="ac-kicker">PLAN FEATURE VALUES</span><h2 id="vpl-assign-title">Assign custom features</h2></div><button class="ac-btn small" type="button" data-vpl-close="vpl-assign-dialog">Close</button></div>
    <div class="ac-body"><input type="hidden" name="plan_id"><p>Enable the features included in this plan and set the value vendors receive.</p><div id="vpl-assignment-list" class="vpl-assignment-list"></div><p class="ac-field-error" id="vpl-assign-error" role="alert"></p><div class="ac-form-actions"><button class="ac-btn" type="button" data-vpl-close="vpl-assign-dialog">Cancel</button><button class="ac-btn primary" type="submit">Save feature assignments</button></div></div>
  </form>
</dialog>
