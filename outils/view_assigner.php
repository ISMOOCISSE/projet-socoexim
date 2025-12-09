<?php
// outils/view_assigner.php
// Assigner un outil à un utilisateur — refonte (liste à gauche / formulaire à droite)

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

/* ===== Sélecteurs ===== */
// Utilisateurs
$USERS = [];
if ($st = mysqli_prepare($link, "SELECT id,
        matricule,
        COALESCE(NULLIF(surnom,''), TRIM(CONCAT_WS(' ', nom, prenom)), email) AS name,
        email
      FROM users
      ORDER BY name ASC")) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $USERS[] = $row;
  mysqli_stmt_close($st);
}

/* Outils NON encore assignés (un outil ne peut être attribué qu’à UNE personne) */
$OUTILS = [];
$sqlO = "SELECT o.id, o.name, o.etat, o.stock
         FROM outils o
         LEFT JOIN users_outil uo ON uo.outils_id = o.id
         WHERE uo.id IS NULL
         ORDER BY o.name ASC";
if ($st = mysqli_prepare($link, $sqlO)) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $OUTILS[] = $row;
  mysqli_stmt_close($st);
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Outils — Assigner</title>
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
.scroll .content{max-height:57vh;overflow:auto;padding:8px 6px 10px}

/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs */
.input,select{width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px}
label{color:#6b7280;font-weight:600}

/* liste (gauche) */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06)}
/* >>> AJOUT : état sélectionné (bordure noire) */
.item.is-active{outline:2px solid #111; outline-offset:0;}
/* <<< */
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.meta{color:var(--muted)}
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}

/* avatar (centré) */
.avatar{width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f3f4f6;flex:0 0 auto}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}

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
    <h2><b>Outils</b></h2>
    <div class="sub">Assigner un outil à un utilisateur, consulter et retirer les assignations.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom, email, outil…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

 <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
    <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../outils/view_outil.php'">Dossier des outils</button></li>
        <li><button class="chip" onclick="window.location.href='../outils/view_outilcategorie.php'">Categorie des outils</button></li>
        <li><button class="chip" onclick="window.location.href='../outils/view_assigner.php'">Attribuer un outils</button></li>
      </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <div class="grid2">
    <!-- Liste des assignations (gauche) -->
    <section class="panel scroll">
      <header>
        <strong>Assignations</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucune assignation.</div>
        <div class="moreline">
          <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- Formulaire (droite) -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong>Assigner un outil</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="formAssign" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
              <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnPreview">Vérifier</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>
          
          <div>
            <label style="display:block;margin-bottom:6px">Utilisateur</label>
            <select class="input" name="users_id" id="users_id" required>
              <option value="">— Sélectionner —</option>
              <?php foreach($USERS as $u): ?>
                <option value="<?= (int)$u['id'] ?>">
                  <?= htmlspecialchars(($u['matricule']?:'').' — '.$u['name'].' ('.$u['email'].')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label style="display:block;margin-bottom:6px">Outil</label>
            <select class="input" name="outils_id" id="outils_id" required>
              <option value="">— Sélectionner —</option>
              <?php foreach($OUTILS as $o): ?>
                <option value="<?= (int)$o['id'] ?>">
                  <?= htmlspecialchars($o['name'].' — '.$o['etat'].' (stock: '.$o['stock'].')') ?>
                </option>
              <?php endforeach; ?>
            </select>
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

// ===== Helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function normalizePhoto(p){ if(!p) return '../img/user.png'; if(/^https?:\/\//i.test(p)) return p; if(p[0]==='/') return '..'+p; return (p.includes('photo/'))?'../'+p:'../photo/'+p; }

// ===== Elements
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q');
var btnFilter=document.getElementById('btnFilter'), btnMore=document.getElementById('btnMore'), totalTxt=document.getElementById('totalTxt');
var btnSave=document.getElementById('btnSave'), btnPreview=document.getElementById('btnPreview'), btnNew=document.getElementById('btnNew');

// pagination simple
const BASE_LIMIT=15, STEP=15; var currentVisible=BASE_LIMIT; var CACHE_ROWS=[];

// ===== Liste
function renderList(items){
  CACHE_ROWS = items||[];
  totalTxt.textContent='Total : '+CACHE_ROWS.length;
  listEl.innerHTML='';
  if(!CACHE_ROWS.length){ emptyEl.style.display='block'; btnMore && (btnMore.disabled=true); return; }
  emptyEl.style.display='none';
  var subset = qEl.value.trim()? CACHE_ROWS : CACHE_ROWS.slice(0,currentVisible);

  subset.forEach(function(r){
    var row=document.createElement('div'); row.className='item';

    // avatar (utilisateur)
    var av=document.createElement('div'); av.className='avatar';
    av.innerHTML='<img src="'+normalizePhoto(r.photo)+'" alt="">';

    var meta=document.createElement('div'); meta.style.minWidth='0';
    meta.innerHTML='<div class="name">'+esc(r.uname||'')+'</div>'
                 +  '<div class="line"><span class="meta">'+esc(r.email||'')+'</span>'+(r.contact?(' · '+esc(r.contact)):'')+'</div>'
                 +  '<div class="line"><span class="meta">Outil :</span> '+esc(r.outil||'')+' — '+esc(r.etat||'')+'</div>';

    var right=document.createElement('div'); right.className='right';
    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Retirer';
    del.addEventListener('click',function(){ confirmDelete(r.users_id,r.outils_id); });
    right.appendChild(del);

    // >>> AJOUT : sélection + remplissage form au clic
    row.addEventListener('click', function(){
      setActive(row);
      var uSel=document.getElementById('users_id');
      var oSel=document.getElementById('outils_id');
      if (uSel) uSel.value = (r.users_id||'');
      if (oSel) oSel.value = (r.outils_id||'');
      var hint=document.getElementById('selHint');
      if (hint) hint.textContent = (r.uname||'')+' — '+(r.outil||'');
    });
    // <<<

    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    listEl.appendChild(row);
  });

  btnMore && (btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible>=CACHE_ROWS.length));
}
// >>> AJOUT : helper visuel de sélection
function setActive(row){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  row.classList.add('is-active');
}
// <<<

btnMore && btnMore.addEventListener('click',function(){ currentVisible+=STEP; renderList(CACHE_ROWS); });

// data loader
function loadList(q){
  var fd=new FormData(); fd.append('action','list'); fd.append('q', (q||''));
  fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
    .then(function(r){return r.text()})
    .then(function(txt){ var d=null; try{d=JSON.parse(txt)}catch(_){} 
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      currentVisible=BASE_LIMIT; renderList(d.rows||[]);
    })
    .catch(function(e){ listEl.innerHTML=''; emptyEl.style.display='block'; emptyEl.textContent='Erreur : '+(e.message||'chargement impossible'); });
}
function applyFilter(){ loadList(qEl.value.trim()); }
var deb=null; qEl.addEventListener('input',function(){ clearTimeout(deb); deb=setTimeout(applyFilter,160); });
btnFilter.addEventListener('click',applyFilter);

// ===== Form helpers
btnNew.addEventListener('click',function(){
  document.getElementById('users_id').value='';
  document.getElementById('outils_id').value='';
  document.getElementById('selHint').textContent='';
});
function summaryHTML(){
  var uSel=document.getElementById('users_id'); var oSel=document.getElementById('outils_id');
  return '<div><b>Utilisateur :</b> '+esc(uSel.selectedOptions[0]?uSel.selectedOptions[0].text:'—')+'</div>'
       + '<div><b>Outil :</b> '+esc(oSel.selectedOptions[0]?oSel.selectedOptions[0].text:'—')+'</div>';
}
btnPreview.addEventListener('click',function(){ FLASH.open({type:'success',title:'Vérification',html:summaryHTML(),okLabel:'OK'}); });

// ===== Submit (create)
document.getElementById('formAssign').addEventListener('submit',function(e){
  e.preventDefault();
  FLASH.open({
    type:'success',title:'Confirmation',html:summaryHTML(),okLabel:'Enregistrer',cancelLabel:'Annuler',
    onOk:function(close){
      btnSave.disabled=true; btnSave.textContent='Enregistrement…';
      var fd=new FormData(document.getElementById('formAssign')); fd.append('action','create');
      fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
        .then(function(r){return r.text()})
        .then(function(txt){ var d=null; try{d=JSON.parse(txt)}catch(_){} 
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close(); FLASH.open({type:'success',title:'Enregistré',messages:['Assignation enregistrée.']});
          btnNew.click(); applyFilter();
        })
        .catch(function(err){ close(); FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']}); })
        .finally(function(){ btnSave.disabled=false; btnSave.textContent='Enregistrer'; });
    }
  });
});

// ===== Delete
function confirmDelete(users_id,outils_id){
  FLASH.open({
    type:'error', title:'Supprimer', messages:['Retirer cet outil de cet utilisateur ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      var fd=new FormData(); fd.append('action','delete'); fd.append('users_id',users_id); fd.append('outils_id',outils_id);
      fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
        .then(function(r){return r.json()})
        .then(function(d){ if(d.status!=='success') throw new Error(d.message||'Suppression impossible'); close(); FLASH.open({type:'success',title:'Supprimé',messages:['Assignation retirée.']}); applyFilter(); })
        .catch(function(e){ close(); FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Échec de la suppression.']}); });
    }
  });
}

// init
loadList('');
</script>
</body>
</html>
