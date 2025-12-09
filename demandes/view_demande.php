<?php
// demandes/view_demande.php
// Gestion des demandes — Liste à gauche / Formulaire à droite (CRUD)

include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
  header('Location: ../connexion/connexion.php');
  exit;
}

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

/* ===== Sélecteur demandeurs : inventaire des profils ===== */
/* Chaque profil pointe vers users_id => on garde la clé user */
$DEMANDEURS = [];

$sql = "
  SELECT u.id AS users_id,
         CONCAT('Architecte — ', a.name) AS label,
         u.email,
         a.matricule,
         COALESCE(a.photo,'') AS photo
    FROM architectes a
    JOIN users u ON u.id = a.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Technicien — ', t.name) AS label,
         u.email,
         t.matricule,
         COALESCE(t.photo,'') AS photo
    FROM techniciens t
    JOIN users u ON u.id = t.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Ouvrier — ', o.name) AS label,
         u.email,
         o.matricule,
         COALESCE(o.photo,'') AS photo
    FROM ouvriers o
    JOIN users u ON u.id = o.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Prestataire — ', p.name) AS label,
         u.email,
         p.matricule,
         COALESCE(p.photo,'') AS photo
    FROM prestataires p
    JOIN users u ON u.id = p.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Informaticien — ', i.name) AS label,
         u.email,
         i.matricule,
         COALESCE(i.photo,'') AS photo
    FROM informaticiens i
    JOIN users u ON u.id = i.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Comptable — ', c.name) AS label,
         u.email,
         c.matricule,
         COALESCE(c.photo,'') AS photo
    FROM comptables c
    JOIN users u ON u.id = c.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Gestionnaire de stock — ', g.name) AS label,
         u.email,
         g.matricule,
         COALESCE(g.photo,'') AS photo
    FROM gestionnairedestocks g
    JOIN users u ON u.id = g.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Chauffeur — ', ch.name) AS label,
         u.email,
         ch.matricule,
         COALESCE(ch.photo,'') AS photo
    FROM chauffeurs ch
    JOIN users u ON u.id = ch.users_id

  UNION ALL
  SELECT u.id AS users_id,
         CONCAT('Assistant de direction — ', ad.name) AS label,
         u.email,
         ad.matricule,
         COALESCE(ad.photo,'') AS photo
    FROM assistantdirections ad
    JOIN users u ON u.id = ad.users_id

  ORDER BY label ASC, email ASC
";

if ($st = mysqli_prepare($link, $sql)) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) {
    $DEMANDEURS[] = $row;
  }
  mysqli_stmt_close($st);
}

?>
<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Socoexim | Demandes — Gestion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../img/icon.png" sizes="32x32">
  <style>
    :root {
      --b: #e5e7eb;
      --muted: #6b7280
    }

    * {
      box-sizing: border-box
    }

    html,
    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(0deg, #ced0d3 0%, #dee0e3 30%, #f7f8fc 65%, #fff 100%);
      background-attachment: fixed;
      background-repeat: no-repeat;
      background-size: cover;
      font: 11px system-ui, -apple-system, "Segoe UI", Roboto, Ubuntu, "Helvetica Neue", Arial;
      color: #111
    }

    .wrap {
      max-width: 1200px;
      margin: 0 auto;
      padding: 18px 22px 40px
    }

    h2 {
      margin: 0 0 2px;
      font-size: 20px;
      line-height: 1.15
    }

    .sub {
      color: var(--muted)
    }

    /* panneaux + layout */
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

    .scroll .content {
      max-height: 60vh;
      overflow: auto;
      padding: 8px 6px 10px;
      position: relative;
      /* +++ pour le sticky du picker */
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
    input[type="datetime-local"],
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

    textarea {
      min-height: 120px;
      resize: vertical
    }

    /* liste */
    .list {
      display: flex;
      flex-direction: column;
      gap: 8px
    }

    .item {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #fff;
      border: 1px solid var(--b);
      border-radius: 14px;
      padding: 10px 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
      cursor: pointer
    }

    .item:hover {
      transform: translateY(-1px)
    }

    .item.is-active {
      outline: 2px solid #111;
      outline-offset: 0
    }

    .name {
      font-weight: 800;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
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

    .meta {
      color: var(--muted)
    }

    /* avatar */
    .avatar {
      width: 36px;
      height: 36px;
      border-radius: 999px;
      overflow: hidden;
      border: 1px solid var(--b);
      background: #f3f4f6;
      flex: 0 0 auto;
      display: flex;
      align-items: center;
      justify-content: center
    }

    .avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block
    }

    /* badges statut */
    .badge {
      display: inline-block;
      font-weight: 800;
      border-radius: 999px;
      padding: 6px 12px;
      border: 1px solid transparent
    }

    .badge.attente {
      background: #fff7ed;
      border-color: #fdba74;
      color: #92400e
    }

    /* orange soft */
    .badge.accepté {
      background: #ecfdf5;
      border-color: #a7f3d0;
      color: #065f46
    }

    /* vert soft */
    .badge.refusé {
      background: #fef2f2;
      border-color: #fecaca;
      color: #991b1b
    }

    /* rouge soft */

    /* Afficher plus */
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

    .moreline button[disabled] {
      opacity: .5;
      cursor: not-allowed
    }


    /* +++ Barre de filtres statut (picker) en haut de la liste */
    .status-filter-wrap {
      position: sticky;
      top: 0;
      z-index: 5;
      padding-bottom: 6px;
      margin-bottom: 8px;
      background: linear-gradient(to bottom, #ffffff 80%, rgba(255, 255, 255, 0));
    }

    .status-filter-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      align-items: center;
      font-size: 10px;
    }

    .status-filter-bar button {
      border-radius: 999px;
      border: 1px solid #e5e7eb;
      padding: 5px 10px;
      background: #f9fafb;
      cursor: pointer;
      font: inherit;
      color: #374151;
      transition: background .15s ease, box-shadow .15s ease, color .15s ease, transform .12s ease;
    }

    .status-filter-bar button:hover {
      background: #ffffff;
      box-shadow: 0 4px 10px rgba(0, 0, 0, .06);
      transform: translateY(-1px);
    }

    .status-filter-bar button.is-active {
      background: #111827;
      color: #ffffff;
      border-color: #111827;
      box-shadow: 0 6px 14px rgba(0, 0, 0, .18);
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

    /* Avatar grand pour le demandeur sélectionné */
    .demandeur-preview-wrap {
      display: flex;
      justify-content: center;
      margin: 4px 0 8px;
    }

    .demandeur-avatar {
      width: 150px;
      height: 150px;
      border-radius: 999px;
      overflow: hidden;
      border: 2px solid var(--b);
      background: #f3f4f6;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .demandeur-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
  </style>

  <style>
    /* ===== Slider base ===== */
    .chip-slider {
      position: relative;
      width: 100%;
      font-size: 11px;
      margin: 1rem 0px;
    }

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

    .chip-track::-webkit-scrollbar {
      display: none
    }

    .chip-track {
      scrollbar-width: none
    }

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
        #btnAccept,
        #btnRefuse {
            display: none !important;
        }
    </style>';
  }
  ?>

</head>

<body>
  <div class="wrap">
    <div>
      <h2><b>Demandes</b></h2>
      <div class="sub">Créer, modifier, supprimer , consultez les données.</div>
    </div>

    <div class="toolbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (nom, email, type, objet…)" autocomplete="off">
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
          <button class="chip" onclick="window.location.href='../demandes/view_demande.php'">
            Demande de permission
            <?php if (!empty($NOTIF['demande']['attente'])): ?>
              <span class="badge-notif"><?= (int)$NOTIF['demande']['attente']; ?></span>
            <?php endif; ?>
          </button>
        </li>

        <li>
          <button class="chip" onclick="window.location.href='../attestations/view_attestation.php'">
            Demande d'attestation
            <?php if (!empty($NOTIF['attestation']['attente'])): ?>
              <span class="badge-notif"><?= (int)$NOTIF['attestation']['attente']; ?></span>
            <?php endif; ?>
          </button>
        </li>
      </ul>


      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→">
      </button>
    </div>

    <div class="grid2">
      <!-- LISTE -->
      <section class="panel scroll">
        <header>
          <strong>Liste des demandes</strong>
          <span class="meta" id="totalTxt">—</span>
        </header>

        <div class="content">
          <!-- +++ PICKER STATUT FIXE EN HAUT DU SCROLL -->
          <div class="status-filter-wrap">
            <div class="status-filter-bar" id="statusFilter">
              <button type="button" class="is-active" data-status="">Tous</button>
              <button type="button" data-status="attente">Attente</button>
              <button type="button" data-status="accepté">Validé</button>
              <button type="button" data-status="refusé">Refusé</button>
              <button type="button" data-status="annulé">Annulé</button>
            </div>
          </div>
          <!-- /picker -->

          <div id="list" class="list"></div>
          <div class="meta" id="empty" style="display:none;margin-top:10px">Aucune demande.</div>
          <div class="moreline">
            <button id="btnMore" type="button">
              <img src="../img/icon_plus.png" alt="">
              <span>Afficher plus</span>
            </button>
          </div>
        </div>
      </section>


      <!-- FORM -->
      <section class="panel scroll">
        <header style="gap:8px">
          <strong id="formTitle">Nouvelle demande</strong>
          <span class="meta" id="selHint" style="margin-left:auto"></span>
        </header>
        <div class="content">
          <form id="f" autocomplete="off" style="display:grid;gap:10px">
            <input type="hidden" id="action" name="action" value="create">
            <input type="hidden" id="id" name="id">
            <!-- statut caché : géré par les boutons Accepter/Refuser -->
            <input type="hidden" id="statut" name="statut" value="attente">
            <!-- id de la personne qui a validé/refusé -->
            <input type="hidden" id="accepte_by" name="accepte_by">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
              <button class="btn" type="button" id="btnAccept">Accepter</button>
              <button class="btn" type="button" id="btnRefuse">Refuser</button>
              <button class="btn" type="button" id="btnNew">Nouveau</button>
              <button class="btn" id="btnSave" type="submit">Enregistrer</button>
              <button class="btn" type="button" id="btnExport">Exporter</button>



            </div>


            <div>
              <label class="meta" for="users_id">Demandeur</label>

              <!-- Avatar du demandeur -->
              <div class="demandeur-preview-wrap">
                <div class="demandeur-avatar">
                  <img id="demandeurAvatarImg" src="../img/user.png" alt="Avatar demandeur">
                </div>
              </div>

              <select class="input" id="users_id" name="matricule" required>
                <option value="">— Sélectionner —</option>
                <?php foreach ($DEMANDEURS as $d): ?>
                  <option
                    value="<?= htmlspecialchars($d['matricule']) ?>"
                    data-photo="<?= htmlspecialchars($d['photo'] ?? '') ?>">
                    <?= htmlspecialchars(
                      ($d['matricule'] ? ($d['matricule'] . ' — ') : '') . $d['label']
                    ) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>



            <div>
              <label class="meta" for="type_de_demande">Type de demande</label>
              <select class="input" id="type_de_demande" name="type_de_demande" required>
                <option value="">— Sélectionner —</option>
                <option value="Congé">Congé</option>
                <option value="Absence">Absence</option>
                <option value="Demission">Démission</option>
              </select>
            </div>

            <div class="full">
              <label class="meta" for="objet">Objet</label>
              <input class="input" type="text" id="objet" name="objet" placeholder="Objet de la demande" required>
            </div>

            <div>
              <label class="meta" for="date_depart">Date de départ</label>
              <input class="input" type="datetime-local" id="date_depart" name="date_depart">
            </div>

            <div>
              <label class="meta" for="date_retour">Date de retour</label>
              <input class="input" type="datetime-local" id="date_retour" name="date_retour">
            </div>

            <!-- Champ de description -->
            <div class="full">
              <label class="meta" for="description">Description (facultatif)</label>
              <textarea class="input" id="description" name="description" placeholder="Détails…"></textarea>
            </div>

            <div>
              <label class="meta" for="accepte_by_label">Validé / refusé par</label>
              <input class="input" type="text" id="accepte_by_label" readonly placeholder="— Non traité —">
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
    window.CURRENT_USER_ID = <?= (int)$_SESSION['user_id'] ?>;

    // ===== FLASH
    const FLASH = (() => {
      const o = document.getElementById('flashOverlay'),
        t = document.getElementById('flashTitle'),
        c = document.getElementById('flashContent'),
        i = o.querySelector('header img.icon'),
        ok = document.getElementById('flashOk'),
        ca = document.getElementById('flashCancel'),
        cl = document.getElementById('flashClose');
      if (!o) return {
        open: () => {},
        close: () => {}
      };
      let cb = null;

      function open({
        type = 'success',
        title = 'Information',
        messages = [],
        html = '',
        okLabel = 'OK',
        cancelLabel = 'Fermer',
        onOk = null
      } = {}) {
        i.src = type === 'success' ? '../img/icon_valide.png' : '../img/icon_annuler.png';
        t.textContent = title;
        c.innerHTML = html || '';
        if (!html) {
          if (messages && messages.length) {
            if (messages.length === 1) {
              c.innerHTML = '<p>' + messages[0] + '</p>'
            } else {
              c.innerHTML = '<ul>' + messages.map(function(m) {
                return '<li>' + m + '</li>'
              }).join('')
            }
          }
          if (!messages.length) {
            c.innerHTML = '<p>—</p>'
          }
        }
        ok.textContent = okLabel;
        ca.textContent = cancelLabel;
        cb = typeof onOk === 'function' ? onOk : null;
        o.style.display = 'flex';
        o.classList.add('open');
        o.setAttribute('aria-hidden', 'false')
      }

      function close() {
        o.classList.remove('open');
        o.setAttribute('aria-hidden', 'true');
        o.style.display = 'none';
        cb = null
      }
      ok.addEventListener('click', function() {
        if (cb) {
          const f = cb;
          cb = null;
          f(close)
        } else close()
      });
      ca.addEventListener('click', close);
      cl.addEventListener('click', close);
      o.addEventListener('click', function(e) {
        if (e.target === o) close()
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') close()
      });
      return {
        open,
        close
      }
    })();

    // ===== helpers
    function esc(s) {
      return (s || '').toString().replace(/[&<>"']/g, m => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      } [m]));
    }
    // normalisation chemin photo (profil) côté JS
    function normalizePhotoPath(p) {
      p = (p || '').toString().trim();
      if (!p) return '../img/user.png';
      if (/^https?:\/\//i.test(p)) return p;
      if (p[0] === '/') return '..' + p; // /architectes_photo/...
      return '../' + p.replace(/^\.?\//, ''); // architectes_photo/..., ouvriers_photo/...
    }


    function badge(st) {
      if (st === 'accepté') return '<span class="badge accepté">Accepté</span>';
      if (st === 'refusé') return '<span class="badge refusé">Refusé</span>';
      return '<span class="badge attente">Attente</span>';
    }

    function fmtDateShort(s) {
      if (!s) return '—';
      s = s.replace('T', ' ').slice(0, 16);
      return s;
    }

    // ===== DOM
    var listEl = document.getElementById('list'),
      emptyEl = document.getElementById('empty'),
      qEl = document.getElementById('q'),
      totalTxt = document.getElementById('totalTxt');
    var statusFilterEl = document.getElementById('statusFilter');
    var currentStatusFilter = ''; // '' = tous les statuts
    var btnMore = document.getElementById('btnMore');
    var form = document.getElementById('f'),
      actionEl = document.getElementById('action'),
      idEl = document.getElementById('id');
    var formTitle = document.getElementById('formTitle'),
      selHint = document.getElementById('selHint');
    var btnSave = document.getElementById('btnSave'),
      btnNew = document.getElementById('btnNew');
    var btnExport = document.getElementById('btnExport');
    var btnAccept = document.getElementById('btnAccept'),
      btnRefuse = document.getElementById('btnRefuse');

    var statutEl = document.getElementById('statut');
    var accepteByIdEl = document.getElementById('accepte_by');
    var accepteByLabelEl = document.getElementById('accepte_by_label');
    var CURRENT_USER_ID = (window.CURRENT_USER_ID || 0);
    var demandeurSelect = document.getElementById('users_id');
    var demandeurAvatarImg = document.getElementById('demandeurAvatarImg');

    function updateDemandeurAvatar() {
      if (!demandeurSelect || !demandeurAvatarImg) return;
      var opt = demandeurSelect.options[demandeurSelect.selectedIndex];
      var p = opt ? (opt.getAttribute('data-photo') || '') : '';
      demandeurAvatarImg.src = normalizePhotoPath(p);
    }

    if (demandeurSelect) {
      demandeurSelect.addEventListener('change', updateDemandeurAvatar);
    }


    // ===== Pagination locale
    const BASE_LIMIT = 30,
      STEP = 10;
    var currentVisible = BASE_LIMIT;
    var CACHE = [];

    // ===== gestion activation des boutons Accepter / Refuser
    function updateDecisionButtons() {
      var s = (statutEl.value || 'attente');
      var hasId = !!idEl.value;

      // Accepter / Refuser uniquement si demande existante + en attente
      var enableDecision = hasId && (s === 'attente');
      btnAccept.disabled = !enableDecision;
      btnRefuse.disabled = !enableDecision;

      // Export possible dès qu'il y a une demande enregistrée
      if (btnExport) {
        btnExport.disabled = !hasId;
      }
    }
    updateDecisionButtons();


    // ===== Sélection active
    function setActive(rowEl) {
      var act = listEl.querySelectorAll('.item.is-active');
      for (var i = 0; i < act.length; i++) act[i].classList.remove('is-active');
      if (rowEl) rowEl.classList.add('is-active');
    }

    // ===== Rendu
    function render(items) {
      CACHE = items || [];
      if (totalTxt) {
        totalTxt.textContent = 'Total : ' + CACHE.length;
      }
      listEl.innerHTML = '';
      if (!CACHE.length) {
        emptyEl.style.display = 'block';
        btnMore.disabled = true;
        return;
      }
      emptyEl.style.display = 'none';

      var filtered = qEl.value.trim() ? CACHE : CACHE.slice(0, currentVisible);

      for (var i = 0; i < filtered.length; i++) {
        var r = filtered[i];

        var row = document.createElement('div');
        row.className = 'item';
        row.dataset.id = r.id;

        var av = document.createElement('div');
        av.className = 'avatar';
        av.innerHTML = '<img src="' + esc(r.photo || '../img/user.png') + '" alt="">';

        var meta = document.createElement('div');
        meta.style.minWidth = '0';
        meta.innerHTML =
          '<div class="name">' + esc(r.uname || ('Demande #' + r.id)) + '</div>' +
          '<div class="line">' + esc(r.type_de_demande) + ' — <span class="meta">' + esc(r.objet || '') + '</span></div>' +
          '<div class="line"><span class="meta">' + fmtDateShort(r.date_depart) + ' → ' + fmtDateShort(r.date_retour) + '</span></div>';

        var right = document.createElement('div');
        right.className = 'right';
        var st = document.createElement('div');
        st.innerHTML = badge(r.statut || 'attente');
        right.appendChild(st);

        var del = document.createElement('img');
        del.src = '../img/icon_poubelle.png';
        del.className = 'ico';
        var deletable = (r.statut === 'attente');
        del.title = deletable ? 'Supprimer' : 'Suppression autorisée uniquement si la demande est en Attente';
        if (!deletable) {
          del.style.opacity = '.35';
        }
        (function(rowData, okDel) {
          del.addEventListener('click', function(ev) {
            ev.stopPropagation();
            if (!okDel) {
              FLASH.open({
                type: 'error',
                title: 'Action impossible',
                messages: ['On ne peut supprimer qu’une demande en <b>Attente</b>.']
              });
              return;
            }
            confirmDelete(rowData.id, rowData.uname || ('#' + rowData.id));
          });
        })(r, deletable);
        right.appendChild(del);

        (function(rowData, rowEl) {
          rowEl.addEventListener('click', function() {
            setActive(rowEl);
            loadOne(rowData.id);
          });
        })(r, row);

        row.appendChild(av);
        row.appendChild(meta);
        row.appendChild(right);
        listEl.appendChild(row);
      }

      btnMore.disabled = (qEl.value.trim() !== '') || (currentVisible >= CACHE.length);
    }
    btnMore.addEventListener('click', function() {
      currentVisible += STEP;
      render(CACHE);
    });

    // ===== Chargement
    function load(q = '') {
      const fd = new FormData();
      fd.append('action', 'list');
      fd.append('q', q);
      fd.append('statut', currentStatusFilter || ''); // +++ filtre statut

      fetch('controllers/traitement_demande.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.text()).then(txt => {
          let d;
          try {
            d = JSON.parse(txt);
          } catch (e) {
            d = null;
          }
          if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Réponse invalide');
          currentVisible = BASE_LIMIT;
          render(d.rows || []);
          const first = listEl.querySelector('.item');
          if (first) {
            first.click();
          }
        })
        .catch(e => {
          listEl.innerHTML = '';
          emptyEl.style.display = 'block';
          emptyEl.textContent = 'Erreur : ' + (e.message || 'chargement impossible');
        });
    }

    // ===== Filtre par statut via picker
    if (statusFilterEl) {
      statusFilterEl.addEventListener('click', function(e) {
        const btn = e.target.closest('button[data-status]');
        if (!btn) return;

        currentStatusFilter = (btn.dataset.status || '').trim();

        // visuel actif
        statusFilterEl.querySelectorAll('button').forEach(function(b) {
          b.classList.toggle('is-active', b === btn);
        });

        // recharge la liste avec q + statut
        load(qEl.value.trim());
      });
    }

    document.getElementById('btnFilter').addEventListener('click', () => load(qEl.value.trim()));
    let deb = null;
    qEl.addEventListener('input', () => {
      clearTimeout(deb);
      deb = setTimeout(() => load(qEl.value.trim()), 200)
    });

    // ===== Form helpers
    function resetForm() {
      form.reset();
      actionEl.value = 'create';
      idEl.value = '';
      statutEl.value = 'attente';
      accepteByIdEl.value = '';
      accepteByLabelEl.value = '';
      formTitle.textContent = 'Nouvelle demande';
      selHint.textContent = '';
      updateDecisionButtons();
      updateDemandeurAvatar();

      if (btnExport) {
        btnExport.disabled = true;
      }
    }


    btnNew.addEventListener('click', resetForm);

    function fillForm(x) {
      actionEl.value = 'update';
      idEl.value = x.id || '';

      document.getElementById('users_id').value = x.matricule || '';
      updateDemandeurAvatar();

      document.getElementById('type_de_demande').value = x.type_de_demande || '';
      document.getElementById('objet').value = x.objet || '';
      document.getElementById('date_depart').value = (x.date_depart || '').replace(' ', ' ').slice(0, 16);
      document.getElementById('date_retour').value = (x.date_retour || '').replace(' ', ' ').slice(0, 16);
      document.getElementById('description').value = x.description || '';
      statutEl.value = x.statut || 'attente';

      // ===== nouveau : info validé / refusé par (nom + prénom)
      var accId = x.accepte_by || '';
      var accName = x.accepte_by_name || '';

      accepteByIdEl.value = accId;

      if (accId && accName) {
        // On affiche le nom/prénom du validateur
        accepteByLabelEl.value = accName;
      } else if (accId) {
        // fallback au cas où (devrait pas arriver si la jointure est OK)
        accepteByLabelEl.value = 'ID #' + accId;
      } else {
        accepteByLabelEl.value = '— Non traité —';
      }

      formTitle.textContent = 'Modifier la demande';
      selHint.textContent = (x.uname ? x.uname + ' — ' : '') + (x.type_de_demande || '');
      updateDecisionButtons();
    }


    function loadOne(id) {
      const fd = new FormData();
      fd.append('action', 'get');
      fd.append('id', id);
      fetch('controllers/traitement_demande.php', {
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
    // ===== util date
    function normDT(v) {
      if (!v) return '';
      if (v.length === 16) return v.replace('T', ' ') + ':00';
      return v.replace('T', ' ');
    }

    // ===== Accepter / Refuser
    function handleStatusChange(newStatus) {
      const id = (idEl.value || '').trim();

      // il faut d'abord avoir enregistré la demande
      if (!id) {
        FLASH.open({
          type: 'error',
          title: 'Impossible',
          messages: ['Enregistrez d’abord la demande avant de la traiter.']
        });
        return;
      }

      const current = (statutEl.value || 'attente');

      // déjà dans ce statut
      if (current === newStatus) {
        FLASH.open({
          type: 'success',
          title: 'Déjà traité',
          messages: [newStatus === 'accepté' ? 'La demande est déjà acceptée.' : 'La demande est déjà refusée.']
        });
        return;
      }

      // on ne traite que les demandes en attente
      if (current !== 'attente') {
        FLASH.open({
          type: 'error',
          title: 'Action impossible',
          messages: ['La demande a déjà été traitée (' + esc(current) + ').']
        });
        return;
      }

      const users_id = (document.getElementById('users_id').value || '').trim();
      const ttype = (document.getElementById('type_de_demande').value || '').trim();
      const objet = (document.getElementById('objet').value || '').trim();

      if (!users_id || !ttype || !objet) {
        FLASH.open({
          type: 'error',
          title: 'Champs requis',
          messages: ['Demandeur, type et objet sont requis avant de traiter la demande.']
        });
        return;
      }

      const ddep = document.getElementById('date_depart').value || '';
      const dret = document.getElementById('date_retour').value || '';

      const recap = `
    <div><b>Confirmer ${newStatus==='accepté' ? 'l’acceptation' : 'le refus'}</b> ?</div>
    <ul>
      <li>Type : <b>${esc(ttype)}</b></li>
      <li>Objet : <b>${esc(objet)}</b></li>
      <li>Départ → Retour : <b>${esc(ddep||'—')} → ${esc(dret||'—')}</b></li>
      <li>Statut : ${badge(newStatus)}</li>
    </ul>`;

      FLASH.open({
        type: 'success',
        title: newStatus === 'accepté' ? 'Accepter la demande' : 'Refuser la demande',
        html: recap,
        okLabel: newStatus === 'accepté' ? 'Accepter' : 'Refuser',
        cancelLabel: 'Annuler',
        onOk: function(close) {
          const payload = new FormData(form);
          payload.set('action', 'update');
          payload.set('statut', newStatus);
          payload.set('date_depart', normDT(ddep));
          payload.set('date_retour', normDT(dret));

          btnAccept.disabled = true;
          btnRefuse.disabled = true;

          fetch('controllers/traitement_demande.php', {
              method: 'POST',
              body: payload
            })
            .then(r => r.text())
            .then(txt => {
              let d;
              try {
                d = JSON.parse(txt);
              } catch (e) {
                d = null;
              }
              if (!d || d.status !== 'success') {
                throw new Error((d && d.message) || txt.slice(0, 300));
              }

              // Mise à jour statut local
              statutEl.value = newStatus;

              // Mise à jour "validé / refusé par" dans le form
              if (CURRENT_USER_ID) {
                accepteByIdEl.value = String(CURRENT_USER_ID);
                accepteByLabelEl.value = 'Traitée par ID #' + CURRENT_USER_ID;
              } else {
                accepteByIdEl.value = '';
                accepteByLabelEl.value = '—';
              }

              close();
              FLASH.open({
                type: 'success',
                title: 'Demande traitée',
                messages: [newStatus === 'accepté' ? 'Demande acceptée.' : 'Demande refusée.']
              });

              // rechargement liste
              load(qEl.value.trim());
            })
            .catch(err => {
              close();
              FLASH.open({
                type: 'error',
                title: 'Erreur',
                messages: [err.message || 'Échec de l’opération.']
              });
            })
            .finally(() => {
              updateDecisionButtons();
            });
        }
      });
    }

    btnAccept.addEventListener('click', function() {
      handleStatusChange('accepté');
    });
    btnRefuse.addEventListener('click', function() {
      handleStatusChange('refusé');
    });


    // ===== Submit (create / update "classique")
    form.addEventListener('submit', function(e) {
      e.preventDefault();

      const users_id = (document.getElementById('users_id').value || '').trim();
      const ttype = (document.getElementById('type_de_demande').value || '').trim();
      const objet = (document.getElementById('objet').value || '').trim();
      if (!users_id || !ttype || !objet) {
        FLASH.open({
          type: 'error',
          title: 'Champs requis',
          messages: ['Demandeur, type et objet sont requis.']
        });
        return;
      }

      const isUpdate = (actionEl.value === 'update' && idEl.value);
      const payload = new FormData(form);
      payload.set('action', isUpdate ? 'update' : 'create');
      payload.set('date_depart', normDT(document.getElementById('date_depart').value || ''));
      payload.set('date_retour', normDT(document.getElementById('date_retour').value || ''));

      const statut = statutEl.value || 'attente';
      const recap = `
    <div><b>Confirmer ${isUpdate?'la mise à jour':'l’enregistrement'}</b> ?</div>
    <ul>
      <li>Type : <b>${esc(ttype)}</b></li>
      <li>Objet : <b>${esc(objet)}</b></li>
      <li>Départ → Retour : <b>${esc(document.getElementById('date_depart').value||'—')} → ${esc(document.getElementById('date_retour').value||'—')}</b></li>
      <li>Statut : ${badge(statut)}</li>
    </ul>`;

      FLASH.open({
        type: 'success',
        title: isUpdate ? 'Confirmer la mise à jour' : 'Confirmer la création',
        html: recap,
        okLabel: isUpdate ? 'Mettre à jour' : 'Enregistrer',
        cancelLabel: 'Annuler',
        onOk: function(close) {
          btnSave.disabled = true;
          btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
          fetch('controllers/traitement_demande.php', {
              method: 'POST',
              body: payload
            })
            .then(r => r.text())
            .then(txt => {
              let d;
              try {
                d = JSON.parse(txt)
              } catch (_) {
                d = null
              }
              if (!d || d.status !== 'success') throw new Error((d && d.message) || txt.slice(0, 300));
              close();
              FLASH.open({
                type: 'success',
                title: isUpdate ? 'Mis à jour' : 'Enregistré',
                messages: [isUpdate ? 'Demande mise à jour.' : 'Demande créée (#' + d.demande_id + ').']
              });
              if (!isUpdate) resetForm();
              load(qEl.value.trim());
            })
            .catch(err => {
              close();
              FLASH.open({
                type: 'error',
                title: 'Erreur',
                messages: [err.message || 'Échec de l’opération.']
              });
            })
            .finally(() => {
              btnSave.disabled = false;
              btnSave.textContent = isUpdate ? 'Mettre à jour' : 'Enregistrer';
              updateDecisionButtons();
            });
        }
      });
    });

    // ===== Delete
    function confirmDelete(id, label) {
      FLASH.open({
        type: 'error',
        title: 'Supprimer',
        messages: ['Supprimer la demande « ' + (label || ('#' + id)) + ' » ? (uniquement si <b>Attente</b>)'],
        okLabel: 'Supprimer',
        cancelLabel: 'Annuler',
        onOk: function(close) {
          const fd = new FormData();
          fd.append('action', 'delete');
          fd.append('id', id);
          fetch('controllers/traitement_demande.php', {
              method: 'POST',
              body: fd
            })
            .then(r => r.text())
            .then(txt => {
              let d;
              try {
                d = JSON.parse(txt);
              } catch (_) {
                d = null;
              }
              if (!d || d.status !== 'success') throw new Error((d && d.message) || txt.slice(0, 300));
              close();
              FLASH.open({
                type: 'success',
                title: 'Supprimé',
                messages: ['Demande supprimée.']
              });
              resetForm();
              load(qEl.value.trim());
            })
            .catch(e => {
              close();
              FLASH.open({
                type: 'error',
                title: 'Erreur',
                messages: [e.message || 'Échec de la suppression.']
              });
            });
        }
      });
    }


    // ===== Export PDF
    if (btnExport) {
      btnExport.addEventListener('click', function() {
        var id = (idEl.value || '').trim();
        if (!id) {
          FLASH.open({
            type: 'error',
            title: 'Export impossible',
            messages: ['Sélectionnez ou enregistrez d’abord une demande à exporter.']
          });
          return;
        }

        var url = '../export/export_demandepermission.php?id=' + encodeURIComponent(id);
        window.open(url, '_blank');
      });
    }


    // init
    load('');
  </script>


</body>

</html>