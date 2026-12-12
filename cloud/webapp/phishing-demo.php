<?php
/*
 * MARKET - fictitious e-commerce landing page (phishing simulation, educational only).
 * Destination of the Open Redirect demo: index.php?next=/phishing-demo.php
 * Fictitious brand, fictitious data. Not related to Tradewind Logistics.
 *
 * Harmless by design:
 *   - no <form> element, no request to any server, no external resource (fonts, images, scripts);
 *   - "Add to cart", "Spin", the search box and "Continue" only update this page in the visitor's browser;
 *   - nothing is typed into, stored, sent or collected. The red banner states it is a simulation.
 * Do not reuse this page anywhere real.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MARKET — Exclusive offers</title>
<style>
  :root {
    --bordeaux:#6e1a28; --bordeaux-d:#4f111c; --red:#c0272d; --red-d:#9e1d22;
    --ink:#17181c; --ink-2:#2a2c33; --text:#2b2f38; --muted:#6b6f7b;
    --white:#ffffff; --surface:#f5f5f7; --line:#e4e4ea;
    --slate:#2f3b52; --teal:#2f6b63; --gold:#b7791f; --plum:#5b2a5e;
    --radius:12px; --shadow:0 1px 2px rgba(20,20,30,.06), 0 6px 18px rgba(20,20,30,.07);
  }
  *, *::before, *::after { box-sizing:border-box; }
  html { scroll-behavior:smooth; }
  body { margin:0; font-family:"Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; color:var(--text); background:var(--white); font-size:16px; line-height:1.5; }
  a { color:inherit; }
  button, input { font:inherit; }
  :focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
  svg.ill { display:block; width:100%; height:auto; }
  .wrap { max-width:1200px; margin:0 auto; padding:0 24px; }

  /* 1. Warning banner */
  .warn { background:var(--red); color:#fff; text-align:center; padding:11px 16px; }
  .warn strong { display:block; font-size:14px; letter-spacing:.6px; }
  .warn span { display:block; font-size:13px; opacity:.95; margin-top:2px; }

  /* 2. Main header */
  .topbar { background:var(--ink); color:#fff; }
  .topbar .wrap { display:grid; grid-template-columns:auto 1fr auto; align-items:center; gap:28px; padding-top:16px; padding-bottom:16px; }
  .logo { text-decoration:none; color:#fff; display:inline-flex; align-items:center; gap:10px; }
  .logo-word { font-size:26px; font-weight:900; letter-spacing:3px; line-height:1; }
  .logo-word em { font-style:normal; color:var(--red); }
  .logo-tag { display:block; font-size:9.5px; font-weight:600; letter-spacing:2.2px; color:#9aa0ad; margin-top:4px; }
  .search { display:flex; max-width:620px; width:100%; justify-self:center; }
  .search input { flex:1; min-width:0; border:1px solid #3a3d46; border-right:0; border-radius:10px 0 0 10px; padding:11px 16px; background:#24262d; color:#fff; }
  .search input::placeholder { color:#8d93a0; }
  .search button { border:0; border-radius:0 10px 10px 0; background:var(--red); color:#fff; padding:0 20px; font-weight:700; cursor:pointer; display:flex; align-items:center; }
  .search button:hover { background:var(--red-d); }
  .actions { display:flex; align-items:center; gap:22px; font-size:14.5px; }
  .actions a { text-decoration:none; display:inline-flex; align-items:center; gap:7px; color:#fff; padding:6px 0; }
  .actions a:hover { color:#ffd9dc; }
  .count { background:var(--red); color:#fff; border-radius:999px; min-width:22px; height:22px; padding:0 6px; font-size:12px; font-weight:700; display:inline-flex; align-items:center; justify-content:center; }

  /* 3. Navigation */
  nav.cats { background:var(--bordeaux); }
  nav.cats ul { list-style:none; margin:0; padding:0; display:flex; justify-content:center; gap:4px; flex-wrap:wrap; }
  nav.cats a { display:block; color:#fff; text-decoration:none; padding:13px 20px; font-size:14.5px; font-weight:600; letter-spacing:.2px; border-bottom:3px solid transparent; }
  nav.cats a:hover, nav.cats a.active { background:var(--bordeaux-d); border-bottom-color:#fff; }

  /* 4. Promo banner */
  .hero { position:relative; overflow:hidden; background:linear-gradient(105deg, #2a0c12 0%, var(--bordeaux) 48%, #8c2232 100%); color:#fff; }
  .hero .wrap { display:grid; grid-template-columns:1fr 1fr; align-items:center; gap:32px; padding-top:64px; padding-bottom:64px; }
  .eyebrow { display:inline-block; background:var(--red); color:#fff; font-size:13px; font-weight:800; letter-spacing:2px; padding:6px 12px; border-radius:6px; }
  .hero h1 { font-size:58px; line-height:1.02; margin:18px 0 10px; font-weight:900; letter-spacing:-.5px; }
  .hero .pct { font-size:30px; font-weight:800; color:#ffd9dc; margin:0 0 10px; }
  .hero p { margin:0 0 28px; color:#f0d6da; font-size:17px; max-width:440px; }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:14px 26px; font-weight:800; font-size:15px; letter-spacing:.6px; text-decoration:none; cursor:pointer; transition:transform .15s, background .2s; }
  .btn:hover { transform:translateY(-1px); }
  .btn-white { background:#fff; color:var(--bordeaux); }
  .btn-white:hover { background:#fbeef0; }
  .btn-red { background:var(--red); color:#fff; }
  .btn-red:hover { background:var(--red-d); }
  .btn-ghost { background:transparent; color:#fff; box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.55); }
  .btn-ghost:hover { background:rgba(255,255,255,.1); }
  .hero-art svg { width:100%; height:auto; filter:drop-shadow(0 18px 30px rgba(0,0,0,.35)); }

  /* sections */
  section.block { padding:64px 0; }
  .sec-head { text-align:center; margin-bottom:36px; }
  .sec-head h2 { font-size:32px; margin:0 0 8px; color:var(--ink); font-weight:900; letter-spacing:.3px; }
  .sec-head p { margin:0; color:var(--muted); }
  .sec-head .rule { width:56px; height:4px; background:var(--red); border-radius:2px; margin:14px auto 0; }

  /* 5. Spin the wheel */
  .spin { background:var(--surface); }
  .spin-grid { display:grid; grid-template-columns:1fr 1fr; gap:48px; align-items:center; }
  .spin-copy h2 { font-size:38px; line-height:1.08; margin:0 0 12px; color:var(--ink); font-weight:900; letter-spacing:-.2px; }
  .spin-copy h2 em { font-style:normal; color:var(--red); }
  .spin-copy .lead { font-size:18px; color:var(--ink-2); margin:0 0 6px; font-weight:600; }
  .spin-copy .small { color:var(--muted); margin:0 0 26px; }
  .wheel-wrap { position:relative; width:min(420px, 100%); margin:0 auto; }
  .pointer { position:absolute; top:-6px; left:50%; transform:translateX(-50%); z-index:3; width:0; height:0; border-left:18px solid transparent; border-right:18px solid transparent; border-top:34px solid var(--ink); filter:drop-shadow(0 3px 3px rgba(0,0,0,.3)); }
  .wheel { width:100%; height:auto; border-radius:50%; box-shadow:0 0 0 10px #fff, 0 0 0 12px var(--line), 0 24px 40px rgba(20,20,30,.22); transform:rotate(0deg); transition:none; will-change:transform; }
  .wheel-hub { position:absolute; top:50%; left:50%; width:86px; height:86px; transform:translate(-50%,-50%); border-radius:50%; background:#fff; box-shadow:0 0 0 6px var(--ink), 0 6px 14px rgba(0,0,0,.3); display:flex; align-items:center; justify-content:center; font-weight:900; font-size:14px; letter-spacing:1.5px; color:var(--ink); }
  .spin-btn { margin-top:26px; width:100%; max-width:320px; display:block; margin-left:auto; margin-right:auto; }
  .spin-btn[disabled] { opacity:.6; cursor:wait; transform:none; }
  .spin-note { text-align:center; font-size:13px; color:var(--muted); margin-top:12px; }

  /* result dialog */
  .dialog { position:fixed; inset:0; background:rgba(15,16,20,.6); display:none; align-items:center; justify-content:center; padding:20px; z-index:100; }
  .dialog.open { display:flex; animation:fade .25s ease both; }
  .dialog-card { background:#fff; border-radius:18px; padding:38px 34px 30px; max-width:420px; width:100%; text-align:center; box-shadow:0 30px 60px rgba(0,0,0,.35); animation:pop .35s cubic-bezier(.2,.8,.3,1.2) both; }
  .dialog-card .kick { font-size:13px; font-weight:800; letter-spacing:2px; color:var(--red); }
  .dialog-card h3 { margin:6px 0 8px; font-size:32px; font-weight:900; color:var(--ink); }
  .dialog-card h3 { margin-bottom:22px; color:var(--bordeaux); }
  .dialog-card .small { font-size:12.5px; color:var(--muted); margin:16px 0 0; }

  /* 6. Featured products */
  .products-head { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:28px; flex-wrap:wrap; }
  .products-head h2 { font-size:32px; margin:0; color:var(--ink); font-weight:900; letter-spacing:.3px; }
  .products-head .rule { width:56px; height:4px; background:var(--red); border-radius:2px; margin-top:10px; }
  .products-head .note { color:var(--muted); font-size:14px; }
  .grid4 { display:grid; grid-template-columns:repeat(4,1fr); gap:22px; }
  .pcard { background:#fff; border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); overflow:hidden; display:flex; flex-direction:column; transition:transform .2s, box-shadow .2s; }
  .pcard:hover { transform:translateY(-3px); box-shadow:0 2px 4px rgba(20,20,30,.06), 0 14px 28px rgba(20,20,30,.12); }
  .pimg { position:relative; background:#f1f1f4; aspect-ratio:4 / 3; }
  .pimg svg { width:100%; height:100%; display:block; }
  .off { position:absolute; top:12px; left:12px; background:var(--red); color:#fff; font-size:12.5px; font-weight:800; padding:4px 9px; border-radius:6px; letter-spacing:.3px; }
  .pbody { padding:16px 18px 18px; display:flex; flex-direction:column; flex:1; }
  .pbody h3 { font-size:16px; margin:0 0 8px; color:var(--ink); font-weight:700; }
  .prices { display:flex; align-items:baseline; gap:10px; margin-bottom:14px; }
  .price-old { color:#9a9ea9; text-decoration:line-through; font-size:14px; }
  .price-new { color:var(--bordeaux); font-weight:900; font-size:20px; }
  .add { margin-top:auto; width:100%; background:var(--ink); color:#fff; border:0; border-radius:8px; padding:12px; font-weight:800; font-size:13.5px; letter-spacing:.8px; cursor:pointer; transition:background .2s; }
  .add:hover { background:var(--bordeaux); }

  /* 7. Trust panel */
  .trust { background:var(--white); border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
  .trust-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
  .trust-item { display:flex; gap:18px; align-items:center; padding:24px 26px; border:1px solid var(--line); border-radius:var(--radius); background:#fff; }
  .trust-item .ic { width:58px; height:58px; border-radius:14px; flex:none; display:flex; align-items:center; justify-content:center; }
  .trust-item .ic svg { width:30px; height:30px; }
  .trust-item h3 { margin:0 0 4px; font-size:15px; letter-spacing:1.2px; color:var(--ink); font-weight:800; }
  .trust-item p { margin:0; color:var(--muted); font-size:15px; }

  /* 8. Bottom promo */
  .bottom-promo { background:var(--bordeaux); color:#fff; }
  .bottom-promo .wrap { display:flex; align-items:center; justify-content:space-between; gap:24px; padding-top:34px; padding-bottom:34px; flex-wrap:wrap; }
  .bottom-promo h2 { margin:0; font-size:28px; font-weight:900; letter-spacing:.3px; }
  .bottom-promo p { margin:6px 0 0; color:#f0d6da; font-size:15px; }
  .bottom-promo .btn { background:#fff; color:var(--bordeaux); }

  /* footer */
  footer { background:var(--ink); color:#aab0bd; padding:40px 0 28px; font-size:14px; }
  footer .cols { display:grid; grid-template-columns:2fr 1fr 1fr; gap:30px; }
  footer h4 { color:#fff; margin:0 0 12px; font-size:14px; letter-spacing:.6px; }
  footer ul { list-style:none; padding:0; margin:0; }
  footer li { margin:6px 0; }
  .edu { margin-top:30px; padding:16px 18px; border-radius:10px; background:#2a1d20; color:#f3c9cf; font-size:13px; line-height:1.6; border:1px solid #4a2b30; }
  .copy { margin-top:22px; font-size:12.5px; color:#7d8392; }

  /* toast */
  .toast { position:fixed; left:50%; bottom:24px; transform:translateX(-50%) translateY(20px); background:var(--ink); color:#fff; padding:12px 20px; border-radius:10px; font-size:14px; box-shadow:0 12px 30px rgba(0,0,0,.3); opacity:0; pointer-events:none; transition:opacity .25s, transform .25s; z-index:120; max-width:90vw; text-align:center; }
  .toast.show { opacity:1; transform:translateX(-50%) translateY(0); }

  @keyframes fade { from { opacity:0; } to { opacity:1; } }
  @keyframes pop { from { opacity:0; transform:scale(.9); } to { opacity:1; transform:none; } }

  /* responsive */
  @media (max-width:1100px) {
    .grid4 { grid-template-columns:repeat(2,1fr); }
    .hero h1 { font-size:48px; }
  }
  @media (max-width:900px) {
    .topbar .wrap { grid-template-columns:1fr; justify-items:center; gap:14px; }
    .search { justify-self:stretch; }
    .actions { gap:16px; }
    .hero .wrap, .spin-grid { grid-template-columns:minmax(0,1fr); text-align:left; }
    .hero .wrap { padding-top:44px; padding-bottom:44px; }
    .hero-art { max-width:520px; }
    .trust-grid, footer .cols { grid-template-columns:1fr; }
  }
  @media (max-width:640px) {
    .wrap { padding:0 16px; }
    nav.cats a { padding:11px 12px; font-size:13.5px; }
    .hero h1 { font-size:38px; }
    .hero .pct { font-size:24px; }
    .sec-head h2, .products-head h2, .spin-copy h2 { font-size:26px; }
    section.block { padding:44px 0; }
    .grid4 { grid-template-columns:1fr 1fr; gap:14px; }
    .pbody { padding:12px 12px 14px; }
    .pbody h3 { font-size:14px; }
    .price-new { font-size:17px; }
    .add { font-size:12px; padding:10px; }
    .wheel-hub { width:70px; height:70px; font-size:12px; }
    .bottom-promo h2 { font-size:22px; }
  }
  @media (max-width:380px) {
    .grid4 { grid-template-columns:1fr; }
    .actions a span.lbl { display:none; }
  }
  @media (prefers-reduced-motion:reduce) {
    *, *::before, *::after { animation:none !important; transition:none !important; scroll-behavior:auto !important; }
  }
</style>
</head>
<body>

<div class="warn" role="alert">
  <strong>PHISHING SIMULATION — EDUCATIONAL PURPOSE ONLY</strong>
  <span>This is a simulated website. No personal or payment information is collected.</span>
</div>

<header class="topbar">
  <div class="wrap">
    <a class="logo" href="#top" aria-label="MARKET home">
      <div>
        <div class="logo-word">MARKET<em>.</em></div>
        <span class="logo-tag">SHOP SMART · SHIP FAST</span>
      </div>
    </a>
    <form class="search" role="search" onsubmit="filterProducts(event)">
      <input id="q" type="search" placeholder="Search products" aria-label="Search products" autocomplete="off">
      <button type="submit" aria-label="Search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </button>
    </form>
    <div class="actions">
      <a href="#account" onclick="return false;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
        <span class="lbl">My Account</span>
      </a>
      <a href="#cart" onclick="return false;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L21 8H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></svg>
        <span class="lbl">Cart</span>
        <span class="count" id="cart-count" aria-label="Items in cart">0</span>
      </a>
    </div>
  </div>
</header>

<nav class="cats" aria-label="Main">
  <div class="wrap">
    <ul>
      <li><a class="active" href="#top">Home</a></li>
      <li><a href="#categories">Categories</a></li>
      <li><a href="#offers">Special Offers</a></li>
      <li><a href="#new">New Arrivals</a></li>
      <li><a href="#contact">Contact Us</a></li>
    </ul>
  </div>
</nav>

<section class="hero" id="top">
  <div class="wrap">
    <div>
      <span class="eyebrow">EXCLUSIVE OFFER</span>
      <h1>UP TO 50% OFF</h1>
      <p class="pct">Summer clearance on selected items</p>
      <p>Discover our latest deals on electronics, wearables and sportswear.</p>
      <a class="btn btn-white" href="#featured">SHOP NOW</a>
    </div>
    <div class="hero-art" aria-hidden="true">
      <svg viewBox="0 0 560 420" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="bag" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f3f3f6"/><stop offset="1" stop-color="#c9ccd6"/></linearGradient>
          <linearGradient id="box" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff5a5f"/><stop offset="1" stop-color="#c0272d"/></linearGradient>
          <radialGradient id="glow" cx="50%" cy="45%" r="60%"><stop offset="0" stop-color="#ffffff" stop-opacity=".35"/><stop offset="1" stop-color="#ffffff" stop-opacity="0"/></radialGradient>
        </defs>
        <circle cx="280" cy="210" r="200" fill="url(#glow)"/>
        <!-- shopping bag -->
        <path d="M150 150 h230 l18 236 h-266 z" fill="url(#bag)"/>
        <path d="M205 150 v-28 a60 60 0 0 1 120 0 v28" fill="none" stroke="#9aa0b0" stroke-width="12" stroke-linecap="round"/>
        <rect x="150" y="150" width="230" height="10" fill="#ffffff" opacity=".6"/>
        <text x="265" y="268" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="44" font-weight="900" fill="#6e1a28">MARKET</text>
        <!-- gift box -->
        <rect x="360" y="250" width="132" height="110" rx="8" fill="url(#box)"/>
        <rect x="360" y="250" width="132" height="110" rx="8" fill="none" stroke="#ffffff" stroke-opacity=".25"/>
        <rect x="414" y="250" width="24" height="110" fill="#ffffff" opacity=".85"/>
        <path d="M426 250 c-24 -40 -62 -28 -40 -2 M426 250 c24 -40 62 -28 40 -2" fill="none" stroke="#ffffff" stroke-width="10" stroke-linecap="round" opacity=".9"/>
        <!-- discount badge -->
        <g transform="translate(118 96)">
          <circle r="62" fill="#ffffff"/>
          <circle r="54" fill="none" stroke="#c0272d" stroke-width="3" stroke-dasharray="6 6"/>
          <text y="2" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="44" font-weight="900" fill="#c0272d">-50%</text>
          <text y="28" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="13" font-weight="700" fill="#6e1a28" letter-spacing="2">OFF</text>
        </g>
      </svg>
    </div>
  </div>
</section>

<section class="block spin" id="offers" aria-labelledby="spin-title">
  <div class="wrap spin-grid">
    <div class="spin-copy">
      <h2 id="spin-title">SPIN THE WHEEL — <em>WIN A GIFT!</em></h2>
      <p class="lead">Try your luck and discover your exclusive surprise!</p>
      <p class="small">One spin, one surprise! Discover your special reward.</p>
      <p class="small">Fictitious reward, decided locally in your browser. Nothing is sent or stored.</p>
    </div>
    <div>
      <div class="wheel-wrap">
        <div class="pointer" aria-hidden="true"></div>
        <svg id="wheel" class="wheel" viewBox="0 0 400 400" role="img" aria-label="Prize wheel: 10% off, 20% off, 30% off, 50% off, free shipping, free gift"></svg>
        <div class="wheel-hub" aria-hidden="true">MARKET</div>
      </div>
      <button id="spin-btn" class="btn btn-red spin-btn" type="button" onclick="spinWheel()">SPIN NOW</button>
      <p class="spin-note">Spin the wheel as many times as you like.</p>
    </div>
  </div>
</section>

<div class="dialog" id="result" role="dialog" aria-modal="true" aria-labelledby="res-title" onclick="if(event.target===this) closeResult();">
  <div class="dialog-card">
    <div class="kick">CONGRATULATIONS!</div>
    <h3 id="res-title">You won!</h3>
    <button class="btn btn-red" type="button" onclick="closeResult()">CONTINUE SHOPPING</button>
    <p class="small">Simulated reward. Nothing is redeemed and no data is collected.</p>
  </div>
</div>

<section class="block" id="featured" aria-labelledby="feat-title">
  <div class="wrap">
    <div class="products-head" id="new">
      <div>
        <h2 id="feat-title">FEATURED PRODUCTS</h2>
        <div class="rule"></div>
      </div>
      <span class="note">Prices in EUR, simulated.</span>
    </div>
    <div class="grid4" id="products">

      <article class="pcard" data-name="wireless headphones">
        <div class="pimg">
          <span class="off">-50%</span>
          <svg viewBox="0 0 320 240" role="img" aria-label="Wireless over-ear headphones">
            <rect width="320" height="240" fill="#eef0f5"/>
            <ellipse cx="160" cy="214" rx="96" ry="10" fill="#000" opacity=".12"/>
            <path d="M92 150 V112 a68 68 0 0 1 136 0 V150" fill="none" stroke="#2a2c33" stroke-width="14" stroke-linecap="round"/>
            <rect x="72" y="118" width="46" height="72" rx="20" fill="#2a2c33"/>
            <rect x="202" y="118" width="46" height="72" rx="20" fill="#2a2c33"/>
            <rect x="80" y="128" width="30" height="52" rx="14" fill="#c0272d"/>
            <rect x="210" y="128" width="30" height="52" rx="14" fill="#c0272d"/>
          </svg>
        </div>
        <div class="pbody">
          <h3>Wireless Headphones</h3>
          <div class="prices"><span class="price-old">€149.99</span><span class="price-new">€74.99</span></div>
          <button class="add" type="button" onclick="addToCart('Wireless Headphones')">ADD TO CART</button>
        </div>
      </article>

      <article class="pcard" data-name="laptop">
        <div class="pimg">
          <span class="off">-40%</span>
          <svg viewBox="0 0 320 240" role="img" aria-label="Laptop computer">
            <rect width="320" height="240" fill="#eef0f5"/>
            <defs><linearGradient id="scr" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1f3a5f"/><stop offset="1" stop-color="#3b5f8f"/></linearGradient></defs>
            <rect x="72" y="46" width="176" height="122" rx="10" fill="#2a2c33"/>
            <rect x="82" y="56" width="156" height="102" rx="4" fill="url(#scr)"/>
            <rect x="96" y="74" width="60" height="8" rx="4" fill="#ffffff" opacity=".85"/>
            <rect x="96" y="90" width="110" height="6" rx="3" fill="#ffffff" opacity=".45"/>
            <rect x="96" y="104" width="86" height="6" rx="3" fill="#ffffff" opacity=".45"/>
            <rect x="96" y="124" width="44" height="22" rx="4" fill="#c0272d"/>
            <path d="M40 176 h240 l-14 16 a8 8 0 0 1 -7 4 h-198 a8 8 0 0 1 -7 -4 z" fill="#c9ccd6"/>
            <rect x="140" y="176" width="40" height="5" rx="2" fill="#9aa0b0"/>
          </svg>
        </div>
        <div class="pbody">
          <h3>Premium Laptop 14"</h3>
          <div class="prices"><span class="price-old">€999.99</span><span class="price-new">€599.99</span></div>
          <button class="add" type="button" onclick="addToCart('Premium Laptop')">ADD TO CART</button>
        </div>
      </article>

      <article class="pcard" data-name="smart watch">
        <div class="pimg">
          <span class="off">-30%</span>
          <svg viewBox="0 0 320 240" role="img" aria-label="Smart watch">
            <rect width="320" height="240" fill="#eef0f5"/>
            <path d="M118 30 h84 l-8 52 h-68 z" fill="#3b4150"/>
            <path d="M118 210 h84 l-8 -52 h-68 z" fill="#3b4150"/>
            <rect x="110" y="72" width="100" height="96" rx="24" fill="#2a2c33"/>
            <rect x="120" y="82" width="80" height="76" rx="18" fill="#0f1116"/>
            <text x="160" y="118" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="22" font-weight="800" fill="#ffffff">10:09</text>
            <path d="M136 132 h48" stroke="#c0272d" stroke-width="5" stroke-linecap="round"/>
            <circle cx="222" cy="108" r="4" fill="#c9ccd6"/>
          </svg>
        </div>
        <div class="pbody">
          <h3>Smart Watch Sport</h3>
          <div class="prices"><span class="price-old">€199.99</span><span class="price-new">€139.99</span></div>
          <button class="add" type="button" onclick="addToCart('Smart Watch')">ADD TO CART</button>
        </div>
      </article>

      <article class="pcard" data-name="running shoes">
        <div class="pimg">
          <span class="off">-45%</span>
          <svg viewBox="0 0 320 240" role="img" aria-label="Running shoes">
            <rect width="320" height="240" fill="#eef0f5"/>
            <ellipse cx="160" cy="184" rx="118" ry="9" fill="#000" opacity=".12"/>
            <path d="M52 150 c18 -34 56 -46 92 -40 l58 10 c26 4 38 20 40 40 v12 h-186 z" fill="#c0272d"/>
            <path d="M52 162 h186 v14 a8 8 0 0 1 -8 8 h-170 a8 8 0 0 1 -8 -8 z" fill="#f5f5f7"/>
            <path d="M52 162 h186 v4 h-186 z" fill="#9e1d22"/>
            <path d="M130 118 l22 -2 M146 132 l22 -2 M162 146 l22 -2" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
            <path d="M86 120 c24 -14 60 -16 96 -6" fill="none" stroke="#6e1a28" stroke-width="4" stroke-linecap="round" opacity=".5"/>
          </svg>
        </div>
        <div class="pbody">
          <h3>Running Shoes Pro</h3>
          <div class="prices"><span class="price-old">€119.99</span><span class="price-new">€65.99</span></div>
          <button class="add" type="button" onclick="addToCart('Running Shoes')">ADD TO CART</button>
        </div>
      </article>

    </div>
    <p id="no-results" class="note" style="display:none;text-align:center;color:var(--muted);margin:24px 0 0">No product matches your search.</p>
  </div>
</section>

<section class="trust" id="categories" aria-label="Our promises">
  <div class="wrap trust-grid">
    <div class="trust-item">
      <div class="ic" style="background:#e6efee;color:#2f6b63;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
      </div>
      <div>
        <h3>SECURE PURCHASE</h3>
        <p>Enjoy a simple and convenient shopping experience.</p>
      </div>
    </div>
    <div class="trust-item">
      <div class="ic" style="background:#f1e7ef;color:#5b2a5e;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6h12v10H2z"/><path d="M14 10h4l3 3.5V16h-7"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>
      </div>
      <div>
        <h3>FAST DELIVERY</h3>
        <p>Discover our delivery offers.</p>
      </div>
    </div>
  </div>
</section>

<section class="bottom-promo" id="contact" aria-label="Special offer">
  <div class="wrap">
    <div>
      <h2>YOUR SPECIAL OFFER IS WAITING!</h2>
      <p>Your selection is saved in this simulation only. Nothing is charged.</p>
    </div>
    <button class="btn" type="button" onclick="continueShopping()">CONTINUE</button>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="cols">
      <div>
        <h4>MARKET</h4>
        <p style="margin:0">Fictitious online shop created for a network-security teaching project. All products, prices and offers are simulated.</p>
      </div>
      <div>
        <h4>Shop</h4>
        <ul><li>Categories</li><li>Special Offers</li><li>New Arrivals</li></ul>
      </div>
      <div>
        <h4>Help</h4>
        <ul><li>Contact Us</li><li>Delivery</li><li>Returns</li></ul>
      </div>
    </div>
    <div class="edu">
      <strong>Demonstration page.</strong> This page is reached through an Open Redirect flaw on the Tradewind Logistics site (parameter <code>next</code>), which is the kind of link a real phishing attack would use. Nothing typed or clicked here is collected, stored or sent to any server: every button only changes what you see in your own browser, through local JavaScript.
    </div>
    <div class="copy">© 2026 MARKET (fictitious). Educational use only.</div>
  </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function () {
  // ---------- Toast ----------
  var toastEl = document.getElementById('toast');
  var toastTimer;
  function toast(msg) {
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 3200);
  }

  // ---------- Cart (local counter only) ----------
  var cart = 0;
  window.addToCart = function (name) {
    cart++;
    document.getElementById('cart-count').textContent = cart;
    toast(name + ' added to cart (simulation: nothing is stored).');
  };
  window.continueShopping = function () {
    toast('Simulated step only. No payment form exists on this page; no card or personal data is requested.');
  };

  // ---------- Search (filters the product cards on this page) ----------
  window.filterProducts = function (e) {
    e.preventDefault();
    var q = document.getElementById('q').value.trim().toLowerCase();
    var cards = document.querySelectorAll('#products .pcard');
    var shown = 0;
    cards.forEach(function (c) {
      var match = !q || c.getAttribute('data-name').indexOf(q) !== -1;
      c.style.display = match ? '' : 'none';
      if (match) shown++;
    });
    document.getElementById('no-results').style.display = shown ? 'none' : 'block';
    document.getElementById('featured').scrollIntoView({ behavior: 'smooth' });
  };

  // ---------- Spin the wheel (SVG, local random only) ----------
  var REWARDS = [
    { label: '10% OFF',       prize: 'You won 10% OFF!' },
    { label: '20% OFF',       prize: 'You won 20% OFF!' },
    { label: '30% OFF',       prize: 'You won 30% OFF!' },
    { label: '50% OFF',       prize: 'You won 50% OFF!' },
    { label: 'FREE SHIPPING', prize: 'You won FREE SHIPPING!' },
    { label: 'FREE GIFT',     prize: 'You won a FREE GIFT!' }
  ];
  var COLORS = ['#6e1a28', '#c0272d', '#2f3b52', '#b7791f', '#2f6b63', '#5b2a5e'];
  var SEG = 360 / REWARDS.length;
  var NS = 'http://www.w3.org/2000/svg';
  var wheel = document.getElementById('wheel');
  var btn = document.getElementById('spin-btn');
  var angle = 0;          // cumulative rotation in degrees
  var spinning = false;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function el(name, attrs, parent) {
    var n = document.createElementNS(NS, name);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(n);
    return n;
  }
  function pt(r, deg) { // deg measured clockwise from the top
    var a = (deg - 90) * Math.PI / 180;
    return [200 + r * Math.cos(a), 200 + r * Math.sin(a)];
  }
  function buildWheel() {
    el('circle', { cx: 200, cy: 200, r: 198, fill: '#17181c' }, wheel);
    REWARDS.forEach(function (rw, i) {
      var a0 = i * SEG - SEG / 2, a1 = i * SEG + SEG / 2;
      var p0 = pt(190, a0), p1 = pt(190, a1);
      var large = SEG > 180 ? 1 : 0;
      el('path', {
        d: 'M200 200 L' + p0[0] + ' ' + p0[1] + ' A190 190 0 ' + large + ' 1 ' + p1[0] + ' ' + p1[1] + ' Z',
        fill: COLORS[i], stroke: '#ffffff', 'stroke-width': 2
      }, wheel);
      var g = el('g', { transform: 'rotate(' + (i * SEG) + ' 200 200)' }, wheel);
      el('text', {
        x: 200, y: 62, 'text-anchor': 'middle', fill: '#ffffff',
        'font-family': 'Segoe UI, Arial, sans-serif', 'font-weight': '800',
        'font-size': rw.label.length > 9 ? '16' : '21', 'letter-spacing': '0.5'
      }, g).textContent = rw.label;
    });
    el('circle', { cx: 200, cy: 200, r: 26, fill: '#ffffff' }, wheel);
  }
  buildWheel();

  window.spinWheel = function () {
    if (spinning) return;
    spinning = true;
    btn.disabled = true;
    var k = Math.floor(Math.random() * REWARDS.length);
    var current = angle % 360;
    // segment k's centre must end at the top pointer (0 degrees)
    var delta = ((360 - k * SEG) - current + 360) % 360;
    var turns = reduce ? 1 : 5 + Math.floor(Math.random() * 2); // several full rotations
    angle = angle + turns * 360 + delta;
    var dur = reduce ? 0.6 : 5.2;
    wheel.style.transition = 'transform ' + dur + 's cubic-bezier(.17,.67,.2,1)';
    wheel.style.transform = 'rotate(' + angle + 'deg)';
    setTimeout(function () { showResult(k); }, dur * 1000 + 120);
  };

  function showResult(k) {
    document.getElementById('res-title').textContent = REWARDS[k].prize;
    document.getElementById('result').classList.add('open');
    document.querySelector('#result .btn').focus();
  }
  window.closeResult = function () {
    document.getElementById('result').classList.remove('open');
    btn.disabled = false;
    spinning = false;
    btn.focus();
  };
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && document.getElementById('result').classList.contains('open')) closeResult();
  });
})();
</script>

</body>
</html>
