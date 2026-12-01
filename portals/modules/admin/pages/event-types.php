<style>
.aet-summary{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:16px}.aet-summary span{display:inline-flex;align-items:center;gap:7px;padding:7px 11px;border:1px solid var(--ac-line);border-radius:999px;background:#fff;color:var(--ac-muted);font-size:11px}.aet-summary strong{color:var(--ac-green);font-size:13px}.aet-layout{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(300px,.55fr);gap:18px;align-items:start}.aet-section-copy p{max-width:720px;margin:5px 0 0;color:var(--ac-muted);font-size:12px}.aet-table-head,.aet-row{display:grid;grid-template-columns:minmax(150px,1fr) 150px 88px 92px 92px 40px;gap:10px;align-items:center}.aet-table-head{padding:0 10px 10px;color:var(--ac-muted);font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}.aet-row{padding:11px 10px;border-top:1px solid var(--ac-line)}.aet-row input[type=text],.aet-row input[type=number]{width:100%}.aet-row label{display:flex;align-items:center;gap:7px;color:var(--ac-ink);font-size:12px}.aet-icon{display:grid;width:35px;height:35px;place-items:center;border:1px solid var(--ac-line);border-radius:8px;background:#fff;color:var(--ac-green);cursor:pointer}.aet-icon:hover{border-color:var(--ac-green);background:#f1f6f1}.aet-help{display:flex;gap:10px;padding:12px 14px;border-radius:10px;background:#eef4ef;color:var(--ac-muted);font-size:12px}.aet-help i{margin-top:2px;color:var(--ac-green)}.aet-empty{padding:28px;text-align:center;color:var(--ac-muted)}
@media(max-width:1000px){.aet-layout{grid-template-columns:1fr}.aet-layout aside{order:-1}}
@media(max-width:700px){.aet-table-head{display:none}.aet-row{grid-template-columns:1fr 1fr}.aet-row .aet-icon{justify-self:end}.aet-row label{padding:6px 0}}
</style>

<div class="ac-callout info" id="aet-message" role="status">Loading event types…</div>
<div class="aet-summary mt-3" id="aet-summary" aria-label="Event type summary"></div>

<section class="aet-layout">
 <div class="ac-card">
  <div class="ac-head"><div class="aet-section-copy"><span class="ac-kicker">PUBLIC DISCOVERY</span><h2>Discovery categories</h2><p>These types power the public Events filters. The first four active primary types appear directly; remaining active types are available under More.</p></div><a class="ac-btn" href="/conscious/admin/events"><i class="fa-solid fa-arrow-left"></i> Event records</a></div>
  <div class="ac-body"><div class="aet-table-head"><span>Name</span><span>Icon class</span><span>Order</span><span>Primary</span><span>Active</span><span></span></div><div id="aet-types"><p class="aet-empty">Loading categories…</p></div></div>
 </div>
 <aside class="ac-card">
  <div class="ac-head"><div><span class="ac-kicker">NEW CATEGORY</span><h2>Add event type</h2></div></div>
  <form class="ac-body" id="aet-form">
   <div class="aet-help"><i class="fa-solid fa-circle-info"></i><span>Create broad reusable discovery categories, not a category for one individual event.</span></div>
   <div class="ac-field mt-3"><label for="aet-name">Name *</label><input class="ac-input" id="aet-name" name="name" required maxlength="80" placeholder="e.g. Workshop"></div>
   <div class="ac-field mt-3"><label for="aet-description">Description</label><textarea class="ac-textarea" id="aet-description" name="description" maxlength="240" placeholder="How this type should be used"></textarea></div>
   <div class="ac-form-grid mt-3"><div class="ac-field"><label for="aet-icon">Icon class</label><input class="ac-input" id="aet-icon" name="icon_class" value="fa-calendar-days"></div><div class="ac-field"><label for="aet-order">Display order</label><input class="ac-input" id="aet-order" name="sort_order" type="number" min="0" max="999" value="100"></div></div>
   <label class="mt-3"><input name="show_in_primary_filters" type="checkbox"> Show in primary filters</label>
   <div class="ac-form-actions"><button class="ac-btn primary" type="submit"><i class="fa-solid fa-plus"></i> Add event type</button></div>
  </form>
 </aside>
</section>
