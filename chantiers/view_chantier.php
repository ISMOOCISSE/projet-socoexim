<?php
// chantiers/view_chantier.php
// Gestion des chantiers — Liste à gauche / Formulaire à droite 

include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// ID utilisateur pour "enregistré par"
$SESSION_USER_ID = (int)$_SESSION['user_id'];

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Chantiers — Gestion</title>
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
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:8px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.meta{color:var(--muted)}

/* avatar 36px centré */
.avatar{
  width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);
  background:#f3f4f6;flex:0 0 auto;display:flex;align-items:center;justify-content:center
}
.avatar img{width:24px;height:24px;display:block;object-fit:contain}

/* badges statuts — padding réduit + plus compact */
.badge{
  display:inline-block;
  font-weight:800;
  border-radius:999px;
  padding:3px 8px;           /* AVANT 6px 12px -> plus fin */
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
            /* rouge foncé pour le texte */

            border-radius: 100%;
            /* bien rond */
            background: rgba(255, 81, 93, 0.52);
            /* rouge vif translucide */
            border: 1px solid rgba(250, 24, 100, 0.45);

            box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
            /* léger halo */
        }
</style>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Chantiers</b></h2>
    <div class="sub">Créer, modifier, supprimer , consultez les données.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom, description…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
    <ul class="chip-track">
      <li><button class="chip" onclick="window.location.href='../chantiers/view_chantier.php'">Dossier des chantiers
          <?php if (!empty($NOTIF['chantiers']['en_cours'])): ?> 
            <span class="badge-notif"><?= $NOTIF['chantiers']['en_cours']; ?></span>
          <?php endif; ?>
      </button></li>
      <li><button class="chip" onclick="window.location.href='../chantiers/view_ressource.php'">Ressource deployer par chantier
       <?php if (!empty($NOTIF['chantiers']['en_cours'])): ?> 
           <span class="badge-notif"><?= $NOTIF['chantiers']['en_cours']; ?></span>
         <?php endif; ?>
      </button></li>
    </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <div class="grid2">
    <!-- LISTE --> 
    <section class="panel scroll">
      <header>
        <strong>Liste des chantiers</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun chantier.</div>
        <div class="moreline">
          <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- FORM -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau chantier</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
               <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create">
          <input type="hidden" id="id" name="id">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
          <!-- Enregistré par (users_id stocké en hidden) -->
          <input type="hidden" id="users_id" name="users_id" value="<?= (int)$SESSION_USER_ID ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>
          
          <div class="full">
            <label class="meta" style="display:block;margin-bottom:6px">Nom <span style="color:#ef4444">*</span></label>
            <input class="input" type="text" id="name" name="name" required placeholder="Nom du chantier">
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Statut</label>
            <select class="input" id="statut" name="statut">
              <option value="cours">En cours</option>
              <option value="terminer">Terminé</option>
            </select>
          </div>

          <div class="full">
            <label class="meta" style="display:block;margin-bottom:6px">Description (facultatif)</label>
            <textarea class="input" id="description" name="description" placeholder="Détails / remarques…"></textarea>
          </div>

          <!-- 🔹 Infos système en lecture seule -->
          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 180px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Enregistré par (ID utilisateur)</label>
              <input class="input" type="text" id="f_users_id" readonly>
            </div>
            <div style="flex:1 1 220px;min-width:180px">
              <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
              <input class="input" type="text" id="f_updated_at" readonly>
            </div>
          </div>
        </form>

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
  return '<span class="badge en-cours">En cours</span>';
}

// ===== DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');
var form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
var formTitle=document.getElementById('formTitle'), selHint=document.getElementById('selHint');
var btnSave=document.getElementById('btnSave'), btnNew=document.getElementById('btnNew');

// nouveaux champs lecture seule
var fUsersId   = document.getElementById('f_users_id');
var fUpdatedAt = document.getElementById('f_updated_at');
var hiddenUsersId = document.getElementById('users_id');

// ===== Pagination locale
const BASE_LIMIT=30, STEP=10;
var currentVisible=BASE_LIMIT;
var CACHE=[];

// ===== Sélection active
function setActive(rowEl){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Rendu
function render(items){
  CACHE = items||[];
  totalTxt.textContent='Total : '+CACHE.length;
  listEl.innerHTML='';
  if(!CACHE.length){ emptyEl.style.display='block'; btnMore.disabled=true; return; }
  emptyEl.style.display='none';

  var filtered = qEl.value.trim()? CACHE : CACHE.slice(0, currentVisible);

  for(var i=0;i<filtered.length;i++){
    var r=filtered[i];

    var row=document.createElement('div'); row.className='item'; row.dataset.id=r.id;

    var av=document.createElement('div'); av.className='avatar';
    av.innerHTML = '<img src="../img/icon_chantier.png" alt="">';

    var meta=document.createElement('div'); meta.style.minWidth='0';
    var desc = (r.description||'').trim();
    if(desc.length>90) desc = desc.slice(0,90)+'…'; // tronquer la description
    meta.innerHTML =
      '<div class="name">'+esc(r.name||('Chantier #'+r.id))+'</div>'
    + (desc? '<div class="line"><span class="meta">'+esc(desc)+'</span></div>' : '');

    var right=document.createElement('div'); right.className='right';
    // badge de statut A CÔTÉ de la poubelle
    right.innerHTML = badge(r.statut||'cours');

    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico';
    var deletable = (r.statut === 'terminer');
    del.title = deletable ? 'Supprimer' : 'Suppression autorisée uniquement si le chantier est Terminé';
    if(!deletable){ del.style.opacity='.35'; }
    (function(rowData, okDel){
      del.addEventListener('click',function(ev){
        ev.stopPropagation();
        if(!okDel){
          FLASH.open({type:'error',title:'Action impossible',messages:['On ne peut supprimer qu’un chantier <b>Terminé</b>.']});
          return;
        }
        confirmDelete(rowData.id, rowData.name||('#'+rowData.id));
      });
    })(r, deletable);
    right.appendChild(del);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){ setActive(rowEl); loadOne(rowData.id); });
    })(r,row);

    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    listEl.appendChild(row);
  }

  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible >= CACHE.length);
}
btnMore.addEventListener('click',function(){ currentVisible += STEP; render(CACHE); });

// ===== Chargement
function load(q=''){
  const fd=new FormData(); fd.append('action','list'); fd.append('q',q);
  fetch('controllers/traitement_chantier.php',{method:'POST',body:fd})
    .then(r=>r.text()).then(txt=>{let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      currentVisible = BASE_LIMIT;
      render(d.rows||[]);
      const first = listEl.querySelector('.item'); if(first){ first.click(); }
    })
    .catch(e=>{ listEl.innerHTML=''; emptyEl.style.display='block'; emptyEl.textContent='Erreur : '+(e.message||'chargement impossible'); });
}
document.getElementById('btnFilter').addEventListener('click',()=>load(qEl.value.trim()));
let deb=null; qEl.addEventListener('input',()=>{clearTimeout(deb); deb=setTimeout(()=>load(qEl.value.trim()),200)});




// valeurs de l'utilisateur courant (injectées en PHP)
var CURRENT_USER_ID   = <?= (int)$SESSION_USER_ID ?>;
var CURRENT_USER_NAME = <?= json_encode(trim(($_SESSION['nom'] ?? '').' '.($_SESSION['prenom'] ?? ''))) ?>;

// formatter le libellé "Nom Prénom (ID #x)"
function formatUserLabel(id, name){
  if (!id) return '—';
  if (name && name.trim() !== '') return name;
  return 'Utilisateur #' + id;
}

// ===== Form helpers
function resetForm(){
  form.reset();
  actionEl.value = 'create';
  idEl.value = '';
  document.getElementById('statut').value = 'cours';

  formTitle.textContent = 'Nouveau chantier';
  selHint.textContent   = '';

  // Enregistré par = utilisateur courant
  if (hiddenUsersId) hiddenUsersId.value = CURRENT_USER_ID || '';
  if (fUsersId)      fUsersId.value      = formatUserLabel(CURRENT_USER_ID, CURRENT_USER_NAME);
  if (fUpdatedAt)    fUpdatedAt.value    = '—';
}
document.getElementById('btnNew').addEventListener('click', resetForm);

function fillForm(x){
  actionEl.value = 'update';
  idEl.value = x.id || '';
  document.getElementById('name').value        = x.name || '';
  document.getElementById('statut').value      = x.statut || 'cours';
  document.getElementById('description').value = x.description || '';

  formTitle.textContent = 'Modifier le chantier';
  selHint.textContent   = x.name || '—';

  // champs infos système (valeurs renvoyées par l'API : users_id + user_name + updated_at)
  if (hiddenUsersId) hiddenUsersId.value = x.users_id || '';
  if (fUsersId)      fUsersId.value      = formatUserLabel(x.users_id, x.user_name || '');
  if (fUpdatedAt)    fUpdatedAt.value    = x.updated_at ? x.updated_at : '—';
}


function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_chantier.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{ if(d.status!=='success') throw new Error(d.message||'Introuvable'); fillForm(d.row); })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.']}));
}

// ===== Submit (create/update)
form.addEventListener('submit',function(e){
  e.preventDefault();
  const name=(document.getElementById('name').value||'').trim();
  if(!name){ FLASH.open({type:'error',title:'Champs requis',messages:['Le nom est requis.']}); return; }
  const isUpdate=(actionEl.value==='update' && idEl.value);

  btnSave.disabled=true; btnSave.textContent= isUpdate ? 'Mise à jour…' : 'Enregistrement…';
  const fd=new FormData(form);
  fetch('controllers/traitement_chantier.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d; try{d=JSON.parse(txt)}catch(_){d=null}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
      FLASH.open({type:'success',title: isUpdate?'Mis à jour':'Enregistré',messages:[isUpdate?'Chantier mis à jour.':'Chantier créé (#'+d.chantier_id+').']});
      if(!isUpdate) resetForm();
      load(qEl.value.trim());
    })
    .catch(err=>FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']}))
    .finally(()=>{ btnSave.disabled=false; btnSave.textContent= isUpdate ? 'Mettre à jour' : 'Enregistrer'; });
});

// ===== Delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer',
    messages:['Supprimer le chantier « '+(label||('#'+id))+' » ? (uniquement si <b>Terminé</b>)'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('controllers/traitement_chantier.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{ let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close(); FLASH.open({type:'success',title:'Supprimé',messages:['Chantier supprimé.']});
          resetForm(); load(qEl.value.trim());
        })
        .catch(e=>{ close(); FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Échec de la suppression.']}); });
    }
  });
}

// init
load('');
</script>
</body>
</html>
