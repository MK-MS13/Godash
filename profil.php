<?php
// ============================================
//  profil.php — Page Profil livreur GoDash
// ============================================
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    header('Location: login.html');
    exit;
}

$pdo   = getPDO();
$phone = $_SESSION['user_phone'] ?? '';

// ── Récupère l'utilisateur depuis la table users ──
$stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}

// ── Stats depuis livraisons (try/catch : la table peut ne pas exister encore) ──
$stats = ['total_livres' => 0, 'note_moy' => 0, 'gains_total' => 0];
try {
    $stmtStats = $pdo->prepare("
        SELECT
            COUNT(CASE WHEN status = 'livre' THEN 1 END)                          AS total_livres,
            COALESCE(AVG(CASE WHEN note IS NOT NULL THEN note END), 0)             AS note_moy,
            COALESCE(SUM(CASE WHEN status = 'livre' THEN gain ELSE 0 END), 0)     AS gains_total
        FROM livraisons
        WHERE livreur_phone = ?
    ");
    $stmtStats->execute([$phone]);
    $stats = $stmtStats->fetch() ?: $stats;
} catch (PDOException) {
    // Table livraisons absente → stats à zéro, pas de crash
}

// ── Variables affichage ──
$name      = htmlspecialchars($user['name']     ?? '');
$email     = htmlspecialchars($user['email']    ?? '');
$wilaya    = htmlspecialchars($user['wilaya']   ?? '');
$veh       = htmlspecialchars($user['vehicule'] ?? '');
$since     = !empty($user['created_at'])
             ? date('d/m/Y', strtotime($user['created_at']))
             : '—';
$lastLogin = !empty($user['last_login'])
             ? date('d/m/Y à H\hi', strtotime($user['last_login']))
             : 'Première connexion';

$phoneHtml   = htmlspecialchars(normalizePhone($phone));
$initial     = $name !== '' ? strtoupper(mb_substr(trim($name), 0, 1)) : strtoupper(substr(preg_replace('/\D/', '', $phone), -1));
$initial     = $initial ?: 'L';
$noteMoy     = number_format((float)$stats['note_moy'], 1);
$gainsTotal  = number_format((int)$stats['gains_total']) . ' DA';
$totalLivres = (int)$stats['total_livres'];

// ── Traitement mise à jour profil ──
$successMsg = '';
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newName   = trim($_POST['name']     ?? '');
    $newEmail  = trim($_POST['email']    ?? '');
    $newWilaya = trim($_POST['wilaya']   ?? '');
    $newVeh    = trim($_POST['vehicule'] ?? '');

    if ($newName === '') {
        $errorMsg = 'Le nom ne peut pas être vide.';
    } elseif ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Adresse e-mail invalide.';
    } else {
        $upd = $pdo->prepare("
            UPDATE users SET name = ?, email = ?, wilaya = ?, vehicule = ?
            WHERE phone = ?
        ");
        $upd->execute([$newName, $newEmail ?: null, $newWilaya ?: null, $newVeh ?: null, $phone]);
        $successMsg = 'Profil mis à jour avec succès !';
        $name    = htmlspecialchars($newName);
        $email   = htmlspecialchars($newEmail);
        $wilaya  = htmlspecialchars($newWilaya);
        $veh     = htmlspecialchars($newVeh);
        $initial = strtoupper(mb_substr(trim($newName), 0, 1)) ?: 'L';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GoDash — Mon Profil</title>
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
      --red-light:    rgba(239,68,68,.12);
      --navy:         #1B2A4A;
      --navy-light:   #2C4068;
      --gray-bg:      #F4F7F9;
      --gray-border:  #E0E7EF;
      --gray-text:    #8A9BB0;
      --white:        #FFFFFF;
      --sidebar-w:    240px;
    }

    body { font-family:'DM Sans',sans-serif; background:var(--gray-bg); color:var(--navy); min-height:100vh; display:flex; }

    /* ══ SIDEBAR ══ */
    .sidebar {
      width:var(--sidebar-w); background:var(--navy); min-height:100vh;
      display:flex; flex-direction:column;
      position:fixed; top:0; left:0; bottom:0; z-index:100;
      transition:transform .3s ease;
    }
    .sidebar-brand {
      padding:28px 24px 24px; display:flex; align-items:center; gap:10px;
      border-bottom:1px solid rgba(255,255,255,.08);
    }
    .logo-box {
      width:38px; height:38px; background:var(--green); border-radius:10px;
      display:grid; place-items:center; flex-shrink:0;
      box-shadow:0 0 16px rgba(46,204,113,.35);
    }
    .logo-box svg { width:20px; height:20px; }
    .brand-name { font-family:'Nunito',sans-serif; font-size:1.25rem; font-weight:900; color:var(--white); }
    .sidebar-nav { flex:1; padding:20px 12px; display:flex; flex-direction:column; gap:4px; }
    .nav-item {
      display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:12px;
      text-decoration:none; color:rgba(255,255,255,.55); font-size:.9rem; font-weight:500;
      transition:background .2s, color .2s;
      border:none; background:none; width:100%; text-align:left; cursor:pointer;
    }
    .nav-item svg { width:18px; height:18px; flex-shrink:0; }
    .nav-item:hover { background:rgba(255,255,255,.07); color:var(--white); }
    .nav-item.active { background:var(--orange); color:var(--white); box-shadow:0 4px 16px rgba(249,115,22,.4); }
    .sidebar-footer { padding:16px 12px 24px; border-top:1px solid rgba(255,255,255,.08); }

    /* ══ MAIN ══ */
    .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; min-height:100vh; }
    .topbar {
      background:var(--white); border-bottom:1px solid var(--gray-border);
      padding:0 36px; height:68px;
      display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:50;
    }
    .topbar-left h2 { font-family:'Nunito',sans-serif; font-size:1.1rem; font-weight:800; }
    .topbar-left p  { font-size:.78rem; color:var(--gray-text); }
    .topbar-right   { display:flex; align-items:center; gap:14px; }
    .avatar-sm {
      width:40px; height:40px; border-radius:50%;
      background:var(--green); color:var(--white);
      font-family:'Nunito',sans-serif; font-weight:800; font-size:1rem;
      display:grid; place-items:center; flex-shrink:0;
    }
    .hamburger { display:none; background:none; border:none; cursor:pointer; padding:4px; color:var(--navy); }
    .hamburger svg { width:24px; height:24px; }
    .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:90; }
    .sidebar-overlay.open { display:block; }

    /* ══ PAGE BODY ══ */
    .page-body { padding:32px 36px; display:grid; grid-template-columns:300px 1fr; gap:24px; align-items:start; }

    /* ── Left ── */
    .left-col { display:flex; flex-direction:column; gap:16px; }

    .profile-hero {
      background:var(--navy); border-radius:20px; padding:32px 24px 26px; text-align:center;
      position:relative; overflow:hidden;
    }
    .profile-hero::before {
      content:''; position:absolute; inset:0;
      background:
        radial-gradient(ellipse 70% 60% at 110% 0%,  rgba(249,115,22,.22) 0%, transparent 65%),
        radial-gradient(ellipse 50% 50% at -10% 100%, rgba(46,204,113,.15) 0%, transparent 60%);
    }
    .avatar-hero {
      width:72px; height:72px; border-radius:50%;
      background:var(--green); color:var(--white);
      font-family:'Nunito',sans-serif; font-weight:900; font-size:1.8rem;
      display:grid; place-items:center; margin:0 auto 13px; position:relative;
      box-shadow:0 0 0 5px rgba(46,204,113,.2), 0 0 26px rgba(46,204,113,.2);
    }
    .profile-name  { font-family:'Nunito',sans-serif; font-size:1.1rem; font-weight:900; color:var(--white); margin-bottom:4px; position:relative; }
    .profile-phone { font-size:.81rem; color:rgba(255,255,255,.6); margin-bottom:2px; position:relative; }
    .profile-email { font-size:.77rem; color:rgba(255,255,255,.4); position:relative; }
    .profile-since { font-size:.72rem; color:rgba(255,255,255,.32); margin-top:3px; position:relative; }

    .hero-stats {
      display:grid; grid-template-columns:repeat(3,1fr);
      gap:1px; background:rgba(255,255,255,.1);
      border-radius:13px; overflow:hidden; margin-top:18px; position:relative;
    }
    .hero-stat { background:rgba(255,255,255,.05); padding:11px 6px; text-align:center; }
    .hero-stat-val { font-family:'Nunito',sans-serif; font-size:1rem; font-weight:900; color:var(--white); }
    .hero-stat-lbl { font-size:.63rem; color:rgba(255,255,255,.42); margin-top:2px; line-height:1.3; }

    .menu-card { background:var(--white); border:1px solid var(--gray-border); border-radius:18px; overflow:hidden; }
    .menu-item {
      display:flex; align-items:center; gap:13px; padding:14px 18px;
      cursor:pointer; transition:background .15s;
      border-bottom:1px solid var(--gray-border);
      text-decoration:none; color:var(--navy);
    }
    .menu-item:last-child { border-bottom:none; }
    .menu-item:hover { background:var(--gray-bg); }
    .menu-item.active-tab { background:var(--orange-light); }
    .menu-icon { width:36px;height:36px;border-radius:10px;display:grid;place-items:center;flex-shrink:0; }
    .menu-icon svg { width:17px;height:17px; }
    .mi-green  { background:var(--green-light);        color:var(--green-dark); }
    .mi-orange { background:var(--orange-light);       color:var(--orange-dark); }
    .mi-navy   { background:rgba(27,42,74,.08);        color:var(--navy); }
    .mi-blue   { background:rgba(59,130,246,.1);       color:#2563EB; }
    .mi-teal   { background:rgba(20,184,166,.1);       color:#0F766E; }
    .mi-purple { background:rgba(139,92,246,.1);       color:#7C3AED; }
    .menu-text { flex:1; }
    .menu-text strong { display:block; font-size:.87rem; font-weight:600; margin-bottom:1px; }
    .menu-text span   { font-size:.73rem; color:var(--gray-text); }
    .menu-arrow { color:var(--gray-text); }
    .menu-arrow svg { width:15px;height:15px; }

    .logout-btn {
      display:flex; align-items:center; justify-content:center; gap:8px;
      width:100%; background:var(--red); color:var(--white);
      border:none; border-radius:14px; padding:13px;
      font-family:'Nunito',sans-serif; font-size:.92rem; font-weight:800;
      cursor:pointer; text-decoration:none;
      transition:background .2s, transform .15s, box-shadow .2s;
      box-shadow:0 4px 16px rgba(239,68,68,.25);
    }
    .logout-btn:hover { background:#DC2626; transform:translateY(-1px); box-shadow:0 8px 24px rgba(239,68,68,.35); }
    .logout-btn svg { width:17px;height:17px; }

    /* ── Right panels ── */
    .right-col { display:flex; flex-direction:column; gap:20px; }
    .panel { background:var(--white); border:1px solid var(--gray-border); border-radius:20px; overflow:hidden; }
    .panel-header { padding:18px 26px; border-bottom:1px solid var(--gray-border); display:flex; align-items:center; gap:12px; }
    .panel-header h3 { font-family:'Nunito',sans-serif; font-size:1rem; font-weight:800; }
    .panel-header p  { font-size:.77rem; color:var(--gray-text); margin-top:1px; }
    .phi { width:40px;height:40px;border-radius:11px;display:grid;place-items:center;flex-shrink:0; }
    .phi svg { width:19px;height:19px; }
    .panel-body { padding:22px 26px; }

    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
    .fg { display:flex; flex-direction:column; gap:7px; }
    .fg label { font-size:.74rem; font-weight:600; color:var(--gray-text); text-transform:uppercase; letter-spacing:.04em; }
    .fg input {
      height:44px; border:1.5px solid var(--gray-border); border-radius:10px;
      padding:0 13px; font-family:'DM Sans',sans-serif; font-size:.88rem; color:var(--navy);
      background:var(--gray-bg); transition:border-color .2s, background .2s; outline:none;
    }
    .fg input:focus { border-color:var(--orange); background:var(--white); }
    .fg input[readonly] { color:var(--gray-text); cursor:not-allowed; }

    .save-btn {
      margin-top:17px; display:inline-flex; align-items:center; gap:8px;
      background:var(--orange); color:var(--white);
      border:none; border-radius:10px; padding:12px 26px;
      font-family:'Nunito',sans-serif; font-size:.92rem; font-weight:800;
      cursor:pointer; transition:background .2s, transform .15s, box-shadow .2s;
      box-shadow:0 4px 16px rgba(249,115,22,.3);
    }
    .save-btn:hover { background:var(--orange-dark); transform:translateY(-1px); box-shadow:0 8px 24px rgba(249,115,22,.4); }
    .save-btn svg { width:15px;height:15px; }

    .alert { padding:12px 16px; border-radius:11px; font-size:.845rem; font-weight:600; display:flex; align-items:center; gap:9px; margin-bottom:16px; }
    .alert svg { width:17px;height:17px;flex-shrink:0; }
    .alert-success { background:var(--green-light); color:var(--green-dark); }
    .alert-error   { background:var(--red-light);   color:var(--red); }

    .gains-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:18px; }
    .gain-card { border:1.5px solid var(--gray-border); border-radius:14px; padding:16px 14px; text-align:center; }
    .gain-card-val { font-family:'Nunito',sans-serif; font-size:1.4rem; font-weight:900; margin-bottom:4px; }
    .gain-card-lbl { font-size:.75rem; color:var(--gray-text); }

    .prose-section { display:flex; flex-direction:column; gap:15px; }
    .prose-section h4 { font-family:'Nunito',sans-serif; font-size:.9rem; font-weight:800; margin-bottom:3px; }
    .prose-section p  { font-size:.845rem; color:var(--gray-text); line-height:1.65; }
    .prose-divider { border:none; border-top:1px solid var(--gray-border); margin:2px 0; }

    .support-item { display:flex; align-items:center; gap:13px; padding:13px 0; border-bottom:1px solid var(--gray-border); }
    .support-item:last-child { border-bottom:none; padding-bottom:0; }
    .support-icon { width:40px;height:40px;border-radius:10px;display:grid;place-items:center;flex-shrink:0; }
    .support-icon svg { width:17px;height:17px; }
    .support-text strong { display:block; font-size:.87rem; font-weight:600; }
    .support-text a, .support-text span { font-size:.79rem; color:var(--gray-text); text-decoration:none; }
    .support-text a:hover { color:var(--orange); }

    /* Animations */
    @keyframes fadeUp { from{opacity:0;transform:translateY(13px)} to{opacity:1;transform:translateY(0)} }
    .left-col>*  { animation:fadeUp .36s ease both; }
    .right-col>* { animation:fadeUp .36s ease both; }
    .left-col>*:nth-child(1){animation-delay:.05s}
    .left-col>*:nth-child(2){animation-delay:.10s}
    .left-col>*:nth-child(3){animation-delay:.15s}
    .right-col>*{animation-delay:.12s}

    /* Responsive */
    @media(max-width:1100px){ .page-body{grid-template-columns:260px 1fr} }
    @media(max-width:900px)  { .page-body{grid-template-columns:1fr} .gains-grid{grid-template-columns:1fr 1fr} }
    @media(max-width:768px)  {
      .sidebar{transform:translateX(-100%)}
      .sidebar.open{transform:translateX(0);box-shadow:8px 0 32px rgba(0,0,0,.3)}
      .hamburger{display:flex;align-items:center}
      .main{margin-left:0}
      .topbar{padding:0 20px}
      .page-body{padding:20px;gap:16px}
      .form-grid{grid-template-columns:1fr}
    }
    @media(max-width:480px){ .gains-grid{grid-template-columns:1fr} }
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
    <a href="demande.php" class="nav-item">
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
    <a href="profil.php" class="nav-item active">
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
    <div style="display:flex;align-items:center;gap:14px">
      <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="6"  x2="21" y2="6"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>
      <div class="topbar-left">
        <h2>Mon Profil</h2>
        <p id="date-str">—</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="avatar-sm"><?= $initial ?></div>
    </div>
  </header>

  <div class="page-body">

    <!-- ══ LEFT COLUMN ══ -->
    <div class="left-col">

      <!-- Hero card -->
      <div class="profile-hero">
        <div class="avatar-hero"><?= $initial ?></div>
        <div class="profile-name"><?= $name !== '' ? $name : 'Livreur GoDash' ?></div>
        <div class="profile-phone"><?= $phoneHtml ?></div>
        <?php if ($email !== ''): ?>
        <div class="profile-email"><?= $email ?></div>
        <?php endif; ?>
        <div class="profile-since">Membre depuis <?= $since ?> &nbsp;·&nbsp; <?= $lastLogin ?></div>
        <div class="hero-stats">
          <div class="hero-stat">
            <div class="hero-stat-val"><?= $totalLivres ?></div>
            <div class="hero-stat-lbl">Colis<br>livrés</div>
          </div>
          <div class="hero-stat">
            <div class="hero-stat-val" style="color:var(--orange)"><?= $noteMoy ?></div>
            <div class="hero-stat-lbl">Note<br>/ 5</div>
          </div>
          <div class="hero-stat">
            <div class="hero-stat-val" style="color:var(--green);font-size:.82rem"><?= $gainsTotal ?></div>
            <div class="hero-stat-lbl">Gains<br>total</div>
          </div>
        </div>
      </div>

      <!-- Menu -->
      <div class="menu-card">
        <?php
        $arrowSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>';
        $menus = [
          ['id'=>'informations',   'cls'=>'mi-green',  'label'=>'Mes informations',           'sub'=>'Modifier vos infos personnelles',
           'svg'=>'<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
          ['id'=>'gains',          'cls'=>'mi-orange', 'label'=>'Mes Gains',                  'sub'=>'Consulter vos revenus et paiements',
           'svg'=>'<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>'],
          ['id'=>'cgu',            'cls'=>'mi-navy',   'label'=>"Conditions d'utilisation",   'sub'=>"Consulter les conditions d'utilisation",
           'svg'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>'],
          ['id'=>'confidentialite','cls'=>'mi-blue',   'label'=>'Politique de Confidentialité','sub'=>'Consulter la politique de confidentialité',
           'svg'=>'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'],
          ['id'=>'support',        'cls'=>'mi-teal',   'label'=>'Aide et support',             'sub'=>'Contactez-nous',
           'svg'=>'<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>'],
        ];
        foreach ($menus as $m):
        ?>
        <div class="menu-item<?= $m['id']==='informations'?' active-tab':'' ?>"
             onclick="showTab('<?= $m['id'] ?>')" id="tab-<?= $m['id'] ?>">
          <div class="menu-icon <?= $m['cls'] ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $m['svg'] ?></svg>
          </div>
          <div class="menu-text">
            <strong><?= htmlspecialchars($m['label']) ?></strong>
            <span><?= htmlspecialchars($m['sub']) ?></span>
          </div>
          <div class="menu-arrow"><?= $arrowSvg ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Logout -->
      <a href="logout.php" class="logout-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        Se déconnecter
      </a>
    </div><!-- /left-col -->

    <!-- ══ RIGHT COLUMN ══ -->
    <div class="right-col">

      <!-- ─ Mes informations ─ -->
      <div class="panel" id="panel-informations">
        <div class="panel-header">
          <div class="phi mi-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--green-dark)">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
          </div>
          <div><h3>Mes informations</h3><p>Modifiez vos informations personnelles</p></div>
        </div>
        <div class="panel-body">
          <?php if ($successMsg): ?>
          <div class="alert alert-success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            <?= htmlspecialchars($successMsg) ?>
          </div>
          <?php endif; ?>
          <?php if ($errorMsg): ?>
          <div class="alert alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <?= htmlspecialchars($errorMsg) ?>
          </div>
          <?php endif; ?>
          <form method="POST">
            <input type="hidden" name="update_profile" value="1"/>
            <div class="form-grid">
              <div class="fg">
                <label>Nom complet</label>
                <input type="text" name="name" value="<?= $name ?>" placeholder="Votre nom" required/>
              </div>
              <div class="fg">
                <label>Téléphone (non modifiable)</label>
                <input type="text" value="<?= $phoneHtml ?>" readonly/>
              </div>
              <div class="fg">
                <label>Adresse e-mail</label>
                <input type="email" name="email" value="<?= $email ?>" placeholder="email@exemple.com"/>
              </div>
              <div class="fg">
                <label>Wilaya</label>
                <input type="text" name="wilaya" value="<?= $wilaya ?>" placeholder="Ex : Alger"/>
              </div>
              <div class="fg">
                <label>Véhicule</label>
                <input type="text" name="vehicule" value="<?= $veh ?>" placeholder="Ex : Moto, Voiture"/>
              </div>
              <div class="fg">
                <label>Membre depuis</label>
                <input type="text" value="<?= $since ?>" readonly/>
              </div>
            </div>
            <button type="submit" class="save-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <polyline points="17 21 17 13 7 13 7 21"/>
                <polyline points="7 3 7 8 15 8"/>
              </svg>
              Enregistrer les modifications
            </button>
          </form>
        </div>
      </div>

      <!-- ─ Mes Gains ─ -->
      <div class="panel" id="panel-gains" style="display:none">
        <div class="panel-header">
          <div class="phi mi-orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--orange-dark)">
              <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
          </div>
          <div><h3>Mes Gains</h3><p>Récapitulatif de vos revenus</p></div>
        </div>
        <div class="panel-body">
          <div class="gains-grid">
            <div class="gain-card">
              <div class="gain-card-val" style="color:var(--orange)"><?= $gainsTotal ?></div>
              <div class="gain-card-lbl">Gains total</div>
            </div>
            <div class="gain-card">
              <div class="gain-card-val" style="color:var(--green)"><?= $totalLivres ?></div>
              <div class="gain-card-lbl">Livraisons effectuées</div>
            </div>
            <div class="gain-card">
              <div class="gain-card-val" style="color:var(--navy)"><?= $noteMoy ?> ★</div>
              <div class="gain-card-lbl">Note moyenne</div>
            </div>
          </div>
          <p style="font-size:.84rem;color:var(--gray-text);line-height:1.65">
            Vos gains sont calculés automatiquement après chaque livraison confirmée. Pour toute question sur un paiement, contactez le support.
          </p>
        </div>
      </div>

      <!-- ─ CGU ─ -->
      <div class="panel" id="panel-cgu" style="display:none">
        <div class="panel-header">
          <div class="phi mi-navy">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--navy)">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
          </div>
          <div><h3>Conditions d'utilisation</h3><p>Dernière mise à jour : janvier 2025</p></div>
        </div>
        <div class="panel-body">
          <div class="prose-section">
            <div><h4>1. Acceptation des conditions</h4><p>En utilisant GoDash, vous acceptez les présentes conditions générales d'utilisation dans leur intégralité.</p></div>
            <hr class="prose-divider"/>
            <div><h4>2. Description du service</h4><p>GoDash est une plateforme de mise en relation entre livreurs indépendants et clients. GoDash agit en tant qu'intermédiaire et ne garantit pas la disponibilité permanente du service.</p></div>
            <hr class="prose-divider"/>
            <div><h4>3. Obligations du livreur</h4><p>Le livreur s'engage à effectuer les livraisons dans les délais convenus, à traiter les colis avec soin et à maintenir une conduite professionnelle.</p></div>
            <hr class="prose-divider"/>
            <div><h4>4. Rémunération</h4><p>La rémunération est calculée par livraison confirmée. GoDash se réserve le droit de modifier les tarifs avec un préavis de 15 jours.</p></div>
          </div>
        </div>
      </div>

      <!-- ─ Confidentialité ─ -->
      <div class="panel" id="panel-confidentialite" style="display:none">
        <div class="panel-header">
          <div class="phi mi-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#2563EB">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
          </div>
          <div><h3>Politique de Confidentialité</h3><p>Dernière mise à jour : janvier 2025</p></div>
        </div>
        <div class="panel-body">
          <div class="prose-section">
            <div><h4>Données collectées</h4><p>GoDash collecte votre numéro de téléphone, nom, adresse e-mail et données de localisation lors de vos livraisons, nécessaires au fonctionnement du service.</p></div>
            <hr class="prose-divider"/>
            <div><h4>Utilisation des données</h4><p>Vos données sont utilisées uniquement pour faciliter les livraisons, calculer vos gains et améliorer nos services. Elles ne sont jamais vendues à des tiers.</p></div>
            <hr class="prose-divider"/>
            <div><h4>Conservation</h4><p>Vos données sont conservées pendant la durée de votre compte et jusqu'à 12 mois après sa suppression.</p></div>
            <hr class="prose-divider"/>
            <div><h4>Vos droits</h4><p>Vous disposez d'un droit d'accès, de rectification et de suppression de vos données personnelles à tout moment.</p></div>
          </div>
        </div>
      </div>

      <!-- ─ Support ─ -->
      <div class="panel" id="panel-support" style="display:none">
        <div class="panel-header">
          <div class="phi mi-teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#0F766E">
              <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
          </div>
          <div><h3>Aide et support</h3><p>Notre équipe est disponible 7j/7</p></div>
        </div>
        <div class="panel-body">
          <div class="support-item">
            <div class="support-icon mi-orange">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--orange-dark)">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.18 2 2 0 0 1 3.6 1h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.69a16 16 0 0 0 6.37 6.37l.96-.96a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
              </svg>
            </div>
            <div class="support-text"><strong>Téléphone</strong><a href="tel:+213XXXXXXXXX">+213 XX XX XX XX</a></div>
          </div>
          <div class="support-item">
            <div class="support-icon mi-green">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--green-dark)">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
              </svg>
            </div>
            <div class="support-text"><strong>E-mail</strong><a href="mailto:support@godash.dz">support@godash.dz</a></div>
          </div>
          <div class="support-item">
            <div class="support-icon mi-blue">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#2563EB">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
              </svg>
            </div>
            <div class="support-text"><strong>Chat en direct</strong><span>Disponible de 8h à 20h</span></div>
          </div>
          <div class="support-item">
            <div class="support-icon mi-purple">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#7C3AED">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
              </svg>
            </div>
            <div class="support-text"><strong>FAQ</strong><a href="#">Consulter les questions fréquentes</a></div>
          </div>
        </div>
      </div>

    </div><!-- /right-col -->
  </div><!-- /page-body -->
</div><!-- /main -->

<script>
  const DAYS   = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
  const MONTHS = ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
  const d = new Date();
  document.getElementById('date-str').textContent =
    `${DAYS[d.getDay()]} ${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}`;

  const TABS = ['informations','gains','cgu','confidentialite','support'];
  function showTab(name) {
    TABS.forEach(t => {
      document.getElementById('panel-' + t).style.display = (t === name) ? 'block' : 'none';
      const el = document.getElementById('tab-' + t);
      if (el) el.classList.toggle('active-tab', t === name);
    });
    if (window.innerWidth <= 900)
      document.getElementById('panel-' + name).scrollIntoView({ behavior:'smooth', block:'start' });
  }

  <?php if ($successMsg || $errorMsg): ?>showTab('informations');<?php endif; ?>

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