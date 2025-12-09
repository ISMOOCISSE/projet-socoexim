<?php
// gestionnairedestocks/view_gestionnairedestock.php
include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
  header('Location: ../connexion/connexion.php');
  exit;
}
  
// Pays pour le <select>
$PAYS = [];
if ($st = mysqli_prepare($link, "SELECT id, COALESCE(NULLIF(nom_fr_fr,''), nom_en_gb, alpha2) AS lib FROM pays ORDER BY lib ASC")) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $PAYS[] = $row;
  mysqli_stmt_close($st);
}


// Utilisateur connecté (pour "Enregistré par")
$ME_ID   = (int)($_SESSION['user_id'] ?? 0);
$ME_NAME = '';
if ($ME_ID > 0 && ($st = mysqli_prepare($link, "SELECT TRIM(CONCAT_WS(' ', nom, prenom)) AS full FROM users WHERE id=?"))) {
  mysqli_stmt_bind_param($st, 'i', $ME_ID);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $row = $res ? mysqli_fetch_assoc($res) : null;
  $ME_NAME = $row['full'] ?? '';
  mysqli_stmt_close($st);
}
?> 
<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Socoexim | gestionnairedestocks — Gestion</title>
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

    /* Liste à gauche, Form à droite */
    @media (max-width:740px) {
      .grid2 {
        grid-template-columns: 1fr
      }
    }

    .scroll .content {
      max-height: 60vh;
      overflow: auto;
      padding: 8px 6px 10px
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
    input[type="email"],
    input[type="number"],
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

    /* bordure noire sur sélection */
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
      flex: 0 0 auto
    }

    .avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block
    }

    /* uploader */
    .uploader {
      display: flex;
      align-items: center;
      gap: 14px
    }

    .drop {
      flex: 1;
      border: 1px dashed #cbd5e1;
      border-radius: 12px;
      padding: 10px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      background: #fafafa
    }

    .drop small {
      color: #6b7280
    }

    .drop input {
      display: none
    }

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
  </style>

</head>

<body>
  <div class="wrap">
    <div>
      <h2><b>Gestionnaire de stock</b></h2>
      <div class="sub">Créer, modifier, supprimer , enregistrer , consultez les archives.</div>
    </div>

    <div class="toolbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (nom, pays, ville, contact…)" autocomplete="off">
      </div>
      <button class="btn" id="btnFilter" type="button">Filtrer</button>
    </div>

    <!-- Chips Slider -->
    <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
      <button class="chip-nav chip-nav--left" aria-label="Précédent">
        <img src="../img/icon_arrowleft.png" alt="←">
      </button>

      <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestock.php'">Dossier des gestionnaire de stock</button></li>
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestockcni.php'">Dossier des documents Pdf CNI des gestionnaire de stock</button></li>
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestockcmu.php'">Dossier des documents Pdf CMU des gestionnaire de stock</button></li>
      </ul>

      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→">
      </button>
    </div>

    <div class="grid2">
      <!-- LISTE -->
      <section class="panel scroll">
        <header>
          <strong>Liste des gestionnairedestocks</strong>
          <span class="meta" id="totalTxt">—</span>
        </header>
        <div class="content">
          <div id="list" class="list"></div>
          <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun gestionnairedestock.</div>
          <div class="moreline">
            <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
          </div>
        </div>
      </section>

      <!-- FORM -->
      <section class="panel scroll">
        <header style="gap:8px">
          <strong id="formTitle">Nouveau gestionnairedestock</strong>
          <span class="meta" id="selHint" style="margin-left:auto"></span>
        </header>
        <div class="content">
          <form id="f" autocomplete="off" enctype="multipart/form-data" style="display:grid;gap:10px">
            <input type="hidden" id="action" name="action" value="create">
            <input type="hidden" id="id" name="id">

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
              <button class="btn" type="button" id="btnNew">Nouveau</button>
              <button class="btn" id="btnSave" type="submit">Enregistrer</button>
            </div>

            <!-- Photo -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Photo / Logo</label>
              <div class="uploader">
                <div class="avatar"><img id="preview" src="../img/user.png" alt=""></div>
                <label class="drop">
                  <div>
                    <div><b>Glissez-déposez</b> ici, ou cliquez pour sélectionner.</div>
                    <small>PNG/JPG/WEBP ≤ 2 Mo</small>
                  </div>
                  <button type="button" class="btn" id="btnPick">Choisir</button>
                  <input type="file" id="photo" name="photo" accept="image/*">
                </label>
              </div>
            </div>

            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Nom</label>
              <input class="input" type="text" id="name" name="name" required placeholder="Nom">
            </div>

            <!-- Matricule (auto) -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Matricule (automatique)</label>
              <input class="input" type="text" id="matricule" name="matricule" readonly placeholder="— sera généré —">
            </div>

            <!-- Pays -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Pays Actuel</label>
              <select class="input" id="pays_id" name="pays_id">
                <option value="0">— Sélectionner —</option>
                <?php foreach ($PAYS as $p): ?>
                  <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['lib']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>


            <!-- Identité : civilité + nationalité -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Civilité</label>
                <select class="input" id="civilite" name="civilite">
                  <option value="">— Sélectionner —</option>
                  <option value="m">M.</option>
                  <option value="mme">Mme</option>
                  <option value="mlle">Mlle</option>
                </select>
              </div>
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Nationalité</label>
                <input class="input" type="text" id="nationalite" name="nationalite" placeholder="Nationalité">
              </div>
            </div>

            <!-- Naissance -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Date de naissance</label>
                <input class="input" type="date" id="date_naissance" name="date_naissance">
              </div>
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Lieu de naissance</label>
                <input class="input" type="text" id="lieu_naissance" name="lieu_naissance" placeholder="Ville, pays…">
              </div>
            </div>

            <!-- Contrat : date d'embauche + type -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Date d’embauche</label>
                <input class="input" type="date" id="date_embauche" name="date_embauche">
              </div>
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Type de contrat</label>
                <select class="input" id="type_contrat" name="type_contrat">
                  <option value="">— Sélectionner —</option>
                  <option value="CDD">CDD</option>
                  <option value="CDI">CDI</option>
                </select>
              </div>
            </div>

            <!-- Salaire + nombre d'enfants -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Salaire mensuel (FCFA)</label>
                <input class="input" type="number" id="salaire" name="salaire" min="0" step="1" placeholder="0">
              </div>
              <div>
                <label class="meta" style="display:block;margin-bottom:6px">Nombre d’enfants</label>
                <input class="input" type="text" id="nbre_enfant" name="nbre_enfant" placeholder="0, 1, 2…">
              </div>
            </div>

            <!-- Situation matrimoniale -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Situation matrimoniale</label>
              <select class="input" id="situation_matrimo" name="situation_matrimo">
                <option value="">— Sélectionner —</option>
                <option value="marie">Marié(e)</option>
                <option value="celibatire">Célibataire</option>
              </select>
            </div>



            <!-- Contact + email -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Contact</label>
              <input class="input" type="text" id="contact" name="contact" placeholder="+225 … / téléphone principal">
            </div>

            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Email</label>
              <input class="input" type="email" id="email" name="email" placeholder="ex: gestionnairedestock@domaine.com">
            </div>

            <!-- Contact d'urgence / remarques -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Contact d'urgence en cas de problème</label>
              <textarea class="input" id="description" name="description" placeholder="Mentionnez nom + prénom + contact…"></textarea>
            </div>

            <!-- Enregistré par -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Enregistré par</label>
              <input class="input" type="text" id="users_text" readonly placeholder="—">
              <input type="hidden" id="users_id" name="users_id" value="<?= (int)$ME_ID ?>">
            </div>

            <!-- Dernière mise à jour -->
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
              <input class="input" type="text" id="updated_at" name="updated_at" readonly placeholder="—">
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
    const CURRENT_USER_ID = <?= (int)$ME_ID ?>;
    const CURRENT_USER_NAME = <?= json_encode($ME_NAME) ?>;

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

    // formatage FR de timestamp SQL (YYYY-MM-DD HH:MM:SS)
    function fmtDT(ts) {
      if (!ts) return '';
      try {
        const d = new Date((ts || '').replace(' ', 'T'));
        if (isNaN(d)) return ts;
        return new Intl.DateTimeFormat('fr-FR', {
          day: '2-digit',
          month: '2-digit',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        }).format(d);
      } catch (_) {
        return ts;
      }
    }

    /* >>> Correction robuste des chemins photo (racine: /gestionnairedestocks_photo) */
    function normalizePhoto(p) {
      p = (p || '').toString().trim();
      if (!p) return '../img/user.png';
      if (/^https?:\/\//i.test(p)) return p;
      p = p.replace(/^\/+/, '');
      if (/^gestionnairedestocks_photo\//i.test(p)) return '../' + p;
      if (/^[a-z0-9_.-]+\.(?:jpe?g|png|gif|webp)$/i.test(p)) return '../gestionnairedestocks_photo/' + p;
      return '../' + p;
    }

    // ===== DOM
    var listEl = document.getElementById('list'),
      emptyEl = document.getElementById('empty'),
      qEl = document.getElementById('q'),
      totalTxt = document.getElementById('totalTxt');
    var btnMore = document.getElementById('btnMore');
    var form = document.getElementById('f'),
      actionEl = document.getElementById('action'),
      idEl = document.getElementById('id');
    var formTitle = document.getElementById('formTitle'),
      selHint = document.getElementById('selHint');
    var btnSave = document.getElementById('btnSave'),
      btnNew = document.getElementById('btnNew');

    // uploader
    const btnPick = document.getElementById('btnPick');
    const fileInput = document.getElementById('photo');
    const preview = document.getElementById('preview');
    btnPick.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
      const f = fileInput.files[0];
      if (!f) return;
      if (f.size > 2 * 1024 * 1024) {
        FLASH.open({
          type: 'error',
          title: 'Fichier trop volumineux',
          messages: ['2 Mo maximum.']
        });
        fileInput.value = '';
        return;
      }
      const rd = new FileReader();
      rd.onload = e => preview.src = e.target.result;
      rd.readAsDataURL(f);
    });
    const drop = document.querySelector('.drop');
    drop.addEventListener('dragover', e => {
      e.preventDefault();
      drop.style.borderColor = '#94a3b8';
    });
    drop.addEventListener('dragleave', () => {
      drop.style.borderColor = '#cbd5e1';
    });
    drop.addEventListener('drop', e => {
      e.preventDefault();
      drop.style.borderColor = '#cbd5e1';
      const f = e.dataTransfer.files && e.dataTransfer.files[0];
      if (f) {
        fileInput.files = e.dataTransfer.files;
        fileInput.dispatchEvent(new Event('change'));
      }
    });

    // ===== Pagination locale
    const BASE_LIMIT = 30,
      STEP = 10;
    var currentVisible = BASE_LIMIT;
    var CACHE = [];

    // ===== Sélection active
    function setActive(rowEl) {
      var act = listEl.querySelectorAll('.item.is-active');
      for (var i = 0; i < act.length; i++) act[i].classList.remove('is-active');
      if (rowEl) rowEl.classList.add('is-active');
    }

    // ===== Rendu
    function render(items) {
      CACHE = items || [];
      totalTxt.textContent = 'Total : ' + CACHE.length;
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
        av.innerHTML = '<img src="' + normalizePhoto(r.photo) + '" alt="" onerror="this.onerror=null;this.src=\'../img/user.png\';">';

        var meta = document.createElement('div');
        meta.style.minWidth = '0';
        meta.innerHTML =
          '<div class="name">' + esc(r.name || ('gestionnairedestock #' + r.id)) + '</div>' +
          '<div class="line">' +
          '<span class="meta">' + esc(r.pays || '') + '</span>' +
          '</div>' +
          '<div class="line"><span class="meta">' +
          'Matricule: ' + esc(r.matricule || '—') +
          '</span></div>' +
          '<div class="line"><span class="meta">Contact: ' + esc(r.contact || '') + '</span></div>';



        var right = document.createElement('div');
        right.className = 'right';
        var del = document.createElement('img');
        del.src = '../img/icon_poubelle.png';
        del.className = 'ico';
        del.title = 'Supprimer';
        (function(rowData) {
          del.addEventListener('click', function(ev) {
            ev.stopPropagation();
            confirmDelete(rowData.id, rowData.name || ('#' + rowData.id));
          });
        })(r);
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
      fetch('controllers/traitement_gestionnairedestock.php', {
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
    document.getElementById('btnFilter').addEventListener('click', () => load(qEl.value.trim()));
    let deb = null;
    qEl.addEventListener('input', () => {
      clearTimeout(deb);
      deb = setTimeout(() => load(qEl.value.trim()), 200)
    });

    // ===== Form helpers
    function resetForm() {
      // Réinitialise le formulaire HTML
      form.reset();

      // Remet la photo par défaut
      preview.src = '../img/user.png';

      // Mode création
      actionEl.value = 'create';
      idEl.value = '';

      // Champs “système”
      document.getElementById('updated_at').value = '—';
      document.getElementById('matricule').value = '— sera généré —';

      // Champs texte de base
      document.getElementById('name').value = '';
      document.getElementById('email').value = '';
      document.getElementById('contact').value = '';
      document.getElementById('description').value = '';
      document.getElementById('nationalite').value = '';
      document.getElementById('lieu_naissance').value = '';

      // Champs select / number
      document.getElementById('pays_id').value = 0;
      document.getElementById('civilite').value = '';
      document.getElementById('type_contrat').value = '';
      document.getElementById('situation_matrimo').value = '';
      document.getElementById('nbre_enfant').value = '';
      document.getElementById('salaire').value = '';

      // Dates
      document.getElementById('date_naissance').value = '';
      document.getElementById('date_embauche').value = '';

      // Informations utilisateur enregistrant
      document.getElementById('users_id').value = CURRENT_USER_ID || '';
      document.getElementById('users_text').value =
        CURRENT_USER_NAME || (CURRENT_USER_ID ? ('#' + CURRENT_USER_ID) : '—');

      // UI
      formTitle.textContent = 'Nouveau gestionnairedestock';
      selHint.textContent = '';
    }



    document.getElementById('btnNew').addEventListener('click', resetForm);

    function fillForm(x) {
      actionEl.value = 'update';
      idEl.value = x.id || '';

      document.getElementById('name').value = x.name || '';
      document.getElementById('matricule').value = x.matricule || '— sera généré —';

      document.getElementById('civilite').value = x.civilite || '';
      document.getElementById('nationalite').value = x.nationalite || '';
      document.getElementById('date_naissance').value = x.date_naissance || '';
      document.getElementById('lieu_naissance').value = x.lieu_naissance || '';
      document.getElementById('date_embauche').value = x.date_embauche || '';
      document.getElementById('salaire').value = x.salaire || '';
      document.getElementById('situation_matrimo').value = x.situation_matrimo || '';
      document.getElementById('nbre_enfant').value = x.nbre_enfant || '';
      document.getElementById('type_contrat').value = x.type_contrat || '';

      document.getElementById('pays_id').value = x.pays_id || 0;

      document.getElementById('email').value = x.email || '';
      document.getElementById('contact').value = x.contact || '';
      document.getElementById('description').value = x.description || '';

      document.getElementById('users_id').value = x.users_id || '';
      document.getElementById('users_text').value =
        (x.users_fullname && x.users_fullname.trim()) ?
        x.users_fullname :
        (x.users_id ? ('#' + x.users_id) : '—');

      document.getElementById('updated_at').value = x.updated_at ? fmtDT(x.updated_at) : '—';
      preview.src = normalizePhoto(x.photo);

      formTitle.textContent = 'Modifier le gestionnairedestock';
      selHint.textContent = (x.name || '—');
    }



    function loadOne(id) {
      const fd = new FormData();
      fd.append('action', 'get');
      fd.append('id', id);
      fetch('controllers/traitement_gestionnairedestock.php', {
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

    // ===== Submit (create/update)
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      const name = (document.getElementById('name').value || '').trim();
      if (!name) {
        FLASH.open({
          type: 'error',
          title: 'Champs requis',
          messages: ['Le nom du gestionnairedestock est requis.']
        });
        return;
      }
      const isUpdate = (actionEl.value === 'update' && idEl.value);

      btnSave.disabled = true;
      btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
      const fd = new FormData(form);
      fetch('controllers/traitement_gestionnairedestock.php', {
          method: 'POST',
          body: fd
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
          FLASH.open({
            type: 'success',
            title: isUpdate ? 'Mis à jour' : 'Enregistré',
            messages: [isUpdate ? 'gestionnairedestock mis à jour.' : 'gestionnairedestock créé (#' + d.id + ').']
          });
          if (!isUpdate) resetForm();
          load(qEl.value.trim());
        })
        .catch(err => FLASH.open({
          type: 'error',
          title: 'Erreur',
          messages: [err.message || 'Échec de l’opération.']
        }))
        .finally(() => {
          btnSave.disabled = false;
          btnSave.textContent = isUpdate ? 'Mettre à jour' : 'Enregistrer';
        });
    });

    // ===== Delete
    function confirmDelete(id, label) {
      FLASH.open({
        type: 'error',
        title: 'Supprimer',
        messages: ['Supprimer le gestionnairedestock « ' + (label || ('#' + id)) + ' » ?'],
        okLabel: 'Supprimer',
        cancelLabel: 'Annuler',
        onOk: function(close) {
          const fd = new FormData();
          fd.append('action', 'delete');
          fd.append('id', id);
          fetch('controllers/traitement_gestionnairedestock.php', {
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
                messages: ['gestionnairedestock supprimé.']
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

    // init
    load('');
  </script>

</body>

</html>