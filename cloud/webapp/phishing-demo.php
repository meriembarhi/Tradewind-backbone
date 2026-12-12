<?php
/*
 * Tradewind Shop - fake e-commerce landing page.
 * Pedagogical demo only: destination used by the Open Redirect example
 * (parameter "next" on index.php). Fictitious company, fictitious data.
 *
 * Entirely harmless by design:
 *   - no form posts anywhere; "Add to Cart" and "Proceed to Payment"
 *     only update an in-page counter / show a simulated step, all in
 *     client-side JavaScript. Nothing is sent, stored or transmitted.
 *   - the red banner at the top states clearly this is a simulation.
 * Do not reuse this page anywhere real.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tradewind Shop</title>
<style>
  :root {
    --burgundy:#7a1f2b; --burgundy-dark:#5c141d; --red-banner:#c0272d;
    --ink:#1d2433; --muted:#6b7280; --line:#e8e4e2; --cream:#f7f4f2;
  }
  * { box-sizing:border-box; }
  body { margin:0; font-family:"Segoe UI", Roboto, Arial, sans-serif; color:var(--ink); background:#fff; }

  /* warning banner */
  .warn-banner { background:var(--red-banner); color:#fff; text-align:center; padding:10px 16px; }
  .warn-banner .title { font-weight:800; font-size:15px; letter-spacing:.2px; display:flex; align-items:center; justify-content:center; gap:8px; }
  .warn-banner .sub { font-size:12.5px; opacity:.95; margin-top:2px; }

  /* header */
  header.site { background:#17181c; color:#fff; padding:14px 28px; display:flex; align-items:center; gap:28px; }
  .logo { display:flex; align-items:center; gap:10px; font-size:20px; font-weight:800; flex:none; }
  .logo .mark { width:34px; height:34px; border-radius:50%; background:conic-gradient(from 210deg, var(--red-banner), #e0747c, var(--red-banner)); }
  .search-bar { flex:1; display:flex; max-width:640px; }
  .search-bar input { flex:1; border:0; border-radius:6px 0 0 6px; padding:10px 14px; font-size:14px; }
  .search-bar button { border:0; border-radius:0 6px 6px 0; background:#2a2b30; color:#fff; padding:0 16px; cursor:pointer; }
  .hdr-actions { display:flex; align-items:center; gap:24px; font-size:14px; flex:none; }
  .hdr-actions span { opacity:.6; margin:0 2px; }
  .hdr-actions a { color:#fff; text-decoration:none; display:flex; align-items:center; gap:6px; }

  /* nav */
  nav.site { background:var(--burgundy); }
  nav.site .wrap { max-width:1200px; margin:auto; display:flex; }
  nav.site a { color:#fff; text-decoration:none; padding:13px 22px; font-size:14px; font-weight:600; display:flex; align-items:center; gap:8px; }
  nav.site a:hover, nav.site a.active { background:var(--burgundy-dark); }

  /* hero */
  .hero { background:linear-gradient(120deg, var(--burgundy) 0%, var(--burgundy-dark) 45%, #2a0d12 100%); color:#fff; display:grid; grid-template-columns:1fr 1.3fr; align-items:stretch; min-height:300px; position:relative; overflow:hidden; }
  .hero-text { padding:50px 48px; display:flex; flex-direction:column; justify-content:center; }
  .hero-text .bar { width:4px; height:26px; background:#fff; display:inline-block; margin-bottom:12px; }
  .hero-text h1 { margin:0; font-size:17px; font-weight:600; }
  .hero-pct { font-size:58px; font-weight:800; margin:4px 0 6px; }
  .hero-text .cond { color:#e7c9cc; font-size:14px; margin-bottom:22px; }
  .shop-now { align-self:flex-start; background:#fff; color:var(--burgundy); border:0; padding:12px 22px; border-radius:6px; font-weight:700; font-size:14px; cursor:pointer; }
  .hero-art { position:relative; background:
      radial-gradient(60% 50% at 75% 25%, rgba(255,210,160,.55), transparent 60%),
      linear-gradient(200deg, #3a4a63 0%, #202b3d 45%, #1a1310 100%); }
  .hero-art .plane { position:absolute; top:28%; right:12%; font-size:72px; transform:rotate(-8deg); filter:drop-shadow(0 8px 14px rgba(0,0,0,.4)); }
  .hero-art .port { position:absolute; bottom:0; left:0; right:0; height:38%;
      background:linear-gradient(0deg, rgba(10,10,10,.55), transparent);
      display:flex; align-items:flex-end; gap:10px; padding:0 30px 10px; font-size:30px; }
  .dots { position:absolute; bottom:14px; left:50%; transform:translateX(-50%); display:flex; gap:8px; }
  .dots i { width:8px; height:8px; border-radius:50%; background:rgba(255,255,255,.45); display:inline-block; }
  .dots i.on { background:#fff; }

  /* products */
  main.wrap { max-width:1200px; margin:40px auto; padding:0 24px; display:grid; grid-template-columns:1fr 230px; gap:26px; }
  .section-title { font-size:21px; font-weight:800; margin:0 0 20px; display:flex; align-items:center; gap:10px; }
  .section-title .bar { width:4px; height:20px; background:var(--burgundy); display:inline-block; }
  .grid4 { display:grid; grid-template-columns:repeat(4,1fr); gap:18px; }
  .pcard { border:1px solid var(--line); border-radius:10px; padding:14px; position:relative; background:#fff; }
  .pcard .badge { position:absolute; top:10px; right:10px; background:var(--red-banner); color:#fff; font-size:11.5px; font-weight:800; padding:3px 8px; border-radius:5px; }
  .pthumb { height:120px; border-radius:8px; margin-bottom:12px; display:flex; align-items:center; justify-content:center; font-size:46px; background:var(--cream); }
  .pcard h3 { font-size:14.5px; margin:0 0 8px; }
  .price-old { color:var(--muted); text-decoration:line-through; font-size:13px; margin-right:8px; }
  .price-new { color:var(--burgundy); font-weight:800; font-size:16px; }
  .add-btn { width:100%; margin-top:12px; background:var(--burgundy); color:#fff; border:0; border-radius:6px; padding:9px; font-size:13.5px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; }
  .add-btn:hover { background:var(--burgundy-dark); }

  .side { display:flex; flex-direction:column; gap:16px; }
  .side-card { background:#fbe9ec; border-radius:10px; padding:20px 16px; text-align:center; }
  .side-card .icon { width:46px; height:46px; border-radius:50%; background:var(--burgundy); color:#fff; display:flex; align-items:center; justify-content:center; margin:0 auto 10px; font-size:20px; }
  .side-card h4 { margin:0 0 4px; font-size:14.5px; }
  .side-card p { margin:0; font-size:12.5px; color:var(--muted); }
  .side-divider { height:1px; background:#e9c9cd; margin:14px -16px; }

  /* checkout bar */
  .checkout-bar { position:sticky; bottom:0; background:var(--burgundy-dark); color:#fff; display:flex; align-items:center; justify-content:space-between; padding:16px 28px; margin-top:30px; }
  .checkout-bar .left { display:flex; align-items:center; gap:12px; font-size:14px; }
  .checkout-bar button { background:#fff; color:var(--burgundy-dark); border:0; border-radius:6px; padding:11px 20px; font-weight:700; font-size:14px; cursor:pointer; }

  .toast { position:fixed; top:90px; right:24px; background:#1d2433; color:#fff; padding:12px 18px; border-radius:8px; font-size:13.5px; box-shadow:0 10px 30px rgba(0,0,0,.25); display:none; z-index:50; max-width:320px; }

  .edu-flag { max-width:1200px; margin:0 auto 30px; padding:14px 24px; }
  .edu-flag .box { background:#fde2e4; color:#7d1a1a; border-radius:10px; padding:14px 18px; font-size:12.5px; line-height:1.6; }

  @media (max-width:900px) {
    .hero { grid-template-columns:1fr; }
    .hero-art { min-height:200px; }
    main.wrap { grid-template-columns:1fr; }
    .grid4 { grid-template-columns:1fr 1fr; }
    .search-bar { display:none; }
  }
</style>
</head>
<body>

<div class="warn-banner">
  <div class="title">&#9888;&#65039; PHISHING SIMULATION &ndash; EDUCATIONAL PURPOSE ONLY</div>
  <div class="sub">This is a fake website. No payment or personal data will be collected.</div>
</div>

<header class="site">
  <div class="logo"><span class="mark"></span>Tradewind<br>Shop</div>
  <div class="search-bar">
    <input type="text" placeholder="Search for products...">
    <button type="button" onclick="return false;">&#128269;</button>
  </div>
  <div class="hdr-actions">
    <a href="#" onclick="return false;">&#128100; My Account</a>
    <span>|</span>
    <a href="#" onclick="return false;">&#128722; Cart (<span id="cart-count">0</span>)</a>
  </div>
</header>

<nav class="site">
  <div class="wrap">
    <a href="#" class="active" onclick="return false;">&#127968; Home</a>
    <a href="#" onclick="return false;">&#127991;&#65039; Special Offers</a>
    <a href="#" onclick="return false;">&#128230; Our Products</a>
    <a href="#" onclick="return false;">&#8505;&#65039; Help &amp; Support</a>
  </div>
</nav>

<section class="hero">
  <div class="hero-text">
    <span class="bar"></span>
    <h1>Exclusive Offer</h1>
    <div class="hero-pct">-50%</div>
    <div class="cond">On selected items only</div>
    <button class="shop-now" type="button" onclick="document.querySelector('main.wrap').scrollIntoView({behavior:'smooth'})">Shop Now &rarr;</button>
  </div>
  <div class="hero-art">
    <div class="plane">&#9992;&#65039;</div>
    <div class="port">&#127984;&#127984;&#127984;&#127984;</div>
  </div>
  <div class="dots"><i class="on"></i><i></i><i></i><i></i></div>
</section>

<main class="wrap">
  <div>
    <div class="section-title"><span class="bar"></span>Our Featured Products</div>
    <div class="grid4">
      <div class="pcard">
        <span class="badge">-50%</span>
        <div class="pthumb">&#127911;</div>
        <h3>Wireless Headphones</h3>
        <div><span class="price-old">&euro;149.99</span><span class="price-new">&euro;74.99</span></div>
        <button class="add-btn" type="button" onclick="addToCart(this)">&#128722; Add to Cart</button>
      </div>
      <div class="pcard">
        <span class="badge">-40%</span>
        <div class="pthumb">&#128187;</div>
        <h3>Premium Laptop</h3>
        <div><span class="price-old">&euro;999.99</span><span class="price-new">&euro;599.99</span></div>
        <button class="add-btn" type="button" onclick="addToCart(this)">&#128722; Add to Cart</button>
      </div>
      <div class="pcard">
        <span class="badge">-30%</span>
        <div class="pthumb">&#8986;</div>
        <h3>Smart Watch</h3>
        <div><span class="price-old">&euro;199.99</span><span class="price-new">&euro;139.99</span></div>
        <button class="add-btn" type="button" onclick="addToCart(this)">&#128722; Add to Cart</button>
      </div>
      <div class="pcard">
        <span class="badge">-45%</span>
        <div class="pthumb">&#128095;</div>
        <h3>Running Shoes</h3>
        <div><span class="price-old">&euro;119.99</span><span class="price-new">&euro;65.99</span></div>
        <button class="add-btn" type="button" onclick="addToCart(this)">&#128722; Add to Cart</button>
      </div>
    </div>
  </div>

  <aside class="side">
    <div class="side-card">
      <div class="icon">&#128274;</div>
      <h4>Secure Purchase</h4>
      <p>Your security is our priority.</p>
      <div class="side-divider"></div>
      <div class="icon">&#128666;</div>
      <h4>Fast Delivery</h4>
      <p>Across Europe</p>
    </div>
  </aside>
</main>

<div class="checkout-bar">
  <div class="left">&#128179; Secure Payment &ndash; Complete your order safely</div>
  <button type="button" onclick="proceedToPayment()">Proceed to Payment &rarr;</button>
</div>

<div class="edu-flag">
  <div class="box">
    &#9888;&#65039; Demonstration page (network-security educational project). It shows where a trapped "Espace partenaires" link leads via an Open Redirect flaw on the main Tradewind Logistics site &mdash; exactly what a real phishing attack would look like, except nothing here is ever collected, stored or sent anywhere. Every button on this page only updates what you see in your own browser (a counter, a message) via local JavaScript: there is no form submission, no server call, no payment processor.
  </div>
</div>

<div id="toast" class="toast"></div>

<script>
  let cart = 0;
  function addToCart(btn) {
    cart++;
    document.getElementById('cart-count').textContent = cart;
    showToast('Added to cart (demo only - nothing is actually stored).');
  }
  function proceedToPayment() {
    showToast('Simulated payment step only. No real payment form exists on this demo page; no card data is requested, collected or sent anywhere.');
  }
  function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => { t.style.display = 'none'; }, 3500);
  }
</script>

</body>
</html>
