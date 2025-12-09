<?php
// evaluations/view_critere.php
// Gestion des critères : catégories à gauche / formulaire en haut / critères en bas

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Critères d'évaluation</title>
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
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}

/* panneaux + layout */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}
.scroll .content{max-height:60vh;overflow:auto;padding:8px 6px 10px}

/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs */
.input,input[type="text"],select,textarea{
  width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px
}
textarea{min-height:120px;resize:vertical}

/* liste */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:flex-start;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.meta{color:var(--muted)}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}

/* avatar "pastille" */
.avatar{
  width:32px;height:32px;border-radius:999px;overflow:hidden;border:1px solid var(--b);
  background:#f3f4f6;flex:0 0 auto;display:flex;align-items:center;justify-content:center;
  font-weight:800;font-size:12px;color:#4b5563;
}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}

/* Afficher plus */
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}

/* FLASH */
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
  .chip-nav--right { right: 6px }

  .chip-nav:hover { transform: translateY(-50%) scale(1.03) }
  .chip-nav:disabled { opacity: .3; pointer-events: none }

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

  .chip-track::-webkit-scrollbar { display: none }
  .chip-track { scrollbar-width: none }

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
    <h2><b>Ajouter un critère d'évaluation</b></h2>
    <div class="sub">Sélectionner une catégorie, ajouter ou modifier ses critères d'évaluation.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher une catégorie d’évaluation…" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Navigation">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>

    <ul class="chip-track">
      <li><button class="chip" onclick="window.location.href='../evaluations/view_enregistrer.php'">Dossier des évaluateurs</button></li>
      <li><button class="chip" onclick="window.location.href='../evaluations/view_evaluer.php'">Évaluer un personnel</button></li>
      <li><button class="chip" onclick="window.location.href='../evaluations/view_critere.php'">Critères d'évaluation</button></li>
      <li><button class="chip" onclick="window.location.href='../evaluations/view_fiche.php'">Résultats d’évaluation</button></li>
    </ul>

    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→">
    </button>
  </div>

  <div class="grid2">
    <!-- BLOC 1 : CATEGORIES -->
    <section class="panel scroll">
      <header>
        <strong>Catégories d’évaluation</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div class="meta" id="empty" style="display:none;margin-top:10px">Aucune catégorie.</div>
        <div class="moreline">
          <button id="btnMore" type="button">
            <img src="../img/icon_plus.png" alt="">
            <span>Afficher plus</span>
          </button>
        </div>
      </div>
    </section>

    <!-- BLOC 2 : FORMULAIRE CRITERE -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau critère</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create_critere">
          <input type="hidden" id="id" name="id">
          <input type="hidden" id="categorie_id" name="categorie_id">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>

          <div>
            <label class="meta" for="categorie_name_display">Catégorie sélectionnée</label>
            <input class="input" type="text" id="categorie_name_display" readonly placeholder="— Sélectionner une catégorie à gauche —">
          </div>

          <div>
            <label class="meta" for="name">Intitulé du critère</label>
            <input class="input" type="text" id="name" name="name" maxlength="255" required placeholder="Ex. : Respect des délais, Qualité du travail…">
          </div>

          <div>
            <label class="meta" for="created_at">Date de création</label>
            <input class="input" type="text" id="created_at" readonly placeholder="— À l’enregistrement —">
          </div>
        </form>
      </div>
    </section>
  </div>

  <!-- BLOC 3 : LISTE DES CRITERES DE LA CATEGORIE -->
  <section class="panel scroll" style="margin-top:14px">
    <header>
      <strong>Critères de la catégorie sélectionnée</strong>
      <span class="meta" id="critTotalTxt">—</span>
    </header>
    <div class="content">
      <div id="critList" class="list"></div>
      <div class="meta" id="critEmpty" style="display:none;margin-top:10px">Sélectionner une catégorie pour afficher ses critères.</div>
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

    prev.addEventListener('click', () => track.scrollBy({ left: -scrollAmount(), behavior: 'smooth' }));
    next.addEventListener('click', () => track.scrollBy({ left: scrollAmount(), behavior: 'smooth' }));
    track.addEventListener('scroll', updateArrows);
    window.addEventListener('resize', updateArrows);

    let isDown = false, isDragging = false, startX = 0, startLeft = 0, pid = 0;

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
        try { track.setPointerCapture(pid); } catch {}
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
        track.addEventListener('click', swallowOnce, { capture: true, once: true });
      }
      isDown = false;
      isDragging = false;
      try { track.releasePointerCapture(pid); } catch {}
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);

    track.addEventListener('wheel', (e) => {
      if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        track.scrollLeft += e.deltaY;
        e.preventDefault();
      }
    }, { passive: false });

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
  const o  = document.getElementById('flashOverlay'),
        t  = document.getElementById('flashTitle'),
        c  = document.getElementById('flashContent'),
        i  = o.querySelector('header img.icon'),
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
        if (messages.length === 1) {
          c.innerHTML = '<p>'+messages[0]+'</p>';
        } else {
          c.innerHTML = '<ul>'+messages.map(function(m){return '<li>'+m+'</li>'}).join('')+'</ul>';
        }
      }
      if (!messages.length) { c.innerHTML = '<p>—</p>'; }
    }
    ok.textContent = okLabel;
    ca.textContent = cancelLabel;
    cb = typeof onOk === 'function' ? onOk : null;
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
  ok.addEventListener('click', function() {
    if (cb) { const f = cb; cb = null; f(close); }
    else close();
  });
  ca.addEventListener('click', close);
  cl.addEventListener('click', close);
  o.addEventListener('click', function(e){ if (e.target === o) close(); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') close(); });
  return { open, close };
})();

// ===== helpers
function esc(s){
  return (s||'').toString().replace(/[&<>\"']/g, function(m){
    var map = {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    };
    return map[m] || m;
  });
}
function fmtDateTime(s){
  if(!s) return '—';
  s = (s+'').replace('T',' ');
  return s.slice(0,16);
}

// ===== DOM refs
var qEl=document.getElementById('q'),
    btnFilter=document.getElementById('btnFilter');

var catListEl=document.getElementById('list'),
    catEmptyEl=document.getElementById('empty'),
    catTotalTxt=document.getElementById('totalTxt'),
    btnMore=document.getElementById('btnMore');

var critListEl=document.getElementById('critList'),
    critEmptyEl=document.getElementById('critEmpty'),
    critTotalTxt=document.getElementById('critTotalTxt');

var form=document.getElementById('f'),
    actionEl=document.getElementById('action'),
    idEl=document.getElementById('id'),
    categorieIdEl=document.getElementById('categorie_id'),
    categorieNameDisplay=document.getElementById('categorie_name_display'),
    nameInput=document.getElementById('name'),
    createdAtInput=document.getElementById('created_at'),
    formTitle=document.getElementById('formTitle'),
    selHint=document.getElementById('selHint'),
    btnSave=document.getElementById('btnSave'),
    btnNew=document.getElementById('btnNew');

const BASE_LIMIT=30, STEP=10;
var currentVisible=BASE_LIMIT;
var CATEGORIES_CACHE=[];
var currentCategorieId=null;
var currentCategorieName='';

// ===== Sélecteur actif (catégorie)
function setActiveCategoryRow(rowEl){
  var act=catListEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Sélecteur actif (critère)
function setActiveCritRow(rowEl){
  var act=critListEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Reset formulaire
function resetForm(keepCategory){
  var cid = categorieIdEl.value;
  var cname = categorieNameDisplay.value;
  form.reset();
  actionEl.value = 'create_critere';
  idEl.value = '';
  createdAtInput.value = '';
  if(keepCategory){
    categorieIdEl.value = cid;
    categorieNameDisplay.value = cname;
  }
  formTitle.textContent = 'Nouveau critère';
  selHint.textContent = cname ? ('Catégorie : '+cname) : '';
}

// ===== Rendu catégories
function renderCategories(rows){
  CATEGORIES_CACHE = rows || [];
  catTotalTxt.textContent = 'Total : '+CATEGORIES_CACHE.length;
  catListEl.innerHTML = '';
  if(!CATEGORIES_CACHE.length){
    catEmptyEl.style.display='block';
    btnMore.disabled=true;
    return;
  }
  catEmptyEl.style.display='none';

  var filtered = qEl.value.trim() ? CATEGORIES_CACHE : CATEGORIES_CACHE.slice(0,currentVisible);

  filtered.forEach(function(r){
    var row=document.createElement('div');
    row.className='item';
    row.dataset.id = r.id;
    row.dataset.name = r.nom || '';

    var av=document.createElement('div');
    av.className='avatar';
    av.textContent = (r.nom||'?').charAt(0).toUpperCase();

    var meta=document.createElement('div');
    meta.style.minWidth='0';
    meta.innerHTML =
      '<div class="name">'+esc(r.nom||('Catégorie #'+r.id))+'</div>'+
      '<div class="line meta">'+esc(r.description||'')+'</div>';

    row.appendChild(av);
    row.appendChild(meta);

    row.addEventListener('click',function(){
      setActiveCategoryRow(row);
      selectCategory(r.id, r.nom || '');
    });

    catListEl.appendChild(row);
  });

  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible >= CATEGORIES_CACHE.length);
}

// ===== Rendu critères
function renderCriteres(rows){
  critListEl.innerHTML='';
  rows = rows || [];
  critTotalTxt.textContent = 'Total : '+rows.length;

  if(!currentCategorieId){
    critEmptyEl.style.display='block';
    critEmptyEl.textContent='Sélectionner une catégorie pour afficher ses critères.';
    return;
  }

  if(!rows.length){
    critEmptyEl.style.display='block';
    critEmptyEl.textContent='Aucun critère pour cette catégorie.';
    return;
  }

  critEmptyEl.style.display='none';

  rows.forEach(function(r){
    var row=document.createElement('div');
    row.className='item';
    row.dataset.id = r.id;

    var av=document.createElement('div');
    av.className='avatar';
    av.textContent = '✓';

    var meta=document.createElement('div');
    meta.style.minWidth='0';
    meta.innerHTML =
      '<div class="name">'+esc(r.name||('Critère #'+r.id))+'</div>'+
      '<div class="line meta">'+esc(fmtDateTime(r.created_at||''))+'</div>';

    row.appendChild(av);
    row.appendChild(meta);

    row.addEventListener('click',function(){
      setActiveCritRow(row);
      loadOneCritere(r.id);
    });

    critListEl.appendChild(row);
  });
}

// ===== Chargement catégories
function loadCategories(q){
  const fd=new FormData();
  fd.append('action','list_categories');
  fd.append('q', q||'');
  fetch('controllers/traitement_critere.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Réponse invalide');
      currentVisible = BASE_LIMIT;
      renderCategories(d.rows||[]);
      const first = catListEl.querySelector('.item');
      if(first){ first.click(); }
    })
    .catch(e=>{
      catListEl.innerHTML='';
      catEmptyEl.style.display='block';
      catEmptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

// ===== Chargement critères d'une catégorie
function loadCriteres(categorieId){
  currentCategorieId = categorieId ? parseInt(categorieId,10) : null;
  if(!currentCategorieId){
    renderCriteres([]);
    return;
  }
  const fd=new FormData();
  fd.append('action','list_criteres');
  fd.append('categorie_id', currentCategorieId);
  fetch('controllers/traitement_critere.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Réponse invalide');
      renderCriteres(d.rows||[]);
    })
    .catch(e=>{
      critListEl.innerHTML='';
      critEmptyEl.style.display='block';
      critEmptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

// ===== Sélection d'une catégorie
function selectCategory(id, name){
  currentCategorieId = parseInt(id,10) || null;
  currentCategorieName = name || '';
  categorieIdEl.value = currentCategorieId || '';
  categorieNameDisplay.value = currentCategorieName;
  selHint.textContent = currentCategorieName ? ('Catégorie : '+currentCategorieName) : '';
  resetForm(true);
  loadCriteres(currentCategorieId);
}

// ===== Récupération d'un critère
function loadOneCritere(id){
  const fd=new FormData();
  fd.append('action','get_critere');
  fd.append('id', id);
  fetch('controllers/traitement_critere.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Introuvable');
      fillFormCritere(d.row);
    })
    .catch(e=>{
      FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.']});
    });
}

// ===== Remplir formulaire avec un critère
function fillFormCritere(x){
  if(!x) return;
  actionEl.value = 'update_critere';
  idEl.value = x.id || '';
  currentCategorieId = x.categorie_id || currentCategorieId;
  currentCategorieName = x.categorie_nom || currentCategorieName;

  categorieIdEl.value = currentCategorieId || '';
  categorieNameDisplay.value = currentCategorieName || '';
  nameInput.value = x.name || '';
  createdAtInput.value = fmtDateTime(x.created_at || '');

  formTitle.textContent = 'Modifier le critère';
  selHint.textContent = (currentCategorieName ? 'Catégorie : '+currentCategorieName+' — ' : '')+'Critère #'+(x.id||'');
}

// ===== Actions UI
btnMore.addEventListener('click',function(){
  currentVisible += STEP;
  renderCategories(CATEGORIES_CACHE);
});

btnFilter.addEventListener('click',function(){
  loadCategories(qEl.value.trim());
});

let deb=null;
qEl.addEventListener('input',function(){
  clearTimeout(deb);
  deb=setTimeout(function(){ loadCategories(qEl.value.trim()); },200);
});

btnNew.addEventListener('click',function(){
  resetForm(true);
  nameInput.focus();
});

// ===== Submit (create / update)
form.addEventListener('submit',function(e){
  e.preventDefault();

  const cid = (categorieIdEl.value||'').trim();
  const cname = (categorieNameDisplay.value||'').trim();
  const name = (nameInput.value||'').trim();

  if(!cid){
    FLASH.open({type:'error',title:'Catégorie manquante',messages:['Veuillez sélectionner une catégorie d’évaluation à gauche.']});
    return;
  }
  if(!name){
    FLASH.open({type:'error',title:'Champ requis',messages:['Veuillez saisir l’intitulé du critère.']});
    return;
  }

  const isUpdate = (actionEl.value==='update_critere' && idEl.value);
  const payload = new FormData(form);
  payload.set('action', isUpdate ? 'update_critere' : 'create_critere');

  const recap = `
    <div><b>Confirmer ${isUpdate?'la mise à jour du critère':'l’enregistrement du critère'}</b> ?</div>
    <ul>
      <li>Catégorie : <b>${esc(cname||'Catégorie #'+cid)}</b></li>
      <li>Critère : <b>${esc(name)}</b></li>
    </ul>`;

  FLASH.open({
    type:'success',
    title: isUpdate ? 'Confirmer la mise à jour' : 'Confirmer la création',
    html:recap,
    okLabel:isUpdate?'Mettre à jour':'Enregistrer',
    cancelLabel:'Annuler',
    onOk:function(close){
      btnSave.disabled=true;
      btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
      fetch('controllers/traitement_critere.php',{method:'POST',body:payload})
        .then(r=>r.text())
        .then(txt=>{
          let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close();
          FLASH.open({
            type:'success',
            title: isUpdate ? 'Mis à jour' : 'Enregistré',
            messages:[ isUpdate ? 'Critère mis à jour.' : 'Critère créé (#'+(d.critere_id||'')+').' ]
          });
          if(!isUpdate) resetForm(true);
          loadCriteres(categorieIdEl.value);
        })
        .catch(err=>{
          close();
          FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']});
        })
        .finally(()=>{
          btnSave.disabled=false;
          btnSave.textContent = 'Enregistrer';
        });
    }
  });
});

// init
loadCategories('');
</script>

<script>window.SECTION_CODE='EVAL_CRITERES';</script>
</body>
</html>
