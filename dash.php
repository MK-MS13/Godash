<?php
// ============================================
//  dashboard.php — Dashboard livreur GoDash
// ============================================
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    header('Location: login.html');
    exit;
}

$phone = $_SESSION['user_phone'] ?? '';

// ── Infos utilisateur depuis la DB ──────────────────────────────────────────
$pdo  = getPDO();
$stmt = $pdo->prepare('SELECT name, phone, wilaya, vehicule FROM users WHERE phone = ? LIMIT 1');
$stmt->execute([$phone]);
$user = $stmt->fetch();

$userName = !empty($user['name']) ? htmlspecialchars($user['name']) : 'Livreur';
$initial  = strtoupper(substr(trim($user['name'] ?? ''), 0, 1)) ?: 'L';

// ── Stats réelles depuis livraisons ─────────────────────────────────────────
$totalLivres = 0;
$enCours     = 0;
$noteMoy     = '—';
$gainsTotal  = '0 DA';
$gainsDuJour = '0 DA';

try {
    $stmtStats = $pdo->prepare("
        SELECT
            COUNT(CASE WHEN status = 'livre'    THEN 1 END)                           AS total_livres,
            COUNT(CASE WHEN status = 'en_cours' THEN 1 END)                           AS en_cours,
            ROUND(AVG(CASE WHEN note IS NOT NULL THEN note END), 1)                   AS note_moy,
            COALESCE(SUM(CASE WHEN status = 'livre' THEN gain ELSE 0 END), 0)         AS gains_total,
            COALESCE(SUM(CASE WHEN status = 'livre'
                               AND DATE(updated_at) = CURDATE()
                               THEN gain ELSE 0 END), 0)                              AS gains_jour
        FROM livraisons
        WHERE livreur_phone = ?
    ");
    $stmtStats->execute([$phone]);
    $s = $stmtStats->fetch();
    if ($s) {
        $totalLivres = (int)$s['total_livres'];
        $enCours     = (int)$s['en_cours'];
        $noteMoy     = $s['note_moy'] !== null ? number_format((float)$s['note_moy'], 1) : '—';
        $gainsTotal  = number_format((float)$s['gains_total'], 0, ',', ' ') . ' DA';
        $gainsDuJour = number_format((float)$s['gains_jour'],  0, ',', ' ') . ' DA';
    }
} catch (PDOException $e) { /* table absente → stats à zéro */ }

// ── 3 derniers colis ─────────────────────────────────────────────────────────
$derniersColis = [];
try {
    $stmtColis = $pdo->prepare("
        SELECT colis_id, destination, destinataire, status, gain, created_at
        FROM livraisons
        WHERE livreur_phone = ?
        ORDER BY created_at DESC
        LIMIT 3
    ");
    $stmtColis->execute([$phone]);
    $derniersColis = $stmtColis->fetchAll();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GoDash — Tableau de bord</title>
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
      --navy:         #1B2A4A;
      --navy-light:   #2C4068;
      --gray-bg:      #F4F7F9;
      --gray-border:  #E0E7EF;
      --gray-text:    #8A9BB0;
      --white:        #FFFFFF;
      --sidebar-w:    240px;
    }

    body { font-family: 'DM Sans', sans-serif; background: var(--gray-bg); color: var(--navy); min-height: 100vh; display: flex; }

    /* ══ SIDEBAR ══ */
    .sidebar { width: var(--sidebar-w); background: var(--navy); min-height: 100vh; display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; transition: transform .3s ease; }
    .sidebar-brand { padding: 28px 24px 24px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid rgba(255,255,255,.08); }
    .logo-box { width: 38px; height: 38px; background: var(--green); border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; box-shadow: 0 0 16px rgba(46,204,113,.35); }
    .logo-box svg { width: 20px; height: 20px; }
    .brand-name { font-family: 'Nunito', sans-serif; font-size: 1.25rem; font-weight: 900; color: var(--white); }
    .sidebar-nav { flex: 1; padding: 20px 12px; display: flex; flex-direction: column; gap: 4px; }
    .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 12px; text-decoration: none; color: rgba(255,255,255,.55); font-size: .9rem; font-weight: 500; transition: background .2s, color .2s; cursor: pointer; border: none; background: none; width: 100%; text-align: left; }
    .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
    .nav-item:hover { background: rgba(255,255,255,.07); color: var(--white); }
    .nav-item.active { background: var(--orange); color: var(--white); box-shadow: 0 4px 16px rgba(249,115,22,.4); }
    .sidebar-footer { padding: 16px 12px 24px; border-top: 1px solid rgba(255,255,255,.08); }

    /* ══ MAIN ══ */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
    .topbar { background: var(--white); border-bottom: 1px solid var(--gray-border); padding: 0 36px; height: 68px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
    .topbar-left h2 { font-family: 'Nunito', sans-serif; font-size: 1.1rem; font-weight: 800; }
    .topbar-left p  { font-size: .78rem; color: var(--gray-text); }
    .topbar-right   { display: flex; align-items: center; gap: 14px; }

    .avail-badge { display: flex; align-items: center; gap: 8px; background: var(--gray-bg); border: 1px solid var(--gray-border); border-radius: 20px; padding: 6px 14px 6px 10px; font-size: .82rem; font-weight: 600; color: var(--gray-text); cursor: pointer; transition: all .2s; user-select: none; }
    .avail-badge.online { background: var(--green-light); border-color: rgba(46,204,113,.3); color: var(--green-dark); }
    .avail-badge .dot   { width: 8px; height: 8px; border-radius: 50%; background: var(--gray-border); transition: background .2s; }
    .avail-badge.online .dot { background: var(--green); }

    .avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--green); color: var(--white); font-family: 'Nunito', sans-serif; font-weight: 800; font-size: 1rem; display: grid; place-items: center; cursor: pointer; flex-shrink: 0; text-decoration: none; }

    .page-body { padding: 32px 36px; display: flex; flex-direction: column; gap: 24px; }

    /* Welcome */
    .welcome-banner { background: var(--navy); border-radius: 20px; padding: 30px 36px; display: flex; align-items: center; justify-content: space-between; position: relative; overflow: hidden; }
    .welcome-banner::before { content: ''; position: absolute; inset: 0; background: radial-gradient(ellipse 50% 100% at 92% 50%, rgba(249,115,22,.2) 0%, transparent 65%), radial-gradient(ellipse 40% 80% at 5% 50%, rgba(46,204,113,.12) 0%, transparent 60%); }
    .welcome-text { position: relative; }
    .welcome-text h1 { font-family: 'Nunito', sans-serif; font-size: 1.75rem; font-weight: 900; color: var(--white); margin-bottom: 6px; }
    .welcome-text p  { color: rgba(255,255,255,.6); font-size: .9rem; }
    .avatar-lg { width: 54px; height: 54px; border-radius: 50%; background: var(--green); color: var(--white); font-family: 'Nunito', sans-serif; font-weight: 900; font-size: 1.4rem; display: grid; place-items: center; position: relative; box-shadow: 0 0 0 4px rgba(46,204,113,.3); }

    /* Stats */
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .stat-card { background: var(--white); border: 1px solid var(--gray-border); border-radius: 16px; padding: 22px 20px; display: flex; flex-direction: column; gap: 10px; transition: transform .2s, box-shadow .2s; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(27,42,74,.08); }
    .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; }
    .stat-icon.green  { background: var(--green-light); }
    .stat-icon.orange { background: var(--orange-light); }
    .stat-icon.navy   { background: rgba(27,42,74,.08); }
    .stat-icon.green svg  { color: var(--green);  width:22px;height:22px; }
    .stat-icon.orange svg { color: var(--orange); width:22px;height:22px; }
    .stat-icon.navy svg   { color: var(--navy);   width:22px;height:22px; }
    .stat-val   { font-family: 'Nunito', sans-serif; font-size: 2rem; font-weight: 900; line-height: 1; }
    .stat-label { font-size: .8rem; color: var(--gray-text); }

    /* Dispo */
    .dispo-card { background: var(--white); border: 1px solid var(--gray-border); border-radius: 16px; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; }
    .dispo-info h3 { font-family:'Nunito',sans-serif; font-size:1rem; font-weight:800; margin-bottom:3px; }
    .dispo-info p  { font-size:.82rem; color:var(--gray-text); }
    .dispo-info p.online-txt { color:var(--green-dark); font-weight:600; }
    .toggle-wrap { position:relative; width:52px; height:28px; cursor:pointer; }
    .toggle-wrap input { opacity:0; width:0; height:0; }
    .toggle-slider { position:absolute; inset:0; background:var(--gray-border); border-radius:99px; transition:background .3s; }
    .toggle-slider::before { content:''; position:absolute; width:22px; height:22px; left:3px; top:3px; background:var(--white); border-radius:50%; transition:transform .3s; box-shadow:0 2px 6px rgba(0,0,0,.2); }
    .toggle-wrap input:checked + .toggle-slider { background:var(--green); }
    .toggle-wrap input:checked + .toggle-slider::before { transform:translateX(24px); }

    /* Action cards */
    .action-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .action-card { border-radius: 18px; padding: 24px 28px; position: relative; overflow: hidden; }
    .action-card.green-card  { background: var(--green); }
    .action-card.orange-card { background: var(--orange); }
    .action-card::after { content:''; position:absolute; right:-20px; bottom:-20px; width:100px; height:100px; border-radius:50%; background:rgba(255,255,255,.1); }
    .ac-label { font-size:.8rem; font-weight:600; color:rgba(255,255,255,.8); margin-bottom:8px; }
    .ac-val   { font-family:'Nunito',sans-serif; font-size:2.2rem; font-weight:900; color:var(--white); line-height:1; margin-bottom:5px; }
    .ac-sub   { font-size:.78rem; color:rgba(255,255,255,.75); }
    .ac-icon  { position:absolute; right:20px; top:50%; transform:translateY(-50%); opacity:.3; }
    .ac-icon svg { width:36px; height:36px; color:white; }

    /* Colis */
    .section-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
    .section-header h2 { font-family:'Nunito',sans-serif; font-size:1.1rem; font-weight:800; }
    .voir-tout { font-size:.85rem; font-weight:600; color:var(--gray-text); text-decoration:none; transition:color .2s; }
    .voir-tout:hover { color:var(--orange); }
    .colis-list { display:flex; flex-direction:column; gap:10px; }
    .coli-card { background:var(--white); border:1px solid var(--gray-border); border-radius:14px; padding:16px 20px; display:flex; align-items:center; gap:16px; transition:transform .2s, box-shadow .2s; cursor:pointer; }
    .coli-card:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(27,42,74,.08); }
    .coli-icon { width:44px; height:44px; border-radius:11px; background:var(--orange-light); display:grid; place-items:center; flex-shrink:0; }
    .coli-icon svg { width:20px; height:20px; color:var(--orange); }
    .coli-info  { flex:1; }
    .coli-id    { font-family:'Nunito',sans-serif; font-size:.95rem; font-weight:800; margin-bottom:2px; }
    .coli-dest  { font-size:.88rem; font-weight:600; margin-bottom:3px; }
    .coli-meta  { font-size:.76rem; color:var(--gray-text); }
    .coli-meta span { color:var(--navy); font-weight:600; }
    .badge { font-size:.73rem; font-weight:700; padding:4px 10px; border-radius:20px; white-space:nowrap; }
    .badge-green  { background:var(--green-light);  color:var(--green-dark); }
    .badge-orange { background:var(--orange-light); color:var(--orange-dark); }
    .badge-navy   { background:rgba(27,42,74,.08);  color:var(--navy-light); }
    .empty-state { background:var(--white); border:1px dashed var(--gray-border); border-radius:14px; padding:40px; text-align:center; color:var(--gray-text); font-size:.88rem; line-height:1.6; }

    .hamburger { display:none; background:none; border:none; cursor:pointer; padding:4px; color:var(--navy); }
    .hamburger svg { width:24px; height:24px; }
    .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:90; }
    .sidebar-overlay.open { display:block; }

    @keyframes fadeUp { from { opacity:0; transform:translateY(18px); } to { opacity:1; transform:translateY(0); } }
    .page-body > * { animation:fadeUp .42s ease both; }
    .page-body > *:nth-child(1){ animation-delay:.05s; }
    .page-body > *:nth-child(2){ animation-delay:.10s; }
    .page-body > *:nth-child(3){ animation-delay:.15s; }
    .page-body > *:nth-child(4){ animation-delay:.20s; }
    .page-body > *:nth-child(5){ animation-delay:.25s; }
    .page-body > *:nth-child(6){ animation-delay:.30s; }

    @media (max-width:1024px) { .stats-row { grid-template-columns:repeat(2,1fr); } }
    @media (max-width:768px) {
      .sidebar { transform:translateX(-100%); }
      .sidebar.open { transform:translateX(0); box-shadow:8px 0 32px rgba(0,0,0,.3); }
      .hamburger { display:flex; align-items:center; }
      .main { margin-left:0; }
      .topbar { padding:0 20px; }
      .page-body { padding:20px; }
      .action-row { grid-template-columns:1fr; }
      .welcome-banner { padding:24px; }
      .welcome-text h1 { font-size:1.4rem; }
    }
    @media (max-width:560px) { .stats-row { grid-template-columns:1fr; } }
  </style>
</head>
<body>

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
    <a href="dashboard.php" class="nav-item active">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Accueil
    </a>
    <a href="demande.php" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
      Demandes
    </a>
    <a href="#" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      Historique
    </a>
    <a href="profil.php" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Profil
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="nav-item" style="color:rgba(255,100,100,.75)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Se déconnecter
    </a>
  </div>
</aside>

<div class="sidebar-overlay" id="overlay" onclick="closeSidebar()"></div>

<div class="main">
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:14px">
      <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="topbar-left">
        <h2>Tableau de bord</h2>
        <p id="date-str">—</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="avail-badge" id="avail-badge" onclick="toggleAvail()">
        <span class="dot"></span>
        <span id="avail-txt">Hors ligne</span>
      </div>
      <a href="profil.php" class="avatar"><?= $initial ?></a>
    </div>
  </header>

  <div class="page-body">

    <!-- ① Salutation dynamique -->
    <div class="welcome-banner">
      <div class="welcome-text">
        <h1>Salut, <?= $userName ?> ! 👋</h1>
        <p>Prêt pour une nouvelle journée de livraison ?</p>
      </div>
      <div class="avatar-lg"><?= $initial ?></div>
    </div>

    <!-- ② Stats réelles depuis la DB -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon green">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div class="stat-val"><?= $totalLivres ?></div>
        <div class="stat-label">Colis livrés</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange">
          <svg viewBox="0 0 24 24" fill="currentColor" stroke="none"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </div>
        <div class="stat-val" style="color:var(--orange)"><?= $noteMoy ?></div>
        <div class="stat-label">Note moyenne</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon navy">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
        <div class="stat-val"><?= $gainsTotal ?></div>
        <div class="stat-label">Gains total</div>
      </div>
    </div>

    <!-- ③ Disponibilité -->
    <div class="dispo-card">
      <div class="dispo-info">
        <h3>Disponibilité</h3>
        <p id="dispo-sub">Vous ne recevez pas de demandes</p>
      </div>
      <label class="toggle-wrap">
        <input type="checkbox" id="dispo-toggle" onchange="toggleAvailFromCheckbox()"/>
        <span class="toggle-slider"></span>
      </label>
    </div>

    <!-- ④ Colis en cours + Gains du jour -->
    <div class="action-row">
      <div class="action-card green-card">
        <div class="ac-label">Colis en cours</div>
        <div class="ac-val"><?= $enCours ?></div>
        <div class="ac-sub">À livrer</div>
        <div class="ac-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
      </div>
      <div class="action-card orange-card">
        <div class="ac-label">Gains du jour</div>
        <div class="ac-val"><?= $gainsDuJour ?></div>
        <div class="ac-sub">Total cumulé : <?= $gainsTotal ?></div>
        <div class="ac-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
      </div>
    </div>

    <!-- ⑤ 3 derniers colis depuis la DB -->
    <div>
      <div class="section-header">
        <h2>Mes colis récents</h2>
        <a href="#" class="voir-tout">Voir tout</a>
      </div>
      <div class="colis-list">
        <?php
        $badges = [
          'en_cours' => ['badge-green',  'En livraison'],
          'attente'  => ['badge-orange', 'En attente'],
          'livre'    => ['badge-navy',   'Livré'],
          'annule'   => ['badge-orange', 'Annulé'],
        ];
        if (empty($derniersColis)): ?>
          <div class="empty-state">
            Aucun colis pour le moment.<br>Vos prochaines livraisons apparaîtront ici.
          </div>
        <?php else:
          foreach ($derniersColis as $c):
            $st = $c['status'] ?? 'attente';
            [$cls, $lbl] = $badges[$st] ?? ['badge-orange','En attente'];
            $dateStr = date('d/m/Y à H:i', strtotime($c['created_at']));
        ?>
          <div class="coli-card">
            <div class="coli-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </div>
            <div class="coli-info">
              <div class="coli-id"><?= htmlspecialchars($c['colis_id']) ?></div>
              <div class="coli-dest"><?= htmlspecialchars($c['destination']) ?></div>
              <div class="coli-meta">
                Destinataire : <span><?= htmlspecialchars($c['destinataire']) ?></span>
                &nbsp;·&nbsp; <?= $dateStr ?>
                <?php if ($c['gain'] > 0): ?>
                  &nbsp;·&nbsp; Gain : <span><?= number_format((float)$c['gain'], 0, ',', ' ') ?> DA</span>
                <?php endif; ?>
              </div>
            </div>
            <span class="badge <?= $cls ?>"><?= $lbl ?></span>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

  </div>
</div>

<script>
  const DAYS   = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
  const MONTHS = ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
  const d = new Date();
  document.getElementById('date-str').textContent =
    `${DAYS[d.getDay()]} ${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}`;

  let isOnline = false;
  function setAvail(v) {
    isOnline = v;
    document.getElementById('avail-badge').classList.toggle('online', isOnline);
    document.getElementById('avail-txt').textContent = isOnline ? 'En ligne' : 'Hors ligne';
    const sub = document.getElementById('dispo-sub');
    sub.textContent = isOnline ? 'Vous recevez des demandes' : 'Vous ne recevez pas de demandes';
    sub.className   = isOnline ? 'online-txt' : '';
    document.getElementById('dispo-toggle').checked = isOnline;
  }
  function toggleAvail()             { setAvail(!isOnline); }
  function toggleAvailFromCheckbox() { setAvail(document.getElementById('dispo-toggle').checked); }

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