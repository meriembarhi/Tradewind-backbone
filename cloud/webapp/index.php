<?php
/*
 * Tradewind Logistics - public parcel tracking site (VM-CLOUD-WEB, D044)
 * Fictitious company, fictitious data - educational network-security project.
 * DELIBERATELY VULNERABLE, two isolated points only (test T8):
 *   1. SQL injection on parameter "ref"  -> function track_shipments()
 *   2. Reflected XSS on parameter "msg"  -> function unsafe_notice() (harmless alert payload only)
 *   3. Open Redirect on parameter "next" -> function open_redirect_check() (demo link, no external call made)
 * Path Traversal is out of scope. The WAF (ModSecurity + OWASP CRS) is NOT configured yet.
 * Do not reuse this code anywhere real.
 */
$db  = new PDO('sqlite:/var/www/tradewind/data/shipments.db');
// VULNERABLE ON PURPOSE (Open Redirect): "next" goes straight into a Location
// header without checking it stays on this domain. Must run before any HTML
// output (headers not sent yet). Harmless demo target only.
function open_redirect_check(): void {
    if (!empty($_GET['next'])) {
        header('Location: ' . $_GET['next']);
        exit;
    }
}
open_redirect_check();

$ref = $_GET['ref'] ?? '';

// VULNERABLE ON PURPOSE (SQLi, test T8): user input concatenated into the SQL string.
function track_shipments(PDO $db, string $ref): array {
    $sql = "SELECT id, ref, origin, destination, status, eta, weight_kg FROM shipments WHERE ref = '$ref'";
    $res = $db->query($sql);
    return $res ? $res->fetchAll(PDO::FETCH_NUM) : [];
}

// VULNERABLE ON PURPOSE (reflected XSS, test T8): the "msg" parameter is printed without escaping.
function unsafe_notice(): string {
    if (!isset($_GET['msg']) || $_GET['msg'] === '') {
        return '';
    }
    return '<div class="notice" role="status">' . $_GET['msg'] . '</div>';
}

$rows     = [];
$searched = ($ref !== '');
if ($searched) {
    $rows = track_shipments($db, $ref);
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function statusMeta($s) {
    $map = [
        'En préparation' => ['prep',    1],
        'En transit'     => ['transit', 2],
        'Au hub'         => ['hub',     3],
        'Livré'          => ['ok',      4],
    ];
    return $map[$s] ?? ['other', 0];
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tradewind Logistics — Suivi de colis</title>
<style>
  /* Palette: navy / white / orange (+ mist and ink for text and surfaces) */
  :root {
    --navy:#0b1f3a; --navy-2:#13335d; --navy-3:#1d4a80;
    --orange:#f28c28; --orange-2:#ffa94d; --orange-soft:#fff1e3;
    --white:#ffffff; --mist:#f2f5f9; --line:#dfe6ef;
    --ink:#1b2433; --muted:#5b6679;
    --ok:#1e7a4c; --ok-bg:#e3f5ea;
    --radius:16px; --shadow:0 18px 40px rgba(11,31,58,.12);
  }
  *, *::before, *::after { box-sizing:border-box; }
  html { scroll-behavior:smooth; scroll-padding-top:96px; }
  body { margin:0; font-family:"Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; color:var(--ink); background:var(--white); line-height:1.55; font-size:16px; }
  a { color:inherit; }
  img, svg { display:block; max-width:100%; }
  .icon { width:24px; height:24px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; flex:none; }
  :focus-visible { outline:3px solid var(--orange); outline-offset:3px; border-radius:4px; }
  .wrap { max-width:1200px; margin:0 auto; padding:0 24px; }

  /* top strip + header */
  .topstrip { background:#071629; color:#a9bbd0; font-size:13px; }
  .topstrip .wrap { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; padding-top:7px; padding-bottom:7px; }
  header.site { position:sticky; top:0; z-index:60; background:var(--navy); color:var(--white); box-shadow:0 6px 20px rgba(0,0,0,.18); }
  .bar { display:flex; align-items:center; justify-content:space-between; gap:18px; padding-top:14px; padding-bottom:14px; }
  .logo { display:flex; align-items:center; gap:10px; text-decoration:none; font-size:21px; font-weight:800; letter-spacing:-.2px; color:var(--white); }
  .logo-mark { width:34px; height:34px; border-radius:9px; background:var(--orange); color:var(--navy); display:flex; align-items:center; justify-content:center; }
  .logo-mark .icon { width:20px; height:20px; stroke-width:2.2; }
  nav.main { display:flex; align-items:center; gap:24px; }
  nav.main a { color:#c9d5e3; text-decoration:none; font-size:15px; font-weight:500; padding:6px 0; border-bottom:2px solid transparent; transition:color .2s, border-color .2s; }
  nav.main a:hover, nav.main a.active { color:var(--white); border-bottom-color:var(--orange); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; font-weight:700; font-size:15px; padding:11px 20px; text-decoration:none; cursor:pointer; transition:background .2s, transform .2s, color .2s; white-space:nowrap; }
  .btn:hover { transform:translateY(-1px); }
  .btn-orange { background:var(--orange); color:var(--navy); }
  .btn-orange:hover { background:var(--orange-2); }
  .btn-ghost { background:transparent; color:var(--white); box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.45); }
  .btn-ghost:hover { background:rgba(255,255,255,.08); }
  .btn-navy { background:var(--navy); color:var(--white); }
  .btn-navy:hover { background:var(--navy-2); }
  .menu-toggle { display:none; }

  /* hero */
  .hero { position:relative; overflow:hidden; color:var(--white); background:linear-gradient(118deg, var(--navy) 0%, var(--navy-2) 58%, var(--navy-3) 100%); padding:72px 0 150px; }
  .hero-grid { display:grid; grid-template-columns:1.05fr .95fr; gap:48px; align-items:center; position:relative; z-index:1; }
  .hero-copy { animation:fadeUp .7s ease both; }
  .kicker { display:inline-flex; align-items:center; gap:8px; color:var(--orange-2); font-weight:600; font-size:15px; margin:0 0 16px; }
  .hero h1 { margin:0 0 16px; font-size:48px; line-height:1.08; font-weight:800; letter-spacing:-.8px; }
  .hero h1 em { font-style:normal; color:var(--orange); }
  .hero .lead { margin:0 0 30px; max-width:540px; color:#c9d5e3; font-size:18px; }
  .track-form { display:flex; background:var(--white); border-radius:14px; padding:6px; box-shadow:var(--shadow); max-width:560px; }
  .track-form label { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
  .track-form .field { flex:1; display:flex; align-items:center; gap:10px; padding:0 14px; color:var(--muted); min-width:0; }
  .track-form input { flex:1; min-width:0; border:0; outline:none; font-size:16px; color:var(--ink); background:transparent; padding:12px 0; }
  .track-form input::placeholder { color:#8a94a6; }
  .track-form button { flex:none; }
  .track-form:focus-within { box-shadow:0 0 0 3px var(--orange), var(--shadow); }
  .form-hint { margin:12px 0 0; font-size:14px; color:#9fb3cc; }
  .hero-art { animation:fadeUp .9s .15s ease both; }
  .hero-art svg { width:100%; height:auto; }

  /* stats band */
  .stats { position:relative; z-index:2; margin-top:-82px; }
  .stats-grid { background:var(--white); border-radius:var(--radius); box-shadow:var(--shadow); display:grid; grid-template-columns:repeat(4,1fr); overflow:hidden; }
  .stat { padding:26px 22px; display:flex; gap:14px; align-items:center; border-right:1px solid var(--line); }
  .stat:last-child { border-right:0; }
  .stat .icon-box { width:46px; height:46px; border-radius:12px; background:var(--orange-soft); color:var(--orange); display:flex; align-items:center; justify-content:center; flex:none; }
  .stat b { display:block; font-size:24px; color:var(--navy); line-height:1.1; }
  .stat span { font-size:13.5px; color:var(--muted); }

  section.block { padding:76px 0 0; }
  section.block.tight { padding-top:56px; }
  .section-head { max-width:680px; margin:0 0 34px; }
  .section-head h2 { margin:0 0 10px; font-size:34px; line-height:1.15; color:var(--navy); letter-spacing:-.5px; }
  .section-head p { margin:0; color:var(--muted); font-size:17px; }
  .section-head .tag { display:inline-block; color:var(--orange); font-weight:700; font-size:14px; margin-bottom:8px; }

  /* notice (XSS point) */
  .notice { background:var(--orange-soft); border-left:4px solid var(--orange); color:#6b3f00; padding:14px 18px; border-radius:10px; margin:0 0 24px; font-size:15px; }

  /* results */
  .result-card { background:var(--white); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); padding:30px 34px; }
  .result-top { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:8px; }
  .result-top h3 { margin:0 0 4px; font-size:22px; color:var(--navy); }
  .result-top .route { color:var(--muted); font-size:15px; }
  .badge { display:inline-flex; align-items:center; gap:7px; padding:6px 14px; border-radius:999px; font-size:14px; font-weight:700; white-space:nowrap; }
  .badge .icon { width:16px; height:16px; stroke-width:2.2; }
  .ok { background:var(--ok-bg); color:var(--ok); }
  .transit { background:#e4ecfa; color:var(--navy-2); }
  .hub { background:var(--orange-soft); color:#9a4b00; }
  .prep { background:#edf0f4; color:#44506a; }
  .other { background:#fde4e4; color:#8a1d1d; }

  .timeline { list-style:none; margin:34px 0 10px; padding:0; display:grid; grid-template-columns:repeat(4,1fr); position:relative; }
  .timeline::before { content:""; position:absolute; top:22px; left:12.5%; right:12.5%; height:4px; border-radius:2px; background:var(--line); }
  .tl-step { text-align:center; position:relative; padding:0 8px; }
  .tl-dot { width:46px; height:46px; margin:0 auto 12px; border-radius:50%; background:var(--white); border:3px solid var(--line); color:#8a94a6; display:flex; align-items:center; justify-content:center; position:relative; z-index:1; }
  .tl-dot .icon { width:20px; height:20px; }
  .tl-label { font-weight:700; color:#8a94a6; font-size:15px; }
  .tl-sub { font-size:13px; color:#8a94a6; margin-top:2px; }
  .tl-step.done .tl-dot { background:var(--ok); border-color:var(--ok); color:var(--white); }
  .tl-step.done .tl-label { color:var(--navy); }
  .tl-step.current .tl-dot { background:var(--orange); border-color:var(--orange); color:var(--navy); box-shadow:0 0 0 6px rgba(242,140,40,.18); animation:pulse 2s infinite; }
  .tl-step.current .tl-label { color:var(--navy); }
  .tl-step.current .tl-sub, .tl-step.done .tl-sub { color:var(--muted); }

  .detail { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-top:30px; }
  .detail div { background:var(--mist); border-radius:12px; padding:14px 16px; }
  .detail small { display:block; color:var(--muted); font-size:12.5px; margin-bottom:2px; }
  .detail strong { color:var(--navy); font-size:15.5px; }
  .empty { background:var(--mist); border-radius:var(--radius); padding:28px; color:var(--muted); }
  .empty strong { color:var(--navy); }

  /* services */
  .services { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }
  .service { background:var(--white); border:1px solid var(--line); border-radius:var(--radius); padding:26px 24px; transition:transform .25s, box-shadow .25s, border-color .25s; }
  .service:hover { transform:translateY(-4px); box-shadow:var(--shadow); border-color:#c9d6e6; }
  .service .icon-box { width:52px; height:52px; border-radius:14px; background:var(--navy); color:var(--orange); display:flex; align-items:center; justify-content:center; margin-bottom:18px; }
  .service h3 { margin:0 0 8px; font-size:18px; color:var(--navy); }
  .service p { margin:0; color:var(--muted); font-size:15px; }

  /* network */
  .network { display:grid; grid-template-columns:1fr 1.1fr; gap:48px; align-items:center; }
  .network-list { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .branch { display:flex; gap:12px; align-items:flex-start; padding:16px 18px; border-radius:12px; background:var(--mist); }
  .branch .pin { width:34px; height:34px; border-radius:50%; background:var(--navy); color:var(--orange); display:flex; align-items:center; justify-content:center; flex:none; }
  .branch .pin .icon { width:17px; height:17px; }
  .branch b { display:block; color:var(--navy); font-size:15.5px; }
  .branch span { font-size:13.5px; color:var(--muted); }
  .network-art svg { width:100%; height:auto; }

  /* about + values */
  .about { display:grid; grid-template-columns:1.1fr .9fr; gap:52px; align-items:start; }
  .about p { color:var(--muted); font-size:16.5px; margin:0 0 16px; }
  .values { display:grid; gap:14px; }
  .value { display:flex; gap:16px; padding:20px 22px; border-radius:14px; border:1px solid var(--line); }
  .value .icon-box { width:44px; height:44px; border-radius:12px; background:var(--orange-soft); color:var(--orange); display:flex; align-items:center; justify-content:center; flex:none; }
  .value h3 { margin:0 0 4px; font-size:16.5px; color:var(--navy); }
  .value p { margin:0; font-size:14.5px; color:var(--muted); }
  .figures { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-top:44px; }
  .figure { border-top:3px solid var(--orange); padding:14px 0 0; }
  .figure b { display:block; font-size:30px; color:var(--navy); letter-spacing:-.5px; }
  .figure span { font-size:14px; color:var(--muted); }

  /* contact */
  .contact-band { background:var(--navy); color:var(--white); border-radius:22px; padding:48px; display:grid; grid-template-columns:1.1fr .9fr; gap:40px; align-items:center; }
  .contact-band h2 { margin:0 0 10px; font-size:30px; letter-spacing:-.4px; }
  .contact-band p { margin:0 0 24px; color:#c9d5e3; }
  .contact-list { list-style:none; margin:0; padding:0; display:grid; gap:14px; }
  .contact-list li { display:flex; gap:14px; align-items:center; background:rgba(255,255,255,.06); border-radius:12px; padding:14px 16px; }
  .contact-list .icon-box { width:40px; height:40px; border-radius:10px; background:var(--orange); color:var(--navy); display:flex; align-items:center; justify-content:center; flex:none; }
  .contact-list b { display:block; font-size:15px; }
  .contact-list span { font-size:14px; color:#c9d5e3; }
  .contact-list a { color:var(--white); text-decoration:none; border-bottom:1px solid rgba(255,255,255,.3); }

  /* footer */
  footer.site-foot { background:#071629; color:#9fb0c6; margin-top:96px; padding:56px 0 24px; }
  .foot-grid { display:grid; grid-template-columns:1.6fr 1fr 1fr 1fr; gap:34px; }
  footer h4 { color:var(--white); font-size:15px; margin:0 0 14px; }
  footer p, footer li { font-size:14px; line-height:1.9; margin:0; }
  footer ul { list-style:none; padding:0; margin:0; }
  .foot-bottom { margin-top:40px; padding-top:20px; border-top:1px solid rgba(255,255,255,.1); font-size:13px; color:#7d8ea6; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }
  @keyframes pulse { 0%,100% { box-shadow:0 0 0 6px rgba(242,140,40,.18); } 50% { box-shadow:0 0 0 12px rgba(242,140,40,.05); } }

  @media (max-width:1024px) {
    .services { grid-template-columns:repeat(2,1fr); }
    .foot-grid { grid-template-columns:1fr 1fr; }
    .figures { grid-template-columns:repeat(2,1fr); }
    .hero h1 { font-size:42px; }
  }
  @media (max-width:900px) {
    nav.main { display:none; }
    .menu-toggle { display:inline-flex; background:transparent; border:1px solid rgba(255,255,255,.35); color:var(--white); border-radius:10px; padding:8px 12px; font-size:14px; font-weight:600; }
    .hero-grid, .network, .about, .contact-band { grid-template-columns:1fr; }
    .hero { padding-bottom:130px; }
    .hero-art { max-width:520px; }
    .stats-grid { grid-template-columns:1fr 1fr; }
    .stat:nth-child(2) { border-right:0; }
    .stat:nth-child(-n+2) { border-bottom:1px solid var(--line); }
    .contact-band { padding:36px 28px; }
  }
  @media (max-width:640px) {
    .topstrip .wrap span:last-child { display:none; }
    .hero { padding-top:44px; }
    .hero h1 { font-size:33px; }
    .hero .lead { font-size:16.5px; }
    .track-form { flex-direction:column; }
    .track-form .field { padding:0 10px; }
    .track-form button { width:100%; padding:14px; }
    .stats-grid { grid-template-columns:1fr; }
    .stat { border-right:0; border-bottom:1px solid var(--line); }
    .stat:last-child { border-bottom:0; }
    .section-head h2 { font-size:27px; }
    .services, .network-list, .detail, .foot-grid { grid-template-columns:1fr; }
    .result-card { padding:22px 18px; }
    .timeline { grid-template-columns:1fr; gap:0; margin-left:6px; }
    .timeline::before { top:0; bottom:0; left:22px; right:auto; width:4px; height:auto; }
    .tl-step { display:flex; align-items:center; gap:16px; text-align:left; padding:0; padding-bottom:22px; }
    .tl-step:last-child { padding-bottom:0; }
    .tl-dot { margin:0; flex:none; }
    .tl-step > div:last-child { display:block; }
    .contact-band { padding:28px 20px; border-radius:16px; }
    .figures { grid-template-columns:1fr 1fr; }
  }
  @media (prefers-reduced-motion:reduce) {
    *, *::before, *::after { animation:none !important; transition:none !important; scroll-behavior:auto !important; }
  }
</style>
</head>
<body>

<!-- SVG icon set (inline, no external requests) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></symbol>
  <symbol id="i-box" viewBox="0 0 24 24"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M2 6h12v10H2zM14 10h4l3 3.5V16h-7"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></symbol>
  <symbol id="i-hub" viewBox="0 0 24 24"><path d="M3 21V9l9-6 9 6v12"/><path d="M8 21v-6h8v6M7 12h2M15 12h2"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M4 12.5 9.5 18 20 6.5"/></symbol>
  <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
  <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 3.4 8 8 9 4.6-1 8-4.5 8-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>
  <symbol id="i-chat" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/></symbol>
  <symbol id="i-warehouse" viewBox="0 0 24 24"><path d="M3 21V10l9-5 9 5v11"/><path d="M7 21v-6h10v6M7 18h10"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></symbol>
  <symbol id="i-building" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M10 21v-4h4v4"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></symbol>
  <symbol id="i-route" viewBox="0 0 24 24"><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H14a3.5 3.5 0 0 0 0-7h-4a3.5 3.5 0 0 1 0-7h5.5"/></symbol>
</svg>

<div class="topstrip"><div class="wrap">
  <span>Service client : contact@tradewind-demo.local (démo)</span>
  <span>Lundi au samedi, 8h à 19h</span>
</div></div>

<header class="site">
  <div class="wrap bar">
    <a class="logo" href="/" aria-label="Tradewind Logistics, accueil">
      <span class="logo-mark"><svg class="icon" aria-hidden="true"><use href="#i-route"/></svg></span>
      Tradewind<span style="color:var(--orange)">.</span>
    </a>
    <nav class="main" aria-label="Navigation principale">
      <a href="/" class="active">Suivi</a>
      <a href="#services">Services</a>
      <a href="#reseau">Réseau</a>
      <a href="#entreprise">Entreprise</a>
      <a href="#contact">Contact</a>
    </nav>
    <div style="display:flex;gap:10px;align-items:center">
      <a class="btn btn-orange" href="#suivi">Suivre un colis</a>
      <button class="menu-toggle" type="button" onclick="document.querySelector('nav.main').style.display = (document.querySelector('nav.main').style.display === 'flex') ? 'none' : 'flex'; this.blur();" aria-label="Ouvrir le menu">Menu</button>
    </div>
  </div>
</header>

<section class="hero" id="suivi">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="kicker"><svg class="icon" aria-hidden="true"><use href="#i-globe"/></svg> Maroc, Europe et international</p>
      <h1>Où en est votre colis&nbsp;? <em>En temps réel.</em></h1>
      <p class="lead">Suivez chaque envoi de l'entrepôt jusqu'à la porte du destinataire, entre nos agences marocaines et le port de Tanger Med.</p>
      <form class="track-form" method="get" action="/" role="search">
        <label for="ref">Numéro de suivi</label>
        <div class="field">
          <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>
          <input id="ref" name="ref" placeholder="Numéro de suivi, par ex. TW-1002" value="<?= h($ref) ?>" autocomplete="off">
        </div>
        <button class="btn btn-orange" type="submit">Suivre mon colis</button>
      </form>
      <p class="form-hint">Le numéro de suivi figure sur votre bordereau d'expédition (format TW-xxxx).</p>
    </div>
    <div class="hero-art" aria-hidden="true">
      <!-- Illustration: route Europe - Tanger Med - Casablanca (vector, no external image) -->
      <svg viewBox="0 0 560 420" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="sea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#17406f"/><stop offset="1" stop-color="#0d2a4d"/></linearGradient>
        </defs>
        <rect x="0" y="0" width="560" height="420" rx="24" fill="url(#sea)"/>
        <!-- grid lines -->
        <g stroke="#ffffff" stroke-opacity=".06" stroke-width="1">
          <path d="M0 80H560M0 150H560M0 220H560M0 290H560M0 360H560M80 0V420M160 0V420M240 0V420M320 0V420M400 0V420M480 0V420"/>
        </g>
        <!-- landmasses (stylised) -->
        <path d="M0 40 L210 40 L240 70 L200 110 L230 150 L190 190 L120 200 L60 230 L0 220 Z" fill="#1f4f80" opacity=".85"/>
        <path d="M330 0 L560 0 L560 150 L470 160 L430 120 L360 110 L340 60 Z" fill="#1f4f80" opacity=".85"/>
        <path d="M260 250 L380 240 L420 300 L400 380 L330 420 L280 360 Z" fill="#1f4f80" opacity=".6"/>
        <!-- route -->
        <path d="M120 80 C 180 120, 190 170, 150 215 S 90 300, 250 300 S 380 230, 430 160" fill="none" stroke="#f28c28" stroke-width="4" stroke-dasharray="10 9" stroke-linecap="round"/>
        <path d="M120 80 C 180 120, 190 170, 150 215 S 90 300, 250 300 S 380 230, 430 160" fill="none" stroke="#ffa94d" stroke-opacity=".25" stroke-width="16" stroke-linecap="round"/>
        <!-- stops -->
        <circle cx="120" cy="80" r="10" fill="#fff"/><circle cx="120" cy="80" r="5" fill="#0b1f3a"/>
        <circle cx="150" cy="215" r="12" fill="#f28c28"/><circle cx="150" cy="215" r="5" fill="#0b1f3a"/>
        <circle cx="250" cy="300" r="10" fill="#fff"/><circle cx="250" cy="300" r="5" fill="#0b1f3a"/>
        <circle cx="430" cy="160" r="10" fill="#fff"/><circle cx="430" cy="160" r="5" fill="#0b1f3a"/>
        <!-- labels -->
        <g font-family="Segoe UI, Arial, sans-serif" font-size="15" font-weight="700" fill="#ffffff">
          <text x="134" y="76">Valence</text>
          <text x="170" y="222" fill="#ffa94d">Tanger Med</text>
          <text x="264" y="306">Casablanca</text>
          <text x="444" y="164">Paris</text>
        </g>
        <!-- parcel card -->
        <g transform="translate(330 300)">
          <rect width="190" height="92" rx="14" fill="#ffffff"/>
          <rect x="16" y="16" width="40" height="40" rx="10" fill="#f28c28"/>
          <path d="M26 30 l10 -6 l10 6 v12 l-10 6 l-10 -6z" fill="none" stroke="#0b1f3a" stroke-width="2.2" stroke-linejoin="round"/>
          <text x="68" y="34" font-family="Segoe UI, Arial, sans-serif" font-size="13" font-weight="700" fill="#0b1f3a">TW-1002</text>
          <text x="68" y="52" font-family="Segoe UI, Arial, sans-serif" font-size="12" fill="#5b6679">En transit</text>
          <rect x="16" y="68" width="158" height="8" rx="4" fill="#dfe6ef"/>
          <rect x="16" y="68" width="98" height="8" rx="4" fill="#f28c28"/>
        </g>
      </svg>
    </div>
  </div>
</section>

<div class="wrap stats">
  <div class="stats-grid">
    <div class="stat"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-building"/></svg></div><div><b>7</b><span>Agences au Maroc</span></div></div>
    <div class="stat"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg></div><div><b>24 h</b><span>Livraison express</span></div></div>
    <div class="stat"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg></div><div><b>98,4 %</b><span>Colis livrés à temps</span></div></div>
    <div class="stat"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-hub"/></svg></div><div><b>Tanger Med</b><span>Porte d'entrée européenne</span></div></div>
  </div>
</div>

<main>
  <section class="block tight wrap" id="resultats" aria-labelledby="res-title">
    <div class="section-head">
      <span class="tag">Suivi</span>
      <h2 id="res-title">Résultat de votre envoi</h2>
      <p>Chaque étape de la chaîne logistique, du hub de départ jusqu'à la livraison.</p>
    </div>

    <?= unsafe_notice() ?>

    <?php if (!$searched): ?>
      <div class="empty"><strong>Aucun numéro saisi.</strong> Entrez votre numéro de suivi dans le formulaire ci-dessus pour afficher l'état de votre colis.</div>
    <?php elseif (!$rows): ?>
      <div class="empty"><strong>Aucun envoi trouvé pour « <?= h($ref) ?> ».</strong> Vérifiez le numéro de suivi (format TW-xxxx) et réessayez.</div>
    <?php else: ?>
      <?php foreach ($rows as $r):
        [$cls, $step] = statusMeta($r[4]); ?>
      <article class="result-card">
        <div class="result-top">
          <div>
            <h3>Colis <?= h($r[1]) ?></h3>
            <div class="route"><?= h($r[2]) ?> → <?= h($r[3]) ?></div>
          </div>
          <span class="badge <?= $cls ?>"><svg class="icon" aria-hidden="true"><use href="#i-<?= $step===4?'check':($step===3?'hub':($step===2?'truck':($step===1?'box':'clock'))) ?>"/></svg><?= h($r[4]) ?></span>
        </div>

        <ol class="timeline" aria-label="Étapes du colis">
          <li class="tl-step <?= $step>=1?($step==1?'current':'done'):'' ?>"><div class="tl-dot"><svg class="icon" aria-hidden="true"><use href="#i-box"/></svg></div><div><div class="tl-label">Préparation</div><div class="tl-sub">Colis pris en charge</div></div></li>
          <li class="tl-step <?= $step>=2?($step==2?'current':'done'):'' ?>"><div class="tl-dot"><svg class="icon" aria-hidden="true"><use href="#i-truck"/></svg></div><div><div class="tl-label">En transit</div><div class="tl-sub">Sur la route</div></div></li>
          <li class="tl-step <?= $step>=3?($step==3?'current':'done'):'' ?>"><div class="tl-dot"><svg class="icon" aria-hidden="true"><use href="#i-hub"/></svg></div><div><div class="tl-label">Au hub</div><div class="tl-sub">Tri en agence</div></div></li>
          <li class="tl-step <?= $step>=4?($step==4?'current':'done'):'' ?>"><div class="tl-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg></div><div><div class="tl-label">Livré</div><div class="tl-sub">Remis au destinataire</div></div></li>
        </ol>

        <div class="detail">
          <div><small>N° de suivi</small><strong><?= h($r[1]) ?></strong></div>
          <div><small>Origine</small><strong><?= h($r[2]) ?></strong></div>
          <div><small>Destination</small><strong><?= h($r[3]) ?></strong></div>
          <div><small>Livraison prévue</small><strong><?= h($r[5]) ?></strong></div>
        </div>
        <div class="detail" style="margin-top:14px">
          <div><small>Poids</small><strong><?= h($r[6]) ?> kg</strong></div>
          <div><small>Statut</small><strong><?= h($r[4]) ?></strong></div>
        </div>
      </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="block wrap" id="services" aria-labelledby="serv-title">
    <div class="section-head">
      <span class="tag">Services</span>
      <h2 id="serv-title">Une offre logistique complète</h2>
      <p>Particuliers et entreprises : de l'envoi express au stockage et à l'export vers l'Europe.</p>
    </div>
    <div class="services">
      <article class="service"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-truck"/></svg></div><h3>Livraison express</h3><p>Livraison en 24 h entre Casablanca, Rabat, Tanger, Marrakech et Fès.</p></article>
      <article class="service"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-warehouse"/></svg></div><h3>Entreposage</h3><p>Hubs logistiques à Tanger Med et Casablanca, avec surveillance continue.</p></article>
      <article class="service"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-globe"/></svg></div><h3>Import et export</h3><p>Transport via le port de Tanger Med vers l'Espagne, le Portugal, la Belgique et la France.</p></article>
      <article class="service"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg></div><h3>Envois assurés</h3><p>Chaque colis est couvert contre la perte et la casse, avec un suivi à chaque étape.</p></article>
    </div>
  </section>

  <section class="block wrap" id="reseau" aria-labelledby="res2-title">
    <div class="section-head">
      <span class="tag">Réseau</span>
      <h2 id="res2-title">Nos agences et nos hubs</h2>
      <p>Sept agences au Maroc et un hub international à Tanger Med (données fictives).</p>
    </div>
    <div class="network">
      <div class="network-list">
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Casablanca</b><span>Siège social et hub</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Tanger Med</b><span>Hub international</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Rabat</b><span>Agence centrale</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Marrakech</b><span>Agence régionale</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Agadir</b><span>Agence régionale</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Fès</b><span>Agence régionale</span></div></div>
        <div class="branch"><span class="pin"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Oujda</b><span>Agence régionale</span></div></div>
      </div>
      <div class="network-art" aria-hidden="true">
        <svg viewBox="0 0 520 380" xmlns="http://www.w3.org/2000/svg">
          <rect width="520" height="380" rx="22" fill="#f2f5f9"/>
          <path d="M60 60 L300 40 L360 110 L330 200 L380 300 L240 340 L120 300 L90 200 Z" fill="#dfe6ef"/>
          <path d="M120 300 L90 200 L60 130" fill="none" stroke="#13335d" stroke-width="3" stroke-dasharray="7 7" opacity=".35"/>
          <path d="M300 40 L330 200 L240 340" fill="none" stroke="#13335d" stroke-width="3" stroke-dasharray="7 7" opacity=".35"/>
          <g font-family="Segoe UI, Arial, sans-serif" font-size="13" font-weight="700" fill="#0b1f3a">
            <circle cx="150" cy="150" r="7" fill="#0b1f3a"/><text x="162" y="155">Tanger Med</text>
            <circle cx="250" cy="90" r="7" fill="#0b1f3a"/><text x="262" y="95">Rabat</text>
            <circle cx="210" cy="230" r="10" fill="#f28c28"/><text x="226" y="235">Casablanca</text>
            <circle cx="340" cy="160" r="6" fill="#0b1f3a"/><text x="352" y="165">Fès</text>
            <circle cx="170" cy="310" r="6" fill="#0b1f3a"/><text x="182" y="315">Agadir</text>
            <circle cx="290" cy="300" r="6" fill="#0b1f3a"/><text x="302" y="305">Marrakech</text>
            <circle cx="400" cy="90" r="6" fill="#0b1f3a"/><text x="382" y="78">Oujda</text>
          </g>
        </svg>
      </div>
    </div>
  </section>

  <section class="block wrap" id="entreprise" aria-labelledby="ent-title">
    <div class="about">
      <div>
        <span class="tag" style="color:var(--orange);font-weight:700;font-size:14px;display:block;margin-bottom:8px">Entreprise</span>
        <h2 id="ent-title" style="margin:0 0 16px;font-size:34px;line-height:1.15;color:var(--navy);letter-spacing:-.5px">Une entreprise fondée sur la fiabilité et la traçabilité</h2>
        <p>Tradewind Logistics accompagne particuliers et entreprises dans l'acheminement de leurs envois à travers le Maroc et vers l'Europe (entreprise fictive).</p>
        <p>Notre réseau d'agences et nos hubs permettent de suivre chaque colis à chaque étape, de la préparation jusqu'à la remise au destinataire.</p>
        <div class="figures">
          <div class="figure"><b>2014</b><span>Année de création (fictive)</span></div>
          <div class="figure"><b>7</b><span>Agences et points relais</span></div>
          <div class="figure"><b>4</b><span>Pays desservis</span></div>
          <div class="figure"><b>24 h</b><span>Délai express national</span></div>
        </div>
      </div>
      <div class="values">
        <div class="value"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-route"/></svg></div><div><h3>Suivi en temps réel</h3><p>Chaque étape est enregistrée et consultable à tout moment.</p></div></div>
        <div class="value"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg></div><div><h3>Envois sécurisés</h3><p>Entrepôts surveillés et envois assurés contre la perte et la casse.</p></div></div>
        <div class="value"><div class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-chat"/></svg></div><div><h3>Support dédié</h3><p>Une équipe joignable du lundi au samedi pour toute question sur votre envoi.</p></div></div>
      </div>
    </div>
  </section>

  <section class="block wrap" id="contact" aria-labelledby="ct-title">
    <div class="contact-band">
      <div>
        <h2 id="ct-title">Une question sur un envoi&nbsp;?</h2>
        <p>Notre service client vous répond par e-mail ou par téléphone, du lundi au samedi, de 8 h à 19 h.</p>
        <a class="btn btn-orange" href="mailto:contact@tradewind-demo.local">Écrire au service client</a>
      </div>
      <ul class="contact-list">
        <li><span class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg></span><div><b>E-mail</b><a href="mailto:contact@tradewind-demo.local">contact@tradewind-demo.local</a></div></li>
        <li><span class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></span><div><b>Téléphone</b><span>Numéro fictif, non communiqué</span></div></li>
        <li><span class="icon-box"><svg class="icon" aria-hidden="true"><use href="#i-building"/></svg></span><div><b>Siège</b><span>Casablanca, Maroc (adresse fictive)</span></div></li>
      </ul>
    </div>
  </section>
</main>

<footer class="site-foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <h4>Tradewind Logistics</h4>
        <p>Entreprise fictive de transport et de logistique, créée pour un projet pédagogique de sécurité réseau. Toutes les données affichées sont des données de démonstration.</p>
      </div>
      <div>
        <h4>Services</h4>
        <ul><li><a href="#resultats">Suivi de colis</a></li><li><a href="#services">Livraison express</a></li><li><a href="#services">Entreposage</a></li><li><a href="#services">Import et export</a></li></ul>
      </div>
      <div>
        <h4>Entreprise</h4>
        <ul><li><a href="#entreprise">À propos</a></li><li><a href="#reseau">Nos agences</a></li><li><a href="/?next=https://partenaires-tradewind-demo.local/portail">Espace partenaires</a></li></ul>
      </div>
      <div>
        <h4>Contact</h4>
        <ul><li><a href="#contact">contact@tradewind-demo.local</a></li><li>Lundi au samedi, 8 h à 19 h</li></ul>
      </div>
    </div>
    <div class="foot-bottom">© 2026 Tradewind Logistics. Projet pédagogique de sécurité réseau, données fictives.</div>
  </div>
</footer>

</body>
</html>
