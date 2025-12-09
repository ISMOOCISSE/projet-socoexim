<?php
// fournisseurs/view_bondecommandevehicule.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../connexion/connexion.php'); exit; }

// Nom complet de l'utilisateur connecté (pour "Enregistré par")
$currentUserName = '';
if ($userId > 0) {
  if ($rs = mysqli_query($link, "SELECT nom, prenom FROM users WHERE id = " . (int)$userId . " LIMIT 1")) {
    if ($u = $rs->fetch_assoc()) {
      $currentUserName = trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? ''));
    }
    mysqli_free_result($rs); 
  }
}

/* ===== Helpers DB ===== */
function qrows(mysqli $link, string $sql): array {
  $arr = [];
  if ($rs = mysqli_query($link, $sql)) {
    while ($r = $rs->fetch_assoc()) $arr[] = $r;
  }
  return $arr;
}
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Sélections pour <select> */
$CHANTIERS = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Chantier #',id)) AS lib FROM chantiers ORDER BY lib ASC");
$VEHICS      = qrows($link, "SELECT id, nom, matricule, COALESCE(NULLIF(nom,''),CONCAT('Vehicule #',id)) AS lib FROM vehicule ORDER BY lib ASC");
$FOURS     = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Fournisseur #',id)) AS lib FROM fournisseurs ORDER BY lib ASC");


/* Inventaire de profils (demandeur) via matricule */
$DEMANDEURS = qrows($link, "
  SELECT 'Architecte'       AS role, matricule, name, photo FROM architectes
  UNION ALL SELECT 'Prestataire',      matricule, name, photo FROM prestataires
  UNION ALL SELECT 'Ouvrier',          matricule, name, photo FROM ouvriers
  UNION ALL SELECT 'Technicien',       matricule, name, photo FROM techniciens
  UNION ALL SELECT 'Comptable',        matricule, name, photo FROM comptables
  UNION ALL SELECT 'Gest. stock',      matricule, name, photo FROM gestionnairedestocks
  UNION ALL SELECT 'Chauffeur',        matricule, name, photo FROM chauffeurs
  UNION ALL SELECT 'Assist. dir.',     matricule, name, photo FROM assistantdirections
  UNION ALL SELECT 'Informaticien',    matricule, name, photo FROM informaticiens
  ORDER BY role ASC, name ASC, matricule ASC
");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Catalogue — Bon de commande véhicule</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">
<style>
:root{--b:#e5e7eb;--muted:#6b7280}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);background-attachment:fixed;font:11px system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;color:#111}
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}

/* panneaux */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}
.scroll .content{
  height:57vh;
  overflow:auto;
  padding:8px 6px 10px;
  position:relative; /* +++ AJOUT pour le sticky des filtres */
}


/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}
.btn:disabled{opacity:.4;cursor:not-allowed}

/* inputs */
.input,input[type="text"],input[type="date"],input[type="number"],select,textarea{width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px}
select{appearance:auto} textarea{min-height:90px;resize:vertical}

/* liste gauche */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer;color:inherit;text-decoration:none}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.avatar{width:44px;height:44px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f1f5f9;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-weight:800}
.avatar img{width:100%;height:100%;display:block;object-fit:cover}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.metaCol{display:flex;flex-direction:column;gap:3px;min-width:0}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}

/* badges statut */
.status-pill{
  display:inline-flex;
  align-items:center;
  padding:3px 8px;
  border-radius:999px;
  font-size:9px;
  font-weight:600;
  border:1px solid transparent;
  white-space:nowrap;
}
.status-attente{
  background:#fff1e68a;
  border-color:#b8720e;
  color:#92400E;
}
.status-valider{
  background:#DCFCE7;
  border-color:#4ADE80;
  color:#166534;
}
.status-refuser{
  background:#FEE2E2;
  border-color:#FCA5A5;
  color:#991B1B;
}
/* +++ NOUVEAU : statut annulé */
.status-annuler{
  background:#E5E7EB;
  border-color:#9CA3AF;
  color:#374151;
}

/* +++ NOUVEAU : barre de filtres statut (picker) */
.status-filter-wrap{
  position:sticky;
  top:0;
  z-index:5;
  padding-bottom:6px;
  margin-bottom:8px;
  background:linear-gradient(to bottom,#ffffff 80%,rgba(255,255,255,0));
}

.status-filter-bar{
  display:flex;
  flex-wrap:wrap;
  gap:6px;
  align-items:center;
  font-size:10px;
}

.status-filter-bar button{
  border-radius:999px;
  border:1px solid #e5e7eb;
  padding:5px 10px;
  background:#f9fafb;
  cursor:pointer;
  font:inherit;
  color:#374151;
  transition:background .15s ease, box-shadow .15s ease, color .15s ease, transform .12s ease;
}

.status-filter-bar button:hover{
  background:#ffffff;
  box-shadow:0 4px 10px rgba(0,0,0,.06);
  transform:translateY(-1px);
}

.status-filter-bar button.is-active{
  background:#111827;
  color:#ffffff;
  border-color:#111827;
  box-shadow:0 6px 14px rgba(0,0,0,.18);
}


/* FLASH */
.flash-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(17,24,39,.42);backdrop-filter:blur(3px);z-index:9999}
.flash-overlay.open{display:flex}
.flash-modal{width:min(640px,94vw);background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);overflow:hidden}
.flash-modal header{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #f0f0f0}
.flash-modal .content{padding:16px;line-height:1.55;color:#111}
.flash-modal .actions{display:flex;justify-content:flex-end;gap:10px;padding:0 16px 16px}
.meta{color:var(--muted)}
</style>

<style>
/* ===== Slider base ===== */
.chip-slider {
  position: relative;
  width: 100%;
  font-size: 11px;
  margin: 1rem 0px;
}

/* Flèches */
.chip-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border: 0;
  border-radius: 50%;
  cursor: pointer;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(0deg, #000 10%, #2e2e2e 65%, #474747 100%);
  box-shadow:
    0 1px 0 rgba(255, 255, 255, .9) inset,
    0 4px 12px rgba(0, 0, 0, .22),
    0 1px 2px rgba(0, 0, 0, .18);
  transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
}

.chip-nav img {
  width: 16px;
  height: 16px;
  display: block;
  filter: brightness(0) invert(1);
}

.chip-nav--left { left: 6px }
.chip-nav--right{ right: 6px }

.chip-nav:hover{ transform: translateY(-50%) scale(1.03) }
.chip-nav:disabled{ opacity:.3; pointer-events:none }

/* Piste (nowrap + responsive) */
.chip-track {
  list-style: none;
  margin: 0;
  padding: 8px 44px;
  display: flex;
  gap: 8px;
  flex-wrap: nowrap;
  overflow-x: auto;
  overflow-y: hidden;
  scroll-behavior: smooth;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: contain;
}
.chip-track::-webkit-scrollbar{display:none}
.chip-track{scrollbar-width:none}

/* Items */
.chip {
  display: inline-block;
  padding: 8px 12px;
  border-radius: 999px;
  border: 1px solid rgba(0, 0, 0, .08);
  white-space: nowrap;
  background:
    linear-gradient(180deg, rgba(255, 255, 255, .98) 0%, rgba(247, 247, 247, .98) 55%, #f7f9ffff 100%);
  box-shadow:
    0 1px 0 rgba(255, 255, 255, .9) inset,
    0 10px 20px rgba(0, 0, 0, .05),
    0 1px 3px rgba(0, 0, 0, .12);
  color: #222;
  font: inherit;
  cursor: pointer;
  transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
}
.chip:hover{
  transform:scale(1.04);
  box-shadow:
    0 1px 0 rgba(255, 255, 255, .9) inset,
    0 12px 24px rgba(0, 0, 0, .08),
    0 2px 6px rgba(0, 0, 0, .14);
}
.chip:focus-visible{
  outline:2px solid #b9d4ff;
  outline-offset:2px
}

.badge-role{
  background:#eef2ff;
  border-color:#c7d2fe;
  color:#1d4ed8;
}

   /* Badge de notification */
        .badge-notif {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            margin-left: 6px;

            font-size: 10px;
            font-weight: 700;
            color: #ffffffff;
            /* rouge foncé pour le texte */

            border-radius: 100%;
            /* bien rond */
            background: rgba(255, 81, 93, 0.52); 
            /* rouge vif translucide */
            border: 1px solid rgba(250, 24, 100, 0.45);

            box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
            /* léger halo */
        }
</style>
<?php
// On considère que l'admin a l'ID 34
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] !== 33) {
    // Tous les NON-admins : on masque les boutons Accepter / Refuser
    echo '<style>
        #btnAccept,
        #btnReject {
            display: none !important;
        }
    </style>';
}
?>
<script>
  // Nom complet de l'utilisateur connecté, disponible dans tout le JS
  const CURRENT_USER_NAME = <?= json_encode($currentUserName) ?>;
</script>
</head>
<body>

<div class="wrap">
  <div>
    <h2><b>Bon de commande (véhicule)</b></h2>
    <div class="sub">Gérer les commandes de stock (numéro auto, enregistré par les utilisateurs, validation par statut).</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (numéro, chantier, demandeur, fournisseur…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
     <ul class="chip-track">
  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondecommandemateriaux.php'">
      Commande des matériaux
      <?php if (!empty($NOTIF['bondecommande']['materiaux'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecommande']['materiaux']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondecommandevehicule.php'">
      Commande des véhicules
      <?php if (!empty($NOTIF['bondecommande']['vehicules'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecommande']['vehicules']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondecommandeoutil.php'">
      Commande des outils de bureau
      <?php if (!empty($NOTIF['bondecommande']['outils'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecommande']['outils']; ?></span>
      <?php endif; ?>
    </button>
  </li>
</ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <div class="grid2">
    <!-- Liste -->
<section class="panel scroll">
  <header>
    <strong>Liste des bons</strong>
    <span class="meta" id="totalTxt">—</span>
  </header>

  <div class="content">
    <!-- +++ PICKER STATUT FIXE EN HAUT DU SCROLL -->
    <div class="status-filter-wrap">
      <div class="status-filter-bar" id="statusFilter">
        <button type="button" class="is-active" data-status="">Tous</button>
        <button type="button" data-status="attente">Attente</button>
        <button type="button" data-status="valider">Validé</button>
        <button type="button" data-status="refuser">Refusé</button>
        <button type="button" data-status="annuler">Annulé</button>
      </div>
    </div>
    <!-- /picker -->

    <div id="list" class="list"></div>
    <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun bon de commande.</div>
    <div class="moreline">
      <button id="btnMore" type="button">
        <img src="../img/icon_plus.png" alt="">
        <span>Afficher plus</span>
      </button>
    </div>
  </div>
</section>


    <!-- Formulaire -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau bon</strong>
        <span class="meta" id="numMeta" style="margin-left:auto"></span>
        <span id="statusMeta" class="status-pill status-attente" style="display:none"></span>
      </header>
      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="action" id="action" value="create">
          <input type="hidden" name="id" id="id">
          <input type="hidden" name="users_id" value="<?= (int)$userId ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px;flex-wrap:wrap">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnPreview">Vérifier</button>
            <button class="btn" type="submit" id="btnSave">Enregistrer</button>
            <button class="btn" type="button" id="btnExport" disabled>Exporter</button>
            <button class="btn" type="button" id="btnAccept" disabled>Accepter</button>
            <button class="btn" type="button" id="btnReject" disabled>Refuser</button>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Date de commande</label>
              <input class="input" type="date" name="date" id="date">
            </div>
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Chantier</label>
              <select class="input" name="chantier_id" id="chantier_id">
                <option value="">— Sélectionner —</option>
                <?php foreach($CHANTIERS as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= esc($c['lib']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Numéro du bon</label>
            <input class="input" type="text" name="numerobon" id="numerobon" placeholder="Généré automatiquement (ex: 00001/<?= date('Y') ?>)" readonly>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Véhicules</label>
<select class="input" name="vehicule_id" id="vehicule_id">
  <option value="">— Sélectionner —</option>
  <?php foreach($VEHICS as $v): ?>
    <option value="<?= (int)$v['id'] ?>"
            data-unite="<?= esc($v['lib']) ?>">
      <?= esc($v['lib']) ?>
      <?php if (!empty($v['matricule'])): ?>
        (<?= esc($v['matricule']) ?>)
      <?php endif; ?>
    </option>
  <?php endforeach; ?>
</select>

            </div>
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Fournisseur</label>
              <select class="input" name="fournisseur_id" id="fournisseur_id">
                <option value="">— Sélectionner —</option>
                <?php foreach($FOURS as $f): ?>
                  <option value="<?= (int)$f['id'] ?>"><?= esc($f['lib']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

                 <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
            <div style="flex:1 1 160px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Quantité demandée</label>
              <input class="input" type="number" min="1" step="1" name="quantite_demander" id="quantite_demander" placeholder="Ex : 100">
            </div>
            <div style="flex:1 1 160px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Prix unitaire</label>
              <input class="input" type="number" min="0" step="1" name="prix_unitaire" id="prix_unitaire" placeholder="Ex : 1500">
            </div>
            <div style="flex:1 1 200px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Coût estimé (Qté × PU)</label>
              <input class="input" type="text" id="cout_estime" name="cout_estime"
                     placeholder="Calcul automatique" readonly>
            </div>
            <div class="meta" id="unitHint" style="padding:0 6px 8px">—</div>
          </div>


          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Demandeur</label>
            <select class="input" name="matricule" id="matricule">
              <option value="">— Sélectionner —</option>
              <?php foreach($DEMANDEURS as $d): ?>
                <option value="<?= esc($d['matricule']) ?>">
                  [<?= esc($d['role']) ?>] <?= esc($d['name']) ?> — <?= esc($d['matricule']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" name="description" id="description" placeholder="Détails utiles (références, conditions, observations...)"></textarea>
          </div>

                <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Enregistré par</label>
              <input class="input" type="text" id="enregistre_par"
                     value="<?= esc($currentUserName) ?>"
                     readonly>
            </div>
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Validé / refusé par</label>
              <input class="input" type="text" id="valide_par"
                     value="—"
                     readonly>
            </div>
          </div>
        </form>
      </div>
    </section>
  </div>
</div>

<!-- FLASH -->
<div class="flash-overlay" id="flashOverlay" aria-hidden="true" style="display:none">
  <div class="flash-modal" role="dialog" aria-labelledby="flashTitle" aria-modal="true" tabindex="-1">
    <header>
      <img class="icon" src="../img/icon_valide.png" alt="" style="width:22px;height:22px">
      <div id="flashTitle">Information</div>
      <button class="btn" style="margin-left:auto;padding:6px 10px" id="flashClose" type="button">×</button>
    </header>
    <div class="content" id="flashContent"></div>
    <div class="actions">
      <button type="button" class="btn" id="flashCancel">Fermer</button>
      <button type="button" class="btn" id="flashOk">OK</button>
    </div>
  </div>
</div>

<script>
// ===== slider chips (copié tel quel)
(function() {
  const slider = document.getElementById('chipSlider');
  const track  = slider.querySelector('.chip-track');
  const prev   = slider.querySelector('.chip-nav--left');
  const next   = slider.querySelector('.chip-nav--right');

  const scrollAmount = () => Math.max(160, Math.floor(track.clientWidth * 0.8));

  function updateArrows() {
    const max = track.scrollWidth - track.clientWidth;
    const x   = track.scrollLeft;
    prev.disabled = x <= 1;
    next.disabled = x >= (max - 1);
  }

  prev.addEventListener('click', () => track.scrollBy({left:-scrollAmount(),behavior:'smooth'}));
  next.addEventListener('click', () => track.scrollBy({left: scrollAmount(),behavior:'smooth'}));
  track.addEventListener('scroll', updateArrows);
  window.addEventListener('resize', updateArrows);

  let isDown=false,isDragging=false,startX=0,startLeft=0,pid=0;

  track.addEventListener('pointerdown', e => {
    if (e.target.closest('button,a,input,textarea,select')) return;
    isDown = true; isDragging = false; pid = e.pointerId;
    startX = e.clientX; startLeft = track.scrollLeft;
  });

  track.addEventListener('pointermove', e => {
    if (!isDown) return;
    const dx = e.clientX - startX;
    if (!isDragging && Math.abs(dx)>6) {
      isDragging = true;
      try{ track.setPointerCapture(pid); }catch{}
    }
    if (isDragging) {
      track.scrollLeft = startLeft - dx;
      e.preventDefault();
    }
  });

  function endDrag() {
    if (!isDown) return;
    if (isDragging) {
      const swallowOnce = ev => { ev.stopPropagation(); ev.preventDefault(); };
      track.addEventListener('click', swallowOnce, {capture:true,once:true});
    }
    isDown=false; isDragging=false;
    try{ track.releasePointerCapture(pid); }catch{}
  }
  track.addEventListener('pointerup', endDrag);
  track.addEventListener('pointercancel', endDrag);

  track.addEventListener('wheel', e => {
    if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
      track.scrollLeft += e.deltaY;
      e.preventDefault();
    }
  }, {passive:false});

  slider.addEventListener('keydown', e => {
    if (e.key==='ArrowRight') next.click();
    if (e.key==='ArrowLeft')  prev.click(); 
  });

  updateArrows();
})();
</script>

<script>
// ===== FLASH
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(m=>'<li>'+m+'</li>').join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok?.addEventListener('click',()=>{if(cb){const f=cb;cb=null;f(close)}else close()});ca?.addEventListener('click',close);cl?.addEventListener('click',close);o?.addEventListener('click',e=>{if(e.target===o)close()});document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});return{open,close}})();

// ===== Utils
function normalizePhoto(p){
  p = (p||'').trim();
  if(!p) return '../img/user.png';
  if(/^https?:\/\//i.test(p)) return p;
  if(/^(\.\.\/|\.\/)/.test(p)) return p;
  if(p[0]=='/') return '..'+p;
  return '../'+p.replace(/^\/+/,'');
}
function statusInfo(s){
  s = (s||'attente').toLowerCase();
  if(s==='valider') return {label:'Validé', cls:'status-pill status-valider'};
  if(s==='refuser') return {label:'Refusé', cls:'status-pill status-refuser'};
  if(s==='annuler') return {label:'Annulé', cls:'status-pill status-annuler'};
  return {label:'En attente', cls:'status-pill status-attente'};
}


function formatNumberFr(n){
  const x = Number(n);
  if (!isFinite(x) || x === 0) return '0';
  return x.toLocaleString('fr-FR'); // ex : 1500000 => "1 500 000"
}


const listEl   = document.getElementById('list'),
      emptyEl  = document.getElementById('empty'),
      qEl      = document.getElementById('q');
      const statusFilterEl = document.getElementById('statusFilter');
let currentStatusFilter = ''; // '' = tous
const btnFilter = document.getElementById('btnFilter'),
      btnMore   = document.getElementById('btnMore'),
      totalTxt  = document.getElementById('totalTxt');
const form      = document.getElementById('f'),
      actionEl  = document.getElementById('action'),
      idEl      = document.getElementById('id');
const formTitle = document.getElementById('formTitle'),
      numMeta   = document.getElementById('numMeta'),
      statusMeta= document.getElementById('statusMeta');
const matSel    = document.getElementById('vehicule_id'),
      unitHint  = document.getElementById('unitHint');
const btnSave   = document.getElementById('btnSave'),
      btnPreview= document.getElementById('btnPreview'),
      btnNew    = document.getElementById('btnNew'),
      btnAccept = document.getElementById('btnAccept'),
      btnReject = document.getElementById('btnReject');
      btnExport = document.getElementById('btnExport'); 
const demandeurSel    = document.getElementById('matricule');
const coutEstimeEl    = document.getElementById('cout_estime');
const enregistreParEl = document.getElementById('enregistre_par');
const valideParEl     = document.getElementById('valide_par');


matSel?.addEventListener('change',()=>{ 
  const u = matSel.options[matSel.selectedIndex]?.dataset?.unite || '';
  unitHint.textContent = u ? ('Véhicule : ' + u) : '—';
});


// ===== Liste
const BASE_LIMIT=12, STEP=12;
let currentVisible=BASE_LIMIT;
let cacheRows=[];

 function renderList(items){
  cacheRows = items||[];
  totalTxt.textContent='Total : '+cacheRows.length;
  listEl.innerHTML='';
  if(!cacheRows.length){
    emptyEl.style.display='block';
    btnMore.disabled=true;
    return;
  }
  emptyEl.style.display='none';

  const filtered = qEl.value.trim() ? cacheRows : cacheRows.slice(0,currentVisible);
  for(const r of filtered){
    const row = document.createElement('div');
    row.className='item';
    row.dataset.id = r.id;

    const av = document.createElement('div');
    av.className='avatar';
    av.innerHTML = `<img src="${normalizePhoto(r.user_photo)}" alt="">`;

    const meta = document.createElement('div');
    meta.className='metaCol';
    const st = statusInfo(r.statut);

    const qTxt = (r.quantite_demander != null) ? formatNumberFr(r.quantite_demander) : '—';
    const puTxt = (r.prix_unitaire != null) ? formatNumberFr(r.prix_unitaire) : '—';
    const total = (r.quantite_demander || 0) * (r.prix_unitaire || 0);
    const totalTxtLine = total ? formatNumberFr(total) : '—';

    meta.innerHTML = `
      <div class="name">${r.fournisseur||'—'}</div>
      <div class="line">Bon ${r.numerobon||'—'} · Chantier : ${r.chantier||'—'}</div>
      <div class="line">Qté ${qTxt} · Prix U : ${puTxt} · Total : ${totalTxtLine} · Date ${r.date || '—'}</div>
    `;

    const right = document.createElement('div');
    right.className='right';

    const badge = document.createElement('span');
    badge.className = st.cls;
    badge.textContent = st.label;
    right.appendChild(badge);

    const del = document.createElement('img');
    del.src='../img/icon_poubelle.png';
    del.className='ico';
    del.title='Supprimer';
    del.addEventListener('click',ev=>{
      ev.stopPropagation();
      confirmDelete(r.id, r.numerobon || ('#'+r.id));
    });
    right.appendChild(del);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    row.addEventListener('click',()=>{ setActive(row); loadOne(r.id); });
    listEl.appendChild(row);
  }
  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible>=cacheRows.length);
}


function setActive(row){
  listEl.querySelectorAll('.item.is-active').forEach(x=>x.classList.remove('is-active'));
  row.classList.add('is-active');
}
btnMore.addEventListener('click',()=>{ currentVisible+=STEP; renderList(cacheRows); });

let aborter=null;
function load(q=''){
  if(aborter) aborter.abort();
  aborter = new AbortController();
  const fd = new FormData();
  fd.append('action','list');
  fd.append('q',q);
    fd.append('statut', currentStatusFilter || '');
  fetch('controllers/traitement_bondecommandevehicule.php',{method:'POST',body:fd,signal:aborter.signal})
    .then(r=>r.text())
    .then(txt=>{
      let d;
      try{ d = JSON.parse(txt); }catch(_){ d = null; }
      if(!d || d.status!=='success') throw new Error((d && d.message) || 'Réponse invalide');
      currentVisible = BASE_LIMIT;
      renderList(d.rows||[]);
      if((d.rows||[]).length){
        const first = listEl.querySelector('.item');
        if(first){ first.click(); }
      }else{
        resetForm();
      }
    })
    .catch(e=>{
      listEl.innerHTML='';
      emptyEl.style.display='block';
      emptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

// ===== Filtre par statut via picker
if (statusFilterEl){
  statusFilterEl.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-status]');
    if (!btn) return;

    currentStatusFilter = (btn.dataset.status || '').trim();

    // visuel actif
    statusFilterEl.querySelectorAll('button').forEach(b => {
      b.classList.toggle('is-active', b === btn);
    });

    // recharge la liste en tenant compte du statut et de la recherche
    load(qEl.value.trim());
  });
}


let debT;
const applyFilter = () => load(qEl.value.trim());
qEl.addEventListener('input',()=>{
  clearTimeout(debT);
  debT = setTimeout(applyFilter,160);
});
btnFilter.addEventListener('click',applyFilter);

// ===== Form helpers
function setStatusMeta(st){
  const info = statusInfo(st);
  statusMeta.textContent = info.label;
  statusMeta.className = info.cls;
  statusMeta.style.display = st ? 'inline-flex' : 'none';
}
function refreshStatusButtons(){
  const hasId = !!idEl.value;

  btnAccept.disabled = !hasId;
  btnReject.disabled = !hasId;
  if (btnExport) btnExport.disabled = !hasId;   // ⟵ export seulement si un bon est chargé
}

function resetForm(){
  form.reset();
  actionEl.value='create';
  idEl.value='';
  formTitle.textContent='Nouveau bon';
  numMeta.textContent='';
  unitHint.textContent='—';
  setStatusMeta('');
  if (coutEstimeEl) coutEstimeEl.value = '';
  if (enregistreParEl) {
    enregistreParEl.value = (typeof CURRENT_USER_NAME !== 'undefined' && CURRENT_USER_NAME)
      ? CURRENT_USER_NAME
      : '—';
  }
  if (valideParEl) {
    valideParEl.value = '—';
  }
  refreshStatusButtons();
}

btnNew.addEventListener('click',resetForm);

 function fillForm(x){
  actionEl.value = 'update';
  idEl.value     = x.id || '';

  document.getElementById('date').value          = x.date || '';
  document.getElementById('chantier_id').value   = x.chantier_id || '';
  document.getElementById('vehicule_id').value  = x.vehicule_id || '';
  document.getElementById('fournisseur_id').value= x.fournisseur_id || '';
  document.getElementById('numerobon').value     = x.numerobon || '';
  document.getElementById('quantite_demander').value = x.quantite_demander ?? '';
  document.getElementById('prix_unitaire').value     = x.prix_unitaire ?? '';
  document.getElementById('description').value       = x.description || '';
  if(demandeurSel) demandeurSel.value = x.matricule || '';

const u = document.querySelector('#vehicule_id option:checked')?.dataset?.unite || '';
unitHint.textContent = u ? ('Véhicule : ' + u) : '—';

  // coût estimé
  if (coutEstimeEl) {
    const q = Number(x.quantite_demander || 0);
    const p = Number(x.prix_unitaire || 0);
    const total = q * p;
    coutEstimeEl.value = total ? formatNumberFr(total) : '';
  }

  // enregistré / validé par
  if (enregistreParEl) {
    enregistreParEl.value = x.enregistre_par_nom || (CURRENT_USER_NAME || '—');
  }
  if (valideParEl) {
    valideParEl.value = x.valide_par_nom || '—';
  }

  formTitle.textContent='Modifier le bon';
  numMeta.textContent = x.numerobon ? ('N° '+x.numerobon) : '';

  setStatusMeta(x.statut || 'attente');
  refreshStatusButtons();
}


function loadOne(id){
  const fd = new FormData();
  fd.append('action','get');
  fd.append('id',id);

  fetch('controllers/traitement_bondecommandevehicule.php', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(d => {
    if (d.status !== 'success') {
      throw new Error(d.message || 'Introuvable');
    }
    // d.row contient maintenant enregistre_par_nom, valide_par_nom, etc.
    fillForm(d.row);
  })
  .catch(e => {
    FLASH.open({
      type: 'error',
      title: 'Erreur',
      messages: [e.message || 'Chargement impossible.']
    });
  });
}


function updateCoutEstimate(){
  if (!coutEstimeEl) return;
  const q = Number(document.getElementById('quantite_demander').value || 0);
  const p = Number(document.getElementById('prix_unitaire').value || 0);
  const total = q * p;
  coutEstimeEl.value = total ? formatNumberFr(total) : '';
}

document.getElementById('quantite_demander').addEventListener('input', updateCoutEstimate);
document.getElementById('prix_unitaire').addEventListener('input', updateCoutEstimate);


// ===== Preview
function getSelTxt(id){
  const s = document.getElementById(id);
  return s && s.value ? s.options[s.selectedIndex].text : '—';
}
function summaryHTML(){
   const q = Number(document.getElementById('quantite_demander').value || 0);
  const p = Number(document.getElementById('prix_unitaire').value || 0);
  const total = q * p;
  const qTxt = q ? formatNumberFr(q) : '—';
  const pTxt = p ? formatNumberFr(p) : '—';
  const totalTxt = total ? formatNumberFr(total) : '—';
  const coutTxt = (coutEstimeEl && coutEstimeEl.value) ? coutEstimeEl.value : totalTxt;

  return `
    <div><b>Date :</b> ${document.getElementById('date').value||'—'}</div>
    <div><b>Chantier :</b> ${getSelTxt('chantier_id')}</div>
    <div><b>Numéro du bon :</b> ${document.getElementById('numerobon').value||'— (sera généré à l\'enregistrement)'}</div>
    <div><b>Véhicule :</b> ${getSelTxt('vehicule_id')}</div>
    <div><b>Fournisseur :</b> ${getSelTxt('fournisseur_id')}</div>
    <div><b>Quantité demandée :</b> ${qTxt}</div>
    <div><b>Prix unitaire :</b> ${pTxt}</div>
    <div><b>Coût estimé :</b> ${coutTxt}</div>
    <div><b>Demandeur :</b> ${getSelTxt('matricule')}</div>
    <div><b>Enregistré par :</b> ${(enregistreParEl && enregistreParEl.value) || '—'}</div>
    <div><b>Validé / refusé par :</b> ${(valideParEl && valideParEl.value) || '—'}</div>
    <div><b>Description :</b> ${document.getElementById('description').value||'—'}</div>
  `;
}
btnPreview.addEventListener('click',()=>FLASH.open({type:'success',title:'Vérification',html:summaryHTML(),okLabel:'OK'}));

// ===== Submit (create / update)
form.addEventListener('submit',e=>{
  e.preventDefault();
  const errs=[];
  const date        = (document.getElementById('date').value||'').trim();
  const chantier_id = parseInt(document.getElementById('chantier_id').value||'0',10);
  const mat_id      = parseInt(document.getElementById('vehicule_id').value||'0',10);
  const four_id     = parseInt(document.getElementById('fournisseur_id').value||'0',10);
  const qd          = parseInt(document.getElementById('quantite_demander').value||'0',10);
  const pu          = parseInt(document.getElementById('prix_unitaire').value||'0',10);
  const matricule   = (demandeurSel && demandeurSel.value ? demandeurSel.value.trim() : '');

  if(date && !/^\d{4}-\d{2}-\d{2}$/.test(date)) errs.push('La date est invalide (AAAA-MM-JJ).');
  if(!chantier_id) errs.push('Le chantier est requis.');
  if(!mat_id)      errs.push('Le véhicule est requis.');
  if(!four_id)     errs.push('Le fournisseur est requis.');
  if(!qd || qd<=0) errs.push('La quantité demandée doit être ≥ 1.');
  if(pu<0)         errs.push('Le prix unitaire ne peut pas être négatif.');
  if(!matricule)   errs.push('Le demandeur est requis.');

  if(errs.length) return FLASH.open({type:'error',title:'Champs requis',messages:errs});

  const isUpdate = (actionEl.value==='update' && idEl.value);
  FLASH.open({
    type:'success',
    title: isUpdate ? 'Confirmer la mise à jour' : 'Confirmation',
    html: summaryHTML(),
    okLabel: isUpdate ? 'Mettre à jour' : 'Enregistrer',
    cancelLabel:'Annuler',
    onOk: async (close)=>{
      btnSave.disabled=true;
      btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
      try{
        const fd = new FormData(form);
        const r  = await fetch('controllers/traitement_bondecommandevehicule.php',{method:'POST',body:fd});
        const txt= await r.text();
        let d;
        try{ d = JSON.parse(txt); }catch(_){ d = null; }
        if(!r.ok || !d || d.status!=='success') throw new Error((d && d.message) || txt.slice(0,300));
        close();
        if(isUpdate){
          FLASH.open({type:'success',title:'Mis à jour',messages:['Bon de commande mis à jour.']});
        }else{
          FLASH.open({type:'success',title:'Enregistré',messages:[`Bon #${d.id} créé — N° ${d.numerobon}.`]});
          resetForm();
        }
        load(qEl.value.trim());
      }catch(err){
        close();
        FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']});
      }finally{
        btnSave.disabled=false;
        btnSave.textContent = isUpdate ? 'Mettre à jour' : 'Enregistrer';
      }
    }
  });
});

// ===== Changement de statut (Accepter / Refuser)
function changeStatus(newStatus){
  const id = idEl.value;
  if(!id){
    return FLASH.open({type:'error',title:'Aucun bon',messages:['Veuillez d\'abord sélectionner un bon dans la liste.']});
  }
  const lib = (newStatus==='valider') ? 'Valider' : 'Refuser';
  FLASH.open({
    type: newStatus==='valider' ? 'success' : 'error',
    title: lib+' le bon',
    messages:[`Confirmer le changement de statut en « ${lib.toLowerCase()} » ?`],
    okLabel: lib,
    cancelLabel:'Annuler',
    onOk: async (close)=>{
      try{
        const fd = new FormData();
        fd.append('action','status');
        fd.append('id',id);
        fd.append('statut',newStatus);
        const r  = await fetch('controllers/traitement_bondecommandevehicule.php',{method:'POST',body:fd});
        const d  = await r.json();
        if(d.status!=='success') throw new Error(d.message||'Changement de statut impossible');
        close();
        FLASH.open({
          type:'success',
          title:'Statut mis à jour',
          messages:[`Bon ${newStatus==='valider' ? 'validé' : 'refusé'}.`]
        });
        load(qEl.value.trim());
      }catch(err){
        close();
        FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec du changement de statut.']});
      }
    }
  });
}
btnAccept.addEventListener('click',()=>changeStatus('valider'));
btnReject.addEventListener('click',()=>changeStatus('refuser'));

// ===== Exporter un bon de commande (PDF)
if (btnExport){
  btnExport.addEventListener('click', function () {
    const id = (idEl.value || '').trim();
    if (!id){
      FLASH.open({
        type:'error',
        title:'Aucun bon sélectionné',
        messages:['Sélectionnez un bon de commande dans la liste avant d’exporter.']
      });
      return;
    }

    // Ouvre le PDF dans un nouvel onglet
    const url = '../export/export_bondecommandevehicule.php?id=' + encodeURIComponent(id);
    window.open(url, '_blank');
  });
}


// ===== Delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error',
    title:'Supprimer',
    messages:[`Supprimer le bon de commande « ${label} » ?`],
    okLabel:'Supprimer',
    cancelLabel:'Annuler',
    onOk: async (close)=>{
      try{
        const fd = new FormData();
        fd.append('action','delete');
        fd.append('id',id);
        const r = await fetch('controllers/traitement_bondecommandevehicule.php',{method:'POST',body:fd});
        const d = await r.json();
        if(d.status!=='success') throw new Error(d.message||'Suppression impossible');
        close();
        FLASH.open({type:'success',title:'Supprimé',messages:['Bon supprimé.']});
        load(qEl.value.trim());
      }catch(err){
        close();
        FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de la suppression.']});
      }
    }
  });
}

// init
load();
</script>
</body>
</html>
