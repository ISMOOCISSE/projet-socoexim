<?php
// prestataires/view_prestatairetache.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }
$SESSION_USER_ID = (int)$_SESSION['user_id'];
?>
<!doctype html>
<html lang="fr"> 
<head>
<meta charset="utf-8">
<title>Socoexim | Tâches des prestataires</title>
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
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}
.scroll .content{max-height:60vh;overflow:auto;padding:8px 6px 10px}
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}
.input,input[type="text"],input[type="email"],input[type="number"],input[type="date"],select,textarea{width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px}
textarea{min-height:110px;resize:vertical}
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
.avatar{width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f3f4f6;flex:0 0 auto}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}

/* Badge statut contrat */
.badge{font-size:11px;padding:2px 6px;border-radius:999px;border:1px solid rgba(0,0,0,.06);display:inline-block}
.badge.attente{background:#fff7ed;color:#b45309;border-color:#f5d2a8}
.badge.valider{background:#ecfdf5;color:#047857;border-color:#b6ead5}
.badge.annuler{background:#fef2f2;color:#b91c1c;border-color:#f7b4b4}

/* Liste tâches : petit badge montant */
.badge-price{font-size:11px;padding:2px 6px;border-radius:999px;border:1px solid rgba(0,0,0,.06);display:inline-block;background:#eff6ff;color:#1d4ed8}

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

<!-- Chips slider -->
<style>
.chip-slider{position:relative;width:100%;font-size:11px;margin:1rem 0}
.chip-nav{position:absolute;top:50%;transform:translateY(-50%);width:34px;height:34px;border:0;border-radius:50%;cursor:pointer;z-index:2;display:flex;align-items:center;justify-content:center;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:0 1px 0 rgba(255,255,255,.9) inset,0 4px 12px rgba(0,0,0,.22),0 1px 2px rgba(0,0,0,.18)}
.chip-nav img{width:16px;height:16px;filter:brightness(0) invert(1)}
.chip-nav--left{left:6px}.chip-nav--right{right:6px}
.chip-track{list-style:none;margin:0;padding:8px 44px;display:flex;gap:8px;flex-wrap:nowrap;overflow-x:auto;overflow-y:hidden;scroll-behavior:smooth;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
.chip-track::-webkit-scrollbar{display:none}.chip-track{scrollbar-width:none}
.chip{display:inline-block;padding:8px 12px;border-radius:999px;border:1px solid rgba(0,0,0,.08);white-space:nowrap;background:linear-gradient(180deg,rgba(255,255,255,.98) 0%,rgba(247,247,247,.98) 55%,#f7f9ff 100%);box-shadow:0 1px 0 rgba(255,255,255,.9) inset,0 10px 20px rgba(0,0,0,.05),0 1px 3px rgba(0,0,0,.12);color:#222;font:inherit;cursor:pointer}
.chip:hover{transform:scale(1.04)}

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
    <h2><b>Tâches des prestataires liées aux contrats</b></h2>
    <div class="sub">Créer, modifier, supprimer les tâches associées à chaque contrat de prestataire.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (prestataire, matricule, contrat…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button> 
  </div>

  <!-- Chips -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent"><img src="../img/icon_arrowleft.png" alt="←"></button>
     <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../prestataires/view_prestatairecontrat.php'">Dossier des contrats des prestataires
           <?php if (!empty($NOTIF['contrat']['par_role']['prestataires'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['prestataires']; ?></span>
      <?php endif; ?>
        </button></li>
        <li><button class="chip" onclick="window.location.href='../prestataires/view_prestataire.php'">Dossier des prestataires</button></li>
        <li><button class="chip" onclick="window.location.href='../prestataires/view_prestatairetache.php'">Dossier des taches de contrat des prestataires
           <?php if (!empty($NOTIF['contrat']['par_role']['prestataires'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['prestataires']; ?></span>
      <?php endif; ?>
        </button></li>
      </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant"><img src="../img/icon_arrowright.png" alt="→"></button>
  </div>

  <!-- LIGNE DU HAUT : contrats + formulaire tâche -->
  <div class="grid2">
    <!-- BLOC 1 : LISTE CONTRATS -->
    <section class="panel scroll">
      <header>
        <strong>Liste des contrats des prestataires</strong>
        <span class="meta" id="totalContractsTxt">—</span>
      </header>
      <div class="content">
        <div id="contractsList" class="list"></div>
        <div id="contractsEmpty" class="meta" style="display:none;margin-top:10px">Aucun contrat.</div>
        <div class="moreline">
          <button id="btnMoreContracts" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- BLOC 2 : FORMULAIRE TACHE -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouvelle tâche</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>

      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create">
          <input type="hidden" id="id" name="id">
          <input type="hidden" id="prestataires_contrat_id" name="prestataires_contrat_id" value="">
          <input type="hidden" id="users_id" name="users_id" value="<?= (int)$SESSION_USER_ID ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px;flex-wrap:wrap">
            <button class="btn" type="button" id="btnNew">Nouvelle tâche</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Contrat sélectionné</label>
            <input class="input" type="text" id="contrat_label" readonly placeholder="Sélectionnez un contrat dans la liste de gauche">
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Désignation</label>
            <input class="input" type="text" id="designation" name="designation" required placeholder="Désignation de la tâche">
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" id="description" name="description" placeholder="Notes / détails de la tâche"></textarea>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Montant (FCFA)</label>
            <input class="input" type="number" id="montant" name="montant" min="0" step="1" placeholder="Ex : 150000">
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Enregistrée par</label>
            <input class="input" type="text" id="created_by" readonly placeholder="—">
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
            <input class="input" type="text" id="update_at" readonly placeholder="—">
          </div>

        </form>
      </div>
    </section>
  </div>

  <!-- BLOC 3 : LISTE DES TACHES DU CONTRAT SELECTIONNE -->
  <section class="panel scroll" style="margin-top:12px">
    <header>
      <strong>Liste des tâches du contrat sélectionné</strong>
      <span class="meta" id="tasksContractLabel" style="margin-left:8px"></span>
      <span class="meta" id="totalTasksTxt" style="margin-left:auto">—</span>
    </header>
    <div class="content">
      <div id="tasksList" class="list"></div>
      <div id="tasksEmpty" class="meta" style="display:block;margin-top:10px">Sélectionnez un contrat pour voir ses tâches.</div>
      <div class="moreline">
        <button id="btnMoreTasks" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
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
// chips nav (identique)
(function(){
  const s=document.getElementById('chipSlider'),t=s.querySelector('.chip-track'),
        l=s.querySelector('.chip-nav--left'),r=s.querySelector('.chip-nav--right');
  const a=()=>Math.max(160,Math.floor(t.clientWidth*0.8));
  function u(){const m=t.scrollWidth-t.clientWidth,x=t.scrollLeft;l.disabled=x<=1;r.disabled=x>=(m-1)}
  l.addEventListener('click',()=>t.scrollBy({left:-a(),behavior:'smooth'}));
  r.addEventListener('click',()=>t.scrollBy({left:a(),behavior:'smooth'}));
  t.addEventListener('scroll',u);window.addEventListener('resize',u);
  let d=false,g=false,X=0,L=0,p=0;
  t.addEventListener('pointerdown',e=>{if(e.target.closest('button,a,input,textarea,select'))return;
    d=true;g=false;p=e.pointerId;X=e.clientX;L=t.scrollLeft});
  t.addEventListener('pointermove',e=>{if(!d)return;const x=e.clientX-X;
    if(!g&&Math.abs(x)>6){g=true;try{t.setPointerCapture(p)}catch{}}
    if(g){t.scrollLeft=L-x;e.preventDefault()}});
  function E(e){if(!d)return;
    if(g){const w=e=>{e.stopPropagation();e.preventDefault()};
      t.addEventListener('click',w,{capture:true,once:true})}
    d=false;g=false;try{t.releasePointerCapture(p)}catch{}}
  t.addEventListener('pointerup',E);t.addEventListener('pointercancel',E);
  t.addEventListener('wheel',e=>{if(Math.abs(e.deltaY)>Math.abs(e.deltaX)){
    t.scrollLeft+=e.deltaY;e.preventDefault()}},{passive:false});
  s.addEventListener('keydown',e=>{if(e.key==='ArrowRight')r.click();if(e.key==='ArrowLeft')l.click()});
  u();
})();
</script>

<script>
// ===== FLASH
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),
c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),
ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),
cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};
let cb=null;function open({type='success',title='Information',messages=[],html='',
okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?
'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';
if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}
else{c.innerHTML='<ul>'+messages.map(m=>'<li>'+m+'</li>').join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}
ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;
o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}
function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}
ok.addEventListener('click',function(){if(cb){const f=cb;cb=null;f(close)}else close()});
ca.addEventListener('click',close);cl.addEventListener('click',close);
o.addEventListener('click',e=>{if(e.target===o)close()});
document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
return{open,close}})();

// ===== helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function normalizePhoto(p){
  p=(p||'').toString().trim();
  if(!p)return'../img/user.png';
  if(/^https?:\/\//i.test(p))return p;
  p=p.replace(/^\/+/,'');
  if(/^prestataires_photo\//i.test(p))return'../'+p;
  if(/^[a-z0-9_.-]+\.(?:jpe?g|png|gif|webp)$/i.test(p))return'../prestataires_photo/'+p;
  return'../'+p;
}
function badgeHtml(st){
  st=(st||'attente').toLowerCase();
  return '<span class="badge '+st+'">'+esc(st)+'</span>';
}
function formatMoney(v){
  if(v==null || v==='') return '—';
  v = parseInt(v,10);
  if(!Number.isFinite(v)) return '—';
  return v.toLocaleString('fr-FR')+' FCFA';
}

// ===== DOM : contrats
var contractsListEl=document.getElementById('contractsList'),
    contractsEmptyEl=document.getElementById('contractsEmpty'),
    totalContractsTxt=document.getElementById('totalContractsTxt'),
    btnMoreContracts=document.getElementById('btnMoreContracts');

// search (contrats)
var qEl=document.getElementById('q'),
    btnFilter=document.getElementById('btnFilter');

// ===== DOM : formulaire tâche
var form=document.getElementById('f'),
    actionEl=document.getElementById('action'),
    idEl=document.getElementById('id'),
    contratIdEl=document.getElementById('prestataires_contrat_id'),
    usersIdEl=document.getElementById('users_id'),
    formTitle=document.getElementById('formTitle'),
    selHint=document.getElementById('selHint'),
    btnSave=document.getElementById('btnSave'),
    btnNew=document.getElementById('btnNew'),
    contratLabelInput=document.getElementById('contrat_label'),
    createdByEl=document.getElementById('created_by'),
    updateAtEl=document.getElementById('update_at');

// champs tâches
var designationEl=document.getElementById('designation'),
    descriptionEl=document.getElementById('description'),
    montantEl=document.getElementById('montant');

// ===== DOM : liste tâches
var tasksListEl=document.getElementById('tasksList'),
    tasksEmptyEl=document.getElementById('tasksEmpty'),
    totalTasksTxt=document.getElementById('totalTasksTxt'),
    btnMoreTasks=document.getElementById('btnMoreTasks'),
    tasksContractLabelEl=document.getElementById('tasksContractLabel');

// ===== Pagination
const BASE_LIMIT=30, STEP=10;
var contractsVisible=BASE_LIMIT, contractsCache=[];
var tasksVisible=BASE_LIMIT, tasksCache=[];

// ===== Sélection contrat courant
var currentContractId=null;
var currentContractLabel='';

// ===== Sélection visuelle (contrats)
function setActiveContract(rowEl){
  var act=contractsListEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== Rendu LISTE CONTRATS
function renderContracts(items){
  contractsCache = items||[];
  totalContractsTxt.textContent='Total : '+contractsCache.length;
  contractsListEl.innerHTML='';
  if(!contractsCache.length){
    contractsEmptyEl.style.display='block'; btnMoreContracts.disabled=true;
    // si plus de contrat => reset tâches
    tasksListEl.innerHTML=''; tasksEmptyEl.style.display='block';
    tasksEmptyEl.textContent='Aucun contrat.';
    totalTasksTxt.textContent='—';
    tasksContractLabelEl.textContent='';
    currentContractId=null; currentContractLabel=''; contratIdEl.value=''; contratLabelInput.value='';
    return;
  }
  contractsEmptyEl.style.display='none';

  var filtered = qEl.value.trim()? contractsCache : contractsCache.slice(0, contractsVisible);

  for(var i=0;i<filtered.length;i++){
    var r=filtered[i];

    var row=document.createElement('div'); row.className='item'; row.dataset.id=r.id;

    var av=document.createElement('div'); av.className='avatar';
    av.innerHTML='<img src="'+normalizePhoto(r.photo)+'" alt="" onerror="this.onerror=null;this.src=\'../img/user.png\';">';
    
    var meta=document.createElement('div'); meta.style.minWidth='0';
    meta.innerHTML =
      '<div class="name">'+esc(r.prestataire||('Prestataire #'+r.prestataires_id))+' · '+esc(r.matricule_contrat||'')+'</div>'
    + '<div class="line">'+esc(r.nom_du_contrat||'—')+'</div>'
    + '<div class="line">'+badgeHtml(r.statut)+'</div>';

    var right=document.createElement('div'); right.className='right';
    var eye=document.createElement('img'); eye.src='../img/eye.png'; eye.className='ico'; eye.title='Voir les tâches de ce contrat';
    (function(rowData,rowEl){
      eye.addEventListener('click',function(ev){
        ev.stopPropagation();
        selectContract(rowData,rowEl);
      });
    })(r,row);
    right.appendChild(eye);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){
        selectContract(rowData,rowEl);
      });
    })(r,row);

    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    contractsListEl.appendChild(row);
  }

  btnMoreContracts.disabled = (qEl.value.trim()!=='') || (contractsVisible >= contractsCache.length);
}
btnMoreContracts.addEventListener('click',function(){ contractsVisible += STEP; renderContracts(contractsCache); });

// ===== Chargement LISTE CONTRATS
function loadContracts(q){
  const fd=new FormData(); fd.append('action','list'); fd.append('q',q||'');
  fetch('controllers/traitement_prestatairecontrat.php',{method:'POST',body:fd})
    .then(r=>r.text()).then(txt=>{let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      contractsVisible = BASE_LIMIT;
      renderContracts(d.rows||[]);
      const first = contractsListEl.querySelector('.item');
      if(first){
        // récupérer son rowData
        var id = parseInt(first.dataset.id,10);
        var rowData = (contractsCache||[]).find(r=>r.id===id);
        if(rowData) selectContract(rowData,first);
      }
    })
    .catch(e=>{
      contractsListEl.innerHTML='';
      contractsEmptyEl.style.display='block';
      contractsEmptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
    });
}
btnFilter.addEventListener('click',()=>loadContracts(qEl.value.trim()));
let deb=null;
qEl.addEventListener('input',()=>{clearTimeout(deb); deb=setTimeout(()=>loadContracts(qEl.value.trim()),200)});

// ===== Sélection d'un contrat
function selectContract(rowData,rowEl){
  currentContractId = rowData.id;
  currentContractLabel = (rowData.prestataire||('Prestataire #'+rowData.prestataires_id))+' · '+(rowData.matricule_contrat||'');
  setActiveContract(rowEl);
  contratIdEl.value = currentContractId || '';
  contratLabelInput.value = currentContractLabel || '';
  tasksContractLabelEl.textContent = currentContractLabel ? 'Contrat : '+currentContractLabel : '';
  formTitle.textContent='Nouvelle tâche';
  selHint.textContent = currentContractLabel || '';
  // reset formulaire pour ce contrat
  resetTaskForm(false); // false = ne pas toucher au contrat sélectionné
  // charger les tâches de ce contrat
  loadTasksForContract(currentContractId);
}

// ===== LISTE TACHES
function setActiveTask(rowEl){
  var act=tasksListEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

function renderTasks(items){
  tasksCache = items||[];
  totalTasksTxt.textContent='Total : '+tasksCache.length;
  tasksListEl.innerHTML='';
  if(!tasksCache.length){
    tasksEmptyEl.style.display='block';
    tasksEmptyEl.textContent = currentContractId? 'Aucune tâche pour ce contrat.' : 'Sélectionnez un contrat pour voir ses tâches.';
    btnMoreTasks.disabled=true;
    return;
  }
  tasksEmptyEl.style.display='none';

  var subset = tasksCache.slice(0, tasksVisible);

  for(var i=0;i<subset.length;i++){
    var r=subset[i];
    var row=document.createElement('div'); row.className='item'; row.dataset.id=r.id;

    var meta=document.createElement('div'); meta.style.minWidth='0';
    meta.innerHTML =
      '<div class="name">'+esc(r.designation||('Tâche #'+r.id))+'</div>'
    + '<div class="line">'+esc(r.description||'')+'</div>'
    + '<div class="line"><span class="badge-price">'+esc(formatMoney(r.montant))+'</span></div>';

    var right=document.createElement('div'); right.className='right';
    if(r.created_by){
      var who=document.createElement('span'); who.className='meta';
      who.textContent = r.created_by;
      right.appendChild(who);
    }
    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Supprimer la tâche';
    (function(rowData){
      del.addEventListener('click',function(ev){
        ev.stopPropagation();
        confirmDeleteTask(rowData.id, rowData.designation||('#'+rowData.id));
      });
    })(r);
    right.appendChild(del);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){
        setActiveTask(rowEl);
        fillTaskForm(rowData);
      });
    })(r,row);

    row.appendChild(meta); row.appendChild(right);
    tasksListEl.appendChild(row);
  }
  btnMoreTasks.disabled = (tasksVisible >= tasksCache.length);
}
btnMoreTasks.addEventListener('click',function(){ tasksVisible += STEP; renderTasks(tasksCache); });

// ===== Chargement des tâches pour un contrat
function loadTasksForContract(contratId){
  if(!contratId){
    tasksListEl.innerHTML='';
    tasksEmptyEl.style.display='block';
    tasksEmptyEl.textContent='Sélectionnez un contrat pour voir ses tâches.';
    totalTasksTxt.textContent='—';
    return;
  }
  const fd=new FormData();
  fd.append('action','list');
  fd.append('prestataires_contrat_id', contratId);
  fetch('controllers/traitement_prestatairetache.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      tasksVisible = BASE_LIMIT;
      renderTasks(d.rows||[]);
    })
    .catch(e=>{
      tasksListEl.innerHTML='';
      tasksEmptyEl.style.display='block';
      tasksEmptyEl.textContent='Erreur : '+(e.message||'chargement impossible');
      totalTasksTxt.textContent='—';
    });
}

// ===== Form helpers (tâches)
function resetTaskForm(clearContrat=true){
  actionEl.value='create';
  idEl.value='';
  designationEl.value='';
  descriptionEl.value='';
  montantEl.value='';
  createdByEl.value='';
  updateAtEl.value='';
  usersIdEl.value = '<?= (int)$SESSION_USER_ID ?>';

  if(clearContrat){
    currentContractId=null;
    currentContractLabel='';
    contratIdEl.value='';
    contratLabelInput.value='';
    selHint.textContent='';
    tasksContractLabelEl.textContent='';
  } else {
    contratIdEl.value = currentContractId || '';
    contratLabelInput.value = currentContractLabel || '';
    selHint.textContent = currentContractLabel || '';
  }

  formTitle.textContent='Nouvelle tâche';
  // désélectionner tâche active
  var act=tasksListEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
}
btnNew.addEventListener('click',()=>resetTaskForm(false));

function fillTaskForm(x){
  actionEl.value='update';
  idEl.value = x.id || '';
  contratIdEl.value = x.prestataires_contrat_id || currentContractId || '';
  if(!currentContractId) currentContractId = x.prestataires_contrat_id || null;

  designationEl.value = x.designation || '';
  descriptionEl.value = x.description || '';
  montantEl.value = x.montant || '';
  usersIdEl.value = x.users_id || usersIdEl.value;
  createdByEl.value = x.created_by || '';
  updateAtEl.value = x.update_at || '';

  contratLabelInput.value = currentContractLabel || contratLabelInput.value;
  formTitle.textContent='Modifier la tâche';
}

// ===== Submit (create/update)
form.addEventListener('submit',function(e){
  e.preventDefault();
  if(!contratIdEl.value || !currentContractId){
    FLASH.open({type:'error',title:'Champs requis',messages:['Sélectionnez d’abord un contrat dans la liste de gauche.']});
    return;
  }
  const designation = (designationEl.value||'').trim();
  if(!designation){
    FLASH.open({type:'error',title:'Champs requis',messages:['La désignation de la tâche est requise.']});
    return;
  }
  const isUpdate = (actionEl.value==='update' && idEl.value);

  btnSave.disabled=true;
  btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';

  const fd=new FormData(form);
  fetch('controllers/traitement_prestatairetache.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d; try{d=JSON.parse(txt);}catch(_){d=null;}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
      FLASH.open({
        type:'success',
        title: isUpdate ? 'Mis à jour' : 'Enregistré',
        messages:[isUpdate?'Tâche mise à jour.':'Tâche enregistrée.']
      });
      resetTaskForm(false);
      loadTasksForContract(currentContractId);
    })
    .catch(err=>{
      FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']});
    })
    .finally(()=>{
      btnSave.disabled=false;
      btnSave.textContent='Enregistrer';
    });
});

// ===== Delete tâche
function confirmDeleteTask(id,label){
  FLASH.open({
    type:'error', title:'Supprimer',
    messages:['Supprimer la tâche « '+(label||('#'+id))+' » ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('controllers/traitement_prestatairetache.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{ let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close();
          FLASH.open({type:'success',title:'Supprimé',messages:['Tâche supprimée.']});
          resetTaskForm(false);
          loadTasksForContract(currentContractId);
        })
        .catch(e=>{ close(); FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Échec de la suppression.']}); });
    }
  });
}

// init : on charge les contrats, puis le premier contrat auto
loadContracts('');
</script>
</body>
</html>
