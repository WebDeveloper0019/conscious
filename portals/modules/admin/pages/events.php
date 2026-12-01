<style>
.aev-message{margin-top:14px}.aev-section-copy p{max-width:720px;margin:5px 0 0;color:var(--ac-muted);font-size:12px}
.aev-toolbar{display:grid;grid-template-columns:minmax(300px,1fr) minmax(170px,.38fr) minmax(190px,.42fr);gap:12px;align-items:end}.aev-filter-field{display:grid;gap:6px;min-width:0}.aev-filter-field>span{color:var(--ac-muted);font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}.aev-search{position:relative}.aev-search i{position:absolute;left:14px;bottom:14px;color:var(--ac-muted)}.aev-search input{padding-left:40px}.aev-advanced{grid-column:1/-1;padding-top:2px}.aev-advanced summary{display:inline-flex;align-items:center;gap:8px;padding:7px 0;color:var(--ac-green);font-size:12px;font-weight:700;cursor:pointer}.aev-advanced-fields{display:grid;grid-template-columns:repeat(3,minmax(150px,1fr)) 44px;gap:12px;align-items:end;margin-top:7px;padding-top:12px;border-top:1px solid var(--ac-line)}.aev-reset{width:44px;height:44px;padding:0}
.aev-records-table{table-layout:fixed;min-width:940px}.aev-records-table th:nth-child(1){width:31%}.aev-records-table th:nth-child(2){width:19%}.aev-records-table th:nth-child(3){width:18%}.aev-records-table th:nth-child(4){width:14%}.aev-records-table th:nth-child(5){width:9%}.aev-records-table th:nth-child(6){width:120px}.aev-records-table td{vertical-align:middle}.aev-event-cell{display:flex;align-items:center;gap:12px;min-width:0}.aev-thumb{flex:0 0 auto;width:64px;height:54px;border-radius:10px;object-fit:cover;background:#edf1eb}.aev-event-copy{min-width:0}.aev-event-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.aev-meta{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:5px;color:var(--ac-muted);font-size:11px}.aev-type-badge{display:inline-flex;padding:3px 7px;border-radius:999px;background:#edf3ed;color:var(--ac-green);font-size:10px;font-weight:700}.aev-date-cell strong,.aev-sales strong,.aev-activity strong{display:block}.aev-date-cell small,.aev-sales small,.aev-activity small{display:block;margin-top:4px;color:var(--ac-muted);font-size:11px}.aev-progress{height:5px;margin-top:7px;border-radius:999px;overflow:hidden;background:#e7ece8}.aev-progress>span{display:block;height:100%;border-radius:inherit;background:var(--ac-green)}.aev-actions{display:flex;justify-content:flex-end;gap:5px;white-space:nowrap}.aev-icon{display:grid;width:35px;height:35px;place-items:center;border:1px solid var(--ac-line);border-radius:8px;background:#fff;color:var(--ac-green);cursor:pointer}.aev-icon:hover{border-color:var(--ac-green);background:#f1f6f1}.aev-icon.danger{color:#a83e2a}.aev-icon.danger:hover{border-color:#a83e2a;background:#fff4f1}.aev-empty{padding:28px;text-align:center;color:var(--ac-muted)}
.aev-pagination{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:14px 18px;border-top:1px solid var(--ac-line);color:var(--ac-muted);font-size:12px}.aev-page-buttons{display:flex;align-items:center;gap:6px}.aev-page-button{display:grid;width:38px;height:38px;place-items:center;padding:0;border:1px solid var(--ac-line);border-radius:9px;background:#fff;color:var(--ac-green);font-weight:700;cursor:pointer}.aev-page-button[aria-current=page]{border-color:var(--ac-green);background:var(--ac-green);color:#fff}.aev-page-button:disabled{cursor:not-allowed;opacity:.42}
@media(max-width:800px){.aev-toolbar,.aev-advanced-fields{grid-template-columns:1fr}.aev-reset{width:100%}.aev-pagination{align-items:flex-start;flex-direction:column}.aev-records-table{min-width:860px}}
</style>

<div class="ac-callout info aev-message" id="aev-message" role="status">Loading event records…</div>

<section class="ac-card mt-3">
 <div class="ac-head">
  <div class="aev-section-copy"><span class="ac-kicker">EVENT OPERATIONS</span><h2>Event records</h2><p>Open a complete record, edit it on its own page, or use the audited status actions.</p></div>
  <a class="ac-btn primary" href="/conscious/admin/events/new"><i class="fa-solid fa-plus"></i> Create event</a>
 </div>
 <div class="ac-body">
  <form class="aev-toolbar" id="aev-filters">
   <label class="aev-filter-field aev-search"><span>Search</span><i class="fa-solid fa-magnifying-glass"></i><input class="ac-input" name="search" type="search" placeholder="Event, host or venue"></label>
   <label class="aev-filter-field"><span>Status</span><select class="ac-select" name="status" data-no-placeholder><option value="">All statuses</option><option value="draft">Draft</option><option value="pending_review">Pending review</option><option value="changes_requested">Changes requested</option><option value="published">Published</option><option value="cancelled">Cancelled</option></select></label>
   <label class="aev-filter-field"><span>Event type</span><select class="ac-select" name="type" id="aev-filter-type" data-no-placeholder><option value="">All types</option></select></label>
   <details class="aev-advanced"><summary><i class="fa-solid fa-sliders"></i> More filters</summary><div class="aev-advanced-fields">
    <label class="aev-filter-field"><span>Format</span><select class="ac-select" name="venue" data-no-placeholder><option value="">All formats</option><option value="physical">Physical</option><option value="online">Online</option><option value="hybrid">Hybrid</option></select></label>
    <label class="aev-filter-field"><span>From</span><input class="ac-input" name="date_from" type="date"></label>
    <label class="aev-filter-field"><span>To</span><input class="ac-input" name="date_to" type="date"></label>
    <button class="ac-btn aev-reset" type="button" id="aev-reset-filters" title="Clear filters" aria-label="Clear filters"><i class="fa-solid fa-rotate-left"></i></button>
   </div></details>
  </form>
 </div>
 <div class="ac-table-wrap"><table class="ac-table aev-records-table" data-server-pagination="true"><thead><tr><th>Event</th><th>Schedule</th><th>Tickets &amp; revenue</th><th>Activity</th><th>Status</th><th>Actions</th></tr></thead><tbody id="aev-events"><tr><td colspan="6">Loading events…</td></tr></tbody></table></div>
 <div class="aev-pagination" id="aev-pagination"></div>
</section>
