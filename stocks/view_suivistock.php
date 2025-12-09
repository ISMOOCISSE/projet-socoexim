<?php
// stocks/view_suivistock.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim — Suivi des stocks faibles (Matériaux)</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{
  --bg:#e1e1e1ff;
  --card:#fff;
  --b:#e5e7eb;
  --muted:#6b7280;
  --blue-soft-bg:#f9fafb;
  --blue-soft-border:#f2f2f2;
  --blue-soft-text:#111;
}
*{box-sizing:border-box}
html,body{
  margin:0;padding:0;
  background: linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);
  background-attachment:fixed;background-repeat:no-repeat;background-size:cover;
  font:11px system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;color:#111
}
.wrap{max-width:1240px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}

/* grille */
.cols{display:grid;grid-template-columns:380px 1fr;gap:14px;margin-top:12px}
@media (max-width:980px){.cols{grid-template-columns:1fr}}
.card{
  background:#fff;
  border:1px solid var(--b);
  border-radius:16px;
  box-shadow:0 12px 28px rgba(0,0,0,.06);
  position:relative;
  overflow:auto;
}

/* colonne gauche (liste matériels) */
.h-left{ min-height:72vh;padding:12px}
.h-left .headerline{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.h-left .title{font-weight:800;font-size:13px}
.searchbox{
  display:flex;align-items:center;gap:10px;border:1px solid var(--b);border-radius:14px;
  padding:8px 10px;box-shadow:0 8px 20px rgba(0,0,0,.05);background:#fff;margin-bottom:10px
}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.list{
  position:absolute;left:12px;right:12px;bottom:12px;top:92px;
  overflow:auto;padding:4px 2px 4px 0;display:flex;flex-direction:column;gap:8px
}
.item{
  display:flex;align-items:flex-start;gap:10px;
  background:var(--card);border:1px solid var(--b);border-radius:14px;
  padding:10px 12px;cursor:pointer;transition:box-shadow .15s,transform .12s,border-color .12s
}
/* ligne "Afficher plus" – liste matériels */
.item.load-more-row{
  justify-content:center;
  background:transparent;
  border-style:dashed;
}
.btn-loadmore{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 14px;
  border-radius:999px;
  border:none;
  background:transparent;
  font-size:10px;
  cursor:pointer;
}
.btn-loadmore img{
  width:12px;height:12px;display:block;opacity:.7;
}

.item:hover{box-shadow:0 12px 26px rgba(0,0,0,.09);transform:translateY(-1px)}
.item.active{border-color:#111;box-shadow:0 0 0 1px #111 inset}
.ava{width:32px;height:32px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#f1f5f9;border:1px solid var(--b)}
.ava img{width:20px;height:20px;opacity:.9}
.meta{display:flex;flex-direction:column;gap:2px;min-width:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:11px}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;flex-direction:column;align-items:flex-end;gap:3px;font-size:10px}
.tag{
  padding:3px 9px;
  border-radius:999px;
  border:1px solid rgba(248,113,113,.7);   /* rouge clair */
  background:rgba(254,242,242,1);          /* fond red soft */
  font-weight:700;
  margin-left:auto;
  font-size:10px;
  color:rgba(214, 97, 97, 1);                           /* texte rouge sombre */
  box-shadow:0 0 0 1px rgba(254,226,226,1) inset;
}


/* colonne droite */
.h-right{
  min-height:72vh;
  display:flex;
  flex-direction:column;
  padding:12px 14px 16px;
  gap:10px;
}

.headerline-r{display:flex;align-items:flex-start;gap:10px;margin-bottom:6px}
.header-main{font-weight:800;font-size:13px}
.header-badge{
  margin-left:auto;font-size:10px;padding:4px 8px;border-radius:20px;
  border:1px solid #e1e1e1ff;
  background:var(--blue-soft-bg);
  color:var(--blue-soft-text);
}
.header-sub{color:var(--muted);font-size:10px;margin-top:2px}

/* zone chart */
.chart-box{
  background:var(--blue-soft-bg);
  border-radius:14px;
  border:1px solid #e1e1e1ff;
  padding:10px 10px 6px;margin-bottom:10px
}
.chart-header{display:flex;align-items:center;gap:8px;margin-bottom:4px}
.chart-title{font-weight:700;font-size:11px}
.chart-caption{margin-left:auto;font-size:10px;color:var(--muted);text-align:right}
.chart-wrapper{position:relative;height:210px} /* courbe un peu plus haute */

/* bloc infos matériel (remplace résumé + bons) */
.info-form{
  border-radius:14px;
  border:1px solid var(--b);
  padding:10px 10px 8px;
  background:#f9fafb;
}
.info-title{
  font-weight:700;
  font-size:11px;
  margin-bottom:6px;
}
.info-grid{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:8px;
  font-size:10px;
}
@media (max-width:980px){
  .info-grid{grid-template-columns:1fr}
}
.fld label{
  display:block;
  margin-bottom:2px;
  color:#4b5563;
  font-size:10px;
}
.fld input,
.fld textarea{
  width:100%;
  border-radius:5px;
  border:1px solid #e5e7eb;
  padding:10px 14px;
  font-size:10px;
  background:#fdfdfd;          /* blanc pâle vers gris soft */
  outline:none;
  color:#0f172a;
}
.fld textarea{
  min-height:52px;
  resize:vertical;
}
.fld-full{
  grid-column:1 / -1;
}

/* Chips slider */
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
.chip-nav--left { left: 6px }
.chip-nav--right{ right: 6px }
.chip-nav:hover{ transform: translateY(-50%) scale(1.03) }
.chip-nav:disabled{ opacity:.3; pointer-events:none }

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

/* Badge soft (orange) pour stocks faibles / contrats expirés / assurances véhicule */
.badge-notif-soft {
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
  background: rgba(255, 81, 93, 0.52);              /* rouge vif */
  border: 1px solid rgba(250, 24, 100, 0.45);
  box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
}
</style>
</head>
<body>
<div class="wrap">
  <div class="pagehead">
    <h2><b>Suivi des stocks épuisés (Matériels)</b></h2>
    <div class="sub">Liste des matériaux dont le stock est inférieur ou égal à 20. Cliquez sur un élément pour voir son seuil de stock et son historique.</div>
  </div>

  <!-- Chips nav -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Navigation">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
    <ul class="chip-track">
      <li><button class="chip" onclick="window.location.href='../materiaux/view_materiaux.php'">Dossier des matériaux</button></li>
      <li><button class="chip" onclick="window.location.href='../materiaux/view_materiauxcategorie.php'">Catégories de matériaux</button></li>
      <li><button class="chip" onclick="window.location.href='../stocks/view_suivistock.php'">Suivi de stock matériaux
        <?php if (!empty($NOTIF['stock']['epuise_0_20'])): ?>
          <span class="badge-notif-soft"><?= $NOTIF['stock']['epuise_0_20']; ?></span>
        <?php endif; ?>
      </button></li>
    </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→">
    </button>
  </div>

  <div class="cols">
    <!-- Colonne gauche : matériels -->
    <section class="card h-left">
      <div class="headerline">
        <div class="title">Matériels avec stock ≤ 20</div>
      </div>
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="qMatList" type="search" placeholder="Rechercher un matériel…" autocomplete="off">
      </div>
      <div id="matList" class="list"></div>
      <div id="matEmpty" class="sub" style="position:absolute;left:12px;right:12px;top:96px;display:none">
        Aucun matériel trouvé.
      </div>
    </section>

    <!-- Colonne droite : seuil + infos matériel -->
    <section class="card h-right">
      <div class="headerline-r">
        <div>
          <div class="header-main" id="hdrName">Sélectionnez un matériel</div>
          <div class="header-sub" id="hdrInfo">Le graphique du seuil de stock et les informations s’afficheront ici.</div>
        </div>
        <div class="header-badge" id="hdrStock">Stock actuel : —</div>
      </div>

      <!-- Graph Chart.js (seuil de stock) -->
      <div class="chart-box">
        <div class="chart-header">
          <div class="chart-title">Seuil de stock (0 → 20 unités)</div>
          <div class="chart-caption" id="chartCaption">Aucun matériel sélectionné.</div>
        </div>
        <div class="chart-wrapper">
          <canvas id="stockChart"></canvas>
        </div>
      </div>

      <!-- Infos matériel (lecture seule) -->
      <div class="info-form">
        <div class="info-title">Informations sur ce matériel</div>
        <div class="info-grid">
          <div class="fld">
            <label>Nom du matériel</label>
            <input type="text" id="info_name" readonly>
          </div>
          <div class="fld">
            <label>Catégorie</label>
            <input type="text" id="info_categorie" readonly>
          </div>
          <div class="fld fld-full">
            <label>Description</label>
            <textarea id="info_description" readonly></textarea>
          </div>
          <div class="fld">
            <label>Stock en base</label>
            <input type="text" id="info_stock" readonly>
          </div>
        </div>
      </div>

    </section>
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
// === DOM éléments principaux
const matList   = document.getElementById('matList');
const matEmpty  = document.getElementById('matEmpty');
const qMatList  = document.getElementById('qMatList');

// header / infos matériel
const hdrName      = document.getElementById('hdrName');
const hdrInfo      = document.getElementById('hdrInfo');
const hdrStock     = document.getElementById('hdrStock');
const chartCaption = document.getElementById('chartCaption');

// champs infos matériel
const infoName        = document.getElementById('info_name');
const infoCategorie   = document.getElementById('info_categorie');
const infoDescription = document.getElementById('info_description');
const infoStock       = document.getElementById('info_stock');

// Chart pour le seuil
let stockChart = null;

// Données liste matériels + pagination
const PER_PAGE = 20; // 20 par défaut
let MAT_ROWS   = [];
let SELECTED_ID = null;
let MAT_HAS_MORE = false;
let MAT_QUERY    = '';
let MAT_PAGE     = 1;
let MAT_LOADING  = false;

function formatInt(v){
  if (v === null || v === undefined || isNaN(v)) return '0';
  return Number(v).toLocaleString('fr-FR');     // séparateur d'espace
}
function formatMoney(v){
  v = parseInt(v || 0,10);
  return v.toLocaleString('fr-FR');
}

/* ========= COULEURS / STATUT STOCK ========= */
function stockColor(stock){
  const s = Number(stock) || 0;
  if ( s <= 5 )  return 'rgba(239,68,68,0.9)';   // rouge soft
  if ( s <= 10 ) return 'rgba(249,115,22,0.9)';  // orange soft
  return 'rgba(250,204,21,0.9)';                 // jaune soft (<=20)
}
function stockStatus(stock){
  const s = Number(stock) || 0;
  if ( s <= 5 )  return 'Critique (0–5)';
  if ( s <= 10 ) return 'Alerte (5–10)';
  if ( s <= 20 ) return 'À surveiller (10–20)';
  return 'OK';
}

/* ========= RESET détail ========= */
function resetDetail(){
  hdrName.textContent  = 'Sélectionnez un matériel';
  hdrInfo.textContent  = 'Le graphique du seuil de stock et les informations s’afficheront ici.';
  hdrStock.textContent = 'Stock actuel : —';
  chartCaption.textContent = 'Aucun matériel sélectionné.';
  infoName.value        = '';
  infoCategorie.value   = '';
  infoDescription.value = '';
  infoStock.value       = '';
}

/* ========= LISTE MATERIELS + LOAD MORE ========= */
function loadMaterials(q='', reset=false){
  if (MAT_LOADING) return;

  if (reset) {
    MAT_QUERY   = q || '';
    MAT_PAGE    = 1;
    MAT_ROWS    = [];
    MAT_HAS_MORE= false;
    SELECTED_ID = null;
    matList.innerHTML = '';
    matEmpty.style.display = 'none';
    resetDetail();
  }

  const fd = new FormData();
  fd.append('action','materiaux_list');
  fd.append('q', MAT_QUERY);
  fd.append('page', MAT_PAGE);
  fd.append('per_page', PER_PAGE);

  MAT_LOADING = true;

  fetch('controllers/traitement_suivistock.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Erreur de chargement.');
      const rows = d.rows || [];
      MAT_HAS_MORE = !!d.has_more;

      if (!rows.length && MAT_PAGE === 1) {
        matList.innerHTML = '';
        matEmpty.style.display = 'block';
        resetDetail();
        return;
      }

      MAT_ROWS = MAT_ROWS.concat(rows);
      renderMaterialsAppend(rows, MAT_PAGE === 1);

      // sélection par défaut
      if (!SELECTED_ID && MAT_ROWS.length) {
        SELECTED_ID = MAT_ROWS[0].id;
        updateSelectedHighlight();
        loadSuivi(SELECTED_ID);
      }

      if (MAT_HAS_MORE) MAT_PAGE++;
    })
    .catch(e=>{
      if (MAT_PAGE === 1) {
        matList.innerHTML='';
        matEmpty.style.display='block';
        matEmpty.textContent='Erreur : '+(e.message||'chargement impossible');
        resetDetail();
      }
      console.error(e);
    })
    .finally(()=>{ MAT_LOADING = false; });
}

function renderMaterialsAppend(newRows, firstPage){
  if (firstPage) {
    matList.innerHTML = '';
    matEmpty.style.display = 'none';
  }

  // retirer l'ancien bouton "afficher plus"
  const oldMore = document.getElementById('matLoadMoreRow');
  if (oldMore) oldMore.remove();

  newRows.forEach(row=>{
    const div = document.createElement('div');
    div.className = 'item';
    if (SELECTED_ID === row.id) div.classList.add('active');

    const ava = document.createElement('div');
    ava.className='ava';
    ava.innerHTML='<img src="../img/icon_reglages.png" alt="">';

    const meta = document.createElement('div');
    meta.className='meta';
    const cat = row.categorie ? (' · '+row.categorie) : '';
    meta.innerHTML =
      '<div class="name">'+(row.name||'')+'</div>'+
      '<div class="line">'+(row.unite||'')+cat+'</div>';

   const right = document.createElement('div');
right.className = 'right';

const tag = document.createElement('div');
tag.className = 'tag';

// si stock à 0 -> badge "Stock épuisé", sinon on garde l'info du stock
if ((row.stock || 0) <= 0) {
  tag.textContent = 'Stock épuisé';
} else {
  tag.textContent = 'Stock épuisé';
}

right.appendChild(tag);


    div.appendChild(ava);
    div.appendChild(meta);
    div.appendChild(right);

    div.addEventListener('click',()=>{
      SELECTED_ID = row.id;
      updateSelectedHighlight();
      loadSuivi(SELECTED_ID);
    });

    matList.appendChild(div);
  });

  // bouton "Afficher plus" avec icône
  if (MAT_HAS_MORE) {
    const moreRow = document.createElement('div');
    moreRow.id = 'matLoadMoreRow';
    moreRow.className = 'item load-more-row';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn-loadmore';
    btn.innerHTML = '<img src="../img/icon_plus.png" alt="">Afficher plus';
    btn.addEventListener('click', ()=> {
      loadMaterials(MAT_QUERY, false);
    });

    moreRow.appendChild(btn);
    matList.appendChild(moreRow);
  }
}

function updateSelectedHighlight(){
  [...matList.children].forEach(el=>el.classList.remove('active'));
  const idx = MAT_ROWS.findIndex(r=>r.id===SELECTED_ID);
  if (idx >= 0 && matList.children[idx]) {
    matList.children[idx].classList.add('active');
  }
}

/* ========= STATS / GRAPH ========= */
function loadSuivi(id){
  if(!id) return;
  const fd = new FormData();
  fd.append('action','stats');
  fd.append('materiaux_id', id);

  fetch('controllers/traitement_suivistock.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Erreur de chargement');

      const m = d.materiel || {};
      const r = d.resume  || {};

      hdrName.textContent = (m.name || 'Matériel') + (m.unite ? (' ('+m.unite+')') : '');
      hdrInfo.textContent = (m.categorie ? (m.categorie+' — ') : '') + (m.description || '');

      // Stock actuel (en base)
      let stockActuel = parseInt(r.stock_bdd,10);
      if (isNaN(stockActuel)) stockActuel = parseInt(m.stock,10) || 0;
      const stockText = formatInt(stockActuel)+' '+(m.unite||'');

      hdrStock.textContent = 'Stock actuel : '+stockText;

      // infos matériel
      infoName.value        = m.name || '';
      infoCategorie.value   = m.categorie || '';
      infoDescription.value = m.description || '';
      infoStock.value       = stockText;

      // Mettre à jour le diagramme de seuil
      updateThresholdChart(stockActuel);
    })
    .catch(e=>{
      console.error(e);
      alert(e.message || 'Erreur lors du chargement du suivi.');
    });
}

/* ========= DIAGRAMME SEUIL DE STOCK ========= */
function updateThresholdChart(stock){
  const ctx = document.getElementById('stockChart').getContext('2d');
  const s = Math.max(0, Math.min(20, Number(stock) || 0)); // clamp 0-20
  const labels = ['0','Stock actuel','Seuil (20)'];
  const data   = [0, s, 20];
  const color  = stockColor(s);
  const status = stockStatus(s);

  if(!stockChart){
    stockChart = new Chart(ctx,{
      type:'line',
      data:{
        labels:labels,
        datasets:[{
          data:data,
          borderWidth:2,
          tension:0.35,
          fill:false,
          pointRadius:3,
          pointHoverRadius:4,
          pointBackgroundColor:color,
          borderColor:color
        }]
      },
      options:{
        responsive:true,
        maintainAspectRatio:false,
        plugins:{
          legend:{display:false},
          tooltip:{
            callbacks:{
              label:function(ctx){
                return ctx.parsed.y+' unités';
              }
            }
          }
        },
        scales:{
          y:{
            beginAtZero:true,
            max:20,
            ticks:{stepSize:5, precision:0}
          }
        }
      }
    });
  } else {
    stockChart.data.labels = labels;
    stockChart.data.datasets[0].data = data;
    stockChart.data.datasets[0].borderColor = color;
    stockChart.data.datasets[0].pointBackgroundColor = color;
    stockChart.update();
  }

  chartCaption.textContent = 'Seuil 0 → 20 unités — '+status;
}

// debounce recherche sur la liste
let dTimer=null;
qMatList.addEventListener('input',()=>{
  clearTimeout(dTimer);
  dTimer = setTimeout(()=>loadMaterials(qMatList.value.trim(), true), 220);
});

// INIT
resetDetail();
loadMaterials('', true);
</script>

</body>
</html>
