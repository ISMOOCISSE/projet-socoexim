<?php
// evaluations/view_fiche.php
include('../php/verify_session.php'); // $link + session
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../login.php'); exit; }
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Évaluations — Fiches</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">
<style>
:root{--b:#e5e7eb;--muted:#6b7280;--txt:#111}
*{box-sizing:border-box}
html,body{
  margin:0;padding:0;
  background:linear-gradient(0deg,#ced0d3ff 0%,#dee0e3ff 30%,#f7f8fcff 65%,#ffffff 100%);
  background-attachment:fixed;background-repeat:no-repeat;background-size:cover;
  font-family:system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;
  font-size:11px;color:#1f2937;scroll-behavior:smooth}
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px 0;font-size:20px;line-height:1.15}
.sub,.meta{color:var(--muted)}

/* panneaux (comme evaluer) */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px 0;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.content{padding:0}
.scroll .content{max-height:57vh;overflow:auto;padding:8px 6px 10px}

/* grille 2 colonnes */
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}

/* toolbar recherche (même style) */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* liste (gauche) */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer;color:inherit;text-decoration:none}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.avatar{width:44px;height:44px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f1f5f9;flex:0 0 auto}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}
.metaCol{display:flex;flex-direction:column;gap:3px;min-width:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}

/* afficher plus (comme evaluer) */
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled] span{opacity:.6;cursor:not-allowed}

/* pastilles */
.badge{display:inline-block;padding:6px 10px;border:1px solid var(--b);border-radius:999px;background:#fff;font-weight:700}

/* FLASH (standard) */
.flash-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(17,24,39,.42);backdrop-filter:blur(3px);z-index:9999}
.flash-overlay.open{display:flex;animation:fadeIn .12s ease-out}
.flash-modal{width:min(520px,calc(100vw - 28px));background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 22px 70px rgba(0,0,0,.28);overflow:hidden;transform:translateY(6px) scale(.98);animation:pop .14s ease-out forwards}
.flash-modal header{display:flex;align-items:center;gap:10px;padding:12px 14px;border-bottom:1px solid #eee}
.flash-modal header .title{font-weight:800}
.flash-modal header .close{margin-left:auto;background:transparent;border:0;font-size:18px;line-height:1;color:#6b7280;cursor:pointer}
.flash-modal .content{padding:14px 16px;color:#111}
.flash-modal .actions{display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid #f0f0f0}
.flash-modal .btn-ok{background:linear-gradient(0deg,#111 10%,#2c2c2c 65%,#444 100%);color:#fff;border:0;border-radius:12px;padding:10px 14px;font-weight:700;cursor:pointer}
@keyframes pop{to{transform:translateY(0) scale(1)}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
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
    <h2><b>Resultat d’évaluation</b></h2>
    <div class="sub">Liste et détail des évaluations enregistrées.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom, matricule, e-mail…)" autocomplete="off">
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
    <!-- Colonne gauche : liste -->
    <section class="panel scroll">
      <header>
        <strong>Évaluations</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucune évaluation.</div>
        <div class="moreline"><button id="btnMore" type="button">
          <img src="../img/icon_plus.png" alt=""><span>Afficher plus</span>
        </button></div>
      </div>
    </section>

      <!-- Colonne droite : détail -->
    <section class="panel scroll" id="detailPanel">
      <header>
        <strong>Détail de la fiche</strong>
        <div style="margin-left:auto;display:flex;align-items:center;gap:8px">
          <div id="selMeta" class="meta"></div>
          <button class="btn" id="btnExport" type="button" disabled>Exporter</button>
        </div>
      </header>
      <div class="content" id="detail">
        <div class="meta">Sélectionnez une évaluation dans la liste à gauche.</div>
      </div>
    </section>

  </div>
</div>

<!-- FLASH -->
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
// ===== FLASH (standard)
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),ok=document.getElementById('flashOk'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({title='Information',html='',messages=[],onOk=null}={}){t.textContent=title;c.innerHTML=html||'';if(!html&&messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(m=>'<li>'+m+'</li>').join('')+'</ul>'}}cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok?.addEventListener('click',()=>{if(cb){const f=cb;cb=null;f(close)}else close()});cl?.addEventListener('click',close);o?.addEventListener('click',e=>{if(e.target===o)close()});document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});return{open,close}})();

// ===== helpers
function normalizePhoto(p){
  p=(p||'').trim();
  if(!p) return '../img/user.png';
  if(/^https?:\/\//i.test(p)) return p;
  if(/^(\.\.\/|\.\/)/.test(p)) return p;
  if(p[0]==='/') return '..'+p;
  return '../'+p.replace(/^\/+/, '');
}

// ===== DOM
const listEl = document.getElementById('list');
const emptyEl = document.getElementById('empty');
const qEl = document.getElementById('q');
const btnFilter = document.getElementById('btnFilter');
const btnMore = document.getElementById('btnMore');
const totalTxt = document.getElementById('totalTxt');
const detailEl = document.getElementById('detail');
const selMeta = document.getElementById('selMeta');
const btnExport = document.getElementById('btnExport');

// pagination visuelle (comme evaluer)
const BASE_LIMIT = 12, STEP = 12;
let currentVisible = BASE_LIMIT;
let lastData = []; // conserve la dernière liste pour “Afficher plus”
let currentEvalId = null; // ID de la fiche sélectionnée pour l'export


function renderList(items){
  lastData = items || [];
  totalTxt.textContent = 'Total : ' + lastData.length;

  listEl.innerHTML = '';
  if(!lastData.length){ emptyEl.style.display='block'; btnMore.disabled=true; return; }
  emptyEl.style.display='none';

  const toShow = qEl.value.trim() ? lastData : lastData.slice(0, currentVisible);
  for(const r of toShow){
    const row=document.createElement('div'); row.className='item'; row.dataset.id=r.id;

    const av=document.createElement('div'); av.className='avatar';
    av.innerHTML=`<img src="${normalizePhoto(r.user_photo)}" alt="">`;

    const meta=document.createElement('div'); meta.className='metaCol';
    const sub1 = [
      r.matricule?('Matricule : '+r.matricule):'',
      r.email?('Email : '+r.email):''
    ].filter(Boolean).join(' • ');
    const sub2 = [
      (r.role_label?('<span class="meta">Rôle</span> '+r.role_label):''),
      (r.date_evaluation?('<span class="meta">Date</span> '+r.date_evaluation):''),
      (r.note_finale!=null?('<span class="meta">Note</span> '+r.note_finale):'')
    ].filter(Boolean).join(' · ');
    meta.innerHTML = `
      <div class="name">${r.uname||''}</div>
      <div class="line">${sub1}</div>
      <div class="line">${sub2}</div>
    `;

    const right=document.createElement('div'); right.className='right';
    const del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico ico-del'; del.title='Supprimer';
    del.addEventListener('click', (ev)=>{ ev.stopPropagation(); confirmDelete(r.id, r.uname||('Évaluation #'+r.id)); });

    row.appendChild(av); row.appendChild(meta); right.appendChild(del); row.appendChild(right);

    row.addEventListener('click', ()=>{ setActive(row); loadOne(r.id, r); });
    listEl.appendChild(row);
  }

  // gérer le bouton “Afficher plus”
  if(qEl.value.trim()!==''){
    btnMore.disabled = true;
  }else{
    btnMore.disabled = (currentVisible >= lastData.length);
  }
}

function setActive(row){
  listEl.querySelectorAll('.item.is-active').forEach(x=>x.classList.remove('is-active'));
  row.classList.add('is-active');
}

btnMore.addEventListener('click', ()=>{ currentVisible += STEP; renderList(lastData); });

// ===== export PDF de la fiche sélectionnée
if(btnExport){
  btnExport.addEventListener('click', ()=>{
    if(!currentEvalId) return;
    // ouvre la fiche d'évaluation dans un nouvel onglet
    window.open('../export/export_evaluation.php?id=' + encodeURIComponent(currentEvalId), '_blank');
  });
}


// ===== requêtes
let aborter=null;
function load(q=''){
  if(aborter) aborter.abort(); 
  aborter = new AbortController();
  const fd = new FormData(); 
  fd.append('action','list'); 
  fd.append('q',q);

  fetch('controllers/traitement_fiche.php',{method:'POST',body:fd,signal:aborter.signal})
    .then(r=>r.text())
    .then(txt=>{
      let d;
      try{ d = JSON.parse(txt); }catch(_){ d = null; }
      if(!d || d.status!=='success') throw new Error((d && d.message) || 'Réponse invalide');

      currentVisible = BASE_LIMIT;
      renderList(d.rows || []);

      if((d.rows || []).length){
        const first = listEl.querySelector('.item');
        if(first){ 
          first.click(); 
        }
      } else {
        detailEl.innerHTML = '<div class="meta">Aucune évaluation.</div>';
        selMeta.textContent = '';
        currentEvalId = null;
        if(btnExport) btnExport.disabled = true;
      }
    })
    .catch(err=>{
      listEl.innerHTML = '';
      emptyEl.style.display = 'block';
      emptyEl.textContent = 'Erreur : ' + (err.message || 'chargement impossible');
      detailEl.innerHTML = '<div class="meta">—</div>';
      selMeta.textContent = '';
      currentEvalId = null;
      if(btnExport) btnExport.disabled = true;
    });
}


function loadOne(id, rowMeta=null){
  const fd = new FormData(); 
  fd.append('action','get'); 
  fd.append('id',id);

  fetch('controllers/traitement_fiche.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Introuvable');
      const x = d.row;
      selMeta.textContent = (x.uname||'—') 
        + (x.matricule?(' • Matricule '+x.matricule):'') 
        + (x.date_evaluation?(' • '+x.date_evaluation):'');

      detailEl.innerHTML = buildDetailHTML(x);

      // mémoriser l'ID pour le bouton Exporter
      currentEvalId = x.id || id;
      if(btnExport) btnExport.disabled = !currentEvalId;
    })
    .catch(e=>{
      FLASH.open({title:'Erreur',messages:[e.message||'Chargement impossible.']});
      currentEvalId = null;
      if(btnExport) btnExport.disabled = true;
    });
}


// ===== delete
function confirmDelete(id,label){
  FLASH.open({
    title:'Supprimer',
    messages:[`Supprimer la fiche d’évaluation « ${label} » ?`],
    onOk: async (close)=>{
      try{
        const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
        const r=await fetch('controllers/traitement_fiche.php',{method:'POST',body:fd});
        const d=await r.json();
        if(d.status!=='success') throw new Error(d.message||'Suppression impossible');
        close(); FLASH.open({title:'Supprimé',messages:['Fiche supprimée.']});
        load(qEl.value.trim());
      }catch(err){ close(); FLASH.open({title:'Erreur',messages:[err.message||'Échec de la suppression.']}); }
    }
  });
}

// ===== rendu détail (même style que sur evaluer)
function buildDetailHTML(x){
  const head = `
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
      <div class="avatar" style="width:150px;height:150px"><img src="${normalizePhoto(x.user_photo)}" alt=""></div>
      <div>
        <div class="name" style="font-size:16px">${x.uname||''}</div>
        <div class="line"><span class="meta">Matricule</span> ${x.matricule||'—'} · <span class="meta">Rôle</span> ${x.role_label||('Rôle #'+(x.role_id??'—'))}</div>
        <div class="line">${x.email?('<span class="meta">Email</span> '+x.email):''} ${x.contact?('· <span class="meta">Contact</span> '+x.contact):''}</div>
      </div>
      <div style="margin-left:auto" class="meta">Évalué le <b>${x.date_evaluation||'—'}</b></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px">
      <div class="badge"><b>Moy. Individuel</b> : ${x.moyenne_individuel??'—'}</div>
      <div class="badge"><b>Moy. Technique</b> : ${x.moyenne_technique??'—'}</div>
      <div class="badge"><b>Moy. Groupe</b> : ${x.moyenne_groupe??'—'}</div>
      <div class="badge"><b>Note finale</b> : ${x.note_finale??'—'}</div>
    </div>
    <hr style="border:none;border-top:1px solid var(--b);margin:10px 0 12px">
  `;

  let blocs='';
  (x.notes_struct||[]).forEach(cat=>{
    let rows='';
    (cat.items||[]).forEach(it=>{
      rows += `
        <div style="display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px dashed #eee">
          <div style="flex:1 1 auto;min-width:220px"><strong>${it.critere||''}</strong></div>
          <div class="meta">/5</div>
          <div style="width:90px;text-align:right"><b>${(it.note??'')!==''?it.note:''}</b></div>
        </div>`;
    });
    blocs += `
      <section style="border:1px dashed var(--b);border-radius:12px;margin:10px 0;padding:10px">
        <div style="font-weight:800;margin-bottom:6px">${cat.name||''}</div>
        ${rows || '<div class="meta">Aucun critère.</div>'}
      </section>`;
  });

  const com = `
    <div style="margin-top:10px">
      <div class="meta" style="margin-bottom:6px">Commentaires</div>
      <div style="white-space:pre-wrap">${(x.commentaires||'').trim()||'<span class="meta">—</span>'}</div>
    </div>`;

  return head + blocs + com;
}

// ===== recherche
function debounced(fn, ms=200){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; }
const applyFilter=()=>load(qEl.value.trim());
qEl.addEventListener('input',debounced(applyFilter,160));
btnFilter.addEventListener('click',applyFilter);

// init
load();
</script>
</body>
</html>
