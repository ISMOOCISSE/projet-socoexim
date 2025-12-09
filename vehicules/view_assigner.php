<?php
// vehicules/view_assigner.php
// Liste (gauche) + Formulaire d’assignation (droite)

include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

/* ===== Sélecteurs init ===== */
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

/* Véhicules NON assignés */
$VEHICS = [];
$sqlV = "SELECT v.id, v.nom, v.matricule, v.renouveler_assurance, v.create_at, v.categori_id
         FROM vehicule v
         WHERE (v.users_id IS NULL OR v.users_id=0)
         ORDER BY v.nom ASC";
if ($st = mysqli_prepare($link, $sqlV)) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $VEHICS[] = $row;
  mysqli_stmt_close($st);
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Véhicules — Assigner à un utilisateur</title>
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
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px} /* LISTE à gauche, FORM à droite */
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

/* liste (gauche) */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);color:inherit;text-decoration:none;cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0} /* <<< bordure noire sur la ligne sélectionnée */
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.meta{color:var(--muted)}

/* avatar user */
.avatar{width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f1f5f9;flex:0 0 auto}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}

/* panneau d'infos véhicule (lecture seule) */
.vehinfo{border:1px dashed var(--b);border-radius:12px;padding:10px;margin-top:2px;background:#fafafa}
.vehhead{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.vehhead img{width:18px;height:18px;opacity:.85}
.vgrid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
@media (max-width:740px){.vgrid{grid-template-columns:1fr}}

/* “Afficher plus” */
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
  <div>
    <h2><b>Assigner un véhicule</b></h2>
    <div class="sub">Attribuer un véhicule disponible à un utilisateur. Vous pouvez aussi retirer une assignation.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (utilisateur, email, véhicule, matricule…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

 <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
   <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../vehicules/view_vehicule.php'">Dossier des vehicules
        <?php if (!empty($NOTIF['vehicules']['assurance_renouveler'])): ?>
                <span class="badge-notif-soft"><?= $NOTIF['vehicules']['assurance_renouveler']; ?></span>
         <?php endif; ?>
        </button></li>
        <li><button class="chip" onclick="window.location.href='../vehicules/view_categorievehicule.php'">Categorie de vehicules</button></li>
        <li><button class="chip" onclick="window.location.href='../vehicules/view_assigner.php'">Attribuer un vehicules</button></li>
      </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
  </div>

  <div class="grid2">
    <!-- LISTE (assignations en cours) -->
    <section class="panel scroll">
      <header>
        <strong>Assignations actuelles</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucune assignation.</div>
        <!-- <<< Signet “Afficher plus” -->
        <div class="moreline"><button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button></div>
      </div>
    </section>

    <!-- FORMULAIRE (assigner) -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong>Nouvelle assignation</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="formAssign" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" id="btnSave" type="submit">Assigner</button>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Utilisateur</label>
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
            <label class="meta" style="display:block;margin-bottom:6px">Véhicule</label>
            <select class="input" name="vehicule_id" id="vehicule_id" required>
              <option value="">— Sélectionner —</option>
              <?php foreach($VEHICS as $v): ?>
                <option value="<?= (int)$v['id'] ?>">
                  <?= htmlspecialchars($v['nom'].($v['matricule']?' — '.$v['matricule']:'').($v['renouveler_assurance']?' (assur. : '.substr($v['renouveler_assurance'],0,10).')':'')) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <!-- Infos véhicule (lecture seule) -->
            <div id="vehInfo" class="vehinfo" style="display:none">
              <div class="vehhead">
                <img src="../img/icon_vehicule.png" alt="">
                <div><b id="viNom">—</b></div>
              </div>
              <div class="vgrid">
                <div>
                  <div class="meta">Catégorie</div>
                  <div id="viCat">—</div>
                </div>
                <div>
                  <div class="meta">Matricule</div>
                  <div id="viMat">—</div>
                </div>
                <div>
                  <div class="meta">Assurance (renouvel.)</div>
                  <div id="viAss">—</div>
                </div>
                <div>
                  <div class="meta">Créé le</div>
                  <div id="viCreate">—</div>
                </div>
              </div>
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
function normalizePhoto(p){ if(!p) return '../img/user.png'; if(/^https?:\/\//i.test(p)) return p; if(p[0]==='/') return '..'+p; return (p.includes('photo/'))?'../'+p:'../photo/'+p; }
function esc(s){return (s||'').toString().replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}

// ===== DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnFilter=document.getElementById('btnFilter'), btnMore=document.getElementById('btnMore');
var form=document.getElementById('formAssign'), btn=document.getElementById('btnSave');
var usersSel=document.getElementById('users_id'), vehicSel=document.getElementById('vehicule_id');

var FREE_ROWS=[]; // cache véhicules libres

// ===== Pagination locale (50 par défaut, +10)
const BASE_LIMIT=50, STEP=10;
var currentVisible=BASE_LIMIT;

// ===== Sélection visuelle dans la liste
function setActive(rowEl){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== LIST
let ROWS=[];
function render(items){
  ROWS = items||[];
  totalTxt.textContent='Total : '+ROWS.length;
  listEl.innerHTML='';
  if(!ROWS.length){ emptyEl.style.display='block'; btnMore.disabled=true; return; }
  emptyEl.style.display='none';

  // Si pas de filtre, on pagine côté client
  var filtered = (qEl.value.trim().length>0) ? ROWS : ROWS.slice(0, currentVisible);

  for(const r of filtered){
    const row=document.createElement('div'); row.className='item';
    const av=document.createElement('div'); av.className='avatar'; av.innerHTML=`<img src="${normalizePhoto(r.photo)}" alt="">`;
    const meta=document.createElement('div'); meta.style.minWidth='0';
    meta.innerHTML =
      `<div class="name">${esc(r.uname||'')}</div>
       <div class="line"><span class="meta">${esc(r.email||'')}</span>${r.contact?' · '+esc(r.contact):''}</div>
       <div class="line"><b>Véhicule :</b> ${esc(r.vehicule||'')}${r.matricule?' — '+esc(r.matricule):''}</div>`;
    const right=document.createElement('div'); right.className='right';
    const del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Retirer';
    del.addEventListener('click',()=>confirmDelete(r.vehicule_id));
    right.appendChild(del);

    row.addEventListener('click',()=>{ setActive(row); usersSel.value = r.users_id; });
    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    listEl.appendChild(row);
  }

  // Etat du bouton “Afficher plus”
  btnMore.disabled = (qEl.value.trim().length>0) || (currentVisible >= ROWS.length);
}
function load(q=''){
  const fd=new FormData(); fd.append('action','list'); fd.append('q',q);
  fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
    .then(r=>r.text()).then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      if(q.trim().length>0) currentVisible = BASE_LIMIT; // reset si filtre
      render(d.rows||[]);
    })
    .catch(err=>{listEl.innerHTML=''; emptyEl.style.display='block'; emptyEl.textContent='Erreur : '+(err.message||'chargement impossible');});
}
btnFilter.addEventListener('click',()=>load(qEl.value.trim()));
btnMore.addEventListener('click',()=>{ currentVisible += STEP; render(ROWS); });
let deb=null; qEl.addEventListener('input',()=>{clearTimeout(deb); deb=setTimeout(()=>load(qEl.value.trim()),200)});

// ===== Refresh des véhicules disponibles + cache pour infos
function refreshVehics(){
  const fd=new FormData(); fd.append('action','free');
  fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Échec refresh');
      FREE_ROWS = d.rows||[];
      const cur = vehicSel.value;
      vehicSel.innerHTML = '<option value="">— Sélectionner —</option>';
      FREE_ROWS.forEach(v=>{
        const opt=document.createElement('option');
        opt.value=v.id;
        opt.textContent = `${v.nom}${v.matricule?' — '+v.matricule:''}${v.renouveler_assurance?' (assur. : '+v.renouveler_assurance.slice(0,10)+')':''}`;
        vehicSel.appendChild(opt);
      });
      if ([...vehicSel.options].some(o=>o.value===cur)) vehicSel.value=cur;
      showVehInfo(vehicSel.value);
    })
    .catch(()=>{ /* silencieux */ });
}

// ===== Affichage lecture seule des infos véhicule
const vehInfo=document.getElementById('vehInfo');
const viNom=document.getElementById('viNom');
const viCat=document.getElementById('viCat');
const viMat=document.getElementById('viMat');
const viAss=document.getElementById('viAss');
const viCreate=document.getElementById('viCreate');

function showVehInfo(id){
  const v = FREE_ROWS.find(x=>String(x.id)===String(id));
  if(!v){ vehInfo.style.display='none'; return; }
  viNom.textContent = v.nom||'—';
  viCat.textContent = (v.categorie_name||'—');
  viMat.textContent = v.matricule||'—';
  viAss.textContent = v.renouveler_assurance ? v.renouveler_assurance.slice(0,10) : '—';
  viCreate.textContent = v.create_at ? v.create_at.slice(0,10) : '—';
  vehInfo.style.display='block';
}
vehicSel.addEventListener('change',()=>showVehInfo(vehicSel.value));

// ===== Submit (assigner)
form.addEventListener('submit',e=>{
  e.preventDefault();
  if(!usersSel.value || !vehicSel.value){
    FLASH.open({type:'error',title:'Champs requis',messages:['Utilisateur et véhicule sont obligatoires.']});
    return;
  }
  btn.disabled=true; btn.textContent='Assignation…';
  const fd=new FormData(form); fd.append('action','create');
  fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Échec');
      FLASH.open({type:'success',title:'OK',messages:['Assignation enregistrée.']});
      form.reset();
      load(qEl.value.trim());
      refreshVehics(); // met à jour la liste et les infos
      showVehInfo('');
    })
    .catch(err=>FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Impossible.']}))
    .finally(()=>{btn.disabled=false; btn.textContent='Assigner';});
});

// ===== Delete (désassigner)
function confirmDelete(vehicule_id){
  FLASH.open({
    type:'error',title:'Supprimer',
    messages:['Retirer ce véhicule de cet utilisateur ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:(close)=>{
      const fd=new FormData(); fd.append('action','delete'); fd.append('vehicule_id',vehicule_id);
      fetch('controllers/traitement_assigner.php',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
          if(d.status!=='success') throw new Error(d.message||'Suppression impossible');
          FLASH.open({type:'success',title:'Info',messages:['Assignation retirée.']});
          load(qEl.value.trim());
          refreshVehics(); // le véhicule redevient libre -> apparaît dans la liste
        })
        .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Suppression impossible.']}))
        .finally(close);
    }
  });
}

// init
load('');
refreshVehics();
</script>
</body>
</html>
