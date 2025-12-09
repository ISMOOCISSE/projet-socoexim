<?php 
// prestataires/view_suividepaiement.php
include('../php/verify_session.php'); // $link + session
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

// on garde si tu veux les chantiers / devises pour plus tard
$CHANTIERS = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Chantier #',id)) AS lib FROM chantiers ORDER BY lib ASC");
$DEVISES   = ['FCFA', 'XOF', 'XAF', 'EUR', 'USD', 'CAD'];

// === Prestataires pour le <select>
$PRESTATAIRES  = qrows($link, "SELECT id, name FROM prestataires ORDER BY name ASC");
?>
<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Suivi des paiements prestataires</title>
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

    /* liste */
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

    /* statut badges */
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

    /* ---- Fiche prestataire (on réutilise les classes) ---- */
    .stats-ouvrier-header {
      display: flex;
      gap: 16px;
      align-items: flex-start;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }

    .stats-ouvrier-photo {
      flex: 0 0 auto;
      max-width: 210px;
      width: 100%;
      border-radius: 100%;
      object-fit: cover;
      overflow: hidden;
      border: 1px solid var(--b);
      background: #f3f4f6;
    }

    .stats-ouvrier-photo img {
      width: 100%;
      height: 19rem;
      display: block;
      object-fit: cover;
    }

    .stats-ouvrier-infos {
      flex: 1 1 260px;
      min-width: 220px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 8px;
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
      outline-offset: 2
    }
  </style>

</head>

<body>
  <div class="wrap">
    <div>
      <h2><b>Fiche de paiement prestataire</b></h2>
      <div class="sub">Consultez les paiements en espèce, par chèque et les statistiques par contrat / tâche.</div>
    </div>

    <div class="toolbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (numéro, nom, chantier…)" autocomplete="off">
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

    <!-- FORMULAIRE STATISTIQUES -->
    <section class="panel" style="margin-bottom:12px">
      <header>
        <strong>Statistiques par prestataire</strong>
        <span class="meta" id="statsSubtitle">Choisissez un prestataire, un contrat, éventuellement une tâche et une période.</span>
      </header>
      <div class="content" style="padding:6px 2px 2px">
        <form id="statsForm" autocomplete="off" style="display:grid;gap:10px">

          <!-- FICHE PRESTATAIRE (photo + infos perso + contrat/tâche) -->
          <div class="stats-ouvrier-header">
            <div class="stats-ouvrier-photo">
              <img id="ouvrierPhoto" src="../img/user.png" alt="Photo prestataire">
            </div>

            <div class="stats-ouvrier-infos">
              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Matricule</label>
                <input class="input" type="text" id="o_matricule" readonly>
              </div>
              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Nom / Raison sociale</label>
                <input class="input" type="text" id="o_name" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Corps d'état</label>
                <input class="input" type="text" id="o_corpsdeta" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Pays</label>
                <input class="input" type="text" id="o_pays" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Ville</label>
                <input class="input" type="text" id="o_ville" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Email</label>
                <input class="input" type="text" id="o_email" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Contact</label>
                <input class="input" type="text" id="o_contact" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Contrat sélectionné</label>
                <input class="input" type="text" id="o_contrat" readonly>
              </div>

              <div>
                <label class="meta" style="display:block;margin-bottom:4px">Tâche sélectionnée</label>
                <input class="input" type="text" id="o_tache" readonly>
              </div>

              <div style="grid-column:1/-1">
                <label class="meta" style="display:block;margin-bottom:4px">Infos complémentaires</label>
                <textarea class="input" id="o_description" readonly style="min-height:60px"></textarea>
              </div>
            </div>
          </div>

          <!-- ===== FILTRES ===== -->
          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 220px;min-width:200px">
              <label class="meta" style="display:block;margin-bottom:6px">Prestataire concerné</label>
              <select class="input" name="prestataires_id" id="s_prestataire" required>
                <option value="">— Sélectionner —</option>
                <?php foreach ($PRESTATAIRES as $p): ?>
                  <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="flex:1 1 220px;min-width:200px">
              <label class="meta" style="display:block;margin-bottom:6px">Contrat</label>
              <select class="input" name="prestataires_contrat_id" id="s_contrat" required>
                <option value="">— Choisissez d'abord un prestataire —</option>
              </select>
            </div>

            <div style="flex:1 1 220px;min-width:200px">
              <label class="meta" style="display:block;margin-bottom:6px">Tâche</label>
              <select class="input" name="prestataires_tache_id" id="s_tache">
                <option value="">— Toutes les tâches du contrat —</option>
              </select>
            </div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 180px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Date de début</label>
              <input class="input" type="date" name="date_debut" id="s_date_debut" required>
            </div>
            <div style="flex:1 1 180px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Date de fin</label>
              <input class="input" type="date" name="date_fin" id="s_date_fin" required>
            </div>
            <div style="flex:0 0 auto;align-self:flex-end">
              <button class="btn" id="btnStats" type="submit">Voir les statistiques</button>
            </div>
          </div>

          <!-- ===== STATISTIQUES ===== -->
          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 180px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Nombre de tâches (sélection)</label>
              <input class="input" type="text" id="s_nb_taches" readonly placeholder="—">
            </div>
            <div style="flex:1 1 220px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Montant théorique des tâches sélectionnées</label>
              <input class="input" type="text" id="s_theorique" readonly placeholder="—">
            </div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 200px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Total payé en espèce</label>
              <input class="input" type="text" id="s_total_bdc" readonly placeholder="—">
            </div>
            <div style="flex:1 1 200px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Total payé en chèques</label>
              <input class="input" type="text" id="s_total_chq" readonly placeholder="—">
            </div>
            <div style="flex:1 1 200px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Total payé (espèce + chèques)</label>
              <input class="input" type="text" id="s_total_paye" readonly placeholder="—">
            </div>
            <div style="flex:1 1 200px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Reste à payer</label>
              <input class="input" type="text" id="s_reste" readonly placeholder="—">
            </div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:flex-end">
            <div style="flex:0 0 auto;align-self:flex-end">
              <button class="btn" type="button" onclick="window.location.href='../prestataires/view_prestatairecontrat.php'">Modifier la fiche contrat / tâches</button>
            </div>
          <div style="flex:0 0 auto;align-self:flex-end">
  <button class="btn" type="button" id="btnExport">Exporter la fiche de paiement</button>
</div>
          </div>

        </form>
      </div>
    </section>

    <!-- LISTE PLEINE LARGEUR -->
    <section class="panel scroll">
      <header>
        <strong>Liste des paiements (Espèce + chèques)</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun paiement trouvé.</div>
        <div class="moreline">
          <button id="btnMore" type="button">
            <img src="../img/icon_plus.png" alt=""><span>Afficher plus</span>
          </button>
        </div>
      </div>
    </section>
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

  <!-- Slider chips -->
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

  <!-- Logique FLASH + Stats + Liste -->
  <script>
    // ===== FLASH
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

    // ===== Utils & DOM commun
    function normalizePhoto(p) {
      p = (p || '').trim();
      if (!p) return '../img/user.png';
      if (/^https?:\/\//i.test(p)) return p;
      if (/^(\.\.\/|\.\/)/.test(p)) return p;
      if (p[0] === '/') return '..' + p;
      return '../' + p.replace(/^\/+/, '');
    }

    const fmt = new Intl.NumberFormat('fr-FR');
    const money = v => (typeof v === 'number' && !isNaN(v)) ? fmt.format(v) : '—';
    const stClass = s => ({
      attente: 's-attente',
      valider: 's-valider',
      terminer: 's-terminer',
      annuler: 's-annuler'
    })[s || 'attente'] || 's-attente';

    const listEl = document.getElementById('list');
    const emptyEl = document.getElementById('empty');
    const qEl = document.getElementById('q');
    const btnFilter = document.getElementById('btnFilter');
    const btnMore = document.getElementById('btnMore');
    const totalTxt = document.getElementById('totalTxt');

    // Stats DOM
    const statsForm = document.getElementById('statsForm');
    const sPrestataire = document.getElementById('s_prestataire');
    const sContrat = document.getElementById('s_contrat');
    const sTache = document.getElementById('s_tache');
    const sDateDebut = document.getElementById('s_date_debut');
    const sDateFin = document.getElementById('s_date_fin');
    const sNbTaches = document.getElementById('s_nb_taches');
    const sTheorique = document.getElementById('s_theorique');
    const sTotalBDC = document.getElementById('s_total_bdc');
    const sTotalChq = document.getElementById('s_total_chq');
    const sTotalPaye = document.getElementById('s_total_paye');
    const sReste = document.getElementById('s_reste');
    const statsSubtitle = document.getElementById('statsSubtitle');

    // Fiche prestataire (header)
    const ouvPhoto = document.getElementById('ouvrierPhoto');
    const oMatricule = document.getElementById('o_matricule');
    const oName = document.getElementById('o_name');
    const oCorpsdeta = document.getElementById('o_corpsdeta');
    const oPays = document.getElementById('o_pays');
    const oVille = document.getElementById('o_ville');
    const oEmail = document.getElementById('o_email');
    const oContact = document.getElementById('o_contact');
    const oDescription = document.getElementById('o_description');
    const oContrat = document.getElementById('o_contrat');
    const oTache = document.getElementById('o_tache');

    const BASE_LIMIT = 12,
      STEP = 12;
    let currentVisible = BASE_LIMIT;
    let cacheRows = [];

    // ===== List rendering
    function renderList() {
      const q = qEl.value.trim().toLowerCase();
      let base = cacheRows.slice();

      if (q) {
        base = base.filter(r =>
          (r.numerobon && r.numerobon.toLowerCase().includes(q)) ||
          (r.name && r.name.toLowerCase().includes(q)) ||
          (r.chantier && r.chantier.toLowerCase().includes(q))
        );
      }

      totalTxt.textContent = 'Total : ' + base.length;
      listEl.innerHTML = '';

      if (!base.length) {
        emptyEl.style.display = 'block';
        btnMore.disabled = true;
        return;
      }

      emptyEl.style.display = 'none';
      const rows = q ? base : base.slice(0, currentVisible);

      for (const r of rows) {
        const row = document.createElement('div');
        row.className = 'item';
        row.dataset.id = r.id;
        row.dataset.type = r.type || 'bon';

        const av = document.createElement('div');
        av.className = 'avatar';
        av.innerHTML = `<img src="${normalizePhoto(r.user_photo)}" alt="">`;

        const meta = document.createElement('div');
        meta.className = 'metaCol';

        const labelType = (r.type === 'cheque') ? 'Chèque' : 'Espèce';
        meta.innerHTML = `
          <div class="name">${(r.numerobon || '—') + ' — ' + (r.name || '')}</div>
          <div class="line">${labelType} · Montant ${r.cout_fmt || '—'} ${r.devise || ''}</div>
          <div class="line">Chantier : ${r.chantier || '—'} · Date ${r.date_execution || '—'}</div>
        `;

        const right = document.createElement('div');
        right.className = 'right';

        const st = document.createElement('span');
        st.className = 'st ' + stClass(r.statut);
        st.textContent = r.statut || 'attente';

        const eye = document.createElement('img');
        eye.src = '../img/eye.png';
        eye.className = 'ico';
        eye.title = 'Voir le détail';

        eye.addEventListener('click', ev => {
          ev.stopPropagation();
          openDetail(r);
        });

        right.appendChild(st);
        right.appendChild(eye);

        row.appendChild(av);
        row.appendChild(meta);
        row.appendChild(right);

        row.addEventListener('click', () => {
          setActive(row);
          openDetail(r);
        });

        listEl.appendChild(row);
      }

      btnMore.disabled = (q !== '') || (currentVisible >= cacheRows.length);
    }

    function openDetail(r) {
      const numerobon = (r.numerobon || '').trim();
      if (!numerobon) return;
      const param = encodeURIComponent(numerobon);

      if (r.type === 'cheque') {
        window.location.href = '../prestataires/view_cheque.php?cheque=' + param;
      } else {
        window.location.href = '../prestataires/view_bondecaisse.php?bon=' + param;
      }
    }

    function setActive(row) {
      listEl.querySelectorAll('.item.is-active').forEach(x => x.classList.remove('is-active'));
      row.classList.add('is-active');
    }

    btnMore.addEventListener('click', () => {
      currentVisible += STEP;
      renderList();
    });

    function debounced(fn, ms = 200) {
      let t;
      return (...a) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...a), ms);
      };
    }

    const applySearch = () => {
      currentVisible = BASE_LIMIT;
      renderList();
    };

    qEl.addEventListener('input', debounced(applySearch, 160));
    btnFilter.addEventListener('click', applySearch);

    // ===== Chargement des contrats et tâches (dépendances)
function resetContrat() {
  sContrat.innerHTML = '<option value="">— Choisissez d\'abord un prestataire —</option>';
}

    function resetTache() {
      sTache.innerHTML = '<option value=\"\">— Toutes les tâches du contrat —</option>';
    }

    function loadContrats(prestataireId) {
      resetContrat();
      resetTache();
      if (!prestataireId) return;

      const fd = new FormData();
      fd.append('action', 'contrats');
      fd.append('prestataires_id', prestataireId);

      fetch('controllers/traitement_suividepaiement.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.text())
        .then(txt => {
          let d;
          try {
            d = JSON.parse(txt);
          } catch (_) {
            throw new Error('Réponse invalide (contrats) : ' + txt.slice(0, 200));
          }
          if (!d || d.status !== 'success') {
            throw new Error(d && d.message ? d.message : 'Erreur lors du chargement des contrats.');
          }

          const list = d.contrats || [];
          if (!list.length) {
            sContrat.innerHTML = '<option value=\"\">— Aucun contrat trouvé —</option>';
            return;
          }

          sContrat.innerHTML = '<option value=\"\">— Sélectionner —</option>';
          for (const c of list) {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.label;
            sContrat.appendChild(opt);
          }
        })
        .catch(err => {
          FLASH.open({
            type: 'error',
            title: 'Erreur',
            messages: [err.message || 'Impossible de charger les contrats.']
          });
        });
    }

    function loadTaches(contratId) {
      resetTache();
      if (!contratId) return;

      const fd = new FormData();
      fd.append('action', 'taches');
      fd.append('prestataires_contrat_id', contratId);

      fetch('controllers/traitement_suividepaiement.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.text())
        .then(txt => {
          let d;
          try {
            d = JSON.parse(txt);
          } catch (_) {
            throw new Error('Réponse invalide (tâches) : ' + txt.slice(0, 200));
          }
          if (!d || d.status !== 'success') {
            throw new Error(d && d.message ? d.message : 'Erreur lors du chargement des tâches.');
          }

          const list = d.taches || [];
          // 1ère option : toutes les tâches
          const first = document.createElement('option');
          first.value = '';
          first.textContent = '— Toutes les tâches du contrat —';
          sTache.appendChild(first);

          for (const t of list) {
            const opt = document.createElement('option');
            opt.value = t.id;
            opt.textContent = t.label;
            sTache.appendChild(opt);
          }
        })
        .catch(err => {
          FLASH.open({
            type: 'error',
            title: 'Erreur',
            messages: [err.message || 'Impossible de charger les tâches.']
          });
        });
    }

    sPrestataire.addEventListener('change', () => {
      const pid = parseInt(sPrestataire.value || '0', 10) || 0;
      loadContrats(pid);
    });

    sContrat.addEventListener('change', () => {
      const cid = parseInt(sContrat.value || '0', 10) || 0;
      loadTaches(cid);
    });

    // ===== Stats : appel serveur
    statsForm.addEventListener('submit', e => {
      e.preventDefault();
      loadStats();
    });


    function loadStats() {
      const prestId = parseInt(sPrestataire.value || '0', 10) || 0;
      const contratId = parseInt(sContrat.value || '0', 10) || 0;
      const tacheId = parseInt(sTache.value || '0', 10) || 0;
      const d1 = (sDateDebut.value || '').trim();
      const d2 = (sDateFin.value || '').trim();

      const errs = [];
      if (!prestId) errs.push('Sélectionnez un prestataire.');
      if (!contratId) errs.push('Sélectionnez un contrat.');
      if (!d1 || !d2) errs.push('Saisissez la date de début et la date de fin.');
      if (d1 && !/^\d{4}-\d{2}-\d{2}$/.test(d1)) errs.push('Date de début invalide.');
      if (d2 && !/^\d{4}-\d{2}-\d{2}$/.test(d2)) errs.push('Date de fin invalide.');

      if (errs.length) {
        FLASH.open({
          type: 'error',
          title: 'Champs manquants',
          messages: errs
        });
        return;
      }

      const fd = new FormData();
      fd.append('action', 'stats');
      fd.append('prestataires_id', prestId);
      fd.append('prestataires_contrat_id', contratId);
      fd.append('prestataires_tache_id', tacheId > 0 ? tacheId : '');
      fd.append('date_debut', d1);
      fd.append('date_fin', d2);

      statsSubtitle.textContent = 'Chargement en cours…';

      fetch('controllers/traitement_suividepaiement.php', {
          method: 'POST',
          body: fd
        })
        .then(r => r.text())
        .then(txt => {
          let d;
          try {
            d = JSON.parse(txt);
          } catch (_) {
            throw new Error('Réponse invalide : ' + txt.slice(0, 200));
          }
          if (!d || d.status !== 'success') {
            throw new Error(d && d.message ? d.message : 'Erreur inconnue.');
          }

          // Remplir la fiche prestataire
          const info = d.ouvrier || {}; // on garde le même nom de clé que la version ouvriers

          if (ouvPhoto) {
            const p = info.photo || '';
            ouvPhoto.src = normalizePhoto(p);
          }

          oMatricule.value = info.matricule || '—';
          oName.value = info.name || '—';
          oCorpsdeta.value = info.corpsdeta_name || '—';
          oPays.value = info.pays || '—';
          oVille.value = info.ville || '—';
          oEmail.value = info.email || '—';
          oContact.value = info.contact || '—';
          oDescription.value = info.description || '—';
          oContrat.value = info.contrat_label || '—';
          oTache.value = info.tache_designation || '—';

          const st = d.stats || {};

          sNbTaches.value = (typeof st.nb_taches !== 'undefined') ? st.nb_taches : '—';
          sTheorique.value = st.theorique_fmt ? (st.theorique_fmt + ' FCFA') : '—';
          sTotalBDC.value = st.total_bdc_fmt ? (st.total_bdc_fmt + ' FCFA') : '—';
          sTotalChq.value = st.total_chq_fmt ? (st.total_chq_fmt + ' FCFA') : '—';
          sTotalPaye.value = st.total_paye_fmt ? (st.total_paye_fmt + ' FCFA') : '—';
          sReste.value = st.reste_fmt ? (st.reste_fmt + ' FCFA') : '—';

          cacheRows = d.rows || [];
          currentVisible = BASE_LIMIT;
          renderList();

          statsSubtitle.textContent =
            'Période du ' + d1 + ' au ' + d2 +
            ' — ' + cacheRows.length + ' paiement(s) trouvé(s).';
        })
        .catch(err => {
          statsSubtitle.textContent = 'Erreur de chargement.';
          FLASH.open({
            type: 'error',
            title: 'Erreur',
            messages: [err.message || 'Impossible de charger les statistiques.']
          });
        });
    }


    // ===== EXPORT PDF FICHE PRESTATAIRE =====
function exportFichePrestataire() {
  const prestId   = parseInt(sPrestataire.value || '0', 10) || 0;
  const contratId = parseInt(sContrat.value || '0', 10) || 0;
  const tacheId   = parseInt(sTache.value || '0', 10) || 0;
  const d1        = (sDateDebut.value || '').trim();
  const d2        = (sDateFin.value || '').trim();

  const errs = [];
  if (!prestId)  errs.push('Sélectionnez un prestataire avant d\'exporter la fiche.');
  if (!contratId) errs.push('Sélectionnez un contrat avant d\'exporter la fiche.');
  if (!d1 || !d2) errs.push('Saisissez la période (date de début et date de fin) avant d\'exporter.');

  if (errs.length) {
    FLASH.open({
      type: 'error',
      title: 'Export impossible',
      messages: errs
    });
    return;
  }

  const params = new URLSearchParams();
  params.set('prestataires_id', prestId);
  params.set('prestataires_contrat_id', contratId);
  if (tacheId > 0) params.set('prestataires_tache_id', tacheId);
  params.set('date_debut', d1);
  params.set('date_fin', d2);

  // Ouvre la fiche PDF dans un nouvel onglet
  window.open('../export/export_ficheprestataire.php?' + params.toString(), '_blank');
}

const btnExport = document.getElementById('btnExport');
if (btnExport) {
  btnExport.addEventListener('click', exportFichePrestataire);
}


    // Au chargement : liste vide
    cacheRows = [];
    renderList();
  </script>
</body>

</html>
