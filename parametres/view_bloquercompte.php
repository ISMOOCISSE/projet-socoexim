<?php
// Session + sécurité (la vue inclut verify_session)
include('../php/verify_session.php'); // fournit $link et vérifie la session

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// ---- Récupération des utilisateurs (sauf l'utilisateur connecté) ----
$users = [];
$sql = "SELECT id, role_id, matricule, nom, prenom, email, contact, photo, active
        FROM users
        WHERE id <> ?
        ORDER BY nom ASC, prenom ASC";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $users[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!doctype html>  
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Paramètres · Bloquer / Débloquer un compte</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { --bg:#fff; --txt:#222; --muted:#6b7280; --line:#e5e7eb; --ok:#16a34a; --warn:#d97706; }
    html,body{
      /* === même background que (A) === */
      background: linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);
      background-attachment:fixed;background-repeat:no-repeat;background-size:cover;
      margin:0; padding:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,"Helvetica Neue",Arial; font-size:11px; color:var(--txt);
    }
    .wrap{ max-width:1200px; margin:0 auto; padding:18px 22px 40px; }

    /* Entête façon capture 2 */
    .pagehead{ margin-bottom:10px; }
    .pagehead h2{ margin:0 0 2px 0; font-size:20px; line-height:1.1; letter-spacing:.2px; }
    .pagehead .sub{ color:var(--muted); }
    .searchbar{ margin-top:12px; }
    .searchbox{
      display:flex; align-items:center; gap:10px;
      background:#fff; border:1px solid var(--line); border-radius:14px; padding:10px 12px;
      box-shadow:0 10px 24px rgba(0,0,0,.05)
    }
    .searchbox img{ width:14px; height:14px; opacity:.6 }
    .searchbox input{ flex:1; border:none; outline:none; font-size:11px; background:transparent; }

    /* Carte + liste */
    .card{ background:var(--bg); border:1px solid var(--line); border-radius:12px; box-shadow:0 1px 2px rgba(0,0,0,.04); }
    .list{ display:flex; flex-direction:column; }
    .row{ display:grid; grid-template-columns:48px 1fr auto; gap:10px; align-items:center; padding:10px 14px; border-top:1px solid var(--line);}
    .row:first-child{ border-top:none; }
    .avatar{ width:42px; height:42px; border-radius:50%; object-fit:cover; border:1px solid var(--line); background:#fff; }
    .info{ display:flex; flex-direction:column; min-width:0; }
    .name{ font-weight:700; font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .meta{ display:flex; flex-direction:column; flex-wrap:wrap; gap:2px; color:var(--muted); }
    .meta span{ white-space:wrap; }
    .act{ display:flex; align-items:center; gap:10px; }
    .toggle{ border:none; background:transparent; cursor:pointer; padding:6px; border-radius:8px; transition:background .15s; }
    .toggle:hover{ background:#f1f5f9; }
    .toggle img{ width:22px; height:22px; display:block; }
    .row.inactive .name{ color:#9ca3af; }
    .row.inactive{ background:#fafafa; }

    @media (max-width:640px){
      .row{ grid-template-columns:40px 1fr auto; padding:10px 12px; }
      .avatar{ width:36px; height:36px;}
    }

    /* ===== Buttons (comme A, pour les boutons du FLASH) ===== */
    .btn{
      display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;
      color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700
    }

    /* ===== Ajout: "Afficher plus" identique à (A) ===== */
    .moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin:8px 0 10px}
    .moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
    .moreline img{width:12px;height:12px;opacity:.8}
    .moreline span{font-size:9px;color:#6b7280}
    .moreline button[disabled]{opacity:.5;cursor:not-allowed}

    /* ===== FLASH (design identique au code A) ===== */
    .flash-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(17,24,39,.42);backdrop-filter:blur(3px);z-index:9999}
    .flash-overlay.open{display:flex}
    .flash-modal{width:min(640px,94vw);background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);overflow:hidden}
    .flash-modal header{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #f0f0f0}
    .flash-modal .content{padding:16px;line-height:1.55;color:#111}
    .flash-modal .actions{display:flex;justify-content:flex-end;gap:10px;padding:0 16px 16px}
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

  <!-- Titre + sous-titre + grande barre de recherche (style capture 2) -->
  <div class="pagehead">
    <h2><b>Bloquer un compte utilisateur</b></h2>
    <div class="sub">Bloquer / Débloquer un compte utilisateur de la plateforme.</div>
    <div class="searchbar">
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="q" type="search" placeholder="Rechercher (nom, email, contact)…" autocomplete="off">
      </div>
    </div>
  </div>


 <!-- Chips Slider -->
    <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
      <button class="chip-nav chip-nav--left" aria-label="Précédent">
        <img src="../img/icon_arrowleft.png" alt="←">
      </button>

       <ul class="chip-track">
      <li><button class="chip" onclick="window.location.href='../parametres/view_bloquercompte.php'">Bloquer / débloquer un compte</button></li>
      <li><button class="chip" onclick="window.location.href='../parametres/view_infocompteuser.php'">Infos compte utilisateur</button></li>
      <li><button class="chip" onclick="window.location.href='../parametres/view_registeruser.php'">Enregistrer un utilisateur</button></li>
    </ul>

      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→"> 
      </button>
    </div>
  
  <!-- Liste -->
  <div class="card">
    <div id="users" class="list">
      <?php
        $fallback = '../img/user.png';
        foreach ($users as $u):
          $uid    = (int)$u['id'];
          $name   = trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? ''));
          $email  = trim($u['email'] ?? '');
          $phone  = trim($u['contact'] ?? '');
          $active = (int)($u['active'] ?? 0);
          $photo  = trim($u['photo'] ?? '');
          if ($photo !== '') {
              if (strpos($photo, '/') === false) $photo = '../photo/' . $photo;
              else $photo = '../' . ltrim($photo, '/');
          } else {
              $photo = $fallback;
          }
          $icon   = $active ? '../img/icon_ouvrir.png' : '../img/icon_bloquer.png';
      ?>
      <div class="row <?= $active ? '' : 'inactive' ?>"
           data-uid="<?= $uid ?>"
           data-name="<?= htmlspecialchars(mb_strtolower($name)) ?>"
           data-email="<?= htmlspecialchars(mb_strtolower($email)) ?>"
           data-phone="<?= htmlspecialchars(mb_strtolower($phone)) ?>">
        <img class="avatar" src="<?= htmlspecialchars($photo) ?>" alt="Photo">
        <div class="info">
          <div class="name"><?= htmlspecialchars($name ?: 'Utilisateur #'.$uid) ?></div>
          <div class="meta">
            <span><?= htmlspecialchars($email ?: '—') ?></span>
            <span><?= htmlspecialchars($phone ?: '—') ?></span>
          </div>
        </div>
        <div class="act">
          <button class="toggle" title="<?= $active ? 'Bloquer ce compte' : 'Débloquer ce compte' ?>">
            <img src="<?= $icon ?>" alt="<?= $active ? 'Bloquer' : 'Débloquer' ?>">
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Ajout: barre "Afficher plus" -->
    <div class="moreline">
      <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
    </div>
  </div>
</div>

<!-- ===== FLASH modal (copié comme A) ===== -->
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
  // ===== Ajout: pagination locale + recherche fluide (style A)
  const q = document.getElementById('q');
  const list = document.getElementById('users');
  const btnMore = document.getElementById('btnMore');

  const BASE_LIMIT = 10, STEP = 10;
  let currentVisible = BASE_LIMIT;

  // Master collection (ne jamais modifier)
  const MASTER_ROWS = [...list.querySelectorAll('.row')];

  function render() {
    const s = (q.value || '').toLowerCase().trim();

    // 1) Tout masquer
    MASTER_ROWS.forEach(r => r.style.display = 'none');

    // 2) Filtrage
    const filtered = s
      ? MASTER_ROWS.filter(r => (r.dataset.name + ' ' + r.dataset.email + ' ' + r.dataset.phone).includes(s))
      : MASTER_ROWS;

    // 3) Application pagination (désactivée si recherche active)
    const show = s ? filtered : filtered.slice(0, currentVisible);
    show.forEach(r => r.style.display = '');

    // 4) Gestion du bouton "Afficher plus"
    if (s) {
      btnMore.disabled = true;
      btnMore.parentElement.style.display = filtered.length ? 'flex' : 'none';
    } else {
      btnMore.disabled = currentVisible >= filtered.length;
      btnMore.parentElement.style.display = filtered.length > BASE_LIMIT ? 'flex' : 'none';
    }
  }

  // init affichage de base
  render();

  // Load more
  btnMore.addEventListener('click', () => { currentVisible += STEP; render(); });

  // Recherche live + dé-bouncing léger
  let deb = null;
  q?.addEventListener('input', () => {
    clearTimeout(deb);
    deb = setTimeout(() => { currentVisible = BASE_LIMIT; render(); }, 150);
  });

  /* ===== FLASH (helper de A, copié tel quel) ===== */
  const FLASH = (() => {
    const o = document.getElementById('flashOverlay'),
          t = document.getElementById('flashTitle'),
          c = document.getElementById('flashContent'),
          i = o.querySelector('header img.icon'),
          ok = document.getElementById('flashOk'),
          ca = document.getElementById('flashCancel'),
          cl = document.getElementById('flashClose');
    if (!o) return { open: () => {}, close: () => {} };
    let cb = null;

    function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}) {
      i.src = type==='success' ? '../img/icon_valide.png' : '../img/icon_annuler.png';
      t.textContent = title;
      c.innerHTML = html || '';
      if (!html) {
        if (messages && messages.length) {
          if (messages.length===1) { c.innerHTML = '<p>'+messages[0]+'</p>'; }
          else { c.innerHTML = '<ul>'+messages.map(m => '<li>'+m+'</li>').join('')+'</ul>'; }
        }
        if (!messages.length) { c.innerHTML = '<p>—</p>'; }
      }
      ok.textContent = okLabel; ca.textContent = cancelLabel;
      cb = typeof onOk==='function' ? onOk : null;
      o.style.display = 'flex';
      o.classList.add('open');
      o.setAttribute('aria-hidden','false');
    }
    function close() {
      o.classList.remove('open');
      o.setAttribute('aria-hidden','true');
      o.style.display = 'none';
      cb = null;
    }
    ok.addEventListener('click', function(){ if (cb){ const f = cb; cb=null; f(close); } else close(); });
    ca.addEventListener('click', close);
    cl.addEventListener('click', close);
    o.addEventListener('click', function(e){ if (e.target===o) close(); });
    document.addEventListener('keydown', function(e){ if (e.key==='Escape') close(); });
    return { open, close };
  })();

  // Petit wrapper pour garder exactement tes appels showFlash(...)
  function showFlash(message, type){
    const t = (type === 'success') ? 'success' : (type === 'warning' ? 'error' : 'error');
    FLASH.open({
      type: t,
      title: (type === 'success') ? 'Succès' : 'Information',
      messages: [message || '']
    });
  }

  // Toggle blocage (AJAX)
  list.addEventListener('click', async (e) => {
    const btn = e.target.closest('.toggle');
    if (!btn) return;
    const row = e.target.closest('.row');
    const uid = row?.dataset.uid;
    if (!uid) return;

    btn.disabled = true;
    try{
      const resp = await fetch('controllers/traitement_bloquercompte.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
        body: new URLSearchParams({id: uid}).toString()
      });
      const data = await resp.json();
      if (data && data.ok) {
        const img = btn.querySelector('img');
        if (data.active === 1) {
          row.classList.remove('inactive');
          img.src = '../img/icon_ouvrir.png';
          img.alt = 'Bloquer';
          btn.title = 'Bloquer ce compte';
          showFlash(data.message || 'Compte débloqué.', 'success');
        } else {
          row.classList.add('inactive');
          img.src = '../img/icon_bloquer.png';
          img.alt = 'Débloquer';
          btn.title = 'Débloquer ce compte';
          showFlash(data.message || 'Compte bloqué.', 'warning');
        }
      } else {
        showFlash((data && data.message) ? data.message : 'Action impossible.', 'warning');
      }
    } catch (err) {
      showFlash('Erreur réseau.', 'warning');
    } finally {
      btn.disabled = false;
    }
  });
</script>
</body>
</html>
