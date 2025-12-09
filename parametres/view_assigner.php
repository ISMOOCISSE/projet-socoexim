<?php
// parametres/view_assigner.php
// Assigner des sections aux rôles — Ergonomie identique à (A)

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// CSRF (optionnel)
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Paramètre — Assignation des sections</title>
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

/* panneaux + layout (identiques A) */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px} /* ← LISTE à gauche, SECTIONS à droite */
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

/* liste (identique A) */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.meta{color:var(--muted)}
.avat{width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f3f4f6;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-weight:800;color:#111}

/* Afficher plus */
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}

/* grille de sections (panneau droit) */
.gridSec{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
@media (max-width:980px){.gridSec{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:640px){.gridSec{grid-template-columns:1fr}}
.box{border:1px solid var(--b);border-radius:12px;background:#fff;padding:12px}
.box label{display:flex;gap:8px;align-items:center;cursor:pointer}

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
    <h2><b>Rôles et autorisation</b></h2>
    <div class="sub">Dis quels rôle peut voir quels section en cochant les cases.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom du rôle…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>


   <!-- Chips Slider -->
    <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
      <button class="chip-nav chip-nav--left" aria-label="Précédent">
        <img src="../img/icon_arrowleft.png" alt="←">
      </button>

      <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../parametres/view_role.php'">Enregistrer un rôle</button></li>
        <li><button class="chip" onclick="window.location.href='../parametres/view_assigner.php'">Rôles et autorisation</button></li>
        <li><button class="chip" onclick="window.location.href='../parametres/view_changerroleuser.php'">Changer le rôle d'un utilisateur</button></li>
      </ul>

      <button class="chip-nav chip-nav--right" aria-label="Suivant">
        <img src="../img/icon_arrowright.png" alt="→"> 
      </button>
    </div>


  <div class="grid2">
    <!-- LISTE ROLES (GAUCHE) -->
    <section class="panel scroll">
      <header>
        <strong>Liste des rôles</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun rôle.</div>
        <div class="moreline">
          <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- SECTIONS (DROITE) -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="secTitle">Sections autorisées</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="secForm" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
          <input type="hidden" id="role_id" name="role_id" value="">
          <div id="gridSec" class="gridSec"></div>
          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" id="btnSaveSec" type="button">Enregistrer</button>
          </div>
        </form>
        <div id="emptySec" class="meta" style="display:none;margin-top:10px">Sélectionnez un rôle pour afficher ses sections.</div>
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
// ===== FLASH (repris de A)
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(function(m){return '<li>'+m+'</li>'}).join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok.addEventListener('click',function(){if(cb){const f=cb;cb=null;f(close)}else close()});ca.addEventListener('click',close);cl.addEventListener('click',close);o.addEventListener('click',function(e){if(e.target===o)close()});document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});return{open,close}})();

// ===== helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}

// ===== DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');
var secTitle=document.getElementById('secTitle'), selHint=document.getElementById('selHint');
var gridSec=document.getElementById('gridSec'), emptySec=document.getElementById('emptySec');
var roleIdEl=document.getElementById('role_id'), btnSaveSec=document.getElementById('btnSaveSec');

// ===== Pagination locale
const BASE_LIMIT=10, STEP=10;
var currentVisible=BASE_LIMIT;

// ===== Données rôles/sections
let MASTER_ROLES=[];        // <- liste complète pour filtrage fluide
let LAST_ROWS=[];           // <- dernière vue (après filtre)
let ALL_SECTIONS=[];        // [{code,label}, ...]
let CHECKED=new Set();      // Set<string> de codes cochés
let CURRENT_ROLE=null;      // {id,name,...}

// ===== Sélection active (liste de rôles)
function setActive(rowEl){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Rendu d'une ligne rôle (avec icône œil)
function rowToHTML(r){
  return `
    <div class="item" data-id="${r.id}" data-name="${esc(r.name||'')}">
      <div class="avat">${esc((r.name||'?').substring(0,1).toUpperCase())}</div>
      <div style="min-width:0">
        <div class="name">${esc(r.name||'')}</div>
        <div class="line"><span class="meta">${esc((r.created_at||'').slice(0,16))}</span></div>
      </div>
      <div class="right">
        <img src="../img/eye.png" class="ico eye" title="Voir / assigner les sections" data-id="${r.id}">
      </div>
    </div>`;
}

// ===== Filtrage fluide
function filterRows(q){
  const s=(q||'').toLowerCase().trim();
  if(!s) return MASTER_ROLES.slice();
  return MASTER_ROLES.filter(r => ((r.name||'')+' '+(r.description||'')).toLowerCase().includes(s));
}

// ===== Rendu liste (sans jamais écraser MASTER_ROLES)
function renderList(rows){
  LAST_ROWS = rows.slice();
  totalTxt.textContent='Total : '+MASTER_ROLES.length;

  listEl.innerHTML='';
  if(!rows.length){ emptyEl.style.display='block'; btnMore.disabled=true; return; }
  emptyEl.style.display='none';

  const hasQuery = qEl.value.trim() !== '';
  const subset = hasQuery ? rows : rows.slice(0, currentVisible);

  listEl.innerHTML = subset.map(rowToHTML).join('');

  listEl.querySelectorAll('.item').forEach(function(row){
    function select(){
      setActive(row);
      const id=row.getAttribute('data-id');
      const name=row.getAttribute('data-name');
      openForRole({id,name});
    }
    row.addEventListener('click', select);
  });

  btnMore.disabled = hasQuery || (currentVisible >= rows.length);
}
btnMore.addEventListener('click',function(){
  currentVisible += STEP;
  renderList(LAST_ROWS);
});

// ===== Chargement liste rôles
function loadRoles(){
  fetch('controllers/01_lister_roles.php',{method:'POST'})
    .then(r=>r.text()).then(txt=>{let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      currentVisible = BASE_LIMIT;
      MASTER_ROLES = (d.rows || d.roles || []);
      renderList(filterRows(qEl.value));
      // auto-sélection initiale uniquement
      const first = listEl.querySelector('.item'); if(first){ first.click(); }
    })
    .catch(e=>{ listEl.innerHTML=''; emptyEl.style.display='block'; emptyEl.textContent='Erreur : '+(e.message||'chargement impossible'); });
}

// Recherche live + bouton Filtrer
document.getElementById('btnFilter').addEventListener('click',()=>{ currentVisible=BASE_LIMIT; renderList(filterRows(qEl.value)); });
let deb=null;
qEl.addEventListener('input',()=>{
  clearTimeout(deb);
  deb=setTimeout(()=>{ currentVisible=BASE_LIMIT; renderList(filterRows(qEl.value)); },150);
});

// ===== Ouverture panneau droit pour un rôle
function openForRole(role){
  CURRENT_ROLE=role||null;
  roleIdEl.value = role?.id || '';
  secTitle.textContent = 'Sections autorisées';
  selHint.textContent = role ? ('Rôle : '+(role.name||('ID '+role.id))) : '';
  if(!role){ gridSec.innerHTML=''; emptySec.style.display='block'; return; }
  emptySec.style.display='none';

  const p1 = ALL_SECTIONS.length ? Promise.resolve({status:'success'}) :
            fetch('controllers/03_lister_sections.php',{method:'POST'}).then(r=>r.json());
  const p2 = fetch('controllers/04_get_role_sections.php',{
              method:'POST',
              headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
              body:new URLSearchParams({role_id:role.id}).toString()
            }).then(r=>r.json());

  Promise.all([p1,p2]).then(([S,A])=>{
    if(S && S.status==='success' && S.sections) ALL_SECTIONS = S.sections;
    if(!A || A.status!=='success') throw new Error((A && A.message) || 'Assignations introuvables.');
    CHECKED = new Set(A.codes || []);
    renderSections();
  }).catch(e=>{
    gridSec.innerHTML='';
    FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.']});
  });
}

// ===== Rendu des cases à cocher (panneau droit)
function renderSections(){
  gridSec.innerHTML='';
  if(!ALL_SECTIONS.length){ gridSec.innerHTML='<div class="meta">Aucune section définie.</div>'; return; }
  ALL_SECTIONS.forEach(s=>{
    const id='s_'+s.code;
    const wrap=document.createElement('div');
    wrap.className='box';
    wrap.innerHTML=`<label for="${id}">
      <input type="checkbox" id="${id}" ${CHECKED.has(s.code)?'checked':''} data-code="${s.code}">
      <div><div style="font-weight:700">${esc(s.label||s.code)}</div><div class="meta">${esc(s.code||'')}</div></div>
    </label>`;
    gridSec.appendChild(wrap);
    wrap.querySelector('input').addEventListener('change',e=>{
      const c=e.target.getAttribute('data-code');
      if(e.target.checked) CHECKED.add(c); else CHECKED.delete(c);
    });
  });
}

// ===== Enregistrer
btnSaveSec.addEventListener('click',function(){
  if(!CURRENT_ROLE){ FLASH.open({type:'error',title:'Aucun rôle',messages:['Sélectionnez un rôle dans la liste à gauche.']}); return; }
  const fd=new URLSearchParams(); fd.append('role_id', CURRENT_ROLE.id);
  CHECKED.forEach(c=>fd.append('codes[]', c));
  const recap = `<div><b>Confirmer l’enregistrement</b> ?</div>
                 <ul><li>Rôle : <b>${esc(CURRENT_ROLE.name||('ID '+CURRENT_ROLE.id))}</b></li>
                 <li>Sections sélectionnées : <b>${CHECKED.size}</b></li></ul>`;
  FLASH.open({
    type:'success', title:'Confirmer l’enregistrement', html:recap, okLabel:'Enregistrer', cancelLabel:'Annuler',
    onOk:function(close){
      btnSaveSec.disabled=true; btnSaveSec.textContent='Enregistrement…';
      fetch('controllers/05_save_role_sections.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
        body:fd.toString()
      })
      .then(r=>r.json())
      .then(d=>{
        if(!d||d.status!=='success') throw new Error((d&&d.message)||'Échec de l’enregistrement.');
        close();
        FLASH.open({type:'success',title:'Opération réussie',messages:['Sections enregistrées.']});
      })
      .catch(err=>{ close(); FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Erreur réseau.']}); })
      .finally(()=>{ btnSaveSec.disabled=false; btnSaveSec.textContent='Enregistrer'; });
    }
  });
});

// ===== Init
loadRoles();
</script>

<script>window.SECTION_CODE='ASSIGNER_SECTIONS';</script>
</body>
</html>
