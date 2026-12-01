<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#A63D24" />
  <meta name="robots" content="index, follow" />
  <meta name="description" content="Explore product details, seller information, live stock and delivery options on Conscious India." />
  <meta name="author" content="Conscious India" />
  <meta property="og:title" content="Product details | Conscious India" />
  <meta property="og:description" content="Explore handcrafted products on Conscious India." />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="Conscious India" />
  <title>Product details | Conscious India</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/bharatcraft.css?v=20261114" />
<style>
.bc-breadcrumb-wrap{background:var(--bg-cream);border-bottom:1px solid var(--border-warm);padding:10px 0;}

/* ============ PRODUCT DETAIL PAGE RESPONSIVE ============ */
.bc-pd-layout{ display:grid; grid-template-columns:1fr 1fr; gap:48px; align-items:start; }

.bc-pd-buy-row{ display:flex; gap:12px; margin-bottom:20px; align-items:center; flex-wrap:wrap; }
.bc-pd-buy-row .bc-btn-primary{ flex:1; justify-content:center; min-width:150px; }

.bc-pd-tabs{
  display:flex; gap:0; border-bottom:2px solid var(--border-warm); margin-bottom:32px;
  overflow-x:auto; -webkit-overflow-scrolling:touch; scrollbar-width:none;
}
.bc-pd-tabs::-webkit-scrollbar{ display:none; }
.bc-pd-tabs button{ flex:0 0 auto; }

.bc-pd-specs{ display:grid; grid-template-columns:1fr 1fr; gap:16px; }

.bc-pd-related-grid{ display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }

@media (max-width:900px){
  .bc-pd-layout{ grid-template-columns:1fr; gap:32px; }
  .bc-pd-related-grid{ grid-template-columns:repeat(3,1fr); }
}

@media (max-width:768px){
  .bc-pd-related-grid{ grid-template-columns:repeat(2,1fr); gap:16px; }
}

@media (max-width:480px){
  .bc-pd-specs{ grid-template-columns:1fr; }
  .bc-pd-buy-row .bc-btn-primary{ flex:1 1 100%; order:3; }
}

@media (max-width:420px){
  .bc-pd-related-grid{ grid-template-columns:1fr; }
}
.pd-back{display:inline-block;margin-bottom:22px;color:var(--saffron-dark);font-weight:700;text-decoration:none}.pd-demo-notice{padding:12px 16px;border:1px solid #e7be70;border-radius:12px;background:#fff4dd;color:#7d5300}.pd-live-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(24px,5vw,65px);align-items:start}.pd-live-hero{display:block;width:100%;max-height:650px;aspect-ratio:1;object-fit:cover;border-radius:20px;border:1px solid var(--border-warm);background:#f4ece1}.pd-live-thumbs{display:flex;gap:10px;margin-top:12px}.pd-live-thumbs button{padding:0;border:1px solid var(--border-warm);border-radius:8px;overflow:hidden;background:white}.pd-live-thumbs img{width:72px;height:72px;object-fit:cover}.pd-live-maker{margin:0 0 8px;color:var(--saffron-dark);font-weight:700}.pd-live-info h1{font-family:var(--font-display);font-size:clamp(1.8rem,3vw,2.6rem);line-height:1.2;color:var(--text-primary)}.pd-live-short{color:var(--text-secondary)}.pd-live-price{display:flex;gap:16px;align-items:baseline;margin:20px 0}.pd-live-price strong{font-size:2rem}.pd-live-price del{color:var(--text-muted)}.pd-live-stock{color:var(--green-dark);font-weight:700}.pd-live-controls{display:flex;gap:12px;margin:20px 0}.pd-live-controls label{display:flex;flex:1;flex-direction:column;gap:6px;font-weight:700}.pd-live-controls select,.pd-live-controls input{width:100%;padding:10px;border:1px solid var(--border-warm);border-radius:9px;background:white}.pd-live-actions{display:flex;flex-wrap:wrap;gap:10px}.pd-live-actions .bc-btn{min-height:44px}.pd-live-feedback:not([hidden]){margin:15px 0;padding:13px 16px;border:1px solid #e3ad87;border-radius:11px;background:#fff3e8;color:#733c1b;font-weight:600;line-height:1.55}.pd-live-feedback a{color:#264d35;text-decoration:underline;font-weight:800}.pd-live-delivery{margin-top:20px;color:var(--text-secondary);line-height:1.6}.pd-live-description{margin-top:44px;padding:26px;border:1px solid var(--border-warm);border-radius:18px;background:white}.pd-live-description h2{font-family:var(--font-display);font-size:1.4rem}.pd-live-specs{display:grid;grid-template-columns:150px 1fr;gap:8px 20px;margin:20px 0 0}.pd-live-specs dt{color:var(--text-muted)}.pd-live-specs dd{margin:0;font-weight:600}@media(max-width:760px){.pd-live-layout{grid-template-columns:1fr}.pd-live-controls{flex-direction:column}.pd-live-specs{grid-template-columns:1fr}.pd-live-specs dd{margin-bottom:9px}}
/* Complete marketplace product page. */
.pd-page{padding:28px 0 76px;background:#fff}.pd-page>.container{max-width:1380px}.pd-breadcrumb{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin:0 0 28px;color:var(--text-muted);font-size:.82rem}.pd-breadcrumb a{color:var(--text-secondary)}.pd-breadcrumb i{font-size:.58rem}.pd-shell[aria-busy="true"]{min-height:560px}.pd-loading{display:grid;place-items:center;min-height:420px;color:var(--text-muted)}
.pd-product-grid{display:grid;grid-template-columns:minmax(0,1.08fr) minmax(390px,.92fr);gap:clamp(34px,5vw,72px);align-items:start}.pd-gallery{display:grid;grid-template-columns:82px minmax(0,1fr);gap:14px;min-width:0}.pd-thumbs{display:flex;max-height:620px;flex-direction:column;gap:10px;overflow-y:auto;scrollbar-width:thin}.pd-thumb{width:76px;height:82px;padding:4px;border:1px solid var(--border-warm);border-radius:12px;background:#f7f5f1;overflow:hidden}.pd-thumb.active{border:2px solid var(--green-dark)}.pd-thumb img{width:100%;height:100%;object-fit:contain}.pd-media{position:relative;display:grid;place-items:center;min-height:590px;overflow:hidden;border-radius:20px;background:#f5f3ef}.pd-main-image{position:relative;z-index:1;width:100%;height:100%;max-height:620px;padding:24px;object-fit:contain;filter:drop-shadow(0 15px 22px rgba(30,40,32,.1));cursor:zoom-in}.pd-discount{position:absolute;left:18px;top:18px;z-index:2;padding:7px 11px;border-radius:999px;background:var(--saffron);color:#fff;font-size:.75rem;font-weight:800}.pd-zoom{position:absolute;right:18px;top:18px;z-index:2;display:grid;place-items:center;width:44px;height:44px;border:1px solid var(--border-warm);border-radius:50%;background:rgba(255,255,255,.92);color:var(--text-primary)}
.pd-summary{min-width:0;padding-top:5px}.pd-eyebrow{margin:0 0 10px;color:var(--saffron-dark);font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.1em}.pd-summary h1{margin:0;color:var(--text-primary);font:700 clamp(2rem,3.2vw,3.25rem)/1.08 var(--font-display)}.pd-seller-line{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:14px 0;color:var(--text-secondary);font-size:.88rem}.pd-verified{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:999px;background:#e8f4ec;color:#23643c;font-size:.7rem;font-weight:800}.pd-short{margin:18px 0;color:var(--text-secondary);font-size:.98rem;line-height:1.75}.pd-price{display:flex;align-items:baseline;gap:11px;flex-wrap:wrap;margin:21px 0 8px}.pd-price strong{color:var(--text-primary);font-size:2rem}.pd-price del{color:var(--text-muted)}.pd-saving{padding:5px 9px;border-radius:999px;background:#fff0ec;color:var(--saffron-dark);font-size:.72rem;font-weight:800}.pd-tax{margin:0 0 22px;color:var(--text-muted);font-size:.76rem}.pd-divider{height:1px;margin:22px 0;background:var(--border-light)}
.pd-option-label{display:block;margin:0 0 10px;color:var(--text-primary);font-size:.83rem;font-weight:800}.pd-variant-grid{display:flex;gap:9px;flex-wrap:wrap}.pd-variant{padding:10px 14px;border:1px solid var(--border-warm);border-radius:999px;background:#fff;color:var(--text-secondary);font-weight:700}.pd-variant.active{border-color:var(--green-dark);background:var(--green-dark);color:#fff}.pd-variant:disabled{opacity:.45}.pd-stock{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:20px 0;color:var(--green-dark);font-size:.84rem;font-weight:800}.pd-stock span:last-child{color:var(--text-muted);font-weight:600}.pd-purchase{display:grid;grid-template-columns:128px minmax(0,1fr) 48px;gap:10px}.pd-quantity{display:grid;grid-template-columns:38px 1fr 38px;align-items:center;height:52px;border:1px solid var(--border-warm);border-radius:999px;overflow:hidden}.pd-quantity button{height:100%;color:var(--text-primary);font-size:1.1rem}.pd-quantity input{width:100%;border:0;text-align:center;font-weight:800;-moz-appearance:textfield}.pd-quantity input::-webkit-inner-spin-button{display:none}.pd-add{display:flex;align-items:center;justify-content:center;gap:9px;border:0;border-radius:999px;background:var(--green-dark);color:#fff;font-weight:800}.pd-save{display:grid;place-items:center;border:1px solid var(--border-warm);border-radius:50%;background:#fff;color:var(--text-primary)}.pd-buy-now{width:100%;min-height:48px;margin-top:10px;border:1px solid var(--saffron);border-radius:999px;background:#fff;color:var(--saffron-dark);font-weight:800}.pd-purchase button:disabled{cursor:not-allowed;opacity:.5}.pd-feedback:not([hidden]){margin:14px 0 0;padding:12px 14px;border-radius:10px;background:#fff0e8;color:#794026;font-size:.82rem;font-weight:700}.pd-feedback a{text-decoration:underline}
.pd-service-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:22px}.pd-service{display:flex;gap:10px;padding:13px;border:1px solid var(--border-light);border-radius:12px;background:#faf9f6}.pd-service i{color:var(--saffron-dark)}.pd-service strong{display:block;font-size:.78rem}.pd-service span{display:block;color:var(--text-muted);font-size:.68rem}.pd-quick-details{margin-top:20px;border-top:1px solid var(--border-light)}.pd-quick-details details{border-bottom:1px solid var(--border-light)}.pd-quick-details summary{display:flex;align-items:center;justify-content:space-between;padding:15px 0;font-weight:800;cursor:pointer;list-style:none}.pd-quick-details p{padding:0 0 15px;color:var(--text-secondary);font-size:.84rem;line-height:1.65}
.pd-tabs{position:sticky;top:0;z-index:20;display:grid;grid-template-columns:repeat(4,1fr);margin:68px 0 34px;border-bottom:1px solid var(--border-warm);background:#fff}.pd-tabs a{padding:15px 10px;border-bottom:3px solid transparent;color:var(--text-secondary);text-align:center;font-weight:800}.pd-tabs a:hover{border-color:var(--saffron);color:var(--saffron-dark)}.pd-detail-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(320px,.75fr);gap:28px}.pd-panel{padding:28px;border:1px solid var(--border-warm);border-radius:18px;background:#fff}.pd-panel+.pd-panel{margin-top:24px}.pd-kicker{margin:0 0 8px;color:var(--saffron-dark);font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.1em}.pd-panel h2{margin:0 0 15px;font:700 1.55rem var(--font-display)}.pd-copy{color:var(--text-secondary);line-height:1.8;white-space:pre-line}.pd-spec-list{display:grid;grid-template-columns:1fr 1fr;gap:0 24px}.pd-spec-row{display:grid;grid-template-columns:minmax(110px,.65fr) minmax(0,1fr);gap:13px;padding:12px 0;border-bottom:1px solid var(--border-light)}.pd-spec-row dt{color:var(--text-muted);font-size:.78rem}.pd-spec-row dd{margin:0;color:var(--text-primary);font-size:.82rem;font-weight:700;overflow-wrap:anywhere}.pd-variant-table{width:100%;border-collapse:collapse}.pd-variant-table th,.pd-variant-table td{padding:11px 8px;border-bottom:1px solid var(--border-light);font-size:.78rem;text-align:left}.pd-variant-table th{color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em}.pd-seller-card{display:flex;gap:15px;align-items:flex-start}.pd-seller-avatar{display:grid;place-items:center;flex:0 0 54px;height:54px;border-radius:50%;background:#e8f0e9;color:var(--green-dark);font-weight:800}.pd-seller-copy h3{margin:0 0 3px;font-size:1rem}.pd-seller-copy p{margin:8px 0 0;color:var(--text-secondary);font-size:.82rem;line-height:1.65}.pd-tags{display:flex;gap:7px;flex-wrap:wrap}.pd-tag{padding:6px 9px;border-radius:999px;background:#f1f4ef;color:var(--green-dark);font-size:.7rem;font-weight:700}
.pd-related{margin-top:64px}.pd-related-head{display:flex;align-items:end;justify-content:space-between;margin-bottom:22px}.pd-related h2{margin:0;font:700 1.7rem var(--font-display)}.pd-related-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.pd-related-card{overflow:hidden;border:1px solid var(--border-warm);border-radius:15px;background:#fff}.pd-related-card img{width:100%;aspect-ratio:1.15/1;object-fit:contain;padding:10px;background:#f5f3ef}.pd-related-body{padding:13px}.pd-related-body h3{min-height:2.5em;margin:0 0 9px;font-size:.88rem;line-height:1.3}.pd-related-body strong{font-size:.95rem}.pd-lightbox{max-width:min(920px,92vw);padding:0;border:0;border-radius:18px;background:#f7f5f1;box-shadow:0 28px 80px rgba(0,0,0,.25)}.pd-lightbox::backdrop{background:rgba(19,27,22,.72)}.pd-lightbox img{display:block;max-width:90vw;max-height:86vh;object-fit:contain}.pd-lightbox button{position:absolute;right:12px;top:12px;display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:#fff;color:#222}
@media(max-width:1050px){.pd-product-grid{grid-template-columns:minmax(0,1fr) minmax(340px,.9fr);gap:30px}.pd-gallery{grid-template-columns:70px minmax(0,1fr)}.pd-thumb{width:64px;height:70px}.pd-media{min-height:480px}.pd-related-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:820px){.pd-page{padding-top:20px}.pd-product-grid,.pd-detail-grid{grid-template-columns:1fr}.pd-summary{padding-top:0}.pd-gallery{grid-template-columns:1fr}.pd-thumbs{order:2;max-height:none;flex-direction:row;overflow-x:auto}.pd-thumb{flex:0 0 66px}.pd-media{min-height:440px}.pd-tabs{overflow-x:auto;grid-template-columns:repeat(4,minmax(140px,1fr))}.pd-related-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.pd-page>.container{padding-inline:16px}.pd-media{min-height:340px}.pd-main-image{padding:14px}.pd-summary h1{font-size:1.9rem}.pd-purchase{grid-template-columns:112px minmax(0,1fr) 46px}.pd-service-grid,.pd-spec-list{grid-template-columns:1fr}.pd-panel{padding:20px}.pd-related-grid{grid-template-columns:1fr 1fr;gap:12px}.pd-related-body h3{font-size:.78rem}}

/* Guided-details product page. */
.pd-product-grid{grid-template-columns:minmax(0,1.04fr) minmax(410px,.96fr);gap:clamp(30px,4vw,58px)}
.pd-media{min-height:560px;border:1px solid var(--border-light);background:linear-gradient(145deg,#f7f4ee,#f2eee6)}
.pd-summary h1{font-size:clamp(2rem,2.8vw,2.85rem)}
.pd-purchase{grid-template-columns:122px minmax(0,1fr) 48px}
.pd-quantity,.pd-add,.pd-save,.pd-buy-now{border-radius:10px}
.pd-buy-now{border:0;background:var(--saffron);color:#fff}
.pd-craft-facts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;margin-top:22px;border-block:1px solid var(--border-light)}
.pd-craft-fact{display:flex;align-items:center;gap:10px;min-width:0;padding:14px 12px}
.pd-craft-fact+.pd-craft-fact{border-left:1px solid var(--border-light)}
.pd-craft-fact i{flex:0 0 auto;color:var(--saffron-dark);font-size:1rem}
.pd-craft-fact span{display:block;color:var(--text-muted);font-size:.63rem;text-transform:uppercase;letter-spacing:.06em}
.pd-craft-fact strong{display:block;overflow:hidden;color:var(--text-primary);font-size:.72rem;line-height:1.35;text-overflow:ellipsis}
.pd-story-preview{display:grid;grid-template-columns:62px minmax(0,1fr);gap:15px;margin-top:18px;padding:17px;border:1px solid #dfe8dc;border-radius:14px;background:linear-gradient(135deg,#f2f6ed,#fbf8f1)}
.pd-story-avatar{display:grid;place-items:center;width:62px;height:62px;border-radius:12px;background:var(--green-dark);color:#fff;font-weight:800;letter-spacing:.05em}
.pd-story-preview-copy h2{margin:0 0 5px;color:var(--text-primary);font:700 1rem/1.25 var(--font-display)}
.pd-story-preview-copy .pd-kicker{margin-bottom:4px}
.pd-story-preview-copy>p:last-child{display:-webkit-box;overflow:hidden;margin:0;color:var(--text-secondary);font-size:.74rem;line-height:1.55;-webkit-box-orient:vertical;-webkit-line-clamp:3}
.pd-service-grid{margin-top:14px}
.pd-service{padding:10px 11px;background:#fff}
.pd-guided{display:grid;grid-template-columns:250px minmax(0,1fr);margin-top:44px;border-top:1px solid var(--border-warm);border-bottom:1px solid var(--border-warm)}
.pd-guided-nav{display:flex;flex-direction:column;gap:5px;padding:26px 24px 26px 0;border-right:1px solid var(--border-warm)}
.pd-guided-tab{display:grid;grid-template-columns:22px minmax(0,1fr) 14px;align-items:center;gap:9px;width:100%;padding:13px 14px;border:0;border-radius:10px;background:transparent;color:var(--text-secondary);text-align:left;font-size:.82rem;font-weight:700}
.pd-guided-tab>i:first-child{color:var(--text-muted)}
.pd-guided-tab>i:last-child{font-size:.65rem}
.pd-guided-tab.active{background:var(--green-dark);color:#fff}
.pd-guided-tab.active i{color:#fff}
.pd-guided-content{min-width:0;padding:30px 0 32px 34px}
.pd-guided-panel[hidden]{display:none}
.pd-guided-panel h2{margin:0 0 16px;font:700 clamp(1.55rem,2.4vw,2.15rem)/1.2 var(--font-display)}
.pd-guided-panel .pd-copy{max-width:920px;font-size:.92rem}
.pd-highlight-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:25px}
.pd-highlight{padding:15px;border:1px solid var(--border-light);border-radius:12px;background:#faf9f5}
.pd-highlight span{display:block;margin-bottom:5px;color:var(--text-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:.06em}
.pd-highlight strong{display:block;color:var(--text-primary);font-size:.82rem}
.pd-guided-panel .pd-seller-card{max-width:760px;margin-top:24px;padding:18px;border:1px solid var(--border-light);border-radius:14px;background:#faf9f5}
.pd-subheading{margin:28px 0 12px!important;font:700 1.05rem var(--font-display)!important}
.pd-handmade-note{display:flex;gap:12px;max-width:760px;margin-top:24px;padding:16px;border-radius:12px;background:#f2f6ed;color:var(--green-dark)}
.pd-handmade-note i{margin-top:3px}
.pd-handmade-note strong,.pd-handmade-note span{display:block}
.pd-handmade-note span{margin-top:3px;color:var(--text-secondary);font-size:.78rem;line-height:1.5}
.pd-delivery-facts{max-width:800px;margin-top:22px}
.pd-related{margin-top:52px}
@media(max-width:1050px){.pd-product-grid{grid-template-columns:minmax(0,1fr) minmax(360px,.92fr);gap:28px}.pd-craft-facts{grid-template-columns:1fr}.pd-craft-fact+.pd-craft-fact{border-left:0;border-top:1px solid var(--border-light)}.pd-media{min-height:480px}}
@media(max-width:820px){.pd-product-grid{grid-template-columns:1fr}.pd-craft-facts{grid-template-columns:repeat(3,minmax(0,1fr))}.pd-craft-fact+.pd-craft-fact{border-top:0;border-left:1px solid var(--border-light)}.pd-guided{grid-template-columns:1fr}.pd-guided-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));padding:22px 0;border-right:0;border-bottom:1px solid var(--border-warm)}.pd-guided-content{padding:28px 0}.pd-guided-tab:last-child{grid-column:1/-1}}
@media(max-width:520px){.pd-story-preview{grid-template-columns:48px minmax(0,1fr)}.pd-story-avatar{width:48px;height:48px}.pd-craft-facts,.pd-highlight-grid{grid-template-columns:1fr}.pd-craft-fact+.pd-craft-fact{border-left:0;border-top:1px solid var(--border-light)}.pd-guided{margin-top:32px}.pd-guided-nav{grid-template-columns:1fr 1fr;gap:4px}.pd-guided-tab{padding:11px 9px;font-size:.74rem}.pd-guided-content{padding-top:24px}.pd-spec-list{grid-template-columns:1fr}.pd-variant-table{display:block;overflow-x:auto}.pd-related-grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<!-- PRELOADER -->
<div id="bc-preloader" role="status" aria-label="Loading Conscious India">
  <img src="assets/images/symbol.png" alt="Conscious India" class="bc-preloader-symbol" width="90" height="90" aria-hidden="true" />
  <div class="bc-preloader-brand">Conscious India</div>
  <div class="bc-preloader-chakra"></div>
</div>

<?php require $_SERVER['DOCUMENT_ROOT'] . '/conscious/includes/public-header.php'; ?>
<main id="main-content"><section class="pd-page" aria-label="Product detail"><div class="container"><div id="pd-live" class="pd-shell" aria-busy="true"><p id="pd-status" class="pd-loading" role="status">Loading product details…</p></div></div></section></main>

<?php require $_SERVER['DOCUMENT_ROOT'] . '/conscious/includes/public-footer.php'; ?>

<button class="bc-back-top" id="bc-back-top" aria-label="Scroll back to top" title="Back to Top">
  <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/bharatcraft.js?v=20261017-1"></script>
<script src="assets/js/product-detail-live.js?v=20261128-guest-cart1"></script>
</body>
</html>
