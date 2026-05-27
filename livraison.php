<?php
// ============================================
//  livraison.php — Suivi de livraison en cours
// ============================================
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    header('Location: login.html');
    exit;
}

$phone   = htmlspecialchars($_SESSION['user_phone'] ?? '');
$initial = strtoupper(substr(preg_replace('/\D/', '', $phone), -1)) ?: 'L';

// Récupère les infos de la commande acceptée depuis GET
$id          = htmlspecialchars($_GET['id']          ?? 'CMD-???');
$client      = htmlspecialchars($_GET['client']      ?? 'Client inconnu');
$type        = htmlspecialchars($_GET['type']        ?? 'Standard');
$de          = htmlspecialchars($_GET['de']          ?? '—');
$vers        = htmlspecialchars($_GET['vers']        ?? '—');
$ville       = htmlspecialchars($_GET['ville']       ?? $vers);

$typeClass   = strtolower($type) === 'express' ? 'type-express' : 'type-standard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GoDash — Livraison <?= $id ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --green:        #2ECC71;
      --green-dark:   #27AE60;
      --green-light:  rgba(46,204,113,.12);
      --orange:       #F97316;
      --orange-dark:  #EA6C0A;
      --orange-light: rgba(249,115,22,.12);
      --red:          #EF4444;
      --red-dark:     #DC2626;
      --red-light:    rgba(239,68,68,.12);
      --navy:         #1B2A4A;
      --gray-bg:      #F4F7F9;
      --gray-border:  #E0E7EF;
      --gray-text:    #8A9BB0;
      --white:        #FFFFFF;
      --sidebar-w:    240px;
    }

    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--gray-bg);
      color: var(--navy);
      min-height: 100vh;
      display: flex;
    }

    /* ══ SIDEBAR ══ */
    .sidebar {
      width: var(--sidebar-w);
      background: var(--navy);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      position: fixed;
      top: 0; left: 0; bottom: 0;
      z-index: 100;
      transition: transform .3s ease;
    }

    .sidebar-brand {
      padding: 28px 24px 24px;
      display: flex; align-items: center; gap: 10px;
      border-bottom: 1px solid rgba(255,255,255,.08);
    }

    .logo-box {
      width: 38px; height: 38px;
      background: var(--green); border-radius: 10px;
      display: grid; place-items: center; flex-shrink: 0;
      box-shadow: 0 0 16px rgba(46,204,113,.35);
    }
    .logo-box svg { width: 20px; height: 20px; }

    .brand-name {
      font-family: 'Nunito', sans-serif;
      font-size: 1.25rem; font-weight: 900; color: var(--white);
    }

    .sidebar-nav {
      flex: 1; padding: 20px 12px;
      display: flex; flex-direction: column; gap: 4px;
    }

    .nav-item {
      display: flex; align-items: center; gap: 12px;
      padding: 11px 14px; border-radius: 12px;
      text-decoration: none;
      color: rgba(255,255,255,.55);
      font-size: .9rem; font-weight: 500;
      transition: background .2s, color .2s;
      border: none; background: none; width: 100%; text-align: left; cursor: pointer;
    }
    .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
    .nav-item:hover { background: rgba(255,255,255,.07); color: var(--white); }
    .nav-item.active {
      background: var(--orange); color: var(--white);
      box-shadow: 0 4px 16px rgba(249,115,22,.4);
    }

    .sidebar-footer {
      padding: 16px 12px 24px;
      border-top: 1px solid rgba(255,255,255,.08);
    }

    /* ══ MAIN ══ */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

    /* Topbar */
    .topbar {
      background: var(--white);
      border-bottom: 1px solid var(--gray-border);
      padding: 0 36px; height: 68px;
      display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 50;
    }

    .topbar-left { display: flex; align-items: center; gap: 14px; }
    .topbar-left h2 { font-family: 'Nunito',sans-serif; font-size: 1.1rem; font-weight: 800; }
    .topbar-left p  { font-size: .78rem; color: var(--gray-text); }

    .back-btn {
      display: flex; align-items: center; gap: 8px;
      background: var(--gray-bg);
      border: 1px solid var(--gray-border);
      border-radius: 10px;
      padding: 8px 14px;
      font-size: .85rem; font-weight: 600; color: var(--navy);
      text-decoration: none; cursor: pointer;
      transition: background .2s, border-color .2s;
    }
    .back-btn:hover { background: var(--gray-border); }
    .back-btn svg { width: 16px; height: 16px; }

    .topbar-right { display: flex; align-items: center; gap: 14px; }

    .hamburger {
      display: none; background: none; border: none;
      cursor: pointer; padding: 4px; color: var(--navy);
    }
    .hamburger svg { width: 24px; height: 24px; }

    .avatar {
      width: 40px; height: 40px; border-radius: 50%;
      background: var(--green); color: var(--white);
      font-family: 'Nunito',sans-serif; font-weight: 800; font-size: 1rem;
      display: grid; place-items: center; cursor: pointer; flex-shrink: 0;
    }

    /* ══ PAGE BODY ══ */
    .page-body { padding: 24px 28px; display: flex; flex-direction: column; gap: 18px; }

    .page-header {
      display: flex; align-items: center; justify-content: space-between;
    }
    .page-header h1 {
      font-family: 'Nunito', sans-serif;
      font-size: 1.35rem; font-weight: 900;
      display: flex; align-items: center; gap: 10px;
    }
    .live-dot {
      width: 10px; height: 10px; border-radius: 50%; background: var(--green);
      box-shadow: 0 0 0 3px rgba(46,204,113,.25);
      animation: pulse 1.8s ease-in-out infinite;
    }
    @keyframes pulse {
      0%,100% { box-shadow: 0 0 0 3px rgba(46,204,113,.25); }
      50%      { box-shadow: 0 0 0 8px rgba(46,204,113,.08); }
    }

    /* ══ LAYOUT 2 COLONNES ══ */
    .livraison-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.6fr) 300px;
      gap: 18px;
      align-items: start;
    }

    /* ══ PROGRESSION ══ */
    /* fix */
    .progression-card {
      background: var(--white);
      border: 1px solid var(--gray-border);
      border-radius: 20px;
      padding: 24px 28px;
      display: flex; flex-direction: column; gap: 0;
    }

    .progression-title {
      font-family: 'Nunito', sans-serif;
      font-size: 1.1rem; font-weight: 800;
      margin-bottom: 24px;
      display: flex; align-items: center; gap: 10px;
    }
    .progression-title svg { width: 20px; height: 20px; color: var(--orange); }

    /* Timeline steps */
    .steps { display: flex; flex-direction: column; position: relative; }

    .step {
      display: flex; gap: 20px;
      position: relative;
    }

    /* Vertical line connecting steps */
    .step:not(:last-child) .step-line {
      position: absolute;
      left: 21px;
      top: 44px;
      width: 2px;
      bottom: 0;
      background: var(--gray-border);
      transition: background .4s;
    }
    .step.done .step-line,
    .step.active .step-line {
      background: linear-gradient(to bottom, var(--green) 0%, var(--gray-border) 100%);
    }
    .step.done .step-line { background: var(--green); }

    .step-indicator {
      display: flex; flex-direction: column; align-items: center;
      flex-shrink: 0; position: relative; z-index: 1;
    }

    .step-circle {
      width: 44px; height: 44px; border-radius: 50%;
      display: grid; place-items: center; flex-shrink: 0;
      font-family: 'Nunito', sans-serif; font-size: .95rem; font-weight: 800;
      transition: all .3s;
    }
    .step.pending .step-circle {
      background: var(--gray-bg);
      border: 2px solid var(--gray-border);
      color: var(--gray-text);
    }
    .step.active .step-circle {
      background: var(--navy);
      border: 2px solid var(--navy);
      color: var(--white);
      box-shadow: 0 4px 16px rgba(27,42,74,.25);
    }
    .step.done .step-circle {
      background: var(--green);
      border: 2px solid var(--green);
      color: var(--white);
      box-shadow: 0 4px 16px rgba(46,204,113,.35);
    }
    .step-circle svg { width: 18px; height: 18px; }

    .step-content {
      flex: 1;
      padding-bottom: 28px;
    }
    .step:last-child .step-content { padding-bottom: 0; }

    .step-head {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 6px;
    }
    .step-label {
      font-family: 'Nunito', sans-serif; font-size: 1rem; font-weight: 800;
    }
    .step.pending .step-label { color: var(--gray-text); }
    .step.active  .step-label { color: var(--navy); }
    .step.done    .step-label { color: var(--green-dark); }

    .step-badge {
      font-size: .72rem; font-weight: 700;
      padding: 3px 10px; border-radius: 20px;
    }
    .badge-active  { background: rgba(27,42,74,.1); color: var(--navy); }
    .badge-done    { background: var(--green-light); color: var(--green-dark); }
    .badge-pending { background: var(--gray-bg); color: var(--gray-text); border: 1px solid var(--gray-border); }

    .step-sub {
      font-size: .85rem; color: var(--gray-text); margin-bottom: 16px;
    }

    /* Maps button */
    .btn-maps {
      display: inline-flex; align-items: center; gap: 8px;
      border: 1.5px solid var(--gray-border);
      background: var(--white); color: var(--navy);
      padding: 10px 20px; border-radius: 10px;
      font-size: .85rem; font-weight: 600; cursor: pointer;
      text-decoration: none;
      transition: border-color .2s, box-shadow .2s;
      margin-bottom: 14px;
    }
    .btn-maps:hover { border-color: var(--navy); box-shadow: 0 2px 8px rgba(27,42,74,.12); }
    .btn-maps svg { width: 16px; height: 16px; color: var(--orange); }

    /* Confirm slider */
    .slider-wrap {
      background: var(--navy);
      border-radius: 14px;
      padding: 5px 5px 5px 8px;
      display: flex; align-items: center; gap: 12px;
      max-width: 560px;
      cursor: pointer; user-select: none;
      position: relative; overflow: hidden;
      transition: background .3s;
    }
    .slider-wrap.confirmed { background: var(--green); }

    .slider-thumb {
      width: 44px; height: 44px; border-radius: 10px;
      background: var(--white);
      display: grid; place-items: center; flex-shrink: 0;
      transition: transform .3s, background .3s;
      position: relative; z-index: 2;
    }
    .slider-thumb svg { width: 20px; height: 20px; color: var(--navy); transition: color .3s; }
    .slider-wrap.confirmed .slider-thumb svg { color: var(--green); }

    .slider-text {
      font-family: 'Nunito', sans-serif;
      font-size: .9rem; font-weight: 800; color: var(--white);
      position: relative; z-index: 2;
    }

    /* Progress fill */
    .slider-fill {
      position: absolute; left: 0; top: 0; bottom: 0;
      background: rgba(255,255,255,.08);
      border-radius: 14px;
      width: 0%; transition: width .4s;
    }

    /* ══ INFO CARD (droite) ══ */
    .info-column { display: flex; flex-direction: column; gap: 16px; }

    .info-card {
      background: var(--white);
      border: 1px solid var(--gray-border);
      border-radius: 20px;
      padding: 20px;
      display: flex; flex-direction: column; gap: 20px;
    }

    .info-card-title {
      font-family: 'Nunito', sans-serif; font-size: .95rem; font-weight: 800;
      display: flex; align-items: center; gap: 8px; color: var(--navy);
    }
    .info-card-title svg { width: 17px; height: 17px; color: var(--orange); }

    .colis-id-row {
      display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    }
    .colis-id {
      font-family: 'Nunito', sans-serif; font-size: 1.4rem; font-weight: 900;
      color: var(--orange);
    }
    .type-pill {
      font-size: .72rem; font-weight: 700;
      padding: 3px 10px; border-radius: 8px;
    }
    .pill-express  { background: rgba(239,68,68,.1); color: var(--red-dark); }
    .pill-standard { background: var(--green-light); color: var(--green-dark); }

    .info-divider { border: none; border-top: 1px solid var(--gray-border); }

    .info-row {
      display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
    }
    .info-key { font-size: .82rem; color: var(--gray-text); }
    .info-val { font-size: .88rem; font-weight: 600; color: var(--navy); text-align: right; }

    .route-visual {
      background: var(--gray-bg);
      border-radius: 14px;
      padding: 16px;
      display: flex; flex-direction: column; gap: 10px;
    }
    .route-stop {
      display: flex; align-items: center; gap: 10px;
      font-size: .84rem;
    }
    .route-dot {
      width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0;
    }
    .dot-green  { background: var(--green); box-shadow: 0 0 0 3px rgba(46,204,113,.2); }
    .dot-orange { background: var(--orange); box-shadow: 0 0 0 3px rgba(249,115,22,.2); }
    .route-dashes {
      height: 20px; width: 2px; margin-left: 4px;
      border-left: 2px dashed var(--gray-border);
    }
    .route-stop-label { color: var(--gray-text); font-size: .75rem; display: block; }
    .route-stop-city  { font-weight: 600; color: var(--navy); }

    /* ══ ANNULATION ══ */
    .btn-cancel {
      width: 100%;
      padding: 14px;
      border: 1.5px solid var(--red);
      border-radius: 14px;
      background: var(--white);
      color: var(--red);
      font-family: 'Nunito', sans-serif; font-size: .95rem; font-weight: 800;
      cursor: pointer;
      display: flex; align-items: center; justify-content: center; gap: 8px;
      transition: background .2s, color .2s, box-shadow .2s;
    }
    .btn-cancel:hover { background: var(--red-light); box-shadow: 0 4px 14px rgba(239,68,68,.2); }
    .btn-cancel svg { width: 18px; height: 18px; }

    /* ══ MODAL ANNULATION ══ */
    .modal-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.45); z-index: 200;
      align-items: center; justify-content: center;
    }
    .modal-overlay.open { display: flex; }

    .modal {
      background: var(--white); border-radius: 20px;
      padding: 32px; max-width: 420px; width: 90%;
      box-shadow: 0 24px 64px rgba(0,0,0,.2);
      animation: slideUp .25s ease;
    }
    @keyframes slideUp {
      from { opacity:0; transform:translateY(20px); }
      to   { opacity:1; transform:translateY(0); }
    }
    .modal-icon {
      width: 56px; height: 56px; border-radius: 16px;
      background: var(--red-light); display: grid; place-items: center;
      margin-bottom: 16px;
    }
    .modal-icon svg { width: 26px; height: 26px; color: var(--red); }
    .modal h3 { font-family:'Nunito',sans-serif; font-size:1.2rem; font-weight:900; margin-bottom:8px; }
    .modal p  { font-size:.88rem; color:var(--gray-text); margin-bottom:24px; line-height:1.5; }
    .modal-actions { display:flex; gap:10px; }
    .btn-modal-cancel {
      flex:1; padding:12px; border-radius:12px;
      border:1.5px solid var(--gray-border); background:var(--white); color:var(--navy);
      font-family:'Nunito',sans-serif; font-weight:800; font-size:.9rem; cursor:pointer;
      transition: background .2s;
    }
    .btn-modal-cancel:hover { background:var(--gray-bg); }
    .btn-modal-confirm {
      flex:1; padding:12px; border-radius:12px;
      border:none; background:var(--red); color:var(--white);
      font-family:'Nunito',sans-serif; font-weight:800; font-size:.9rem; cursor:pointer;
      box-shadow:0 4px 14px rgba(239,68,68,.3);
      transition: background .2s;
    }
    .btn-modal-confirm:hover { background:var(--red-dark); }

    /* ══ MODAL QR SCANNER ══ */
    .qr-modal {
      background: var(--white); border-radius: 24px;
      padding: 32px 28px 24px; max-width: 460px; width: 90%;
      box-shadow: 0 24px 64px rgba(0,0,0,.25);
      animation: slideUp .25s ease;
      display: flex; flex-direction: column; gap: 20px;
    }

    .qr-modal-header { text-align: center; }
    .qr-modal-header h3 {
      font-family: 'Nunito', sans-serif; font-size: 1.2rem; font-weight: 900;
      color: var(--navy); margin-bottom: 4px;
    }
    .qr-modal-header p { font-size: .82rem; color: var(--gray-text); }

    /* Viewfinder */
    .qr-viewfinder {
      position: relative; border-radius: 16px; overflow: hidden;
      background: #0f0f0f;
      aspect-ratio: 4/3; width: 100%;
    }

    #qr-video {
      width: 100%; height: 100%; object-fit: cover; display: block;
    }

    #qr-canvas { display: none; }

    /* Corner brackets overlay */
    .qr-corners {
      position: absolute; inset: 0; pointer-events: none;
    }
    .qr-corners::before, .qr-corners::after,
    .qr-corner-br::before, .qr-corner-br::after {
      content: ''; position: absolute;
      width: 28px; height: 28px;
      border-color: var(--white); border-style: solid;
    }
    .qr-corners::before  { top:14px;  left:14px;  border-width:3px 0 0 3px; border-radius:6px 0 0 0; }
    .qr-corners::after   { top:14px;  right:14px; border-width:3px 3px 0 0; border-radius:0 6px 0 0; }
    .qr-corner-br::before { bottom:14px; left:14px;  border-width:0 0 3px 3px; border-radius:0 0 0 6px; }
    .qr-corner-br::after  { bottom:14px; right:14px; border-width:0 3px 3px 0; border-radius:0 0 6px 0; }

    /* Scan line animation */
    .qr-scanline {
      position: absolute; left: 14px; right: 14px; height: 2px;
      background: linear-gradient(90deg, transparent, var(--green), transparent);
      box-shadow: 0 0 8px rgba(46,204,113,.8);
      animation: scanline 2s ease-in-out infinite;
      display: none;
    }
    .qr-scanline.active { display: block; }
    @keyframes scanline {
      0%   { top: 14%; }
      50%  { top: 82%; }
      100% { top: 14%; }
    }

    /* Placeholder (avant démarrage caméra) */
    .qr-placeholder {
      position: absolute; inset: 0;
      display: flex; flex-direction: column;
      align-items: center; justify-content: center; gap: 10px;
      color: rgba(255,255,255,.5); font-size: .85rem; text-align: center;
      padding: 20px;
    }
    .qr-placeholder svg { width: 44px; height: 44px; opacity: .4; }

    /* Status bar */
    .qr-status {
      text-align: center; font-size: .83rem; color: var(--gray-text);
      min-height: 20px; transition: color .3s;
    }
    .qr-status.success { color: var(--green-dark); font-weight: 600; }
    .qr-status.error   { color: var(--red-dark); }

    /* Buttons */
    .btn-scan {
      width: 100%; padding: 14px; border-radius: 14px;
      border: none; background: var(--navy); color: var(--white);
      font-family: 'Nunito', sans-serif; font-size: 1rem; font-weight: 800;
      cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;
      transition: background .2s, box-shadow .2s;
      box-shadow: 0 4px 16px rgba(27,42,74,.25);
    }
    .btn-scan:hover   { background: #243659; }
    .btn-scan.success { background: var(--green); box-shadow: 0 4px 16px rgba(46,204,113,.35); }
    .btn-scan svg { width: 20px; height: 20px; }

    .btn-qr-cancel {
      width: 100%; padding: 10px; border: none; background: none;
      font-size: .9rem; color: var(--gray-text); cursor: pointer;
      font-family: 'DM Sans', sans-serif; font-weight: 500;
      transition: color .2s;
    }
    .btn-qr-cancel:hover { color: var(--navy); }

    /* Toast */
    .toast {
      position: fixed; bottom: 32px; left: 50%;
      transform: translateX(-50%) translateY(20px);
      background: var(--navy); color: var(--white);
      padding: 13px 22px; border-radius: 12px;
      font-size: .88rem; font-weight: 600;
      box-shadow: 0 8px 32px rgba(0,0,0,.2);
      opacity: 0; pointer-events: none;
      transition: opacity .3s, transform .3s;
      z-index: 999; border-left: 4px solid var(--green);
      white-space: nowrap;
    }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    /* Sidebar overlay mobile */
    .sidebar-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.45); z-index: 90;
    }
    .sidebar-overlay.open { display: block; }

    /* ══ RESPONSIVE ══ */
    @media (max-width: 1100px) {
      .livraison-layout { grid-template-columns: 1fr; }
      .info-column { display: grid; grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 768px) {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); box-shadow: 8px 0 32px rgba(0,0,0,.3); }
      .hamburger { display: flex; align-items: center; }
      .main { margin-left: 0; }
      .topbar { padding: 0 20px; }
      .page-body { padding: 20px; }
      .info-column { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="logo-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
      </svg>
    </div>
    <span class="brand-name">GoDash</span>
  </div>

  <nav class="sidebar-nav">
    <a href="dashboard.php" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      Accueil
    </a>
    <a href="demande.php" class="nav-item active">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="1" y="3" width="15" height="13"/>
        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
      </svg>
      Demandes
    </a>
    <a href="#" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
        <line x1="16" y1="13" x2="8" y2="13"/>
        <line x1="16" y1="17" x2="8" y2="17"/>
      </svg>
      Historique
    </a>
    <a href="profil.php" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      Profil
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="nav-item" style="color:rgba(255,100,100,.75)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Se déconnecter
    </a>
  </div>
</aside>

<div class="sidebar-overlay" id="overlay" onclick="closeSidebar()"></div>

<!-- ══ MAIN ══ -->
<div class="main">

  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="6"  x2="21" y2="6"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>
      <a href="demande.php" class="back-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"/>
        </svg>
        Retour
      </a>
      <div>
        <h2>Livraison en cours</h2>
        <p><?= $id ?> · <?= $ville ?></p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="avatar"><?= $initial ?></div>
    </div>
  </header>

  <div class="page-body">

    <!-- Page header -->
    <div class="page-header">
      <h1>
        <span class="live-dot"></span>
        Progression de la livraison
      </h1>
    </div>

    <!-- Layout 2 colonnes -->
    <div class="livraison-layout">

      <!-- ══ COLONNE GAUCHE : ÉTAPES ══ -->
      <div class="progression-card">
        <div class="progression-title">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
          Étapes de livraison
        </div>

        <div class="steps" id="steps-container">

          <!-- ÉTAPE 1 : Récupération -->
          <div class="step active" id="step-1">
            <div class="step-indicator">
              <div class="step-circle">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                  <circle cx="12" cy="10" r="3"/>
                </svg>
              </div>
              <div class="step-line"></div>
            </div>
            <div class="step-content">
              <div class="step-head">
                <span class="step-label">Aller au point de récupération</span>
                <span class="step-badge badge-active">En cours</span>
              </div>
              <p class="step-sub">Route vers <?= $de ?></p>

              <!-- Ouvrir dans Maps -->
              <a class="btn-maps"
                 href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($de) ?>"
                 target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polygon points="3 11 22 2 13 21 11 13 3 11"/>
                </svg>
                Ouvrir dans Maps
              </a>

              <!-- Slider de confirmation -->
              <div class="slider-wrap" id="slider-1" onclick="confirmStep(1)">
                <div class="slider-fill" id="fill-1"></div>
                <div class="slider-thumb" id="thumb-1">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"/>
                  </svg>
                </div>
                <span class="slider-text" id="slider-text-1">Glisser pour confirmer la récupération</span>
              </div>
              <p style="font-size:.77rem;color:var(--gray-text);margin-top:8px;">
                Cliquez pour confirmer que vous avez récupéré le colis
              </p>
            </div>
          </div>

          <!-- ÉTAPE 2 : Colis récupéré -->
          <div class="step pending" id="step-2">
            <div class="step-indicator">
              <div class="step-circle" id="circle-2">2</div>
              <div class="step-line"></div>
            </div>
            <div class="step-content">
              <div class="step-head">
                <span class="step-label">Colis récupéré</span>
                <span class="step-badge badge-pending" id="badge-2">En attente</span>
              </div>
              <p class="step-sub" id="sub-2">En attente de la confirmation de l'étape précédente</p>
            </div>
          </div>

          <!-- ÉTAPE 3 : Livraison -->
          <div class="step pending" id="step-3">
            <div class="step-indicator">
              <div class="step-circle" id="circle-3">3</div>
            </div>
            <div class="step-content">
              <div class="step-head">
                <span class="step-label">Livrer le colis</span>
                <span class="step-badge badge-pending" id="badge-3">En attente</span>
              </div>
              <p class="step-sub" id="sub-3">Route vers <?= $vers ?></p>

              <!-- Maps étape 3 (caché initialement) -->
              <div id="deliver-actions" style="display:none;">
                <a class="btn-maps"
                   href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($vers) ?>"
                   target="_blank" rel="noopener" style="margin-bottom:14px;">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="3 11 22 2 13 21 11 13 3 11"/>
                  </svg>
                  Ouvrir dans Maps
                </a>
                <div class="slider-wrap" id="slider-3" onclick="confirmStep(3)">
                  <div class="slider-fill" id="fill-3"></div>
                  <div class="slider-thumb" id="thumb-3">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="9 18 15 12 9 6"/>
                    </svg>
                  </div>
                  <span class="slider-text" id="slider-text-3">Glisser pour confirmer la livraison</span>
                </div>
                <p style="font-size:.77rem;color:var(--gray-text);margin-top:8px;">
                  Cliquez pour confirmer que le colis a été livré
                </p>
              </div>
            </div>
          </div>

        </div><!-- /steps -->
      </div><!-- /progression-card -->

      <!-- ══ COLONNE DROITE : INFOS ══ -->
      <div class="info-column">

        <!-- Infos livraison -->
        <div class="info-card">
          <div class="info-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/>
              <line x1="12" y1="8" x2="12" y2="12"/>
              <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            Informations sur la livraison
          </div>

          <div class="colis-id-row">
            <span class="colis-id"><?= $id ?></span>
            <span class="type-pill <?= strtolower($type) === 'express' ? 'pill-express' : 'pill-standard' ?>"><?= $type ?></span>
            <span class="type-pill pill-standard">Normale</span>
          </div>

          <hr class="info-divider"/>

          <div style="display:flex;flex-direction:column;gap:12px;">
            <div class="info-row">
              <span class="info-key">Client</span>
              <span class="info-val"><?= $client ?></span>
            </div>
            <div class="info-row">
              <span class="info-key">Type</span>
              <span class="info-val"><?= $type ?></span>
            </div>
          </div>

          <hr class="info-divider"/>

          <!-- Route visuelle -->
          <div class="route-visual">
            <div class="route-stop">
              <span class="route-dot dot-green"></span>
              <div>
                <span class="route-stop-label">Départ</span>
                <span class="route-stop-city"><?= $de ?></span>
              </div>
            </div>
            <div class="route-dashes" style="margin-left:4px;"></div>
            <div class="route-stop">
              <span class="route-dot dot-orange"></span>
              <div>
                <span class="route-stop-label">Destination</span>
                <span class="route-stop-city"><?= $vers ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Bouton annuler -->
        <button class="btn-cancel" onclick="openCancelModal()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <line x1="15" y1="9" x2="9" y2="15"/>
            <line x1="9" y1="9" x2="15" y2="15"/>
          </svg>
          Annuler la livraison
        </button>

      </div><!-- /info-column -->
    </div><!-- /livraison-layout -->
  </div><!-- /page-body -->
</div><!-- /main -->

<!-- ══ MODAL QR SCANNER ══ -->
<div class="modal-overlay" id="qr-modal">
  <div class="qr-modal">

    <div class="qr-modal-header">
      <h3>Scanner le QR code</h3>
      <p>Scannez le QR code du colis pour confirmer la livraison</p>
    </div>

    <!-- Viewfinder -->
    <div class="qr-viewfinder" id="qr-viewfinder">
      <video id="qr-video" playsinline autoplay muted></video>
      <canvas id="qr-canvas"></canvas>

      <!-- Overlay coins -->
      <div class="qr-corners"><div class="qr-corner-br"></div></div>

      <!-- Ligne de scan -->
      <div class="qr-scanline" id="qr-scanline"></div>

      <!-- Placeholder avant démarrage -->
      <div class="qr-placeholder" id="qr-placeholder">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="3" y="14" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="3" height="3" rx=".5"/>
          <rect x="18" y="14" width="3" height="3" rx=".5"/>
          <rect x="14" y="18" width="3" height="3" rx=".5"/>
          <rect x="18" y="18" width="3" height="3" rx=".5"/>
        </svg>
        Appuyez sur "Scanner" pour démarrer
      </div>
    </div>

    <!-- Status -->
    <p class="qr-status" id="qr-status"></p>

    <!-- Bouton Scanner -->
    <button class="btn-scan" id="btn-scan" onclick="startScanner()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="3" height="3" rx=".5"/>
        <rect x="18" y="14" width="3" height="3" rx=".5"/>
        <rect x="14" y="18" width="3" height="3" rx=".5"/>
        <rect x="18" y="18" width="3" height="3" rx=".5"/>
      </svg>
      <span id="btn-scan-text">Scanner</span>
    </button>

    <button class="btn-qr-cancel" onclick="closeQrModal()">Annuler</button>

  </div>
</div>

<!-- ══ MODAL ANNULATION ══ -->
<div class="modal-overlay" id="cancel-modal">
  <div class="modal">
    <div class="modal-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
    </div>
    <h3>Annuler la livraison ?</h3>
    <p>Êtes-vous sûr de vouloir annuler la livraison <strong><?= $id ?></strong> ? Cette action est irréversible et la commande sera marquée comme annulée.</p>
    <div class="modal-actions">
      <button class="btn-modal-cancel" onclick="closeCancelModal()">Garder</button>
      <button class="btn-modal-confirm" onclick="confirmCancel()">Oui, annuler</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.js"></script>
<script>
  /* ── Étapes ── */
  let currentStep = 1;

  function confirmStep(step) {
    if (step !== currentStep) return;

    if (step === 3) {
      // Étape 3 : ouvrir le scanner QR d'abord
      openQrModal();
      return;
    }

    doConfirmStep(step);
  }

  function doConfirmStep(step) {
    const sliderWrap = document.getElementById('slider-' + step);
    const fill       = document.getElementById('fill-' + step);
    const sliderText = document.getElementById('slider-text-' + step);

    if (!sliderWrap) return;

    fill.style.width = '100%';
    sliderText.textContent = '✓ Confirmé !';
    sliderWrap.classList.add('confirmed');
    sliderWrap.style.cursor = 'default';

    setTimeout(() => {
      if (step === 1) {
        markDone(1);
        activateStep(2);
        setTimeout(() => {
          markDone(2);
          activateStep(3);
          document.getElementById('deliver-actions').style.display = 'block';
          document.getElementById('deliver-actions').scrollIntoView({ behavior:'smooth', block:'nearest' });
        }, 1200);
      }
      if (step === 3) {
        markDone(3);
        showToast('🎉 Livraison complétée avec succès !', 'var(--green)');
        setTimeout(() => { window.location.href = 'demande.php'; }, 2500);
      }
    }, 700);
  }

  function markDone(n) {
    const el     = document.getElementById('step-' + n);
    const circle = document.getElementById('circle-' + n);
    const badge  = document.getElementById('badge-' + n);

    el.classList.remove('active', 'pending');
    el.classList.add('done');

    if (circle) {
      circle.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
             stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"/>
        </svg>`;
    }
    if (badge) {
      badge.className   = 'step-badge badge-done';
      badge.textContent = 'Terminé';
    }
  }

  function activateStep(n) {
    const el    = document.getElementById('step-' + n);
    const badge = document.getElementById('badge-' + n);
    const sub   = document.getElementById('sub-' + n);

    el.classList.remove('pending');
    el.classList.add('active');

    if (badge) {
      badge.className   = 'step-badge badge-active';
      badge.textContent = 'En cours';
    }
    if (n === 2 && sub) sub.textContent = 'Colis bien récupéré — en route !';
    if (n === 3 && sub) sub.textContent = 'En route vers <?= addslashes($vers) ?>';

    currentStep = n;
  }

  /* ── QR Scanner ── */
  let stream       = null;
  let scanInterval = null;
  let scanDone     = false;

  function openQrModal() {
    scanDone = false;
    document.getElementById('qr-modal').classList.add('open');
    setQrStatus('');
    resetScanBtn();
  }

  function closeQrModal() {
    stopCamera();
    document.getElementById('qr-modal').classList.remove('open');
    document.getElementById('qr-placeholder').style.display = 'flex';
    document.getElementById('qr-scanline').classList.remove('active');
    setQrStatus('');
    resetScanBtn();
  }

  function resetScanBtn() {
    const btn  = document.getElementById('btn-scan');
    const txt  = document.getElementById('btn-scan-text');
    btn.classList.remove('success');
    btn.onclick = startScanner;
    txt.textContent = 'Scanner';
    btn.disabled = false;
  }

  async function startScanner() {
    if (scanDone) return;

    const btn = document.getElementById('btn-scan');
    const txt = document.getElementById('btn-scan-text');
    btn.disabled = true;
    txt.textContent = 'Démarrage…';
    setQrStatus('Accès à la caméra en cours…');

    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment', width: { ideal: 1280 } }
      });

      const video = document.getElementById('qr-video');
      video.srcObject = stream;
      await video.play();

      document.getElementById('qr-placeholder').style.display = 'none';
      document.getElementById('qr-scanline').classList.add('active');

      txt.textContent  = 'Scan en cours…';
      btn.disabled     = true;
      setQrStatus('Pointez la caméra vers le QR code du colis');

      // Lecture QR en boucle
      scanInterval = setInterval(() => readFrame(), 250);

    } catch (err) {
      setQrStatus('Caméra inaccessible — simulation activée', 'error');
      txt.textContent = 'Scanner (simulé)';
      btn.disabled    = false;
      btn.onclick     = simulateScan;
    }
  }

  function readFrame() {
    const video  = document.getElementById('qr-video');
    const canvas = document.getElementById('qr-canvas');
    if (!video.videoWidth) return;

    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0);

    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const code = jsQR(imageData.data, imageData.width, imageData.height, {
      inversionAttempts: 'dontInvert'
    });

    if (code) {
      onQrFound(code.data);
    }
  }

  function onQrFound(data) {
    if (scanDone) return;
    scanDone = true;

    stopCamera();
    clearInterval(scanInterval);

    document.getElementById('qr-scanline').classList.remove('active');

    const btn = document.getElementById('btn-scan');
    const txt = document.getElementById('btn-scan-text');
    btn.classList.add('success');
    btn.disabled    = true;
    txt.textContent = '✓ QR code scanné !';
    setQrStatus('✅ QR code reconnu : ' + data.substring(0, 30) + (data.length > 30 ? '…' : ''), 'success');

    setTimeout(() => {
      closeQrModal();
      doConfirmStep(3);
    }, 1200);
  }

  function simulateScan() {
    onQrFound('<?= addslashes($id) ?>-COLIS-SIMULE');
  }

  function stopCamera() {
    clearInterval(scanInterval);
    scanInterval = null;
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    const video = document.getElementById('qr-video');
    video.srcObject = null;
  }

  function setQrStatus(msg, type = '') {
    const el = document.getElementById('qr-status');
    el.textContent  = msg;
    el.className    = 'qr-status' + (type ? ' ' + type : '');
  }

  /* ── Annulation livraison ── */
  function openCancelModal()  { document.getElementById('cancel-modal').classList.add('open'); }
  function closeCancelModal() { document.getElementById('cancel-modal').classList.remove('open'); }

  function confirmCancel() {
    closeCancelModal();
    showToast('❌ Livraison annulée.', 'var(--red)');
    setTimeout(() => { window.location.href = 'demande.php'; }, 1800);
  }

  /* ── Toast ── */
  function showToast(msg, color = 'var(--green)') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.borderLeftColor = color;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
  }

  /* ── Sidebar mobile ── */
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
  }
  function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').classList.remove('open');
  }
</script>
</body>
</html>