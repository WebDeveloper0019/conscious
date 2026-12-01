<div class="ac-callout"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Product approval is separate from sustainability-claim or certificate verification. Open the complete record before making a final decision.</div>
<div id="admin-catalog-message" class="ac-callout mt-3" role="status" hidden></div>
<section class="ac-card mt-3 ac-data-card">
  <div class="ac-head ac-data-head">
    <div><span class="ac-kicker">REVIEW &amp; APPROVAL</span><h2>Product review queue</h2><p>Important commercial, stock and submission details are visible before you open the complete record.</p></div>
    <button id="admin-catalog-refresh" type="button" class="ac-btn"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Refresh</button>
  </div>
  <div class="ac-data-toolbar">
    <label class="ac-search-field"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span class="ac-sr-only">Search products</span><input id="admin-catalog-search" class="ac-input" type="search" placeholder="Search product, SKU or vendor"></label>
    <label><span>Status</span><select id="admin-catalog-status" class="ac-select"><option value="pending_review">Pending review</option><option value="under_review">Under review</option><option value="changes_requested">Changes requested</option><option value="rejected">Rejected</option><option value="approved">Approved</option><option value="suspended">Suspended</option><option value="">All products</option></select></label>
    <label><span>Rows</span><select id="admin-catalog-size" class="ac-select"><option value="10">10</option><option value="20" selected>20</option><option value="50">50</option></select></label>
  </div>
  <div class="ac-table-wrap">
    <table class="ac-table ac-review-table" data-server-pagination="true" aria-describedby="admin-catalog-message">
      <thead><tr><th>Product</th><th>Vendor</th><th>Category &amp; origin</th><th>Price</th><th>Stock</th><th>Media</th><th>Status</th><th class="ac-actions-column">Actions</th></tr></thead>
      <tbody id="admin-catalog-rows"><tr><td colspan="8" class="ac-empty">Loading products…</td></tr></tbody>
    </table>
  </div>
  <footer class="ac-table-footer"><p id="admin-catalog-count">Loading records…</p><nav id="admin-catalog-pagination" class="ac-pagination" aria-label="Product review pages"></nav></footer>
</section>
<dialog class="ac-dialog ac-decision-dialog" id="admin-catalog-decision">
  <div class="ac-dialog-head"><div><span class="ac-kicker">AUDITED PRODUCT ACTION</span><h2 id="admin-catalog-decision-title">Review product</h2></div><button class="ac-icon-action" id="admin-catalog-decision-close" type="button" aria-label="Close dialog" title="Close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
  <form class="ac-body" id="admin-catalog-decision-form">
    <p id="admin-catalog-decision-copy"></p>
    <label class="ac-field" id="admin-catalog-decision-note-field"><span>Reason visible to the vendor</span><textarea class="ac-textarea" id="admin-catalog-decision-note" minlength="10" maxlength="1000" placeholder="Explain the decision clearly (minimum 10 characters)."></textarea><small>Required for approval, corrections, rejection and suspension so the decision is auditable.</small></label>
    <p class="ac-field-error" id="admin-catalog-decision-error" role="alert" hidden></p>
    <div class="ac-form-actions"><button class="ac-btn" id="admin-catalog-decision-cancel" type="button">Cancel</button><button class="ac-btn primary" id="admin-catalog-decision-submit" type="submit"><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm action</button></div>
  </form>
</dialog>
