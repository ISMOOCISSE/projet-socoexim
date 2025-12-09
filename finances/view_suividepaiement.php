<?php
// finances/view_suividepaiement.php 
include('../php/verify_session.php'); // $link + session
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
  header('Location: ../connexion/connexion.php');
  exit;
}

// ====== Sélections pour <select> (chantier si besoin dans l’historique plus tard)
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
  <title>Suivi des paiements — Profils de l'entreprise</title>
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
      padding: 8px 6px 10px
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

        /* Photo du profil dans le panneau de droite */
    .profil-photo {
      flex: 0 0 auto;
    }

    .profil-photo-inner {
      width: 150px;
      height: 150px;
      border-radius: 999px;
      overflow: hidden;
      border: 2px solid var(--b);
      background: #f1f5f9;
      box-shadow: 0 10px 24px rgba(0, 0, 0, .12);
    }

    .profil-photo-inner img {
      width: 100%;
      height: 100%;
      display: block;
      object-fit: cover;
      object-position: center;
      -webkit-user-drag: none;
      user-select: none;
    }

    @media (max-width:740px) {
      .profil-photo-inner {
        width: 120px;
        height: 120px;
      }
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

    .s-terminer {
      background: #f0fdf4;
      border-color: #86efac;
      color: #166534
    }

    .s-annuler {
      background: #fef2f2;
      border-color: #fecaca;
      color: #991b1b
    }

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

    /* Badge de notification (conservé si tu veux l'utiliser plus tard) */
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
      border-radius: 100%;
      background: rgba(255, 81, 93, 0.52);
      border: 1px solid rgba(250, 24, 100, 0.45);
      box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
    }

    /* Bloc historique à droite */
    .hist-block {
      margin-top: 14px;
      padding-top: 10px;
      border-top: 1px solid var(--b);
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .hist-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .hist-list {
      max-height: 260px;
      overflow-y: auto;
      padding-right: 4px;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .hist-row {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 8px;
      padding: 7px 9px;
      border-radius: 10px;
      border: 1px solid var(--b);
      background: #f9fafb;
    }

    .hist-main {
      flex: 1 1 auto;
      min-width: 0;
    }

    .hist-title {
      font-weight: 700;
      font-size: 11px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .hist-meta {
      font-size: 10px;
      color: var(--muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .hist-amount {
      text-align: right;
      font-size: 11px;
      white-space: nowrap;
    }
  </style>

</head>
 
<body>
  <div class="wrap">
    <div>
      <h2><b>Suivi des paiements des profils de l'entreprise</b></h2>
      <div class="sub">Récapitulatif des dépenses par profil (fournisseurs, prestataires, ouvriers, techniciens, architectes, etc.).</div>
    </div>

    <div class="toolbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search"
          placeholder="Rechercher un profil (nom, matricule, type…)"
          autocomplete="off">
      </div>
      <button class="btn" id="btnFilter" type="button">Filtrer</button>
    </div>

    <!-- Chips Slider -->
    <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
      <button class="chip-nav chip-nav--left" aria-label="Précédent">
        <img src="../img/icon_arrowleft.png" alt="←">
      </button>

      <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../prestataires/view_suividepaiement.php'">Fiche de paiement des prestataires</button></li>
        <li><button class="chip" onclick="window.location.href='../ouvriers/view_suividepaiement.php'">Fiche de paiement des ouvriers</button></li>
        <li><button class="chip" onclick="window.location.href='../finances/view_suividepaiement.php'">Suivi global des paiements du personnel</button></li>
      </ul>

      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→">
      </button>
    </div>

    <div class="grid2">
      <!-- Colonne gauche : liste profils -->
      <section class="panel scroll">
        <header>
          <strong>Profils de l'entreprise</strong>
          <span class="meta" id="totalTxt">—</span>
        </header>
        <div class="content">
          <div id="list" class="list"></div>
          <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun profil trouvé.</div>
          <div class="moreline">
            <button id="btnMore" type="button">
              <img src="../img/icon_plus.png" alt="">
              <span>Afficher plus</span>
            </button>
          </div>
        </div>
      </section>

      <!-- Colonne droite : récap -->
      <section class="panel scroll">
        <header style="gap:8px">
          <strong id="formTitle">Sélectionnez un profil</strong>
          <span class="meta" id="numMeta" style="margin-left:auto"></span>
        </header>
        <div class="content">
          <form id="recapForm" autocomplete="off" style="display:grid;gap:10px">
  <input type="hidden" id="profil_type">
  <input type="hidden" id="profil_id">

  <!-- Ligne unique : photo + infos profil -->
  <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
    <!-- Photo du profil -->
    <div class="profil-photo">
      <div class="profil-photo-inner">
        <img id="profilPhoto" src="../img/user.png" alt="">
      </div>
    </div>

    <!-- Infos texte du profil -->
    <div style="flex:1 1 260px;min-width:260px;display:flex;flex-direction:column;gap:10px">
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <div style="flex:1 1 220px;min-width:220px">
          <label class="meta" style="display:block;margin-bottom:6px">Profil sélectionné</label>
          <input class="input" type="text" id="profilName" readonly placeholder="—">
        </div>
        <div style="flex:1 1 220px;min-width:220px">
          <label class="meta" style="display:block;margin-bottom:6px">Type de profil</label>
          <input class="input" type="text" id="profilTypeLabel" readonly placeholder="—">
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <div style="flex:1 1 220px;min-width:220px">
          <label class="meta" style="display:block;margin-bottom:6px">Matricule / Référence</label>
          <input class="input" type="text" id="profilMatricule" readonly placeholder="—">
        </div>
      </div>
    </div>
  </div>
</form>


                 <!-- Historique -->
          <div class="hist-block">
            <div class="hist-header">
              <span class="meta">Historique des paiements (bons de caisse + chèques)</span>
              <div style="display:flex;align-items:center;gap:8px;">
                <!-- Picker de statut -->
                <select id="statusFilter" class="input" style="width:auto;min-width:150px;padding:6px 8px">
                  <option value="">Tous les statuts</option>
                  <option value="attente">En attente</option>
                  <option value="refuser">Refusé</option>
                  <option value="annuler">Annulé</option>
                  <option value="valider">Validé</option>
                </select>
                <span class="meta" id="histCount">—</span>
              </div>
            </div>
            <div id="historyList" class="hist-list">
              <div class="meta">Sélectionnez un profil à gauche pour afficher les paiements.</div>
            </div>
            <div class="moreline">
              <button id="btnHistoryMore" type="button">
                <img src="../img/icon_plus.png" alt="">
                <span>Afficher plus</span>
              </button>
            </div>
          </div>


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

  <!-- Slider JS inchangé -->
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
          } catch { }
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
        } catch { }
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
    // ===== FLASH (reprise telle quelle)
    const FLASH = (() => {
      const o = document.getElementById('flashOverlay');
      if (!o) return { open() { }, close() { } };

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

      return { open, close };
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
  const fmt   = new Intl.NumberFormat('fr-FR');
  const money = v => (v && !isNaN(v)) ? fmt.format(v) : '—';
  const stClass = s => ({
    attente : 's-attente',
    valider : 's-valider',
    terminer: 's-terminer',
    annuler : 's-annuler',
    refuser : 's-annuler' // refusé = rouge comme annulé
  })[s || 'attente'] || 's-attente';

  // ===== DOM
  const listEl   = document.getElementById('list'),
        emptyEl  = document.getElementById('empty'),
        qEl      = document.getElementById('q');
  const btnFilter = document.getElementById('btnFilter'),
        btnMore   = document.getElementById('btnMore'),
        totalTxt  = document.getElementById('totalTxt');

  const formTitle = document.getElementById('formTitle'),
        numMeta   = document.getElementById('numMeta');

  const profilTypeHidden = document.getElementById('profil_type'),
        profilIdHidden   = document.getElementById('profil_id');

  const profilPhotoEl      = document.getElementById('profilPhoto'),
        profilNameEl       = document.getElementById('profilName'),
        profilTypeLabelEl  = document.getElementById('profilTypeLabel'),
        profilMatriculeEl  = document.getElementById('profilMatricule');

  const histListEl     = document.getElementById('historyList'),
        histCountEl    = document.getElementById('histCount'),
        btnHistoryMore = document.getElementById('btnHistoryMore'),
        statusFilterEl = document.getElementById('statusFilter');

  // ===== Liste profils
  const BASE_LIMIT = 12,
        STEP       = 12;
  let currentVisible = BASE_LIMIT;
  let cacheRows      = [];

  let currentProfilType  = null;
  let currentProfilId    = null;
  let currentProfilLabel = null;

  const HISTORY_LIMIT = 20;
  let historyOffset   = 0;
  let historyHasMore  = false;

  function resetRecap() {
    if (profilPhotoEl) {
      profilPhotoEl.src = '../img/user.png';
    }

    profilNameEl.value      = '';
    profilTypeLabelEl.value = '';
    profilMatriculeEl.value = '';

    if (statusFilterEl) {
      statusFilterEl.value = '';
    }

    histCountEl.textContent = '—';
    histListEl.innerHTML = '<div class="meta">Sélectionnez un profil à gauche pour afficher les paiements.</div>';
    formTitle.textContent = 'Sélectionnez un profil';
    numMeta.textContent   = '';
  }

  function renderList(items) {
    cacheRows = items || [];
    totalTxt.textContent = 'Total : ' + cacheRows.length + ' profil(s)';
    listEl.innerHTML = '';

    if (!cacheRows.length) {
      emptyEl.style.display = 'block';
      btnMore.disabled = true;
      resetRecap();
      return;
    }

    emptyEl.style.display = 'none';
    const filtered = qEl.value.trim() ? cacheRows : cacheRows.slice(0, currentVisible);

    for (const r of filtered) {
      const row = document.createElement('div');
      row.className = 'item';
      row.dataset.profilType = r.profil_type;
      row.dataset.profilId   = r.profil_id;

      const av = document.createElement('div');
      av.className = 'avatar';
      av.innerHTML = `<img src="${normalizePhoto(r.photo)}" alt="">`;

      const meta = document.createElement('div');
      meta.className = 'metaCol';
      meta.innerHTML = `
        <div class="name">${r.name || '—'}</div>
        <div class="line">${r.profil_label || ''}${r.matricule ? ' · Matricule : ' + r.matricule : ''}</div>
      `;

      const right = document.createElement('div');
      right.className = 'right';
      const badge = document.createElement('span');
      badge.className = 'st';
      badge.textContent = r.profil_label || '';
      right.appendChild(badge);

      row.appendChild(av);
      row.appendChild(meta);
      row.appendChild(right);

      row.addEventListener('click', () => {
        setActive(row);
        currentProfilType  = r.profil_type;
        currentProfilId    = r.profil_id;
        currentProfilLabel = r.profil_label;
        profilTypeHidden.value = currentProfilType;
        profilIdHidden.value   = currentProfilId;

        // Photo du profil (150px à droite)
        if (profilPhotoEl) {
          profilPhotoEl.src = normalizePhoto(r.photo);
        }

        historyOffset = 0;
        loadRecap(true);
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

  let aborterList = null;

  function loadList(q = '') {
    if (aborterList) aborterList.abort();
    aborterList = new AbortController();
    const fd = new FormData();
    fd.append('action', 'list');
    fd.append('q', q);

    fetch('controllers/traitement_suividepaiement.php', {
      method: 'POST',
      body: fd,
      signal: aborterList.signal
    })
      .then(r => r.text())
      .then(txt => {
        let d;
        try { d = JSON.parse(txt); } catch (_) { d = null; }
        if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Réponse invalide');

        currentVisible = BASE_LIMIT;
        renderList(d.rows || []);
        if ((d.rows || []).length) {
          const first = listEl.querySelector('.item');
          if (first) first.click();
        } else {
          resetRecap();
        }
      })
      .catch(e => {
        listEl.innerHTML = '';
        emptyEl.style.display = 'block';
        emptyEl.textContent = 'Erreur : ' + (e.message || 'chargement impossible');
        resetRecap();
      });
  }

  // debounce
  function debounced(fn, ms = 200) {
    let t;
    return (...a) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...a), ms);
    };
  }

  const applyFilter = () => loadList(qEl.value.trim());
  qEl.addEventListener('input', debounced(applyFilter, 160));
  btnFilter.addEventListener('click', applyFilter);

  // ===== Récap
  function fillRecap(r) {
    profilNameEl.value      = r.name || '—';
    profilTypeLabelEl.value = r.profil_label || '—';
    profilMatriculeEl.value = r.matricule || '—';

    formTitle.textContent = 'Fiche du profil';
    numMeta.textContent   = r.profil_label ? (r.profil_label + ' · #' + (r.matricule || r.profil_id)) : '';

    const nb = (typeof r.nb_paiements_periode !== 'undefined') ? r.nb_paiements_periode : 0;
    histCountEl.textContent = 'Paiements : ' + nb;
  }

  function renderHistory(rows, reset = true) {
    if (reset) histListEl.innerHTML = '';
    if (!rows || !rows.length) {
      if (reset) {
        histListEl.innerHTML = '<div class="meta">Aucun paiement pour ce profil.</div>';
      }
      return;
    }
    for (const r of rows) {
      const row = document.createElement('div');
      row.className = 'hist-row';

      const main = document.createElement('div');
      main.className = 'hist-main';
      main.innerHTML = `
        <div class="hist-title">${r.kind || '—'} · ${r.numero || '—'}</div>
        <div class="hist-meta">
          Date : ${r.date_execution || '—'}
          &nbsp;·&nbsp;
          Statut : <span class="st ${stClass(r.statut)}">${r.statut || '—'}</span>
        </div>
      `;

      const amount = document.createElement('div');
      amount.className = 'hist-amount';
      amount.innerHTML = `
        <div><b>${money(r.cout)}</b> ${r.devise || ''}</div>
      `;

      row.appendChild(main);
      row.appendChild(amount);
      histListEl.appendChild(row);
    }
  }

  function loadRecap(resetHistory) {
    if (!currentProfilType || !currentProfilId) return;
    if (resetHistory) historyOffset = 0;

    const fd = new FormData();
    fd.append('action', 'recap');
    fd.append('profil_type', currentProfilType);
    fd.append('profil_id',   currentProfilId);
    fd.append('statut',      statusFilterEl ? (statusFilterEl.value || '') : '');
    fd.append('offset',      String(historyOffset));
    fd.append('limit',       String(HISTORY_LIMIT));

    fetch('controllers/traitement_suividepaiement.php', {
      method: 'POST',
      body: fd
    })
      .then(r => r.text())
      .then(txt => {
        let d;
        try { d = JSON.parse(txt); } catch (_) { d = null; }
        if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Réponse invalide');

        fillRecap(d.recap || {});
        renderHistory(d.history || [], resetHistory);
        historyHasMore = !!d.has_more;
        btnHistoryMore.disabled = !historyHasMore;
      })
      .catch(e => {
        FLASH.open({
          type: 'error',
          title: 'Erreur',
          messages: [e.message || 'Chargement du récapitulatif impossible.']
        });
      });
  }

  btnHistoryMore.addEventListener('click', () => {
    if (!historyHasMore) return;
    historyOffset += HISTORY_LIMIT;
    loadRecap(false);
  });

  if (statusFilterEl) {
    statusFilterEl.addEventListener('change', () => {
      if (!currentProfilId) return;
      historyOffset = 0;
      loadRecap(true);
    });
  }

  // init
  resetRecap();
  loadList();
  </script>
</body>

</html>
