<?php
// evaluations/view_evaluer.php
include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
  header('Location: ../login.php');
  exit;
}

/* === helpers ============================================================= */
function qrows(mysqli $link, string $sql, array $bind = [], string $types = ''): array
{
  $out = [];
  if ($st = mysqli_prepare($link, $sql)) {
    if ($bind) mysqli_stmt_bind_param($st, $types ?: str_repeat('s', count($bind)), ...$bind);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($rs && ($r = $rs->fetch_assoc())) $out[] = $r;
    mysqli_stmt_close($st);
  }
  return $out;
}
function normalize_photo($p)
{
  $p = trim((string)$p);
  if ($p === '') return '../img/user.png';
  if (preg_match('~^https?://~i', $p)) return $p;
  if (preg_match('~^(\.\./|\.\/)~', $p)) return $p;
  if ($p[0] === '/') return '..' . $p;
  return '../' . ltrim($p, '/');
}

/* === inputs ============================================================== */
$q = trim((string)($_GET['q'] ?? ''));
$selId = (int)($_GET['personnel'] ?? 0);

/* === liste users (personnel) ============================================ */
$where = '1';
$bind = [];
if ($q !== '') {
  $like = '%' . $q . '%';
  $where = "(matricule LIKE ? OR nom LIKE ? OR prenom LIKE ? OR email LIKE ?)";
  $bind = [$like, $like, $like, $like];
}
$USERS = qrows($link, "SELECT id, matricule, nom, prenom, email, photo FROM users WHERE $where ORDER BY nom ASC, prenom ASC LIMIT 400", $bind);
$totalUsers = count($USERS);

/* sélection par défaut */
$SELECTED = null;
if ($selId > 0) {
  $tmp = qrows($link, "SELECT id, matricule, nom, prenom, email, photo FROM users WHERE id=? LIMIT 1", [$selId], 'i');
  $SELECTED = $tmp[0] ?? null;
}
if (!$SELECTED && $USERS) {
  $SELECTED = $USERS[0];
  $selId = (int)$SELECTED['id'];
}
$selPhoto = $SELECTED ? normalize_photo($SELECTED['photo'] ?? '') : '../img/user.png';


/* === évaluateurs (liste déroulante) ===================================== */
$EVALUATEURS = qrows(
  $link,
  "SELECT u.id, u.nom, u.prenom, u.matricule
   FROM evaluateurs e JOIN users u ON u.id=e.user_id
   ORDER BY u.nom ASC, u.prenom ASC"
);

/* === catégories & critères ============================================== */
$CATS = qrows($link, "SELECT id, nom FROM evaluation_categorie ORDER BY id ASC");
$CRITERIA_BY_CAT = [];
if ($CATS) {
  $ids = implode(',', array_map('intval', array_column($CATS, 'id')));
  if ($ids !== '') {
    $crit = qrows($link, "SELECT id, categorie_id, name FROM criteres WHERE categorie_id IN ($ids) ORDER BY id ASC");
    foreach ($crit as $c) {
      $CRITERIA_BY_CAT[(int)$c['categorie_id']][] = $c;
    }
  }
}

/* dernier commentaire (facultatif) */
$lastCom = '';
if ($selId > 0) {
  $rc = qrows($link, "SELECT commentaires FROM evaluations WHERE users_id=? ORDER BY id DESC LIMIT 1", [$selId], 'i');
  if ($rc) $lastCom = (string)$rc[0]['commentaires'];
}
?>
<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Évaluation du personnel</title>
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
      color: #1f2937;
      scroll-behavior: smooth;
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

    /* panneaux */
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
      padding: 0 0 12px 0;
      border-bottom: 1px solid var(--b);
      margin: -4px 0 12px
    }

    .content {
      padding: 0
    }

    .scroll .content {
      max-height: 57vh;
      overflow: auto;
      padding: 8px 6px 10px
    }

    /* grille 2 colonnes */
    .grid2 {
      display: grid;
      grid-template-columns: 320px 1fr;
      gap: 12px
    }

    @media (max-width:740px) {
      .grid2 {
        grid-template-columns: 1fr
      }
    }

    /* inputs / boutons */
    .input,
    input[type="text"],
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

    select {
      appearance: auto
    }

    textarea {
      min-height: 110px;
      resize: vertical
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

    /* barre de recherche */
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

    /* liste à gauche */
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
      text-decoration: none;
      color: inherit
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
      object-fit: cover;
      display: block
    }

    .name {
      font-weight: 800;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    /* "Afficher plus" */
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

    /* ===== FLASH (standard, corrige le souci d’affichage) ===== */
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
      display: flex;
      animation: fadeIn .12s ease-out
    }

    .flash-modal {
      width: min(520px, calc(100vw - 28px));
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      box-shadow: 0 22px 70px rgba(0, 0, 0, .28);
      overflow: hidden;
      transform: translateY(6px) scale(.98);
      animation: pop .14s ease-out forwards
    }

    .flash-modal header {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 14px;
      border-bottom: 1px solid #eee
    }

    .flash-modal header .title {
      font-weight: 800
    }

    .flash-modal header .close {
      margin-left: auto;
      background: transparent;
      border: 0;
      font-size: 18px;
      line-height: 1;
      color: #6b7280;
      cursor: pointer
    }

    .flash-modal .content {
      padding: 14px 16px;
      color: #111
    }

    .flash-modal .actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      padding: 12px 16px;
      border-top: 1px solid #f0f0f0
    }

    .flash-modal .btn-ok {
      background: linear-gradient(0deg, #111 10%, #2c2c2c 65%, #444 100%);
      color: #fff;
      border: 0;
      border-radius: 12px;
      padding: 10px 14px;
      font-weight: 700;
      cursor: pointer
    }

    @keyframes pop {
      to {
        transform: translateY(0) scale(1)
      }
    }

    @keyframes fadeIn {
      from {
        opacity: 0
      }

      to {
        opacity: 1
      }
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
    <!-- Titre -->
    <div>
      <h2><b>Évaluation</b></h2>
      <div class="sub">Évaluer un personnel (notation 15/15).</div>
    </div>

    <!-- Barre de recherche -->
    <div class="toolbar">
      <div class="searchbox" style="flex:1">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (matricule, nom, e-mail)…" autocomplete="off" value="<?php echo htmlspecialchars($q); ?>">
      </div>
      <button class="btn" id="btnFilter" type="button">Filtrer</button>
    </div>


    <!-- Chips Slider -->
    <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
      <button class="chip-nav chip-nav--left" aria-label="Précédent">
        <img src="../img/icon_arrowleft.png" alt="←">
      </button>

     <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../evaluations/view_enregistrer.php'">Dossier des évaluateurs</button></li>
        <li><button class="chip" onclick="window.location.href='../evaluations/view_evaluer.php'">Évaluer un personnel</button></li>
        <li><button class="chip" onclick="window.location.href='../evaluations/view_critere.php'">Ajouter un critere d'évaluation</button></li>
        <li><button class="chip" onclick="window.location.href='../evaluations/view_fiche.php'">Résultats d’évaluation</button></li>
      </ul>

      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→">
      </button>
    </div>


    <div class="grid2">
      <!-- Liste personnel -->
      <section class="panel scroll" id="leftPanel">
        <header>
          <strong>Personnel</strong>
          <span class="meta">Total : <?php echo (int)$totalUsers; ?></span>
        </header>
        <div class="content">
          <?php if (!$USERS): ?>
            <div class="meta" id="emptyList">Aucun personnel.</div>
          <?php else: ?>
            <div class="list" id="peopleList">
              <?php foreach ($USERS as $i => $p):
                $pid = (int)$p['id'];
                $photo = normalize_photo($p['photo'] ?? '');
                $full = trim(($p['nom'] ?? '') . ' ' . ($p['prenom'] ?? ''));
                if ($full === '') $full = 'Utilisateur #' . $pid;
                $isSel = $pid === $selId;
              ?>
                <div class="item <?php echo $isSel ? 'is-active' : ''; ?>"
                  data-idx="<?php echo (int)$i; ?>"
                  data-id="<?php echo $pid; ?>"
                  data-name="<?php echo htmlspecialchars($full); ?>"
                  data-mat="<?php echo htmlspecialchars($p['matricule'] ?? ''); ?>"
                  data-email="<?php echo htmlspecialchars($p['email'] ?? ''); ?>"
                  data-photo="<?php echo htmlspecialchars($photo); ?>">
                  <div class="avatar"><img src="<?php echo htmlspecialchars($photo); ?>" alt=""></div>
                  <div>
                    <div class="name"><?php echo htmlspecialchars($full); ?></div>
                    <div class="meta">Matricule : <?php echo htmlspecialchars($p['matricule'] ?? '—'); ?> • Email : <?php echo htmlspecialchars($p['email'] ?? ''); ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="moreline"><button id="btnMore" type="button">
                <img src="../img/icon_plus.png" alt=""><span>Afficher plus</span>
              </button></div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Fiche d'évaluation -->
      <section class="panel scroll" id="rightPanel">
        <header>
          <strong>Détail de la fiche</strong>
          <div id="selMeta" class="meta">
            <?php if ($SELECTED): ?>
              <?php echo htmlspecialchars(($SELECTED['nom'] ?? '') . ' ' . ($SELECTED['prenom'] ?? '')); ?> • Matricule <?php echo htmlspecialchars($SELECTED['matricule'] ?? '—'); ?>
            <?php endif; ?>
          </div>
        </header>
        <div class="content">
          <?php if (!$SELECTED): ?>
            <div class="meta">Sélectionnez un personnel à gauche.</div>
          <?php else: ?>
            <form id="evalForm" method="post" action="controllers/traitement_evaluer.php" autocomplete="off">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="users_id" id="users_id" value="<?php echo (int)$selId; ?>">

              <div style="display:flex;justify-content:flex-end;margin-top:12px">
                <button class="btn" type="submit" id="btnSave">Enregistrer l’évaluation</button>
              </div>

              <!-- Photo du personnel sélectionné -->
              <div style="width:100%;display:flex;justify-content:center;margin:16px 0 16px">
                <div style="
        width:150px;height:150px;
        border-radius:999px;
        overflow:hidden;
        border:2px solid var(--b);
        background:#f3f4f6;
        box-shadow:0 10px 24px rgba(0,0,0,.10);
      ">
                  <img
                    id="selPhoto"
                    src="<?php echo htmlspecialchars($selPhoto); ?>"
                    alt=""
                    style="width:100%;height:100%;object-fit:cover;display:block">
                </div>
              </div>


              <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:8px">
                <div style="flex:1 1 200px;min-width:220px">
                  <label class="meta" style="display:block;margin-bottom:6px">Date d’évaluation</label>
                  <input class="input" type="date" name="date_evaluation" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div style="flex:1 1 280px;min-width:260px">
                  <label class="meta" style="display:block;margin-bottom:6px">Évaluateur</label>
                  <select class="input" name="evaluateur1_id" id="evaluateur1_id">
                    <option value="">— Sélectionner un évaluateur —</option>
                    <?php foreach ($EVALUATEURS as $u):
                      $full = trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? ''));
                      $lab = $full . (!empty($u['matricule']) ? ' — Matricule ' . $u['matricule'] : '');
                    ?>
                      <option value="<?php echo (int)$u['id']; ?>"><?php echo htmlspecialchars($lab ?: 'Utilisateur'); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <?php foreach ($CATS as $cat):
                $catId = (int)$cat['id'];
                $catName = $cat['nom'];
                $items = $CRITERIA_BY_CAT[$catId] ?? [];
                if (!$items) continue;
              ?>
                <fieldset style="border:1px dashed var(--b);border-radius:12px;margin:12px 0;padding:10px">
                  <legend style="padding:0 6px;font-weight:800"><?php echo htmlspecialchars($catName); ?></legend>
                  <div style="display:grid;gap:8px">
                    <?php foreach ($items as $it): ?>
                      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                        <div style="flex:1 1 auto;min-width:220px"><strong><?php echo htmlspecialchars($it['name']); ?></strong></div>
                        <div>
                          <small class="meta">Note (/5)</small>
                          <input class="input" style="width:90px" type="number" inputmode="decimal" step="0.1" min="0" max="5"
                            name="notes[<?php echo $catId; ?>][<?php echo (int)$it['id']; ?>]"
                            oninput="if(this.value>5)this.value=5;if(this.value<0)this.value=0;">
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </fieldset>
              <?php endforeach; ?>

              <label class="meta" style="display:block;margin:8px 0 6px">Commentaires (optionnel)</label>
              <textarea class="input" name="commentaires" placeholder="Observations…"><?php echo htmlspecialchars($lastCom); ?></textarea>


            </form>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>

  <!-- FLASH (standard) -->
  <div class="flash-overlay" id="flashOverlay" aria-hidden="true" style="display:none">
    <div class="flash-modal" role="dialog" aria-labelledby="flashTitle" aria-modal="true" tabindex="-1">
      <header>
        <div class="title" id="flashTitle">Information</div>
        <button class="close" id="flashClose" type="button" aria-label="Fermer">×</button>
      </header>
      <div class="content" id="flashContent"></div>
      <div class="actions">
        <button type="button" class="btn-ok" id="flashOk">OK</button>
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
    // ===== FLASH (aligné au standard chèques)
    const FLASH = (() => {
      const o = document.getElementById('flashOverlay'),
        t = document.getElementById('flashTitle'),
        c = document.getElementById('flashContent'),
        ok = document.getElementById('flashOk'),
        cl = document.getElementById('flashClose');
      if (!o) return {
        open: () => {},
        close: () => {}
      };
      let cb = null;

      function open({
        title = 'Information',
        html = '',
        messages = [],
        onOk = null
      } = {}) {
        t.textContent = title;
        c.innerHTML = html || '';
        if (!html && messages && messages.length) {
          if (messages.length === 1) {
            c.innerHTML = '<p>' + messages[0] + '</p>';
          } else {
            c.innerHTML = '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
          }
        }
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
      ok?.addEventListener('click', () => {
        if (cb) {
          const f = cb;
          cb = null;
          f(close)
        } else close()
      });
      cl?.addEventListener('click', close);
      o?.addEventListener('click', e => {
        if (e.target === o) close()
      });
      document.addEventListener('keydown', e => {
        if (e.key === 'Escape') close()
      });
      return {
        open,
        close
      }
    })();

    // ===== Données front
    const listEl = document.getElementById('peopleList');
    const emptyEl = document.getElementById('emptyList');
    const qEl = document.getElementById('q');
    const btnFilter = document.getElementById('btnFilter');
    const btnMore = document.getElementById('btnMore');
    const selMeta = document.getElementById('selMeta');
    const usersIdInput = document.getElementById('users_id');
    const evalSel = document.getElementById('evaluateur1_id');
    const selPhoto = document.getElementById('selPhoto');


    // Limites d'affichage
    const BASE_LIMIT = 10;
    const STEP = 10;
    let currentVisible = BASE_LIMIT;

    function rows() {
      return listEl ? Array.from(listEl.querySelectorAll('.item')) : [];
    }

    function matchRow(row, q) {
      if (!q) return true;
      q = q.toLowerCase();
      return (row.dataset.name || '').toLowerCase().includes(q) ||
        (row.dataset.mat || '').toLowerCase().includes(q) ||
        (row.dataset.email || '').toLowerCase().includes(q);
    }

    function renderList() {
      const q = qEl.value.trim();
      const rs = rows();
      let shown = 0,
        matches = 0;
      rs.forEach(r => {
        const ok = matchRow(r, q);
        if (!ok) {
          r.style.display = 'none';
          return;
        }
        matches++;
        if (q === '') {
          if (shown < currentVisible) {
            r.style.display = '';
            shown++;
          } else {
            r.style.display = 'none';
          }
        } else {
          r.style.display = '';
          shown++;
        }
      });
      if (emptyEl) emptyEl.style.display = shown ? 'none' : 'block';
      if (btnMore) {
        btnMore.disabled = (q !== '') || (shown >= matches);
      }
    }
    btnMore?.addEventListener('click', () => {
      currentVisible += STEP;
      renderList();
    });

    function setActive(row) {
      if (!row) return;
      listEl.querySelectorAll('.item.is-active').forEach(x => x.classList.remove('is-active'));
      row.classList.add('is-active');

      const fullname = row.dataset.name || '—';
      const mat = row.dataset.mat || '—';
      selMeta.textContent = fullname + ' • Matricule ' + mat;

      if (usersIdInput) usersIdInput.value = row.dataset.id || '';

      // MAJ de la photo dans le formulaire
      if (selPhoto) {
        const src = row.dataset.photo || '';
        if (src) selPhoto.src = src;
      }
    }

    listEl?.addEventListener('click', (e) => {
      const r = e.target.closest('.item');
      if (r) setActive(r);
    });

    function debounced(fn, ms = 200) {
      let t;
      return (...a) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...a), ms);
      };
    }
    const applyFilter = () => {
      if (qEl.value.trim() === '') {
        currentVisible = BASE_LIMIT;
      }
      renderList();
    };
    qEl.addEventListener('input', debounced(applyFilter, 160));
    btnFilter.addEventListener('click', applyFilter);

    // ===== Validation avant envoi (notes + date + évaluateur)
    const form = document.getElementById('evalForm');
    if (form) {
      form.addEventListener('submit', async e => {
        e.preventDefault();

        // Evaluateur obligatoire
        if (evalSel && !evalSel.value) {
          return FLASH.open({
            title: 'Champs requis',
            messages: ['Veuillez sélectionner un évaluateur.']
          });
        }

        // Au moins une note valide (0..5)
        const notes = form.querySelectorAll('input[name^="notes["]');
        let hasNote = false,
          bad = null;
        notes.forEach(inp => {
          const v = inp.value.trim();
          if (v !== '') {
            const n = Number(v.replace(',', '.'));
            if (isNaN(n) || n < 0 || n > 5) {
              bad = 'Chaque note doit être comprise entre 0 et 5.';
            } else hasNote = true;
          }
        });
        if (bad) {
          return FLASH.open({
            title: 'Erreur',
            messages: [bad]
          });
        }
        if (!hasNote) {
          return FLASH.open({
            title: 'Champs requis',
            messages: ['Veuillez saisir au moins une note.']
          });
        }

        // Date requise (sécurité)
        if (!form.date_evaluation.value) {
          return FLASH.open({
            title: 'Champs requis',
            messages: ['Veuillez renseigner la date.']
          });
        }

        const btn = document.getElementById('btnSave');
        btn.disabled = true;
        btn.textContent = 'Enregistrement…';
        try {
          const fd = new FormData(form);
          const r = await fetch('controllers/traitement_evaluer.php', {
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
          FLASH.open({
            title: 'Succès',
            messages: [`Évaluation enregistrée. Note finale : ${d.note_finale}`]
          });
          notes.forEach(i => {
            i.value = '';
          });
        } catch (err) {
          FLASH.open({
            title: 'Erreur',
            messages: [err.message || 'Échec de l’enregistrement.']
          });
        } finally {
          btn.disabled = false;
          btn.textContent = 'Enregistrer l’évaluation';
        }
      });
    }

    // Init
    renderList();
  </script>
</body>

</html>