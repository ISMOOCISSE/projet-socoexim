<?php
// chantiers/view_ressource.php
// Ressources déployées par chantier : 
// Bloc 1 = liste chantiers
// Bloc 2 = ressources déployées sur le chantier sélectionné
// Bloc 3 = personnes non encore déployées sur un chantier

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

$SESSION_USER_ID = (int)$_SESSION['user_id'];

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Ressources déployées par chantier</title>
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
.scroll .content{max-height:60vh;overflow:auto;padding:8px 6px 10px;position:relative}

/* search fixé dans les panels */
.search-row{
  position:sticky;
  top:-8px;
  z-index:10;
  padding-bottom:8px;
  background:linear-gradient(180deg,#fff 0%,#fff 80%,rgba(255,255,255,0) 100%);
}

/* barre recherche interne aux panels */
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:7px 10px;box-shadow:0 8px 18px rgba(0,0,0,.04)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs génériques (au cas où) */
.input,input[type="text"],select,textarea{
  width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px
}
textarea{min-height:120px;resize:vertical}

/* liste */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:6px}
.ico{width:18px;height:18px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.meta{color:var(--muted)}

/* avatar 36px centré */
.avatar{
  width:36px;
  height:36px;
  border-radius:999px;
  overflow:hidden;
  border:1px solid var(--b);
  background:#f3f4f6;
  flex:0 0 auto;
  display:flex;
  align-items:center;
  justify-content:center;
  font-weight:800;
  font-size:13px;
  color:#4b5563;
}

/* la photo prend tout le rond */
.avatar img{
  width:100%;
  height:100%;
  display:block;
  object-fit:cover;
}


/* badges statuts — padding réduit + plus compact */
.badge{
  display:inline-block;
  font-weight:800;
  border-radius:999px;
  padding:3px 8px;
  border:1px solid transparent;
  font-size:10px;
}
.badge.en-cours{background:#fff7ed;border-color:#fdba74;color:#92400e}   /* orange soft */
.badge.termine{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}     /* vert soft */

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

</style>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Personnel deployée par departement</b></h2>
    <div class="sub">Consiltez la liste des personnel disponible dans les different département.</div>
  </div>

  <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
     <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../departements/view_departement.php'">Dossier des departements</button></li>
        <li><button class="chip" onclick="window.location.href='../departements/view_ressource.php'">Personnel deployer par departement</button></li>
      </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <div class="grid2">
    <!-- BLOC 1 : LISTE DES CHANTIERS -->
    <section class="panel scroll">
      <header>
        <strong>Liste des chantiers</strong>
        <span class="meta" id="totalChTxt">—</span>
      </header>
      <div class="content">
        <div class="search-row">
          <div class="searchbox">
            <img src="../img/icon_search.png" alt="">
            <input id="qChantier" type="search" placeholder="Rechercher un chantier…" autocomplete="off">
          </div>
        </div>
        <div id="listChantiers" class="list"></div>
        <div id="emptyChantiers" class="meta" style="display:none;margin-top:10px">Aucun chantier.</div>
        <div class="moreline">
          <button id="btnMoreChantiers" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- BLOC 2 : RESSOURCES AFFECTÉES AU CHANTIER -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong>Ressources sur le chantier</strong>
        <span class="meta" id="chantierLabel" style="margin-left:auto">—</span>
        <span class="meta" id="totalAffTxt" style="margin-left:8px">—</span>
      </header>
      <div class="content">
        <div class="search-row">
          <div class="searchbox">
            <img src="../img/icon_search.png" alt="">
            <input id="qAffectes" type="search" placeholder="Filtrer les personnes affectées…" autocomplete="off">
          </div>
        </div>
        <div id="listAffectes" class="list"></div>
        <div id="emptyAffectes" class="meta" style="display:none;margin-top:10px">Aucune ressource affectée sur ce chantier.</div>
        <div class="moreline">
          <button id="btnMoreAffectes" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>
  </div>

  <!-- BLOC 3 : RESSOURCES NON DÉPLOYÉES -->
  <section class="panel scroll" style="margin-top:14px">
    <header style="gap:8px">
      <strong>Ressources disponibles (non déployées)</strong>
      <span class="meta" id="totalFreeTxt" style="margin-left:auto">—</span>
    </header>
    <div class="content">
      <div class="search-row">
        <div class="searchbox">
          <img src="../img/icon_search.png" alt="">
          <input id="qDisponibles" type="search" placeholder="Rechercher une personne disponible…" autocomplete="off">
        </div>
      </div>
      <div id="listDisponibles" class="list"></div>
      <div id="emptyDisponibles" class="meta" style="display:none;margin-top:10px">Aucune ressource disponible.</div>
      <div class="moreline">
        <button id="btnMoreDisponibles" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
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
// ===== FLASH
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(function(m){return '<li>'+m+'</li>'}).join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok.addEventListener('click',function(){if(cb){const f=cb;cb=null;f(close)}else close()});ca.addEventListener('click',close);cl.addEventListener('click',close);o.addEventListener('click',function(e){if(e.target===o)close()});document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});return{open,close}})();

// ===== helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function badge(st){
  if(st==='terminer') return '<span class="badge termine">Terminé</span>'; 
  return '<span class="badge en-cours">Socoexim</span>';
}
function typeLabel(s){
  switch((s||'').toLowerCase()){
    case 'prestataire': return 'Prestataire';
    case 'technicien': return 'Technicien';
    case 'chauffeur': return 'Chauffeur';
    case 'ouvrier': return 'Ouvrier';
    case 'architecte': return 'Architecte';
    case 'gest_stock': return 'Gestionnaire de stock';
    default: return s||'Inconnu';
  }
}
function debounce(fn,delay){
  let to=null;
  return function(){
    const args=arguments,ctx=this;
    clearTimeout(to);
    to=setTimeout(()=>fn.apply(ctx,args),delay||200);
  };
}

// résout proprement l’URL de la photo (http, /..., uploads/..., etc.)
function photoUrl(photo){
  if(!photo) return null;
  photo = (photo+'').trim();
  if(!photo) return null;
  if(/^https?:\/\//i.test(photo)) return photo;   // URL complète
  if(photo.startsWith('../')) return photo;      // déjà relative correcte
  if(photo.startsWith('/'))   return '..'+photo; // /uploads/... -> ../uploads/...
  return '../'+photo;                            // ex: uploads/users/xxx.png
}


// ===== DOM refs
const listChEl=document.getElementById('listChantiers');
const emptyChEl=document.getElementById('emptyChantiers');
const totalChTxt=document.getElementById('totalChTxt');
const qChEl=document.getElementById('qChantier');
const btnMoreCh=document.getElementById('btnMoreChantiers');

const listAffEl=document.getElementById('listAffectes');
const emptyAffEl=document.getElementById('emptyAffectes');
const totalAffTxt=document.getElementById('totalAffTxt');
const qAffEl=document.getElementById('qAffectes');
const btnMoreAff=document.getElementById('btnMoreAffectes');
const chantierLabelEl=document.getElementById('chantierLabel');

const listFreeEl=document.getElementById('listDisponibles');
const emptyFreeEl=document.getElementById('emptyDisponibles');
const totalFreeTxt=document.getElementById('totalFreeTxt');
const qFreeEl=document.getElementById('qDisponibles');
const btnMoreFree=document.getElementById('btnMoreDisponibles');

const BASE_LIMIT=30, STEP=10;

let CH_CACHE=[], CH_VISIBLE=BASE_LIMIT;
let AFF_CACHE=[], AFF_VISIBLE=BASE_LIMIT;
let FREE_CACHE=[], FREE_VISIBLE=BASE_LIMIT;

let CURRENT_CHANTIER_ID=null;
let CURRENT_CHANTIER_NAME='';

// ===== Rendu chantiers
function setActiveChantier(rowEl){
  const act=listChEl.querySelectorAll('.item.is-active');
  for(let i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

function renderChantiers(){
  const items=CH_CACHE||[];
  totalChTxt.textContent='Total : '+items.length;
  listChEl.innerHTML='';
  if(!items.length){
    emptyChEl.style.display='block';
    btnMoreCh.disabled=true;
    return;
  }
  emptyChEl.style.display='none';

  const display = items.slice(0,CH_VISIBLE);
  for(let i=0;i<display.length;i++){
    const r=display[i];
    const row=document.createElement('div');
    row.className='item';
    row.dataset.id=r.id;

    const av=document.createElement('div');
    av.className='avatar';
    av.innerHTML='<img src="../img/icon_chantier.png" alt="">';

    let desc=(r.description||'').trim();
    if(desc.length>90) desc=desc.slice(0,90)+'…';

    const meta=document.createElement('div');
    meta.style.minWidth='0';
    meta.innerHTML=
      '<div class="name">'+esc(r.name||('Chantier #'+r.id))+'</div>'+
      '<div class="line"><span class="meta">Ressources : '+(r.total_deployes||0)+'</span></div>'+
      (desc?'<div class="line"><span class="meta">'+esc(desc)+'</span></div>':'');
    
    const right=document.createElement('div');
    right.className='right';
    right.innerHTML = badge(r.statut||'cours');

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){
        CURRENT_CHANTIER_ID=rowData.id;
        CURRENT_CHANTIER_NAME=rowData.name||('Chantier #'+rowData.id);
        chantierLabelEl.textContent=CURRENT_CHANTIER_NAME;
        setActiveChantier(rowEl);
        loadAffectes(qAffEl.value.trim());
      });
    })(r,row);

    listChEl.appendChild(row);
  }

  btnMoreCh.disabled = (CH_VISIBLE >= items.length);
}

// ===== Rendu ressources affectées
 // ===== Rendu ressources affectées
function renderAffectes(items){
  if(items) AFF_CACHE=items;
  const data=AFF_CACHE||[];
  totalAffTxt.textContent='Total : '+data.length;
  listAffEl.innerHTML='';
  if(!CURRENT_CHANTIER_ID){
    emptyAffEl.style.display='block';
    emptyAffEl.textContent='Sélectionnez un département à gauche.';
    btnMoreAff.disabled=true;
    return;
  }
  if(!data.length){
    emptyAffEl.style.display='block';
    emptyAffEl.textContent='Aucun personnel affecté dans ce département.';
    btnMoreAff.disabled=true;
    return;
  }
  emptyAffEl.style.display='none';

  const display=data.slice(0,AFF_VISIBLE);
  for(let i=0;i<display.length;i++){
    const r=display[i];
    const row=document.createElement('div');
    row.className='item';
    row.dataset.id=r.id;

 const av=document.createElement('div');
av.className='avatar';
const initial=(r.name||r.matricule||'?').toString().trim().charAt(0).toUpperCase()||'?';

const pUrl = photoUrl(r.photo);
if(pUrl){
  const img=document.createElement('img');
  img.src = pUrl;
  img.alt = initial;

  // si la photo ne se charge pas → fallback user.png
  img.onerror = function () {
    this.onerror = null;
    this.src = '../img/user.png';
  };

  av.appendChild(img);
} else {
  // pas de photo du tout → on garde l'initiale
  av.textContent = initial;
}


    const meta=document.createElement('div');
    meta.style.minWidth='0';
    const label = (r.matricule ? esc(r.matricule)+' — ' : '') + esc(r.name||'Inconnu');

    const role   = typeLabel(r.source);
    const roleBd = role ? '<span class="badge badge-role">'+esc(role)+'</span>' : '';
    const added  = r.added_by ? esc(r.added_by) : '—';
    const date   = r.created_on || '';

    meta.innerHTML =
      '<div class="name">'+label+'</div>'+
      '<div class="line">'+
        (roleBd ? roleBd+' ' : '')+
        '<span class="meta">Ajouté par '+added+(date?(' • le '+esc(date)):'')+'</span>'+
      '</div>';

    const right=document.createElement('div');
    right.className='right';

    const eye=document.createElement('img');
    eye.src='../img/eye.png';
    eye.className='ico';
    eye.title='Voir';
    right.appendChild(eye);

    const del=document.createElement('img');
    del.src='../img/icon_annuler.png';
    del.className='ico';
    del.title='Retirer cette personne du département';
    del.addEventListener('click',function(ev){
      ev.stopPropagation();
      confirmDetach(r);
    });
    right.appendChild(del);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    listAffEl.appendChild(row);
  }

  btnMoreAff.disabled = (AFF_VISIBLE >= data.length);
}



// ===== Rendu ressources disponibles
function renderDisponibles(items){
  if(items) FREE_CACHE=items;
  const data=FREE_CACHE||[];
  totalFreeTxt.textContent='Total : '+data.length;
  listFreeEl.innerHTML='';
  if(!data.length){
    emptyFreeEl.style.display='block';
    btnMoreFree.disabled=true;
    return;
  }
  emptyFreeEl.style.display='none';

  const display=data.slice(0,FREE_VISIBLE);
  for(let i=0;i<display.length;i++){
    const r=display[i];
    const row=document.createElement('div');
    row.className='item';
    row.dataset.matricule=r.matricule;

const av=document.createElement('div');
av.className='avatar';
const initial=(r.name||r.matricule||'?').toString().trim().charAt(0).toUpperCase()||'?';

const pUrl = photoUrl(r.photo);
if(pUrl){
  const img=document.createElement('img');
  img.src = pUrl;
  img.alt = initial;

  // fallback si la photo ne charge pas
  img.onerror = function () {
    this.onerror = null;
    this.src = '../img/user.png';
  };

  av.appendChild(img);
} else {
  av.textContent = initial;
}


    const meta=document.createElement('div');
    meta.style.minWidth='0';
    const label=(r.matricule?esc(r.matricule)+' — ':'')+esc(r.name||'Inconnu');
    const type=typeLabel(r.source);
    meta.innerHTML =
      '<div class="name">'+label+'</div>'+
      '<div class="line"><span class="meta">'+type+'</span></div>';

    const right=document.createElement('div');
    right.className='right';

    const eye=document.createElement('img');
    eye.src='../img/eye.png';
    eye.className='ico';
    eye.title='Voir';
    right.appendChild(eye);

    const add=document.createElement('img');
    add.src='../img/icon_add.png';
    add.className='ico';
    add.title='Affecter cette personne au chantier sélectionné';
    add.addEventListener('click',function(ev){
      ev.stopPropagation();
      confirmAttach(r);
    });
    right.appendChild(add);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    row.addEventListener('click',function(){
      confirmAttach(r);
    });

    listFreeEl.appendChild(row);
  }

  btnMoreFree.disabled = (FREE_VISIBLE >= data.length);
}


// ===== Loaders AJAX
function loadChantiers(q){
  const fd=new FormData();
  fd.append('action','list_chantiers');
  fd.append('q',q||'');

  fetch('controllers/traitement_ressource.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){throw new Error('Réponse invalide.');}
      if(!d || d.status!=='success') throw new Error(d.message||'Erreur de chargement.');
      CH_CACHE=d.rows||[];
      CH_VISIBLE=BASE_LIMIT;
      renderChantiers();

      if(CH_CACHE.length){
        // essayer de garder le chantier courant
        let target=null;
        if(CURRENT_CHANTIER_ID){
          target=listChEl.querySelector('.item[data-id="'+CURRENT_CHANTIER_ID+'"]');
        }
        if(!target){
          CURRENT_CHANTIER_ID=null;
          CURRENT_CHANTIER_NAME='';
          target=listChEl.querySelector('.item');
        }
        if(target) target.click();
      }else{
        CURRENT_CHANTIER_ID=null;
        CURRENT_CHANTIER_NAME='';
        chantierLabelEl.textContent='—';
        renderAffectes([]);
      }
    })
    .catch(e=>{
      listChEl.innerHTML='';
      emptyChEl.style.display='block';
      emptyChEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

function loadAffectes(q){
  if(!CURRENT_CHANTIER_ID){
    renderAffectes([]);
    return;
  }
  const fd=new FormData();
  fd.append('action','list_affectes');
  fd.append('chantier_id',CURRENT_CHANTIER_ID);
  fd.append('q',q||'');

  fetch('controllers/traitement_ressource.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){throw new Error('Réponse invalide.');}
      if(!d || d.status!=='success') throw new Error(d.message||'Erreur de chargement.');
      AFF_VISIBLE=BASE_LIMIT;
      renderAffectes(d.rows||[]);
    })
    .catch(e=>{
      listAffEl.innerHTML='';
      emptyAffEl.style.display='block';
      emptyAffEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

function loadDisponibles(q){
  const fd=new FormData();
  fd.append('action','list_disponibles');
  fd.append('q',q||'');

  fetch('controllers/traitement_ressource.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){throw new Error('Réponse invalide.');}
      if(!d || d.status!=='success') throw new Error(d.message||'Erreur de chargement.');
      FREE_VISIBLE=BASE_LIMIT;
      renderDisponibles(d.rows||[]);
    })
    .catch(e=>{
      listFreeEl.innerHTML='';
      emptyFreeEl.style.display='block';
      emptyFreeEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}

// ===== Attach / Detach
function confirmAttach(person){
  if(!CURRENT_CHANTIER_ID){
    FLASH.open({type:'error',title:'Affecter au département',
messages:['Affecter « <b>'+esc(label)+'</b> » au département « <b>'+esc(CURRENT_CHANTIER_NAME||('#'+CURRENT_CHANTIER_ID))+'</b> » ?']});
    return;
  }
  const label=(person.matricule?person.matricule+' — ':'')+(person.name||'Inconnu');
  FLASH.open({
    type:'success',
    title:'Affecter au chantier',
    messages:['Affecter « <b>'+esc(label)+'</b> » au chantier « <b>'+esc(CURRENT_CHANTIER_NAME||('#'+CURRENT_CHANTIER_ID))+'</b> » ?'],
    okLabel:'Affecter',
    cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData();
      fd.append('action','attach');
      fd.append('chantier_id',CURRENT_CHANTIER_ID);
      fd.append('matricule',person.matricule||'');

      fetch('controllers/traitement_ressource.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{
          let d; try{d=JSON.parse(txt);}catch(e){throw new Error(txt);}
          if(!d || d.status!=='success') throw new Error(d.message||'Erreur lors de l’affectation.');
          close();
          FLASH.open({type:'success',title:'Affecté',messages:['Ressource affectée au chantier.']});
          loadAffectes(qAffEl.value.trim());
          loadDisponibles(qFreeEl.value.trim());
          loadChantiers(qChEl.value.trim());
        })
        .catch(e=>{
          close();
          FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Échec de l’affectation.']});
        });
    }
  });
}

function confirmDetach(row){
  const label=(row.matricule?row.matricule+' — ':'')+(row.name||'Inconnu');
  FLASH.open({
    type:'error',
title:'Retirer du département',
messages:['Retirer « <b>'+esc(label)+'</b> » du département « <b>'+esc(CURRENT_CHANTIER_NAME||('#'+CURRENT_CHANTIER_ID))+'</b> » ?'],
    okLabel:'Retirer',
    cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData();
      fd.append('action','detach');
      fd.append('id',row.id);

      fetch('controllers/traitement_ressource.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{
          let d; try{d=JSON.parse(txt);}catch(e){throw new Error(txt);}
          if(!d || d.status!=='success') throw new Error(d.message||'Erreur lors de la suppression.');
          close();
          FLASH.open({type:'success',title:'Retiré',messages:['Ressource retirée du chantier.']});
          loadAffectes(qAffEl.value.trim());
          loadDisponibles(qFreeEl.value.trim());
          loadChantiers(qChEl.value.trim());
        })
        .catch(e=>{
          close();
          FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Échec de la suppression.']});
        });
    }
  });
}

// ===== Events
btnMoreCh.addEventListener('click',function(){ CH_VISIBLE+=STEP; renderChantiers(); });
btnMoreAff.addEventListener('click',function(){ AFF_VISIBLE+=STEP; renderAffectes(); });
btnMoreFree.addEventListener('click',function(){ FREE_VISIBLE+=STEP; renderDisponibles(); });

qChEl.addEventListener('input',debounce(function(){ loadChantiers(qChEl.value.trim()); },200));
qAffEl.addEventListener('input',debounce(function(){ loadAffectes(qAffEl.value.trim()); },200));
qFreeEl.addEventListener('input',debounce(function(){ loadDisponibles(qFreeEl.value.trim()); },200));

// init
loadChantiers('');
loadDisponibles('');
</script>
</body>
</html>
