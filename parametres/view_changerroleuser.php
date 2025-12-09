<?php 
// parametres/view_changerroleuser.php
// Changer le rôle d'un utilisateur — Liste à gauche / Formulaire à droite

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

// ===== Récupération des rôles (pour le <select>)
$ROLES = [];
$sql = "SELECT id, name FROM roles ORDER BY name ASC";
if ($st = mysqli_prepare($link, $sql)) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $ROLES[] = $row;
  mysqli_stmt_close($st);
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Paramètre — Changer le rôle d'un utilisateur</title>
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

/* panneaux + layout (identiques Rapports) */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){
  .grid2{
    grid-template-columns:1fr;
  }
}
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

/* liste */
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

/* avatar lettre */
.avat{width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f3f4f6;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-weight:800;color:#111}

/* badges (si besoin plus tard) */
.badge{display:inline-block;font-weight:800;border-radius:999px;padding:6px 12px;border:1px solid transparent}
.badge.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.badge.linked{background:#fff7ed;border-color:#fdba74;color:#92400e}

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
.chip-nav:disabled{ opacity: .3; pointer-events:none }

/* Piste */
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
</style>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Changer le rôle d'un utilisateur</b></h2>
    <div class="sub">Sélectionner un utilisateur et modifier son rôle.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom, prénom, matricule, email…)" autocomplete="off">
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
    <!-- LISTE -->
    <section class="panel scroll">
      <header>
        <strong>Liste des utilisateurs</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun utilisateur.</div>
        <div class="moreline">
          <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- FORM -->
    <section class="panel scroll"> 
      <header style="gap:8px">
        <strong id="formTitle">Modifier le rôle</strong>
        <span class="meta" id="selHint" style="margin-left:auto">Sélectionnez un utilisateur à gauche.</span>
      </header>
      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="update">
          <input type="hidden" id="id" name="id">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew" style="display: none;"></button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>

          <div>
            <label class="meta" for="matricule">Compte matricule</label>
            <input class="input" type="text" id="matricule" readonly>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div>
              <label class="meta" for="nom">Nom</label>
              <input class="input" type="text" id="nom" readonly>
            </div>
            <div>
              <label class="meta" for="prenom">Prénom</label>
              <input class="input" type="text" id="prenom" readonly>
            </div>
          </div>

          <div>
            <label class="meta" for="updated_at">Dernière mise à jour</label>
            <input class="input" type="text" id="updated_at" readonly>
          </div>

          <div>
            <label class="meta" for="role_id">Rôle</label>
            <select class="input" id="role_id" name="role_id" required>
              <option value="">— Sélectionner un rôle —</option>
              <?php foreach($ROLES as $r): ?>
                <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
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
// Slider (identique)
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
    if (e.target.closest('button, a, input, textarea, select')) return;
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

// ===== DOM
var listEl=document.getElementById('list'),
    emptyEl=document.getElementById('empty'),
    qEl=document.getElementById('q'),
    totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');

var form=document.getElementById('f'),
    actionEl=document.getElementById('action'),
    idEl=document.getElementById('id');
var formTitle=document.getElementById('formTitle'),
    selHint=document.getElementById('selHint');
var btnSave=document.getElementById('btnSave'),
    btnNew=document.getElementById('btnNew');

var fMatricule=document.getElementById('matricule');
var fNom=document.getElementById('nom');
var fPrenom=document.getElementById('prenom');
var fUpdated=document.getElementById('updated_at');
var fRole=document.getElementById('role_id');

var csrfToken = document.querySelector('input[name="csrf"]').value;

// ===== Pagination locale
const BASE_LIMIT=10, STEP=10;
var currentVisible=BASE_LIMIT;
var CACHE=[];

// ===== Sélection active
function setActive(rowEl){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Rendu liste
function rowToHTML(r){
  var fullName = ((r.nom||'')+' '+(r.prenom||'')).trim();
  if(!fullName) fullName = r.surnom || r.email || r.matricule || '?';
  var avatarLetter = (fullName || r.matricule || '?').substring(0,1).toUpperCase();

  var matricule = r.matricule || '—';
  var roleName  = r.role_name || ('Rôle #'+(r.role_id||''));
  var updated   = (r.updated_at || '').replace('T',' ').slice(0,16);

  var lineText = matricule + ' • ' + roleName + ' • ' + (updated || '—');

  return `
    <div class="item" data-id="${r.id}">
      <div class="avat">${esc(avatarLetter)}</div>
      <div style="min-width:0">
        <div class="name">${esc(fullName)}</div>
        <div class="line"><span class="meta">${esc(lineText)}</span></div>
      </div>
    </div>`;
}

function render(items){
  CACHE = items||[];
  totalTxt.textContent = 'Total : '+CACHE.length;
  listEl.innerHTML='';
  if(!CACHE.length){
    emptyEl.style.display='block';
    btnMore.disabled=true;
    return;
  }
  emptyEl.style.display='none';

  var subset = qEl.value.trim()? CACHE : CACHE.slice(0, currentVisible);
  listEl.innerHTML = subset.map(rowToHTML).join('');

  listEl.querySelectorAll('.item').forEach(function(row){
    row.addEventListener('click', function(){
      setActive(row);
      loadOne(row.getAttribute('data-id'));
    });
  });

  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible >= CACHE.length);
}
btnMore.addEventListener('click',function(){ currentVisible += STEP; render(CACHE); });

// ===== Chargement liste
function load(q=''){
  const fd=new FormData();
  fd.append('action','list');
  fd.append('q',q);
  fd.append('csrf',csrfToken);

  fetch('controllers/traitement_changerroleuser.php',{method:'POST',body:fd})
    .then(r=>r.text()).then(txt=>{let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      currentVisible = BASE_LIMIT;
      render(d.rows||[]);
      const first = listEl.querySelector('.item'); if(first){ first.click(); }
    })
    .catch(e=>{
      listEl.innerHTML='';
      emptyEl.style.display='block';
      emptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}
document.getElementById('btnFilter').addEventListener('click',()=>load(qEl.value.trim()));
let deb=null; qEl.addEventListener('input',()=>{clearTimeout(deb); deb=setTimeout(()=>load(qEl.value.trim()),200)});

// ===== Form helpers
function resetForm(){
  form.reset();
  actionEl.value='update';
  idEl.value='';

  fMatricule.value='';
  fNom.value='';
  fPrenom.value='';
  fUpdated.value='';
  if(fRole) fRole.value='';

  formTitle.textContent='Modifier le rôle';
  selHint.textContent='Sélectionnez un utilisateur à gauche.';

  setActive(null);
}
btnNew.addEventListener('click',resetForm);

function fillForm(x){
  actionEl.value='update';
  idEl.value = x.id||'';

  fMatricule.value = x.matricule || '';
  fNom.value       = x.nom || '';
  fPrenom.value    = x.prenom || '';
  fUpdated.value   = (x.updated_at || x.created_at || '').replace('T',' ').slice(0,16);

  if(fRole) fRole.value = x.role_id || '';

  var label = (x.matricule||'') + ' • ' + ((x.nom||'')+' '+(x.prenom||'')).trim();
  selHint.textContent = label.trim() ? label : ('ID : '+(x.id||''));
}

function loadOne(id){
  const fd=new FormData();
  fd.append('action','get');
  fd.append('id',id);
  fd.append('csrf',csrfToken);

  fetch('controllers/traitement_changerroleuser.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Introuvable');
      fillForm(d.row);
    })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.']}));
}

// ===== Submit (update rôle)
form.addEventListener('submit',function(e){
  e.preventDefault();

  const idVal = (idEl.value||'').trim();
  const roleSel = fRole;
  const roleId  = (roleSel && roleSel.value) ? roleSel.value.trim() : '';

  if(!idVal){
    FLASH.open({type:'error',title:'Aucun utilisateur',messages:['Sélectionnez d’abord un utilisateur dans la liste de gauche.']});
    return;
  }
  if(!roleId){
    FLASH.open({type:'error',title:'Rôle requis',messages:['Sélectionnez un rôle pour cet utilisateur.']});
    return;
  }

  const matricule = (fMatricule.value||'').trim();
  const nom       = (fNom.value||'').trim();
  const prenom    = (fPrenom.value||'').trim();
  const userLabel = ((matricule?matricule+' — ':'') + nom + (prenom?' '+prenom:'')) || ('#'+idVal);
  const roleLabel = roleSel.options[roleSel.selectedIndex] ? roleSel.options[roleSel.selectedIndex].text : '';

  const recap = `
    <div><b>Confirmer la modification du rôle</b> ?</div>
    <ul>
      <li>Utilisateur : <b>${esc(userLabel)}</b></li>
      <li>Nouveau rôle : <b>${esc(roleLabel)}</b></li>
    </ul>`;

  const payload = new FormData();
  payload.append('action','update');
  payload.append('id',idVal);
  payload.append('role_id',roleId);
  payload.append('csrf',csrfToken);

  FLASH.open({
    type:'success',
    title:'Confirmer',
    html:recap,
    okLabel:'Enregistrer',
    cancelLabel:'Annuler',
    onOk:function(close){
      btnSave.disabled=true;
      btnSave.textContent='Enregistrement…';

      fetch('controllers/traitement_changerroleuser.php',{method:'POST',body:payload})
        .then(r=>r.text())
        .then(txt=>{
          let d; try{d=JSON.parse(txt)}catch(_){d=null}
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close();
          FLASH.open({type:'success',title:'Mis à jour',messages:['Rôle mis à jour pour cet utilisateur.']});
          load(qEl.value.trim());
        })
        .catch(err=>{
          close();
          FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']});
        })
        .finally(()=>{
          btnSave.disabled=false;
          btnSave.textContent='Enregistrer';
        });
    }
  });
});

// init
load('');
</script>

</body>
</html>
