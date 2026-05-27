<?php
// ============================================
//  demandes.php — Page des demandes livreur
// ============================================
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    header('Location: login.html');
    exit;
}

$phone   = htmlspecialchars($_SESSION['user_phone'] ?? '');
$initial = strtoupper(substr(preg_replace('/\D/', '', $phone), -1)) ?: 'L';

// Données de démo — à remplacer par une vraie requête SQL
$demandes = [
    ['id'=>'CMD-020','ville'=>'Chlef, Algeria',  'client'=>'Bahaa Gueroumi','type'=>'Express','de'=>'Sétif, Algeria',  'vers'=>'Chlef, Algeria',  'status'=>'attente'],
    ['id'=>'CMD-017','ville'=>'Tipaza, Algeria', 'client'=>'Bahaa Gueroumi','type'=>'Express','de'=>'Alger, Algeria',  'vers'=>'Tipaza, Algeria', 'status'=>'attente'],
    ['id'=>'CMD-023','ville'=>'Oran, Algeria',   'client'=>'Karim Mansouri','type'=>'Standard','de'=>'Alger, Algeria', 'vers'=>'Oran, Algeria',   'status'=>'attente'],
    ['id'=>'CMD-031','ville'=>'Annaba, Algeria', 'client'=>'Sofiane Hadj',  'type'=>'Express','de'=>'Constantine','vers'=>'Annaba, Algeria',  'status'=>'attente'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GoDash — Demandes</title>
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
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }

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
    .page-body { padding: 32px 36px; display: flex; flex-direction: column; gap: 24px; }

    /* Header row */
    .page-header {
      display: flex; align-items: center; justify-content: space-between;
    }
    .page-header h1 {
      font-family: 'Nunito', sans-serif;
      font-size: 1.6rem; font-weight: 900;
    }

    .badge-count {
      background: var(--orange-light);
      color: var(--orange-dark);
      font-size: .8rem; font-weight: 700;
      padding: 4px 12px; border-radius: 20px;
    }

    /* Filter tabs */
    .filter-tabs {
      display: flex; gap: 8px;
    }
    .tab {
      padding: 8px 18px; border-radius: 20px;
      font-size: .85rem; font-weight: 600;
      border: 1.5px solid var(--gray-border);
      background: var(--white); color: var(--gray-text);
      cursor: pointer; transition: all .2s;
    }
    .tab:hover { border-color: var(--orange); color: var(--orange); }
    .tab.active { background: var(--orange); border-color: var(--orange); color: var(--white); }

    /* ══ DEMANDES GRID ══ */
    .demandes-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    /* ── Demande card ── */
    .card {
      background: var(--white);
      border: 1px solid var(--gray-border);
      border-radius: 18px;
      padding: 22px;
      display: flex;
      flex-direction: column;
      gap: 16px;
      transition: transform .2s, box-shadow .2s;
      position: relative;
      overflow: hidden;
    }
    .card:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(27,42,74,.1); }

    /* accent strip */
    .card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: var(--orange);
      border-radius: 18px 18px 0 0;
    }

    /* Card header */
    .card-header {
      display: flex; align-items: center; gap: 14px;
    }

    .cmd-icon {
      width: 48px; height: 48px; border-radius: 13px;
      background: var(--gray-bg);
      border: 1px solid var(--gray-border);
      display: grid; place-items: center; flex-shrink: 0;
    }
    .cmd-icon svg { width: 22px; height: 22px; color: var(--gray-text); }

    .cmd-meta { flex: 1; }
    .cmd-id {
      font-family: 'Nunito', sans-serif;
      font-size: 1rem; font-weight: 800; color: var(--navy);
      margin-bottom: 2px;
    }
    .cmd-ville { font-size: .82rem; color: var(--gray-text); }

    .status-badge {
      font-size: .73rem; font-weight: 700;
      padding: 4px 11px; border-radius: 20px;
      background: var(--gray-bg);
      color: var(--gray-text);
      border: 1px solid var(--gray-border);
      white-space: nowrap;
      flex-shrink: 0;
    }
    .status-badge.attente { background: rgba(249,115,22,.1); color: var(--orange-dark); border-color: rgba(249,115,22,.25); }
    .status-badge.accepte { background: var(--green-light); color: var(--green-dark); border-color: rgba(46,204,113,.25); }
    .status-badge.refuse  { background: var(--red-light);   color: var(--red-dark);   border-color: rgba(239,68,68,.25); }

    /* Card details */
    .card-details {
      display: flex; flex-direction: column; gap: 7px;
      padding: 14px 16px;
      background: var(--gray-bg);
      border-radius: 12px;
    }

    .detail-row {
      display: flex; align-items: flex-start; gap: 8px;
      font-size: .84rem;
    }
    .detail-label { color: var(--gray-text); min-width: 68px; flex-shrink: 0; }
    .detail-val   { color: var(--navy); font-weight: 600; }

    .route-row {
      display: flex; align-items: center; gap: 6px;
      font-size: .82rem; color: var(--navy); font-weight: 500;
    }
    .route-row svg { width: 15px; height: 15px; color: var(--orange); flex-shrink: 0; }
    .route-arrow { color: var(--gray-text); margin: 0 2px; }

    .type-badge {
      display: inline-flex; align-items: center; gap: 4px;
      font-size: .75rem; font-weight: 700;
      padding: 2px 8px; border-radius: 8px;
    }
    .type-express  { background: rgba(239,68,68,.1); color: var(--red-dark); }
    .type-standard { background: var(--green-light); color: var(--green-dark); }

    /* Card actions */
    .card-actions { display: flex; gap: 10px; }

    .btn-accept, .btn-refuse {
      flex: 1; padding: 11px;
      border: none; border-radius: 12px;
      font-family: 'Nunito', sans-serif;
      font-size: .9rem; font-weight: 800;
      cursor: pointer;
      transition: transform .15s, box-shadow .2s, opacity .2s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .btn-accept { background: var(--green); color: var(--white); box-shadow: 0 4px 14px rgba(46,204,113,.3); }
    .btn-refuse { background: var(--red);   color: var(--white); box-shadow: 0 4px 14px rgba(239,68,68,.3); }
    .btn-accept:hover { background: var(--green-dark); transform: translateY(-1px); box-shadow: 0 6px 18px rgba(46,204,113,.4); }
    .btn-refuse:hover { background: var(--red-dark);   transform: translateY(-1px); box-shadow: 0 6px 18px rgba(239,68,68,.4); }
    .btn-accept:active, .btn-refuse:active { transform: translateY(0); }

    .btn-accept svg, .btn-refuse svg { width: 16px; height: 16px; }

    /* Disabled state after action */
    .card.done { opacity: .55; pointer-events: none; }
    .card.done-accept::before { background: var(--green); }
    .card.done-refuse::before { background: var(--red); }

    /* Empty state */
    .empty-state {
      grid-column: 1 / -1;
      text-align: center; padding: 60px 20px;
      color: var(--gray-text);
    }
    .empty-state svg { width: 56px; height: 56px; margin-bottom: 16px; opacity: .4; }
    .empty-state h3 { font-family:'Nunito',sans-serif; font-size:1.1rem; font-weight:800; margin-bottom:6px; color:var(--navy); }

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

    /* Overlay sidebar mobile */
    .sidebar-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.45); z-index: 90;
    }
    .sidebar-overlay.open { display: block; }

    /* Animations */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .card { animation: fadeUp .4s ease both; }
    .card:nth-child(1){ animation-delay:.05s; }
    .card:nth-child(2){ animation-delay:.10s; }
    .card:nth-child(3){ animation-delay:.15s; }
    .card:nth-child(4){ animation-delay:.20s; }

    /* ══ RESPONSIVE ══ */
    @media (max-width: 1100px) {
      .demandes-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); box-shadow: 8px 0 32px rgba(0,0,0,.3); }
      .hamburger { display: flex; align-items: center; }
      .main { margin-left: 0; }
      .topbar { padding: 0 20px; }
      .page-body { padding: 20px; }
      .filter-tabs { flex-wrap: wrap; }
    }
    @media (max-width: 480px) {
      .page-header { flex-direction: column; align-items: flex-start; gap: 8px; }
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
    <a href="demandes.php" class="nav-item active">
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
      <div>
        <h2>Demandes</h2>
        <p>Gérez vos demandes de livraison</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="avatar"><?= $initial ?></div>
    </div>
  </header>

  <div class="page-body">

    <!-- Page header -->
    <div class="page-header">
      <h1>Demandes en attente</h1>
      <span class="badge-count" id="count-badge"><?= count($demandes) ?> demandes</span>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
      <button class="tab active" onclick="filterCards('all', this)">Toutes</button>
      <button class="tab" onclick="filterCards('attente', this)">En attente</button>
      <button class="tab" onclick="filterCards('accepte', this)">Acceptées</button>
      <button class="tab" onclick="filterCards('refuse', this)">Refusées</button>
    </div>

    <!-- Demandes grid -->
    <div class="demandes-grid" id="demandes-grid">

      <?php foreach ($demandes as $i => $d):
        $typeClass = strtolower($d['type']) === 'express' ? 'type-express' : 'type-standard';
      ?>
      <div class="card" data-status="attente" data-id="<?= $d['id'] ?>">

        <!-- Header -->
        <div class="card-header">
          <div class="cmd-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            </svg>
          </div>
          <div class="cmd-meta">
            <div class="cmd-id"><?= htmlspecialchars($d['id']) ?></div>
            <div class="cmd-ville"><?= htmlspecialchars($d['ville']) ?></div>
          </div>
          <span class="status-badge attente">En attente</span>
        </div>

        <!-- Details -->
        <div class="card-details">
          <div class="detail-row">
            <span class="detail-label">Client :</span>
            <span class="detail-val"><?= htmlspecialchars($d['client']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Livraison :</span>
            <span class="detail-val">
              <span class="type-badge <?= $typeClass ?>"><?= htmlspecialchars($d['type']) ?></span>
            </span>
          </div>
          <div class="route-row">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
              <circle cx="12" cy="10" r="3"/>
            </svg>
            <?= htmlspecialchars($d['de']) ?>
            <span class="route-arrow">→</span>
            <?= htmlspecialchars($d['vers']) ?>
          </div>
        </div>

        <!-- Actions -->
        <div class="card-actions">
          <button class="btn-accept" onclick="handleAction('<?= $d['id'] ?>', 'accepte', this)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            Accepter
          </button>
          <button class="btn-refuse" onclick="handleAction('<?= $d['id'] ?>', 'refuse', this)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
            Refuser
          </button>
        </div>

      </div>
      <?php endforeach; ?>

    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
  /* ── Accept / Refuse ── */
  // Données des demandes pour la redirection
  const demandesData = {
    <?php foreach ($demandes as $d): ?>
    '<?= $d['id'] ?>': {
      id:     '<?= $d['id'] ?>',
      client: '<?= addslashes($d['client']) ?>',
      type:   '<?= $d['type'] ?>',
      de:     '<?= addslashes($d['de']) ?>',
      vers:   '<?= addslashes($d['vers']) ?>',
      ville:  '<?= addslashes($d['ville']) ?>',
    },
    <?php endforeach; ?>
  };

  function handleAction(id, action, btn) {
    const card = btn.closest('.card');

    // Animation de confirmation
    card.style.transition = 'opacity .3s, transform .3s';
    card.style.opacity    = '.6';
    card.style.transform  = 'scale(.98)';

    if (action === 'accepte') {
      // Toast rapide puis redirection vers livraison.php
      showToast(`✅ Commande ${id} acceptée !`, 'var(--green)');
      const d = demandesData[id] || {};
      const params = new URLSearchParams({
        id:     d.id    || id,
        client: d.client|| '',
        type:   d.type  || 'Standard',
        de:     d.de    || '',
        vers:   d.vers  || '',
        ville:  d.ville || '',
      });
      setTimeout(() => {
        window.location.href = 'livraison.php?' + params.toString();
      }, 700);
      return;
    }

    setTimeout(() => {
      card.dataset.status = action;
      card.classList.add('done', 'done-refuse');

      // Mettre à jour le badge de statut
      const badge = card.querySelector('.status-badge');
      badge.className = 'status-badge refuse';
      badge.textContent = 'Refusée';

      // Désactiver les boutons
      card.querySelectorAll('button').forEach(b => b.disabled = true);

      card.style.opacity   = '';
      card.style.transform = '';

      showToast(`❌ Commande ${id} refusée.`, 'var(--red)');
      updateCount();
    }, 300);
  }

  /* ── Filtres ── */
  function filterCards(status, tabEl) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    tabEl.classList.add('active');

    document.querySelectorAll('.card').forEach(card => {
      if (status === 'all' || card.dataset.status === status) {
        card.style.display = '';
      } else {
        card.style.display = 'none';
      }
    });
  }

  /* ── Compteur ── */
  function updateCount() {
    const n = document.querySelectorAll('.card[data-status="attente"]').length;
    document.getElementById('count-badge').textContent =
      n + (n > 1 ? ' demandes' : ' demande');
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