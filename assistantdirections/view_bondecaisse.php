<?php
// assistantdirections/view_bondecaisse.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
  header('Location: ../connexion/connexion.php');
  exit;
} 

// ====== Sélections pour <select>
function qrows(mysqli $link, string $sql): array
{
  $arr = [];
  if ($rs = mysqli_query($link, $sql)) { 
    while ($r = $rs->fetch_assoc()) $arr[] = $r;
  }
  return $arr;
}
$CHANTIERS = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Chantier #',id)) AS lib FROM chantiers ORDER BY lib ASC");
$DEVISES   = ['FCFA', 'XOF', 'XAF', 'EUR', 'USD', 'CAD'];
?>
<!doctype html>
<html lang="fr">  

<head>
  <meta charset="utf-8">
  <title>Catalogue — Bon de caisse</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../img/icon.png" sizes="32x32">
  <style>
    :root {
      --b: #e5e7eb;
      --muted: #6b7280;
      --txt: #111
    }

    * {
      box-sizing: border-box
    }

    html,
    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(0deg, #ced0d3ff 0%, #dee0e3ff 30%, #f7f8fcff 65%, #ffffff 100%);
      background-attachment: fixed;
      background-repeat: no-repeat;
      background-size: cover;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Ubuntu, "Helvetica Neue", Arial;
      font-size: 11px;
      color: #1f2937
    }

    .wrap {
      max-width: 1200px;
      margin: 0 auto;
      padding: 18px 22px 40px
    }

    h2 {
      margin: 0 0 2px 0;
      font-size: 20px;
      line-height: 1.15
    }

    .sub,
    .meta {
      color: var(--muted)
    }

    /* panneaux / grille */
    .panel {
      background: #fff;
      border: 1px solid var(--b);
      border-radius: 16px;
      padding: 16px;
      box-shadow: 0 12px 28px rgba(0, 0, 0, .06)
    }

    .panel>header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 0 12px;
      border-bottom: 1px solid var(--b);
      margin: -4px 0 12px
    }

    .content {
      padding: 0
    }

  .scroll .content {
  max-height: 60vh;
  overflow: auto;
  padding: 8px 6px 10px;
  position: relative; /* pour le header sticky du picker */
}


    .grid2 {
      display: grid;
      grid-template-columns: 360px 1fr;
      gap: 12px
    }

    @media (max-width:740px) {
      .grid2 {
        grid-template-columns: 1fr
      }
    }

    /* barre recherche */
    .toolbar {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 12px 0 14px
    }

    .searchbox {
      flex: 1;
      display: flex;
      align-items: center;
      gap: 10px;
      background: #fff;
      border: 1px solid var(--b);
      border-radius: 14px;
      padding: 10px 12px;
      box-shadow: 0 10px 24px rgba(0, 0, 0, .05)
    }

    .searchbox img {
      width: 14px;
      height: 14px;
      opacity: .6
    }

    .searchbox input {
      flex: 1;
      border: none;
      outline: none;
      font-size: 11px;
      background: transparent
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 14px;
      border: 0;
      border-radius: 14px;
      cursor: pointer;
      color: #fff;
      background: linear-gradient(0deg, #000 10%, #2e2e2e 65%, #474747 100%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25), 0 6px 18px rgba(0, 0, 0, .18);
      font-weight: 700
    }

    /* inputs */
    .input,
    input[type="text"],
    input[type="date"],
    select,
    textarea {
      width: 100%;
      border: 1px solid #e8e8e8;
      border-radius: .35rem;
      padding: 10px;
      background: #fff;
      outline: none;
      font-size: 11px
    }

    select {
      appearance: auto
    }

    textarea {
      min-height: 110px;
      resize: vertical
    }

    /* liste gauche */
    .list {
      display: flex;
      flex-direction: column;
      gap: 8px
    }

    .item {
      display: flex;
      align-items: center;
      gap: 12px;
      background: #fff;
      border: 1px solid var(--b);
      border-radius: 14px;
      padding: 10px 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
      cursor: pointer;
      color: inherit;
      text-decoration: none
    }

    .item:hover {
      transform: translateY(-1px)
    }

    .item.is-active {
      outline: 2px solid #111;
      outline-offset: 0
    }

    .avatar {
      width: 44px;
      height: 44px;
      border-radius: 999px;
      overflow: hidden;
      border: 1px solid var(--b);
      background: #f1f5f9;
      flex: 0 0 auto
    }

    /* >>> empêche l'image de dépasser le conteneur */
    .avatar img {
      width: 100%;
      height: 100%;
      display: block;
      object-fit: cover;
      object-position: center;
      -webkit-user-drag: none;
      user-select: none
    }

    .name {
      font-weight: 800;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .metaCol {
      display: flex;
      flex-direction: column;
      gap: 3px;
      min-width: 0
    }

    .line {
      color: #374151;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .right {
      margin-left: auto;
      display: flex;
      align-items: center;
      gap: 10px
    }

    .ico {
      width: 20px;
      height: 20px;
      display: block;
      cursor: pointer;
      opacity: .95
    }

    .ico:hover {
      opacity: 1;
      transform: scale(1.05)
    }

    /* statut badges — soft + bordure, vert pour "valider" */
    .st {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      border: 1px solid var(--b);
      font-weight: 700;
      line-height: 1;
      background: #fff
    }

    .s-attente {
      background: #fff2e0;
      border-color: #edc79b;
      color: #9b4a02;
    }

    .s-valider {
      background: #ecfdf5;
      border-color: #bbf7d0;
      color: #065f46
    }

    /* vert doux */
    .s-terminer {
      background: #f0fdf4;
      border-color: #86efac;
      color: #166534
    }

    /* vert un peu plus soutenu */
    .s-annuler {
      background: #fef2f2;
      border-color: #fecaca;
      color: #991b1b
    }

    /* rouge doux */

    /* plus */
    .moreline {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      margin-top: 8px
    }

    .moreline button {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: transparent;
      border: 0;
      cursor: pointer
    }

    .moreline img {
      width: 12px;
      height: 12px;
      opacity: .8
    }

    .moreline span {
      font-size: 9px;
      color: #6b7280
    }

    .moreline button[disabled] span {
      opacity: .6;
      cursor: not-allowed
    }

    /* +++ Barre de filtres statut (picker) en haut de la liste */
.status-filter-wrap{
  position: sticky;
  top: 0;
  z-index: 5;
  padding-bottom: 6px;
  margin-bottom: 8px;
  background: linear-gradient(to bottom,#ffffff 80%,rgba(255,255,255,0));
}

.status-filter-bar{
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  align-items: center;
  font-size: 10px;
}

.status-filter-bar button{
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  padding: 5px 10px;
  background: #f9fafb;
  cursor: pointer;
  font: inherit;
  color: #374151;
  transition: background .15s ease, box-shadow .15s ease, color .15s ease, transform .12s ease;
}

.status-filter-bar button:hover{
  background: #ffffff;
  box-shadow: 0 4px 10px rgba(0,0,0,.06);
  transform: translateY(-1px);
}

.status-filter-bar button.is-active{
  background: #111827;
  color: #ffffff;
  border-color: #111827;
  box-shadow: 0 6px 14px rgba(0,0,0,.18);
}


    /* FLASH */
    .flash-overlay {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      background: rgba(17, 24, 39, .42);
      backdrop-filter: blur(3px);
      z-index: 9999
    }

    .flash-overlay.open {
      display: flex
    }

    .flash-modal {
      width: min(640px, 94vw);
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
      overflow: hidden
    }

    .flash-modal header {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 14px 16px;
      border-bottom: 1px solid #f0f0f0
    }

    .flash-modal .content {
      padding: 16px;
      line-height: 1.55;
      color: #111
    }

    .flash-modal .actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      padding: 0 16px 16px
    }
  </style>

  <style>
    /* ===== Slider base ===== */
    .chip-slider {
      position: relative;
      width: 100%;
      font-size: 11px;
      /* demandé */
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

    .chip-nav--left {
      left: 6px
    }

    .chip-nav--right {
      right: 6px
    }

    .chip-nav:hover {
      transform: translateY(-50%) scale(1.03)
    }

    .chip-nav:disabled {
      opacity: .3;
      pointer-events: none
    }

    /* Piste (nowrap + responsive) */
    .chip-track {
      list-style: none;
      margin: 0;
      padding: 8px 44px;
      /* espace pour les flèches */
      display: flex;
      gap: 8px;
      flex-wrap: nowrap;
      /* demandé: NO WRAP */
      overflow-x: auto;
      overflow-y: hidden;
      scroll-behavior: smooth;
      -webkit-overflow-scrolling: touch;
      overscroll-behavior-x: contain;
    }

    .chip-track::-webkit-scrollbar {
      display: none
    }

    .chip-track {
      scrollbar-width: none
    }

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

    .chip:hover {
      transform: scale(1.04);
      box-shadow:
        0 1px 0 rgba(255, 255, 255, .9) inset,
        0 12px 24px rgba(0, 0, 0, .08),
        0 2px 6px rgba(0, 0, 0, .14);
    }

    .chip:focus-visible {
      outline: 2px solid #b9d4ff;
      outline-offset: 2px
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
        #btnValider,
        #btnAnnuler {
            display: none !important;
        }
    </style>';
}
?>
</head>

<body>
  <div class="wrap">
    <div>
      <h2><b>Bon de caisse assistant de direction</b></h2>
      <div class="sub">Enregistrer ou modifier un bon de caisse (statut par défaut <b>attente</b>).</div>
    </div>

    <div class="toolbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (numéro, nom, bénéficiaire, chantier…)" autocomplete="off">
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
    <button class="chip" onclick="window.location.href='../prestataires/view_bondecaisse.php'">
      Dossier de bon de caisse des prestataires
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['prestataires'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['prestataires']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondecaisse.php'">
      Dossier de bon de caisse des fournisseurs
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['fournisseurs'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['fournisseurs']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../ouvriers/view_bondecaisse.php'">
      Dossier de bon de caisse des ouvriers
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['ouvriers'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['ouvriers']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../techniciens/view_bondecaisse.php'">
      Dossier de bon de caisse des techniciens
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['techniciens'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['techniciens']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../architectes/view_bondecaisse.php'">
      Dossier de bon de caisse des architectes
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['architectes'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['architectes']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../comptables/view_bondecaisse.php'">
      Dossier de bon de caisse des comptables
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['comptables'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['comptables']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../gestionnairedestocks/view_bondecaisse.php'">
      Dossier de bon de caisse des gestionnaire de stocks
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['gestionnairedestocks'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['gestionnairedestocks']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../chauffeurs/view_bondecaisse.php'">
      Dossier de bon de caisse des chauffeurs
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['chauffeurs'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['chauffeurs']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../assistantdirections/view_bondecaisse.php'">
      Dossier de bon de caisse des assistant de directions
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['assistantdirections'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['assistantdirections']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../informaticiens/view_bondecaisse.php'">
      Dossier de bon de caisse des informaticiens
      <?php if (!empty($NOTIF['bondecaisse']['par_role']['informaticiens'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondecaisse']['par_role']['informaticiens']; ?></span>
      <?php endif; ?>
    </button>
  </li>
</ul>


      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→">
      </button>
    </div>

    <div class="grid2">
      <!-- Colonne gauche : liste -->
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
        <button type="button" data-status="valider">Validés</button>
        <button type="button" data-status="refuser">Refusés</button>
        <button type="button" data-status="annuler">Annulés</button>
      </div>
    </div>
    <!-- /picker -->

    <div id="list" class="list"></div>
    <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun bon de caisse.</div>
    <div class="moreline">
      <button id="btnMore" type="button">
        <img src="../img/icon_plus.png" alt="">
        <span>Afficher plus</span>
      </button>
    </div>
  </div>

      </section>

      <!-- Colonne droite : formulaire -->
      <section class="panel scroll">
        <header style="gap:8px">
          <strong id="formTitle">Nouveau bon</strong>
          <span class="meta" id="numMeta" style="margin-left:auto"></span>
        </header>
        <div class="content">
          <form id="f" class="" autocomplete="off" style="display:grid;gap:10px">
            <input type="hidden" name="action" value="create" id="action">
            <input type="hidden" name="id" id="id">
            <input type="hidden" name="user_id" value="<?= (int)$userId ?>">

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
              <button class="btn" type="button" id="btnNew">Nouveau</button>
              <button class="btn" type="button" id="btnValider">Valider</button>
              <button class="btn" type="button" id="btnAnnuler">Annuler</button>
              <button class="btn" type="button" id="btnExport">Exporter</button>
              <button class="btn" type="button" id="btnPreview">Vérifier</button>
              <button class="btn" id="btnSave" type="submit">Enregistrer</button>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <div style="flex:1 1 260px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Numéro du bon (auto)</label>
                <input class="input" type="text" id="numerobon" name="numerobon" readonly placeholder="_">
              </div>
              <div style="flex:1 1 260px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Nom du bon</label>
                <input class="input" type="text" name="name" id="name" placeholder="Ex : Décaissement carburant / Avance fournisseur…" required>
              </div>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <div style="flex:1 1 220px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Date d’exécution</label>
                <input class="input" type="date" name="date_execution" id="date_execution">
              </div>
              <div style="flex:1 1 220px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Devise</label>
                <select class="input" name="devise" id="devise">
                  <?php foreach ($DEVISES as $d): ?>
                    <option value="<?= $d ?>" <?= $d === 'FCFA' ? 'selected' : '' ?>><?= $d ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1 1 220px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Montant (coût)</label>
                <input class="input" type="text" inputmode="numeric" id="cout" name="cout" placeholder="Ex: 350 000">
              </div>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <div style="flex:1 1 260px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">assistant de direction concerné</label>
                <select class="input" name="assistantdirections_id" id="assistantdirections_id">
                  <option value="">— Aucun —</option>
                  <?php
                  $assistantdirectionS = qrows($link, "SELECT id, name FROM assistantdirections ORDER BY name ASC");
                  foreach ($assistantdirectionS as $o):
                  ?>
                    <option value="<?= (int)$o['id'] ?>"><?= htmlspecialchars($o['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1 1 260px;min-width:220px">
                <label class="meta" style="display:block;margin-bottom:6px">Chantier</label>
                <select class="input" name="chantier_id" id="chantier_id">
                  <option value="">— Sélectionner —</option>
                  <?php foreach ($CHANTIERS as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['lib']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>



            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Description</label>
              <textarea class="input" name="description" id="description" placeholder="Détails utiles (références, pièces, conditions...)"></textarea>
            </div>

            <div>
              <label class="meta">Cet bon à été enregistrer par</label>
              <input class="input" type="text" id="userRegister" readonly>
            </div>

            <div>
              <label class="meta">Valider / Annuler par</label>
              <input class="input" type="text" id="validateurs" readonly>
            </div>

            <div>
              <label class="meta">Dernière mise à jour</label>
              <input class="input" type="text" id="maj" readonly>
            </div>



            <div class="meta" style="text-align: end;margin:0.3rem 0">Montant (aperçu) : <span id="totalHint">—</span></div>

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
    (function() {
      const slider = document.getElementById('chipSlider');
      const track = slider.querySelector('.chip-track');
      const prev = slider.querySelector('.chip-nav--left');
      const next = slider.querySelector('.chip-nav--right');

      const scrollAmount = () => Math.max(160, Math.floor(track.clientWidth * 0.8));

      function updateArrows() {
        const max = track.scrollWidth - track.clientWidth;
        const x = track.scrollLeft;
        prev.disabled = x <= 1;
        next.disabled = x >= (max - 1);
      }

      prev.addEventListener('click', () => track.scrollBy({
        left: -scrollAmount(),
        behavior: 'smooth'
      }));
      next.addEventListener('click', () => track.scrollBy({
        left: scrollAmount(),
        behavior: 'smooth'
      }));
      track.addEventListener('scroll', updateArrows);
      window.addEventListener('resize', updateArrows);

      // --- PATCH: drag only after threshold, do NOT hijack simple clicks
      let isDown = false,
        isDragging = false,
        startX = 0,
        startLeft = 0,
        pid = 0;

      track.addEventListener('pointerdown', e => {
        if (e.target.closest('button, a, input, textarea, select')) return;

        isDown = true;
        isDragging = false;
        pid = e.pointerId;
        startX = e.clientX;
        startLeft = track.scrollLeft;
      });

      track.addEventListener('pointermove', e => {
        if (!isDown) return;
        const dx = e.clientX - startX;

        if (!isDragging && Math.abs(dx) > 6) {
          isDragging = true;
          try {
            track.setPointerCapture(pid);
          } catch {}
        }

        if (isDragging) {
          track.scrollLeft = startLeft - dx;
          e.preventDefault();
        }
      });

      function endDrag() {
        if (!isDown) return;

        if (isDragging) {
          const swallowOnce = ev => {
            ev.stopPropagation();
            ev.preventDefault();
          };
          track.addEventListener('click', swallowOnce, {
            capture: true,
            once: true
          });
        }

        isDown = false;
        isDragging = false;
        try {
          track.releasePointerCapture(pid);
        } catch {}
      }
      track.addEventListener('pointerup', endDrag);
      track.addEventListener('pointercancel', endDrag);

      track.addEventListener('wheel', (e) => {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
          track.scrollLeft += e.deltaY;
          e.preventDefault();
        }
      }, {
        passive: false
      });

      slider.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') next.click();
        if (e.key === 'ArrowLeft') prev.click();
      });

      updateArrows();
    })();
  </script>


  <script>
    // ===== FLASH (fiable)
    const FLASH = (() => {
      const o = document.getElementById('flashOverlay');
      if (!o) return {
        open() {},
        close() {}
      };

      const t = document.getElementById('flashTitle');
      const c = document.getElementById('flashContent');
      const i = o.querySelector('header img.icon');
      const ok = document.getElementById('flashOk');
      const ca = document.getElementById('flashCancel');
      const cl = document.getElementById('flashClose');

      let cb = null;

      function open(opts) {
        const {
          type = 'success',
            title = 'Information',
            messages = [],
            html = '',
            okLabel = 'OK',
            cancelLabel = 'Fermer',
            onOk = null
        } = (opts || {});

        if (i) i.src = (type === 'success') ?
          '../img/icon_valide.png' :
          '../img/icon_annuler.png';

        if (t) t.textContent = title;

        if (c) {
          if (html) {
            c.innerHTML = html;
          } else if (messages && messages.length) {
            c.innerHTML = (messages.length === 1) ?
              '<p>' + messages[0] + '</p>' :
              '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
          } else {
            c.innerHTML = '<p>—</p>';
          }
        }

        if (ok) ok.textContent = okLabel;
        if (ca) ca.textContent = cancelLabel;

        cb = (typeof onOk === 'function') ? onOk : null;

        o.style.display = 'flex';
        o.classList.add('open');
        o.setAttribute('aria-hidden', 'false');
      }

      function close() {
        o.classList.remove('open');
        o.setAttribute('aria-hidden', 'true');
        o.style.display = 'none';
        cb = null;
      }

      if (ok) ok.addEventListener('click', () => {
        if (cb) {
          const f = cb;
          cb = null;
          f(close);
        } else close();
      });
      if (ca) ca.addEventListener('click', close);
      if (cl) cl.addEventListener('click', close);
      o.addEventListener('click', e => {
        if (e.target === o) close();
      });
      document.addEventListener('keydown', e => {
        if (e.key === 'Escape') close();
      });

      return {
        open,
        close
      };
    })();


    // ===== Utils
    function normalizePhoto(p) {
      p = (p || '').trim();
      if (!p) return '../img/user.png';
      if (/^https?:\/\//i.test(p)) return p;
      if (/^(\.\.\/|\.\/)/.test(p)) return p;
      if (p[0] === '/') return '..' + p;
      return '../' + p.replace(/^\/+/, '');
    }
    const fmt = new Intl.NumberFormat('fr-FR');
    const unformat = s => (s || '').toString().replace(/[^\d]/g, '');
    const money = v => v ? fmt.format(v) : '—';
    const stClass = s => ({
      attente: 's-attente',
      valider: 's-valider',
      terminer: 's-terminer',
      annuler: 's-annuler'
    })[s || 'attente'] || 's-attente';

    // ===== DOM
    const listEl = document.getElementById('list'),
      emptyEl = document.getElementById('empty'),
      qEl = document.getElementById('q');
    const btnFilter = document.getElementById('btnFilter'),
      btnMore = document.getElementById('btnMore'),
      totalTxt = document.getElementById('totalTxt');
    const form = document.getElementById('f'),
      actionEl = document.getElementById('action'),
      idEl = document.getElementById('id');
          const statusFilterEl = document.getElementById('statusFilter');
    let currentStatusFilter = ''; // '' = tous les statuts

    const formTitle = document.getElementById('formTitle'),
      numMeta = document.getElementById('numMeta');
    const coutEl = document.getElementById('cout'),
      deviseEl = document.getElementById('devise'),
      totalHint = document.getElementById('totalHint');
    const btnSave = document.getElementById('btnSave'),
      btnPreview = document.getElementById('btnPreview'),
      btnNew = document.getElementById('btnNew');
      btnExport  = document.getElementById('btnExport');

    // format montant
    function bindFormat(el) {
      el.addEventListener('input', () => {
        const raw = unformat(el.value);
        el.value = raw ? fmt.format(parseInt(raw, 10)) : "";
        totalHint.textContent = el.value ? (el.value + ' ' + deviseEl.value) : '—';
      });
    }
    bindFormat(coutEl);
    deviseEl.addEventListener('change', () => {
      totalHint.textContent = coutEl.value ? (coutEl.value + ' ' + deviseEl.value) : '—';
    });

    // ===== Liste
    const BASE_LIMIT = 12,
      STEP = 12;
    let currentVisible = BASE_LIMIT;
    let cacheRows = [];

    function renderList(items) {
      cacheRows = items || [];
      totalTxt.textContent = 'Total : ' + cacheRows.length;
      listEl.innerHTML = '';
      if (!cacheRows.length) {
        emptyEl.style.display = 'block';
        btnMore.disabled = true;
        return;
      }
      emptyEl.style.display = 'none';
      const filtered = qEl.value.trim() ? cacheRows : cacheRows.slice(0, currentVisible);
      for (const r of filtered) {
        const row = document.createElement('div');
        row.className = 'item';
        row.dataset.id = r.id;
        const av = document.createElement('div');
        av.className = 'avatar';
        av.innerHTML = `<img src="${normalizePhoto(r.user_photo)}" alt="">`;
        const meta = document.createElement('div');
        meta.className = 'metaCol';
        meta.innerHTML = `
      <div class="name">${(r.numerobon||'—')+' — '+(r.name||'')}</div>
      <div class="line">Montant ${r.cout_fmt||'—'} ${r.devise||''}</div>
      <div class="line">Chantier : ${r.chantier||'—'} · Date ${r.date_evaluation||r.date_execution||'—'}</div>
    `;
        const right = document.createElement('div');
        right.className = 'right';
        const st = document.createElement('span');
        st.className = 'st ' + stClass(r.statut);
        st.textContent = r.statut || 'attente';
        const del = document.createElement('img');
        del.src = '../img/icon_poubelle.png';
        del.className = 'ico';
        del.title = 'Supprimer';
        del.addEventListener('click', ev => {
          ev.stopPropagation();
          confirmDelete(r.id, r.numerobon || ('#' + r.id));
        });
        right.appendChild(st);
        right.appendChild(del);
        row.appendChild(av);
        row.appendChild(meta);
        row.appendChild(right);
        row.addEventListener('click', () => {
          setActive(row);
          loadOne(r.id);
        });
        listEl.appendChild(row);
      }
      btnMore.disabled = (qEl.value.trim() !== '') || (currentVisible >= cacheRows.length);
    }

    function setActive(row) {
      listEl.querySelectorAll('.item.is-active').forEach(x => x.classList.remove('is-active'));
      row.classList.add('is-active');
    }
    btnMore.addEventListener('click', () => {
      currentVisible += STEP;
      renderList(cacheRows);
    });

    let aborter = null;

        function load(q = '') {
      if (aborter) aborter.abort();
      aborter = new AbortController();

      const fd = new FormData();
      fd.append('action', 'list');
      fd.append('q', q);
      fd.append('statut', currentStatusFilter || ''); // +++ filtre statut

      fetch('controllers/traitement_bondecaisse.php', {
          method: 'POST',
          body: fd,
          signal: aborter.signal
        })
        .then(r => r.text())
        .then(txt => {
          // le reste de ta fonction ne change pas

          let d;
          try {
            d = JSON.parse(txt);
          } catch (_) {
            d = null;
          }
          if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Réponse invalide');
          currentVisible = BASE_LIMIT;
          renderList(d.rows || []);
          if ((d.rows || []).length) {
            const first = listEl.querySelector('.item');
            if (first) {
              first.click();
            }
          } else {
            resetForm();
          }
        })
        .catch(e => {
          listEl.innerHTML = '';
          emptyEl.style.display = 'block';
          emptyEl.textContent = 'Erreur : ' + (e.message || 'chargement impossible');
        });
    }
    let deb = null;

        // ===== Filtre par statut via picker
    if (statusFilterEl) {
      statusFilterEl.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-status]');
        if (!btn) return;

        currentStatusFilter = (btn.dataset.status || '').trim();

        // visuel actif
        statusFilterEl.querySelectorAll('button').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });

        // recharge la liste avec texte + statut
        load(qEl.value.trim());
      });
    }


    function debounced(fn, ms = 200) {
      let t;
      return (...a) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...a), ms);
      };
    }
    const applyFilter = () => load(qEl.value.trim());
    qEl.addEventListener('input', debounced(applyFilter, 160));
    btnFilter.addEventListener('click', applyFilter);

    // ===== Form helpers
    function resetForm() {
      form.reset();
      actionEl.value = 'create';
      idEl.value = '';
      formTitle.textContent = 'Nouveau bon';
      numMeta.textContent = '';
      totalHint.textContent = '—';
    }
    btnNew.addEventListener('click', resetForm);


    function fillForm(x) {
      actionEl.value = 'update';
      idEl.value = x.id || '';

      document.getElementById('name').value = x.name || '';
      document.getElementById('numerobon').value = x.numerobon || '—';
      document.getElementById('date_execution').value = x.date_execution || '';
      document.getElementById('chantier_id').value = x.chantier_id || '';
      document.getElementById('assistantdirections_id').value = x.assistantdirections_id || '';
      document.getElementById('description').value = x.description || '';

      deviseEl.value = x.devise || 'FCFA';
      coutEl.value = x.cout_fmt || '';
      totalHint.textContent = coutEl.value ?
        (coutEl.value + ' ' + deviseEl.value) : '—';

      formTitle.textContent = 'Modifier le bon';
      numMeta.textContent = x.numerobon ? ('N° ' + x.numerobon) : '';

      document.getElementById('userRegister').value =
        x.userRegister || '—';

      document.getElementById('validateurs').value =
        x.validateurs || '—';

      document.getElementById('maj').value =
        x.updated_at || '—';
    }


    function loadOne(id) {
      const fd = new FormData();
      fd.append('action', 'get');
      fd.append('id', id);
      fetch('controllers/traitement_bondecaisse.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.json())
        .then(d => {
          if (d.status !== 'success') throw new Error(d.message || 'Introuvable');
          fillForm(d.row);
        })
        .catch(e => FLASH.open({
          type: 'error',
          title: 'Erreur',
          messages: [e.message || 'Chargement impossible.']
        }));
    }

    // ===== Preview
    function summaryHTML() {
      const getSelTxt = id => {
        const s = document.getElementById(id);
        return s && s.value ? s.options[s.selectedIndex].text : '—';
      }
      return `
    <div><b>Nom :</b> ${document.getElementById('name').value||'—'}</div>
    <div><b>Date d’exécution :</b> ${document.getElementById('date_execution').value||'—'}</div>
    <div><b>Chantier :</b> ${getSelTxt('chantier_id')}</div>
    <div><b>Montant :</b> ${coutEl.value||'—'} ${deviseEl.value||''}</div>
    <div><b>Description :</b> ${document.getElementById('description').value||'—'}</div>
  `;
    }
    btnPreview.addEventListener('click', () => FLASH.open({
      type: 'success',
      title: 'Vérification',
      html: summaryHTML(),
      okLabel: 'OK'
    }));

    // ===== Submit (create / update)
    form.addEventListener('submit', e => {
      e.preventDefault();
      // validations renforcées
      const errs = [];
      const name = (document.getElementById('name').value || '').trim();
      const cout = unformat(coutEl.value);
      const date = (document.getElementById('date_execution').value || '').trim();
      if (!name) errs.push('Le nom du bon est requis.');
      if (!cout || parseInt(cout, 10) <= 0) errs.push('Le montant (coût) doit être supérieur à 0.');
      if (date && !/^\d{4}-\d{2}-\d{2}$/.test(date)) errs.push('La date est invalide (AAAA-MM-JJ).');
      const ALLOWED = new Set(['FCFA', 'XOF', 'XAF', 'EUR', 'USD', 'CAD']);
      if (!ALLOWED.has(deviseEl.value)) errs.push('Devise invalide.');

      if (errs.length) return FLASH.open({
        type: 'error',
        title: 'Champs requis',
        messages: errs
      });

      const isUpdate = (actionEl.value === 'update' && idEl.value);
      const confirmTitle = isUpdate ? 'Confirmer la mise à jour' : 'Confirmation';
      FLASH.open({
        type: 'success',
        title: confirmTitle,
        html: summaryHTML(),
        okLabel: isUpdate ? 'Mettre à jour' : 'Enregistrer',
        cancelLabel: 'Annuler',
        onOk: async (close) => {
          btnSave.disabled = true;
          btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
          try {
            const fd = new FormData(form);
            fd.set('cout', cout); // brut
            const r = await fetch('controllers/traitement_bondecaisse.php', {
              method: 'POST',
              body: fd
            });
            const txt = await r.text();
            let d;
            try {
              d = JSON.parse(txt);
            } catch (_) {
              d = null;
            }
            if (!r.ok || !d || d.status !== 'success') throw new Error((d && d.message) || txt.slice(0, 300));
            close();
            if (isUpdate) {
              FLASH.open({
                type: 'success',
                title: 'Mis à jour',
                messages: ['Bon mis à jour.']
              });
            } else {
              FLASH.open({
                type: 'success',
                title: 'Enregistré',
                messages: [`Bon #${d.id} créé — N° ${d.numerobon}.`]
              });
              resetForm();
            }
            load(qEl.value.trim());
          } catch (err) {
            close();
            FLASH.open({
              type: 'error',
              title: 'Erreur',
              messages: [err.message || 'Échec de l’opération.']
            });
          } finally {
            btnSave.disabled = false;
            btnSave.textContent = isUpdate ? 'Mettre à jour' : 'Enregistrer';
          }
        }
      });
    });

    //=================== valider / annuler 
    document.getElementById('btnValider').addEventListener('click', () => {
      const id = idEl.value;
      if (!id) return;
      const fd = new FormData();
      fd.append('action', 'valider');
      fd.append('id', id);
      fetch('controllers/traitement_bondecaisse.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.json())
        .then(d => {
          if (d.status !== 'success') throw d.message;
          FLASH.open({
            title: 'Validé',
            messages: ['Bon validé.']
          });
          load(qEl.value.trim());
        })
        .catch(e => FLASH.open({
          type: 'error',
          messages: [e]
        }));
    });

    document.getElementById('btnAnnuler').addEventListener('click', () => {
      const id = idEl.value;
      if (!id) return;
      const fd = new FormData();
      fd.append('action', 'annuler');
      fd.append('id', id);
      fetch('controllers/traitement_bondecaisse.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.json()) 
        .then(d => {
          if (d.status !== 'success') throw d.message;
          FLASH.open({
            title: 'Annulé',
            messages: ['Bon annulé.']
          });
          load(qEl.value.trim());
        })
        .catch(e => FLASH.open({
          type: 'error',
          messages: [e]
        }));
    });


        // ===== Export bon de caisse (prestataire)
    if (btnExport) {
      btnExport.addEventListener('click', () => {
        const id = (idEl.value || '').trim();
        if (!id) {
          FLASH.open({
            type: 'error',
            title: 'Aucun bon sélectionné',
            messages: ['Sélectionnez d’abord un bon de caisse dans la liste de gauche avant d’exporter.']
          });
          return;
        }

        // Script d’export PDF à créer dans /export
        const url = '../export/export_bondecaisse_assistantdirection.php?id=' + encodeURIComponent(id);
        window.open(url, '_blank');
      });
    }


    // ===== Delete
    function confirmDelete(id, label) {
      FLASH.open({
        type: 'error',
        title: 'Supprimer',
        messages: [`Supprimer le bon de caisse « ${label} » ?`],
        okLabel: 'Supprimer',
        cancelLabel: 'Annuler',
        onOk: async (close) => {
          try {
            const fd = new FormData();
            fd.append('action', 'delete');
            fd.append('id', id);
            const r = await fetch('controllers/traitement_bondecaisse.php', {
              method: 'POST',
              body: fd
            });
            const d = await r.json();
            if (d.status !== 'success') throw new Error(d.message || 'Suppression impossible');
            close();
            FLASH.open({
              type: 'success',
              title: 'Supprimé',
              messages: ['Bon supprimé.']
            });
            load(qEl.value.trim());
          } catch (err) {
            close();
            FLASH.open({
              type: 'error',
              title: 'Erreur',
              messages: [err.message || 'Échec de la suppression.']
            });
          }
        }
      });
    }

    // init
    load();
  </script>
</body>

</html>