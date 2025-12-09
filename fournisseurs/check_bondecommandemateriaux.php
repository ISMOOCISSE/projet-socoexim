<?php
// fournisseurs/check_bondecommandemateriaux.php
// Liste et sélection d’un bon de commande matériaux pour réception

include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
  header('Location: ../connexion/connexion.php');
  exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bons de commande matériaux — Vérification</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">

<style>
:root{--b:#e5e7eb;--muted:#6b7280}
*{box-sizing:border-box}
html,body{
  margin:0;padding:0;
  background: linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);
  background-attachment:fixed;background-repeat:no-repeat;background-size:cover;
  font:11px system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;color:#111
}
.wrap{max-width:1100px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px}
.sub{color:var(--muted)}

/* Barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);font-weight:700}

/* Liste */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.list{display:flex;flex-direction:column;gap:8px}
.item{
  position:relative; /* pour le badge en coin droit */
  display:flex;align-items:center;gap:10px;
  background:#fff;border:1px solid var(--b);border-radius:14px;
  padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer
}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111}
.name{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.meta{color:var(--muted)}
.avatar{width:36px;height:36px;border-radius:999px;overflow:hidden;background:#f1f5f9;border:1px solid var(--b);display:flex;align-items:center;justify-content:center}
.avatar img{width:22px;height:22px;object-fit:cover}

/* Badge statut */
.badge{
  font-size:11px;
  padding:2px 10px;
  border-radius:999px;
  border:1px solid rgba(0,0,0,.06);
  display:inline-block;
}
.badge.attente{background:#fff7ed;color:#b45309;border-color:#f5d2a8}
.badge.valider{background:#ecfdf5;color:#047857;border-color:#b6ead5}
.badge.annuler{background:#fef2f2;color:#b91c1c;border-color:#f7b4b4}

/* position en coin droit de la carte */
.status-badge{
  position:absolute;
  top:10px;
  right:12px;
}

/* Badge état de réception (2e ligne, sous le statut du bon) */
.reception-badge{
  position:absolute;
  top:32px;              /* juste en dessous du badge principal */
  right:12px;
  font-size:10px;
}

/* couleurs des badges de réception */
.badge.rc-progress{
  background:#ffe0f4;
  color:#460fd1;
  border-color:#460fd196;
}

.badge.rc-default{
  background:#fff7ed;
  color:#b45309;
  border-color:#f5d2a8;
}

.badge.rc-done{
  background:#ecfdf5;
  color:#047857;
  border-color:#b6ead5;
}


/* Load more */
.moreline{
  display:flex;
  align-items:center;
  justify-content:center;
  gap:6px;
  margin-top:8px;
}
.moreline button{
  display:inline-flex;
  align-items:center;
  gap:6px;
  background:transparent;
  border:0;
  cursor:pointer;
}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}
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
  border-radius: 100%;
  background: rgba(255, 81, 93, 0.52);
  border: 1px solid rgba(250, 24, 100, 0.45);
  box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
}
</style>
</head>

<body>
<div class="wrap">
  <h2><b>Vérification des bons de commande matériaux</b></h2>
  <div class="sub">Sélectionnez un bon de commande à réceptionner , consultez les historique de bon de reception lié au bon de commande.</div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (numéro, chantier, fournisseur, matériau…)" autocomplete="off">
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
        <button class="chip" onclick="window.location.href='../fournisseurs/check_bondecommandemateriaux.php'">
          Vérification des commandes de matériaux
          <?php if (!empty($NOTIF['bondereception']['materiaux'])): ?>
            <span class="badge-notif"><?= $NOTIF['bondereception']['materiaux']; ?></span>
          <?php endif; ?>
        </button>
      </li>

      <li>
        <button class="chip" onclick="window.location.href='../fournisseurs/check_bondecommandevehicule.php'">
          Vérification des commandes de véhicules
          <?php if (!empty($NOTIF['bondereception']['vehicules'])): ?>
            <span class="badge-notif"><?= $NOTIF['bondereception']['vehicules']; ?></span>
          <?php endif; ?>
        </button>
      </li>

      <li>
        <button class="chip" onclick="window.location.href='../fournisseurs/check_bondecommandeoutil.php'">
          Vérification des commandes d'outils
           <?php if (!empty($NOTIF['bondereception']['outils'])): ?>
            <span class="badge-notif"><?= $NOTIF['bondereception']['outils']; ?></span>
          <?php endif; ?>
        </button>
      </li>
    </ul>

    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <section class="panel">
    <header style="padding-bottom:17px;">
      <strong>Liste des bons de commande</strong>
      <span class="meta" id="totalTxt">—</span>
    </header>
    <div id="list" class="list"></div>
    <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun bon trouvé.</div>
    <div class="moreline">
      <button id="btnMore" type="button">
        <img src="../img/icon_plus.png" alt="">
        <span>Afficher plus</span>
      </button>
    </div>
  </section>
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
const listEl    = document.getElementById('list');
const emptyEl   = document.getElementById('empty');
const totalTxt  = document.getElementById('totalTxt');
const qEl       = document.getElementById('q');
const btnFilter = document.getElementById('btnFilter');
const btnMore   = document.getElementById('btnMore');
const moreLine  = document.querySelector('.moreline');

const BASE_LIMIT = 20;  // 20 bons au chargement
const STEP       = 10;  // +10 à chaque "Afficher plus"
let currentVisible = BASE_LIMIT;
let CACHE = [];

function esc(s){
  return (s||'').toString().replace(/[&<>"']/g, m => (
    {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]
  ));
}

// mapping visuel du statut -> classe + label
function mapStatus(raw){
  const s = (raw||'').toString().toLowerCase().trim();
  if (!s) return {cls:'attente', label:'En attente'};
  if (s.indexOf('valid') !== -1) return {cls:'valider', label:'Validé'};
  if (s.indexOf('annul') !== -1 || s.indexOf('refus') !== -1) return {cls:'annuler', label:'Annulé'};
  if (s.indexOf('attent') !== -1) return {cls:'attente', label:'En attente'};
  return {cls:'attente', label:raw};
}

// construit un item DOM
// construit un item DOM
function buildItem(r){
  const item = document.createElement('div');
  item.className = 'item';
  item.dataset.id = r.id;

  const av = document.createElement('div');
  av.className = 'avatar';
  const im = document.createElement('img');
  im.src = '../img/bondecommande.png';
  im.alt = '';
  av.appendChild(im);
  item.appendChild(av);

  const meta = document.createElement('div');
  meta.style.minWidth = '0';
  meta.innerHTML =
      '<div class="name">'+esc(r.numerobon || ('Bon #'+r.id))+'</div>'
    + '<div class="line">Chantier : '+esc(r.chantier_name || "—")+'</div>'
    + '<div class="line">Fournisseur : '+esc(r.fournisseur_name || "—")+'</div>'
    + '<div class="line">Matériau : '+esc(r.materiau_name || "—")+'</div>';
  item.appendChild(meta);

  // Badge statut du bon de commande (coin droit)
  const info  = mapStatus(r.statut);
  const badge = document.createElement('span');
  badge.className = 'badge '+info.cls+' status-badge';
  badge.textContent = info.label;
  item.appendChild(badge);

  // ===== 2e badge : état de réception du bon de commande =====
  // r.reception_state est calculé côté PHP (contrôleur)
  // valeurs possibles :
  //  - 'en_cours_traitement'  -> En cours de traitement (orange)
  //  - 'en_cours_reception'   -> En cours de réception (orange)
  //  - 'reception_terminee'   -> Réception terminée (vert)
  //  - '' ou null             -> pas de badge (ex: bon refuser/annuler)
  if (r.reception_state) {
    const rb = document.createElement('span');
    let css   = 'badge reception-badge ';
    let label = '';

    if (r.reception_state === 'reception_terminee') {
      css   += 'rc-done';
      label  = 'Réception terminée';
    } else if (r.reception_state === 'en_cours_reception') {
      css   += 'rc-progress';
      label  = 'En cours de réception';
    } else { // en_cours_traitement
      css   += 'rc-default';
      label  = 'En cours de traitement';
    }

    rb.className = css;
    rb.textContent = label;
    item.appendChild(rb);
  }

  // click -> sélection + redirection
  item.addEventListener('click', () => {
      const fd2 = new FormData();
      fd2.append('action','select');
      fd2.append('id', r.id);

      fetch('controllers/traitement_check_bondecommandemateriaux.php', {
          method:'POST',
          body:fd2
      })
      .then(r => r.json())
      .then(d2 => {
          if (d2.status === 'success') {
              window.location.href = '../fournisseurs/view_bondereceptionmateriaux.php';
          } else {
              alert('Erreur : ' + (d2.message || 'Sélection impossible.'));
          }
      })
      .catch(e => {
          alert('Erreur : ' + (e.message || 'Sélection impossible.'));
      });
  });

  return item;
}


// rendu à partir du CACHE + currentVisible
// rendu à partir du CACHE + currentVisible (même logique que ta vue d'exemple)
function renderList() {
  listEl.innerHTML = '';
  totalTxt.textContent = 'Total : ' + CACHE.length;

  if (!CACHE.length) {
    emptyEl.style.display = 'block';
    emptyEl.textContent = 'Aucun bon trouvé.';
    // bouton visible mais désactivé
    moreLine.style.display = 'flex';
    btnMore.disabled = true;
    return;
  }

  emptyEl.style.display = 'none';

  const hasQuery   = qEl.value.trim() !== '';
  const rowsToShow = hasQuery ? CACHE : CACHE.slice(0, currentVisible);

  rowsToShow.forEach(r => {
    listEl.appendChild(buildItem(r));
  });

  // Même comportement que view_fournisseurcontrat :
  // - bouton TOUJOURS visible
  // - juste disabled quand recherche ou plus rien à charger
  moreLine.style.display = 'flex';
  btnMore.disabled = (hasQuery || currentVisible >= CACHE.length);
}


// Chargement depuis le serveur
function loadList(q = '') {
  const fd = new FormData();
  fd.append('action','list');
  fd.append('q', q);

  fetch('controllers/traitement_check_bondecommandemateriaux.php', {
      method:'POST',
      body:fd
  })
  .then(r => r.text())
  .then(txt => {
      let d;
      try {
          d = JSON.parse(txt);
      } catch(e) {
          CACHE = [];
          listEl.innerHTML = '';
          emptyEl.style.display = 'block';
          emptyEl.innerHTML = 'Erreur serveur :<br><pre style="white-space:pre-wrap;font-size:10px;">'
                              + esc(txt) + '</pre>';
          totalTxt.textContent = '—';
          moreLine.style.display = 'flex';
          btnMore.disabled = true;
          return;
      }

      if (d.status !== 'success') {
          CACHE = [];
          listEl.innerHTML = '';
          emptyEl.style.display = 'block';
          emptyEl.textContent = 'Erreur : ' + (d.message || 'Chargement impossible.');
          totalTxt.textContent = '—';
          moreLine.style.display = 'flex';
          btnMore.disabled = true;
          return;
      }

      CACHE = d.rows || [];
      currentVisible = BASE_LIMIT;
      renderList();
  })
  .catch(e => {
      CACHE = [];
      listEl.innerHTML = '';
      emptyEl.style.display = 'block';
      emptyEl.textContent = 'Erreur réseau : ' + (e.message || 'chargement impossible');
      totalTxt.textContent = '—';
      moreLine.style.display = 'none';
      btnMore.disabled = true;
  });
}

// événements
btnFilter.addEventListener('click', () => loadList(qEl.value.trim()));

let deb = null;
qEl.addEventListener('input', () => {
    clearTimeout(deb);
    deb = setTimeout(() => loadList(qEl.value.trim()), 200);
});

// load more
btnMore.addEventListener('click', () => {
  currentVisible += STEP;
  renderList();
});

// 1er chargement
loadList();
</script>

</body>
</html>
