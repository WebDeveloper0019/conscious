<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#A63D24" />
  <meta name="robots" content="index, follow" />
  <meta name="description" content="Shop handcrafted products from verified Indian artisans and sustainable brands. Filter by category, price, and rating." />
  <meta name="author" content="Conscious India" />
  <meta property="og:title" content="Shop — Conscious India" />
  <meta property="og:description" content="Handcrafted treasures from verified artisans & sustainable brands across India." />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="Conscious India" />
  <title>Shop — Conscious India | Handcrafted &amp; Sustainable Products</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/bharatcraft.css?v=20261114" />
<style>
.bc-breadcrumb-wrap{background:var(--bg-cream);border-bottom:1px solid var(--border-warm);padding:10px 0;}

/* Framo-inspired catalogue structure, adapted to Conscious India. */
.bc-shop-intro{padding:48px 0 34px;background:#fff}.bc-shop-intro .bc-section-label{margin-bottom:14px}.bc-shop-intro h1{margin:0;color:var(--text-primary);font:700 clamp(2.15rem,4vw,3.4rem)/1.08 var(--font-display)}.bc-shop-intro p{max-width:720px;margin:15px 0 0;color:var(--text-secondary);font-size:1rem;line-height:1.75}
.bc-shop-intro>.container,.bc-shop-section>.container{width:calc(100% - 32px);max-width:1760px;padding-right:0;padding-left:0}.bc-shop-section{padding:0 0 72px;background:#fff}.bc-shop-catalog{display:grid;grid-template-columns:240px minmax(0,1fr);align-items:start;gap:36px}.bc-shop-layout{min-width:0}.bc-shop-sortbar{display:grid;grid-template-columns:minmax(180px,1fr) auto;align-items:center;gap:18px;padding:18px 0;border-top:1px solid var(--border-warm);border-bottom:1px solid var(--border-warm)}
.bc-shop-filter-toggle{display:inline-flex;align-items:center;gap:9px;min-height:44px;padding:0 17px;border:1.5px solid var(--green);border-radius:999px;background:#fff;color:var(--green-dark);font-weight:700}.bc-shop-filter-toggle:hover{background:var(--green-pale)}.bc-shop-filter-toggle span{display:grid;place-items:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:var(--green-dark);color:#fff;font-size:.7rem}.bc-shop-result-count{margin:0;color:var(--text-secondary);font-size:.9rem}.bc-shop-result-count strong{color:var(--text-primary)}
.bc-shop-sort-controls{display:flex;align-items:center;justify-content:flex-end;gap:10px}.bc-shop-sort-controls label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}.bc-shop-sort-controls select{min-width:190px;height:44px;padding:0 42px 0 14px;border:1px solid var(--border-warm);border-radius:12px;background:#fff;color:var(--text-primary)}.bc-view-toggle{display:flex;padding:3px;border:1px solid var(--border-warm);border-radius:11px;background:var(--bg-cream)}.bc-view-toggle button{display:grid;place-items:center;width:36px;height:36px;border:0;border-radius:8px;background:transparent;color:var(--text-muted)}.bc-view-toggle button.active{background:var(--green-dark);color:#fff}
.bc-active-filters{display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-height:22px;margin:16px 0 22px}.bc-active-filters:empty{display:none}.bc-filter-chip{display:inline-flex;align-items:center;gap:7px;padding:7px 11px;border:1px solid #dce4dc;border-radius:999px;background:#f5f8f5;color:var(--green-dark);font-size:.78rem;font-weight:600}.bc-filter-chip button{display:grid;place-items:center;width:18px;height:18px;padding:0;border:0;border-radius:50%;background:transparent;color:inherit}.bc-clear-chips{border:0;background:transparent;color:var(--saffron-dark);font-size:.78rem;font-weight:700;text-decoration:underline;text-underline-offset:3px}
.bc-filter-backdrop{position:fixed;inset:0;z-index:1090;background:rgba(18,33,24,.5);opacity:0;visibility:hidden;transition:.22s}.bc-filter-backdrop.open{opacity:1;visibility:visible}.bc-shop-sidebar{position:sticky;top:96px;min-width:0;padding:0 26px 0 0;border-right:1px solid var(--border-warm);background:#fff}.bc-filter-head{display:flex;align-items:center;justify-content:space-between;padding:18px 0;border-top:1px solid var(--border-warm);border-bottom:1px solid var(--border-warm);background:#fff}.bc-filter-head h2{margin:0;font:700 1.05rem var(--font-display)}.bc-filter-close{display:none;place-items:center;width:40px;height:40px;border:1px solid var(--border-warm);border-radius:50%;background:#fff;color:var(--text-primary)}.bc-filter-body{padding:22px 0 0}.bc-live-filter-group{margin-bottom:25px;padding-bottom:23px;border-bottom:1px solid var(--border-light)}.bc-live-filter-group h3,.bc-price-filter h3{margin:0 0 13px;color:var(--text-primary);font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.09em}.bc-live-options{display:flex;max-height:255px;flex-direction:column;gap:10px;overflow:auto;padding-right:5px}.bc-live-options label{display:flex;align-items:center;gap:10px;color:var(--text-secondary);font-size:.88rem;cursor:pointer}.bc-live-options input{width:17px;height:17px;accent-color:var(--green)}.bc-live-options small{margin-left:auto;color:var(--text-muted)}.bc-price-filter{margin-bottom:25px;padding-bottom:23px;border-bottom:1px solid var(--border-light)}.bc-price-inputs{display:grid;grid-template-columns:1fr 1fr;gap:10px}.bc-price-inputs input{width:100%;height:44px;padding:0 10px;border:1px solid var(--border-warm);border-radius:10px;background:var(--bg-cream)}.bc-filter-actions{display:grid;grid-template-columns:1fr;gap:9px;padding:0 0 24px;background:#fff}.bc-category-search{position:relative;margin-bottom:15px}.bc-category-search i{position:absolute;left:12px;top:50%;color:var(--text-muted);transform:translateY(-50%)}.bc-category-search input{width:100%;height:42px;padding:0 12px 0 36px;border:1px solid var(--border-warm);border-radius:999px;background:#fff;color:var(--text-primary);font-size:.82rem}
.bc-shop-product-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}.bc-shop-product-grid:not([data-live-ready])::before{content:"Loading published products…";grid-column:1/-1;padding:42px 0;color:var(--text-muted)}.bc-product-card.bc-live-card{display:flex;min-width:0;flex-direction:column;overflow:hidden;border:1px solid #ebe6de;border-radius:18px;background:#fff;box-shadow:0 7px 24px rgba(30,43,34,.055);transition:transform .22s,box-shadow .22s}.bc-product-card.bc-live-card:hover{transform:translateY(-4px);box-shadow:0 16px 38px rgba(30,43,34,.11)}.bc-live-card .bc-product-img-wrap{position:relative;aspect-ratio:4/4.35;overflow:hidden;background:#f1f1ef}.bc-live-card .bc-product-img-wrap>a,.bc-live-card .bc-product-img-wrap img{display:block;width:100%;height:100%}.bc-live-card .bc-product-img-wrap img{object-fit:cover;transition:transform .35s}.bc-live-card:hover .bc-product-img-wrap img{transform:scale(1.035)}.bc-live-card .bc-product-body{display:flex;flex:1;flex-direction:column;gap:7px;padding:17px}.bc-live-card .bc-product-artisan{margin:0;color:var(--text-muted);font-size:.78rem}.bc-live-card .bc-product-origin{color:var(--text-muted);font-size:.74rem}.bc-live-card .bc-product-title{min-height:2.65em;margin:0;font-size:1rem;line-height:1.35}.bc-live-card .bc-product-title a{color:var(--text-primary);text-decoration:none}.bc-live-card .bc-product-price-row{display:flex;align-items:baseline;gap:8px;margin-top:auto}.bc-live-card .bc-product-price{font-size:1.13rem;font-weight:800}.bc-live-card .bc-product-price-original{font-size:.82rem}.bc-live-card .bc-live-add{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;margin-top:8px;padding:11px 12px;border:0;border-radius:10px;background:var(--saffron);color:#fff;font-size:.84rem;font-weight:800}.bc-live-card .bc-live-add:hover{background:var(--saffron-dark)}.bc-live-card .bc-live-add:disabled{opacity:.65}.bc-live-card .bc-live-save{position:absolute;right:12px;top:12px;z-index:2;display:grid;place-items:center;width:38px;height:38px;border:1px solid #e7e2da;border-radius:50%;background:rgba(255,255,255,.94);color:var(--text-primary)}.bc-live-card .bc-live-category{color:var(--saffron-dark);font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.055em}
.bc-shop-product-grid.list-view{grid-template-columns:1fr}.bc-shop-product-grid.list-view .bc-live-card{display:grid;grid-template-columns:minmax(210px,30%) 1fr}.bc-shop-product-grid.list-view .bc-product-img-wrap{aspect-ratio:4/3}.bc-shop-product-grid.list-view .bc-product-title{min-height:0;font-size:1.15rem}.bc-shop-product-grid.list-view .bc-live-add{width:max-content;min-width:150px}
.bc-shop-empty{grid-column:1/-1;padding:54px 20px;border:1px dashed var(--border-warm);border-radius:16px;text-align:center;color:var(--text-muted)}.bc-shop-pagination{display:flex;align-items:center;justify-content:center;gap:7px;flex-wrap:wrap;margin-top:38px}.bc-shop-pagination button{display:grid;place-items:center;min-width:40px;height:40px;padding:0 12px;border:1px solid var(--border-warm);border-radius:10px;background:#fff;color:var(--text-primary);font-weight:700}.bc-shop-pagination button.active{border-color:var(--green-dark);background:var(--green-dark);color:#fff}.bc-shop-pagination button:disabled{opacity:.42}.bc-shop-toast{position:fixed;right:20px;bottom:22px;z-index:1200;max-width:min(380px,calc(100vw - 40px));padding:13px 16px;border:1px solid var(--border-warm);border-radius:12px;background:#fff;box-shadow:0 12px 30px rgba(20,37,24,.18);color:var(--text-primary)}.bc-shop-toast a{color:var(--saffron-dark);font-weight:700}.bc-shop-demo-note{margin:16px 0;padding:10px 13px;border-radius:10px;background:var(--gold-pale);color:var(--text-secondary);font-size:.8rem}
.bc-discount-badge{position:absolute;left:12px;top:12px;z-index:2;padding:6px 9px;border-radius:999px;background:var(--saffron);color:#fff;font-size:.7rem;font-weight:800}
body.bc-filter-open{overflow:hidden}
.bc-shop-sidebar{max-height:calc(100vh - 116px);overflow:auto;scrollbar-width:thin;scrollbar-color:#d8ddd7 transparent}
.bc-shop-sidebar{overflow-x:hidden;overflow-y:auto}.bc-live-card .bc-product-img-wrap img{padding:10px;object-fit:contain}.bc-live-options label,.bc-product-title,.bc-product-artisan,.bc-product-origin{overflow-wrap:anywhere}

/* Compact marketplace product cards. */
.bc-product-card.bc-live-card{border:1px solid #e8e2d9;border-radius:16px;box-shadow:0 5px 18px rgba(30,43,34,.055)}
.bc-product-card.bc-live-card:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgba(30,43,34,.1)}
.bc-live-card .bc-product-img-wrap{aspect-ratio:1.16/1;background:#f5f3ef}
.bc-live-card .bc-product-img-wrap img{padding:14px}
.bc-live-card .bc-product-body{display:grid;grid-template-columns:minmax(0,1fr) 44px;grid-template-rows:auto auto auto auto 44px;column-gap:10px;row-gap:5px;padding:14px 15px 15px}
.bc-live-card .bc-live-category,.bc-live-card .bc-product-artisan,.bc-live-card .bc-product-title,.bc-live-card .bc-product-origin{grid-column:1/-1}
.bc-live-card .bc-live-category{font-size:.65rem;line-height:1.25}
.bc-live-card .bc-product-artisan{overflow:hidden;margin:0;color:#766f68;font-size:.72rem;line-height:1.35;text-overflow:ellipsis;white-space:nowrap}
.bc-live-card .bc-product-title{display:-webkit-box;min-height:2.55em;margin:2px 0 0;overflow:hidden;font-size:.96rem;line-height:1.28;-webkit-box-orient:vertical;-webkit-line-clamp:2}
.bc-live-card .bc-product-origin{overflow:hidden;color:#817a72;font-size:.68rem;line-height:1.35;text-overflow:ellipsis;white-space:nowrap}
.bc-live-card .bc-product-price-row{grid-column:1;align-self:center;gap:7px;margin:0}
.bc-live-card .bc-product-price{font-size:1.08rem}.bc-live-card .bc-product-price-original{font-size:.72rem}
.bc-live-card .bc-live-add{grid-column:2;align-self:end;width:44px;height:44px;margin:0;padding:0;border-radius:50%;font-size:0;box-shadow:none}
.bc-live-card .bc-live-add i{font-size:.9rem}.bc-live-card .bc-live-add:hover{transform:translateY(-1px)}
.bc-live-card .bc-live-save{right:11px;top:11px;width:36px;height:36px}
.bc-discount-badge{left:11px;top:11px;padding:5px 8px}
.bc-shop-product-grid.list-view .bc-product-body{grid-template-columns:minmax(0,1fr) 44px;padding:16px 18px}.bc-shop-product-grid.list-view .bc-live-add{width:44px;min-width:44px}
@media(max-width:1120px) and (min-width:981px){.bc-shop-catalog{grid-template-columns:220px minmax(0,1fr);gap:26px}.bc-shop-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:980px){.bc-shop-catalog{display:block}.bc-shop-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.bc-shop-sortbar{grid-template-columns:auto 1fr}.bc-shop-sort-controls{grid-column:1/-1;justify-content:space-between}.bc-shop-filter-toggle{display:inline-flex}.bc-shop-sidebar{position:fixed;inset:0 auto 0 0;z-index:1100;width:min(410px,calc(100vw - 28px));padding:0;border-right:0;box-shadow:24px 0 70px rgba(16,31,22,.22);transform:translateX(-104%);transition:transform .26s ease;overflow:auto}.bc-shop-sidebar.open{transform:translateX(0)}.bc-filter-head{position:sticky;top:0;z-index:2;padding:21px 24px}.bc-filter-close{display:grid}.bc-filter-body{padding:24px}.bc-filter-actions{position:sticky;bottom:0;grid-template-columns:1fr 1.4fr;padding:16px 24px;border-top:1px solid var(--border-warm)}}
@media(min-width:981px){.bc-shop-filter-toggle{display:none}.bc-filter-backdrop{display:none}}
@media(max-width:980px){.bc-shop-sidebar{max-height:none}}
@media(max-width:640px){.bc-shop-intro{padding:34px 0 25px}.bc-shop-sortbar{grid-template-columns:1fr auto;gap:12px}.bc-shop-result-count{text-align:right}.bc-shop-sort-controls{display:grid;grid-template-columns:1fr auto;width:100%}.bc-shop-sort-controls select{min-width:0;width:100%}.bc-shop-product-grid{grid-template-columns:1fr;gap:16px}.bc-shop-product-grid.list-view .bc-live-card{grid-template-columns:120px 1fr}.bc-shop-product-grid.list-view .bc-product-img-wrap{height:100%;min-height:180px}.bc-shop-product-grid.list-view .bc-product-body{padding:13px}.bc-shop-product-grid.list-view .bc-live-add{width:100%;min-width:0}.bc-filter-actions{grid-template-columns:1fr}.bc-shop-section{padding-bottom:52px}}
/* Final shop layout: balanced gutters, sticky filters, aligned cards and paging. */
.bc-shop-intro>.container,.bc-shop-section>.container{width:calc(100% - 48px);max-width:1760px;padding-right:0;padding-left:0}
.bc-shop-catalog{grid-template-columns:240px minmax(0,1fr);gap:36px;overflow:visible}
.bc-shop-sortbar{grid-template-columns:minmax(180px,1fr) auto}
.bc-page-size-control{display:flex;align-items:center;gap:8px;color:var(--text-secondary);font-size:.8rem;white-space:nowrap}
.bc-page-size-control select{width:72px;min-width:72px;padding:0 26px 0 10px}
.bc-shop-product-grid{align-items:stretch}
.bc-product-card.bc-live-card{height:100%}
.bc-live-card .bc-product-img-wrap{height:clamp(220px,17vw,280px);aspect-ratio:auto}
.bc-live-card .bc-product-body{min-height:174px;grid-template-rows:16px 18px 2.55em 18px 44px}
.bc-shop-product-grid.list-view .bc-product-img-wrap{height:auto;min-height:220px}
@media(min-width:981px){.bc-shop-filter-column{position:sticky;top:18px;align-self:start;height:max-content;min-width:0}.bc-shop-filter-column .bc-shop-sidebar{position:relative;top:auto;max-height:calc(100vh - 36px)}}
@media(min-width:1600px){.bc-shop-product-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:980px){.bc-shop-filter-column{position:static}.bc-shop-sortbar{grid-template-columns:auto minmax(0,1fr)}}
@media(max-width:640px){.bc-shop-intro>.container,.bc-shop-section>.container{width:calc(100% - 32px)}.bc-shop-sort-controls{grid-template-columns:auto minmax(0,1fr) auto}.bc-page-size-control select{width:64px;min-width:64px}}
/* Match the shared site container at every responsive breakpoint. */
.bc-shop-intro>.container,.bc-shop-section>.container{width:100%;max-width:100%;margin-right:auto;margin-left:auto;padding-right:calc(var(--bs-gutter-x)*.5);padding-left:calc(var(--bs-gutter-x)*.5)}
@media(min-width:576px){.bc-shop-intro>.container,.bc-shop-section>.container{max-width:540px}}
@media(min-width:768px){.bc-shop-intro>.container,.bc-shop-section>.container{max-width:720px}}
@media(min-width:992px){.bc-shop-intro>.container,.bc-shop-section>.container{max-width:960px}}
@media(min-width:1200px){.bc-shop-intro>.container,.bc-shop-section>.container{max-width:1140px}}
@media(min-width:1400px){.bc-shop-intro>.container,.bc-shop-section>.container{max-width:1380px}}
@media(min-width:1600px){.bc-shop-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
.bc-live-card .bc-product-img-wrap{isolation:isolate;background:#f3f0ea}
.bc-live-card .bc-product-img-wrap::before{content:"";position:absolute;inset:-16px;z-index:0;background-image:var(--product-image);background-position:center;background-size:cover;filter:blur(16px);opacity:.16;transform:scale(1.08)}
.bc-live-card .bc-product-img-wrap::after{content:"";position:absolute;inset:0;z-index:0;background:rgba(248,246,242,.7)}
.bc-live-card .bc-product-img-wrap>a{position:relative;z-index:1}
.bc-live-card .bc-product-img-wrap img{padding:12px;object-fit:contain;object-position:center;filter:drop-shadow(0 7px 10px rgba(27,36,28,.08))}
@media(min-width:1200px){.bc-shop-catalog{grid-template-columns:250px minmax(0,1fr);gap:32px}}
.bc-live-card .bc-product-price-row{grid-row:5;align-self:center}
.bc-live-card .bc-live-add{display:grid;grid-column:2;grid-row:5;place-items:center;justify-self:end;align-self:center;width:44px;height:44px;padding:0;line-height:1}
.bc-live-card .bc-live-add i{display:block;width:1em;height:1em;margin:0;line-height:1;text-align:center}
.bc-live-card .bc-live-add .bc-action-label{display:none}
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
<main id="main-content">

<div class="bc-breadcrumb-wrap" style="background:var(--bg-cream);border-bottom:1px solid var(--border-warm);padding:10px 0;">
  <div class="container">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb mb-0" style="font-size:0.8125rem;">
        <li class="breadcrumb-item"><a href="/conscious/">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Shop</li>
      </ol>
    </nav>
  </div>
</div>

<section class="bc-shop-intro" aria-labelledby="shop-heading">
  <div class="container bc-reveal">
    <div class="bc-section-label">Curated Marketplace</div>
    <h1 id="shop-heading">Shop Conscious. Shop India.</h1>
    <p>Discover considered products from approved Indian artisans and brands. Explore the maker, origin and product details before you buy.</p>
  </div>
</section>

<section class="bc-shop-section" aria-label="Shop products">
  <div class="container">
    <div class="bc-shop-catalog">
      <div class="bc-shop-filter-column">
      <aside class="bc-shop-sidebar" id="bc-shop-filters" aria-label="Product filters" aria-hidden="false">
        <div class="bc-filter-head"><h2>Filter products</h2><button class="bc-filter-close" type="button" aria-label="Close filters"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="bc-filter-body">
          <div class="bc-live-filter-group" id="bc-live-categories"><h3>Categories</h3><div class="bc-category-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Find a category" aria-label="Find a category"></div><div class="bc-live-options" data-category-options></div></div>
          <div class="bc-price-filter"><h3>Price range</h3><div class="bc-price-inputs"><input type="number" min="0" inputmode="numeric" placeholder="Min ₹" aria-label="Minimum price"><input type="number" min="0" inputmode="numeric" placeholder="Max ₹" aria-label="Maximum price"></div></div>
          <div class="bc-live-filter-group" id="bc-live-materials" hidden><h3>Material</h3><div class="bc-live-options" data-material-options></div></div>
          <div class="bc-live-filter-group" id="bc-live-origins" hidden><h3>Made in</h3><div class="bc-live-options" data-origin-options></div></div>
          <div class="bc-live-filter-group"><h3>Seller type</h3><div class="bc-live-options"><label><input type="checkbox" value="artisan" data-seller-type> Artisan or maker</label><label><input type="checkbox" value="brand" data-seller-type> Brand or business</label></div></div>
        </div>
        <div class="bc-filter-actions"><button class="bc-btn bc-btn-outline" type="button" data-clear-filters>Clear all</button><button class="bc-btn bc-btn-primary" type="button" data-apply-filters>Apply filters</button></div>
      </aside>
      </div>
      <div class="bc-shop-layout">
      <div class="bc-shop-sortbar">
        <button class="bc-shop-filter-toggle" id="bc-filter-toggle" type="button" aria-controls="bc-shop-filters" aria-expanded="false"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Filters <span id="bc-filter-count" hidden></span></button>
        <p class="bc-shop-result-count">Showing <strong>Loading products…</strong></p>
        <div class="bc-shop-sort-controls">
          <div class="bc-page-size-control"><span>Show</span><select id="bc-shop-page-size" aria-label="Products per page"><option value="6">6</option><option value="9">9</option><option value="12">12</option></select></div>
          <label for="bc-shop-sort">Sort products</label>
          <select id="bc-shop-sort"><option>Featured</option><option>Price: Low to High</option><option>Price: High to Low</option><option>Newest First</option></select>
          <div class="bc-view-toggle" aria-label="Product display">
            <button class="active" type="button" data-shop-view="grid" aria-label="Grid view" aria-pressed="true"><i class="fa-solid fa-border-all"></i></button>
            <button type="button" data-shop-view="list" aria-label="List view" aria-pressed="false"><i class="fa-solid fa-list"></i></button>
          </div>
        </div>
      </div>
      <div class="bc-active-filters" id="bc-active-filters" aria-live="polite"></div>
      <p class="bc-shop-demo-note" id="bc-shop-demo-note" role="status" hidden></p>
      <div class="bc-shop-product-grid" aria-live="polite" aria-busy="true"></div>
      <nav class="bc-shop-pagination" aria-label="Product pages"></nav>
      </div>
    </div>
  </div>
</section>

<div class="bc-filter-backdrop" id="bc-filter-backdrop" aria-hidden="true"></div>

<!-- Trust Strip -->
<section class="bc-trust-strip" aria-label="Shopping trust signals">
  <div class="container">
    <div class="bc-trust-inner">
      <div class="bc-trust-item"><div class="bc-trust-icon saffron"><i class="fa-solid fa-shield-halved"></i></div><div><div class="bc-trust-info-title">Seller transparency</div><div class="bc-trust-info-desc">Local demo items are clearly marked</div></div></div>
      <div class="bc-trust-divider"></div>
      <div class="bc-trust-item"><div class="bc-trust-icon navy"><i class="fa-solid fa-truck-fast"></i></div><div><div class="bc-trust-info-title">Vendor-managed delivery</div><div class="bc-trust-info-desc">Rates shown at checkout</div></div></div>
      <div class="bc-trust-divider"></div>
      <div class="bc-trust-item"><div class="bc-trust-icon green"><i class="fa-solid fa-rotate-left"></i></div><div><div class="bc-trust-info-title">Policy-based returns</div><div class="bc-trust-info-desc">Eligibility shown per order</div></div></div>
      <div class="bc-trust-divider"></div>
      <div class="bc-trust-item"><div class="bc-trust-icon gold"><i class="fa-solid fa-lock"></i></div><div><div class="bc-trust-info-title">Secure Payments</div><div class="bc-trust-info-desc">UPI, Cards, Net Banking</div></div></div>
    </div>
  </div>
</section>

<section class="bc-newsletter-section section-py" aria-labelledby="newsletter-heading">
  <div class="container">
    <div class="bc-newsletter-inner bc-reveal">
      <div class="bc-section-label">Stay Connected</div>
      <h2 class="bc-section-title" id="newsletter-heading">Join the Conscious Community</h2>
      <p class="bc-section-desc">Get curated stories, upcoming events, exclusive offers &amp; sustainability insights delivered to your inbox.</p>
      <form class="bc-newsletter-form" id="bc-newsletter-form" novalidate>
        <input class="bc-newsletter-input" type="email" placeholder="Enter your email address" aria-label="Email address" required />
        <button class="bc-newsletter-submit" type="submit"><i class="fa-solid fa-paper-plane"></i> Subscribe</button>
      </form>
      <div class="bc-newsletter-perks">
        <span class="bc-newsletter-perk"><i class="fa-solid fa-check-circle"></i> No spam, ever</span>
        <span class="bc-newsletter-perk"><i class="fa-solid fa-check-circle"></i> Unsubscribe anytime</span>
        <span class="bc-newsletter-perk"><i class="fa-solid fa-check-circle"></i> 50,000+ conscious subscribers</span>
      </div>
    </div>
  </div>
</section>
</main>

<?php require $_SERVER['DOCUMENT_ROOT'] . '/conscious/includes/public-footer.php'; ?>

<button class="bc-back-top" id="bc-back-top" aria-label="Scroll back to top" title="Back to Top">
  <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/bharatcraft.js?v=20261017-1"></script>
<script src="assets/js/shop-live.js?v=20261128-guest-cart1"></script>
</body>
</html>
