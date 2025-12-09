<?php 
// gestionnairedestocks/view_gestionnairedestockcni.php
include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }
$SESSION_USER_ID = (int)$_SESSION['user_id'];

/* ===== gestionnairedestocks pour le <select> ===== */
$gestionnairedestockS = [];
if ($st = mysqli_prepare($link, "SELECT id, name FROM gestionnairedestocks ORDER BY name ASC")) {
  mysqli_stmt_execute($st);
  $r = mysqli_stmt_get_result($st);
  while ($r && ($row = mysqli_fetch_assoc($r))) $gestionnairedestockS[] = $row;
  mysqli_stmt_close($st);
}
?>
<!doctype html>   
<html lang="fr"> 
<head>
<meta charset="utf-8">
<title>Socoexim | Document CNI gestionnairedestocks</title>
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
.input,input[type="text"],input[type="email"],input[type="number"],input[type="date"],input[type="datetime-local"],select,textarea{width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px}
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

.uploader{display:flex;align-items:center;gap:14px}
.drop{flex:1;border:1px dashed #cbd5e1;border-radius:12px;padding:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#fafafa}
.drop small{color:#6b7280}
.drop input{display:none}
.moreline{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:8px}
.moreline button{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;cursor:pointer}
.moreline img{width:12px;height:12px;opacity:.8}
.moreline span{font-size:9px;color:#6b7280}
.moreline button[disabled]{opacity:.5;cursor:not-allowed}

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
</style>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Gestionnaire de stock document PDF CNI</b></h2>
    <div class="sub">Créer, modifier, supprimer, consulter les pièces.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (gestionnairedestock, matricule CNI, description…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <!-- Chips --> 
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent"><img src="../img/icon_arrowleft.png" alt="←"></button>
   <ul class="chip-track">
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestock.php'">Dossier des gestionnaire de stock</button></li>
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestockcni.php'">Dossier des documents Pdf CNI des gestionnaire de stock</button></li>
        <li><button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestockcmu.php'">Dossier des documents Pdf CMU des gestionnaire de stock</button></li>
      </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant"><img src="../img/icon_arrowright.png" alt="→"></button>
  </div>

  <div class="grid2">
    <!-- LISTE -->
    <section class="panel scroll">
      <header>
        <strong>Liste des CNI</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucune CNI.</div>
        <div class="moreline"><button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button></div>
      </div>
    </section>

    <!-- FORM -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouvelle CNI</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>

      <div class="content">
        <form id="f" autocomplete="off" enctype="multipart/form-data" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create">
          <input type="hidden" id="id" name="id">
          <input type="hidden" id="users_id" name="users_id" value="<?= (int)$SESSION_USER_ID ?>">

               <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px;flex-wrap:wrap">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnOpen">Voir sa CNI</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>
          
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">gestionnairedestock</label>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="avatar" style="width:32px;height:32px"><img id="supplierAvatar" src="../img/user.png" alt=""></div>
              <select class="input" id="gestionnairedestocks_id" name="gestionnairedestocks_id" required>
                <option value="">— Sélectionner —</option>
                <?php foreach($gestionnairedestockS as $p): ?>
                  <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
  <div>
    <label class="meta" style="display:block;margin-bottom:6px">Matricule CNI</label>
    <input class="input" type="text" id="matricule_cni" name="matricule_cni"
           placeholder="Saisir le matricule figurant sur la CNI" required>
  </div>
  <div>
    <label class="meta" style="display:block;margin-bottom:6px">Date d’expiration</label>
    <input class="input" type="datetime-local" id="date_expiration_cni" name="date_expiration_cni">
  </div>
</div>


          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" id="description" name="description" placeholder="Notes / précisions"></textarea>
          </div>

          <!-- Enregistré par -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Cette CNI a été enregistrée par</label>
            <input class="input" type="text" id="created_by" readonly placeholder="—">
          </div>

          <!-- Dernière mise à jour -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
            <input class="input" type="text" id="update_at" readonly placeholder="—">
          </div>

          <!-- Uploader (1 fichier) -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Pièce jointe — PDF, DOCX, XLSX, JPG, PNG… (max 20 Mo)</label>
            <div class="uploader">
              <label class="drop" style="width:100%">
                <div>
                  <div><b>Glissez-déposez</b> ici, ou cliquez pour sélectionner.</div>
                  <small>1 fichier • 20 Mo max</small>
                </div>
                <button type="button" class="btn" id="btnPick">Choisir</button>
                <input type="file" id="files" name="files[]" 
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp,.ppt,.pptx,.odt,.ods,.txt">
              </label>
            </div>
            <div id="filesList" class="meta" style="margin-top:6px"></div>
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
// chips nav (identique)
(function(){const s=document.getElementById('chipSlider'),t=s.querySelector('.chip-track'),l=s.querySelector('.chip-nav--left'),r=s.querySelector('.chip-nav--right');const a=()=>Math.max(160,Math.floor(t.clientWidth*0.8));function u(){const m=t.scrollWidth-t.clientWidth,x=t.scrollLeft;l.disabled=x<=1;r.disabled=x>=(m-1)}l.addEventListener('click',()=>t.scrollBy({left:-a(),behavior:'smooth'}));r.addEventListener('click',()=>t.scrollBy({left:a(),behavior:'smooth'}));t.addEventListener('scroll',u);window.addEventListener('resize',u);let d=false,g=false,X=0,L=0,p=0;t.addEventListener('pointerdown',e=>{if(e.target.closest('button,a,input,textarea,select'))return;d=true;g=false;p=e.pointerId;X=e.clientX;L=t.scrollLeft});t.addEventListener('pointermove',e=>{if(!d)return;const x=e.clientX-X;if(!g&&Math.abs(x)>6){g=true;try{t.setPointerCapture(p)}catch{}}if(g){t.scrollLeft=L-x;e.preventDefault()}});function E(){if(!d)return;if(g){const w=e=>{e.stopPropagation();e.preventDefault()};t.addEventListener('click',w,{capture:true,once:true})}d=false;g=false;try{t.releasePointerCapture(p)}catch{}}t.addEventListener('pointerup',E);t.addEventListener('pointercancel',E);t.addEventListener('wheel',e=>{if(Math.abs(e.deltaY)>Math.abs(e.deltaX)){t.scrollLeft+=e.deltaY;e.preventDefault()}},{passive:false});s.addEventListener('keydown',e=>{if(e.key==='ArrowRight')r.click();if(e.key==='ArrowLeft')l.click()});u()})();
</script>

<script>
// FLASH (identique)
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(m=>'<li>'+m+'</li>').join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok.addEventListener('click',function(){if(cb){const f=cb;cb=null;f(close)}else close()});ca.addEventListener('click',close);cl.addEventListener('click',close);o.addEventListener('click',e=>{if(e.target===o)close()});document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});return{open,close}})();

// helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function normalizePhoto(p){p=(p||'').toString().trim();if(!p)return'../img/user.png';if(/^https?:\/\//i.test(p))return p;p=p.replace(/^\/+/,'');if(/^gestionnairedestocks_photo\//i.test(p))return'../'+p;if(/^[a-z0-9_.-]+\.(?:jpe?g|png|gif|webp)$/i.test(p))return'../gestionnairedestocks_photo/'+p;return'../'+p;}
function normalizePath(p){ if(!p) return ''; if(/^https?:\/\//i.test(p)) return p; p=p.replace(/^\/+/,''); return '../'+p; }

// DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');
var form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
var formTitle=document.getElementById('formTitle'), selHint=document.getElementById('selHint');
var btnSave=document.getElementById('btnSave'), btnNew=document.getElementById('btnNew'), btnOpen=document.getElementById('btnOpen');
var filesInput=document.getElementById('files'), filesList=document.getElementById('filesList');

// files preview (1 fichier max)
function refreshFilesList(files){
  if(!files || files.length===0){ filesList.textContent=''; return; }
  const f = files[0];
  filesList.innerHTML = '• '+esc(f.name)+' ('+Math.ceil(f.size/1024)+' Ko)';
}
document.getElementById('btnPick').addEventListener('click',()=>filesInput.click());
filesInput.addEventListener('change',()=>{
  if(filesInput.files.length>1){ FLASH.open({type:'error',title:'Trop de fichiers',messages:['Maximum 1 fichier.']}); filesInput.value=''; filesList.textContent=''; return; }
  const tooBig=[...filesInput.files].some(f=>f.size>20*1024*1024);
  if(tooBig){ FLASH.open({type:'error',title:'Fichier volumineux',messages:['20 Mo maximum par fichier.']}); filesInput.value=''; filesList.textContent=''; return; }
  refreshFilesList(filesInput.files);
});

// pagination
const BASE_LIMIT=30, STEP=10;
var currentVisible=BASE_LIMIT;
var CACHE=[];

// sélection
function setActive(rowEl){
  var act=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// rendu liste (sans badge)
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
    av.innerHTML='<img src="'+normalizePhoto(r.photo)+'" alt="" onerror="this.onerror=null;this.src=\'../img/user.png\';">';

    var meta=document.createElement('div'); meta.style.minWidth='0';
    var exp = r.date_expiration_cni ? (' · Exp: '+esc(r.date_expiration_cni)) : '';
    meta.innerHTML =
      '<div class="name">'+esc(r.gestionnairedestock||('gestionnairedestock #'+r.gestionnairedestocks_id))+' · '+esc(r.matricule_cni||'')+exp+'</div>'
    + '<div class="line">'+esc(r.description||'—')+'</div>';

    var right=document.createElement('div'); right.className='right';
    var open=document.createElement('img'); open.src='../img/eye.png'; open.className='ico'; open.title='Voir la CNI';
    (function(rowData){
      open.addEventListener('click',function(ev){
        ev.stopPropagation();
        if(!rowData.files || !rowData.files.length){ FLASH.open({type:'error',title:'Aucun fichier',messages:['Aucune pièce jointe.']}); return; }
        window.open(normalizePath(rowData.files[0]),'_blank');
      });
    })(r);
    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Supprimer';
    (function(rowData){
      del.addEventListener('click',function(ev){ ev.stopPropagation(); confirmDelete(rowData.id, rowData.matricule_cni||('#'+rowData.id)); });
    })(r);
    right.appendChild(open); right.appendChild(del);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){ setActive(rowEl); loadOne(rowData.id); });
    })(r,row);

    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    listEl.appendChild(row);
  }
  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible >= CACHE.length);
}
btnMore.addEventListener('click',function(){ currentVisible += STEP; render(CACHE); });

// load liste
function load(q=''){
  const fd=new FormData(); fd.append('action','list'); fd.append('q',q);
  fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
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

// avatar gestionnairedestock dans le form
function updateSupplierAvatar(fid){
  const imgEl = document.getElementById('supplierAvatar');
  if (!fid) {
    imgEl.src = '../img/user.png';
    return;
  }

  const fd = new FormData();
  fd.append('action', 'get');   // on reste sur la même action
  fd.append('id', fid);         // id du gestionnairedestock
  fd.append('for_avatar', '1'); // <== flag pour dire au PHP qu'on veut juste l'avatar

  fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
    .then(r => r.json())
    .then(d => {
      if (d.status === 'success' && d.row) {
        imgEl.src = normalizePhoto(d.row.photo || '');
      } else {
        imgEl.src = '../img/user.png';
      }
    })
    .catch(() => {
      imgEl.src = '../img/user.png';
    });
}

document.getElementById('gestionnairedestocks_id').addEventListener('change',e=>updateSupplierAvatar(e.target.value));

// form helpers
function resetForm(){
  form.reset();
  actionEl.value='create'; idEl.value='';
  document.getElementById('users_id').value = '<?= (int)$SESSION_USER_ID ?>';
  document.getElementById('created_by').value='';
  document.getElementById('update_at').value='';
  document.getElementById('matricule_cni').value = ''; // saisie manuelle
  filesInput.value=''; filesList.textContent='';
  formTitle.textContent='Nouvelle CNI'; selHint.textContent='';
  document.getElementById('supplierAvatar').src='../img/user.png';
}

document.getElementById('btnNew').addEventListener('click',resetForm);

function fillForm(x){
  actionEl.value='update'; idEl.value = x.id||'';
  document.getElementById('gestionnairedestocks_id').value = x.gestionnairedestocks_id||'';
  updateSupplierAvatar(x.gestionnairedestocks_id||'');
  document.getElementById('matricule_cni').value = x.matricule_cni||'';
  document.getElementById('date_expiration_cni').value = (x.date_expiration_cni_local||'');
  document.getElementById('description').value = x.description||'';
  document.getElementById('users_id').value = x.users_id||'';
  document.getElementById('created_by').value   = x.auteur || '';
  document.getElementById('update_at').value    = x.update_at || '';
  filesInput.value='';
  filesList.innerHTML = (x.files||[]).map(f=>'• '+esc(f)).join('<br>');
  formTitle.textContent='Modifier la CNI';
  selHint.textContent = (x.gestionnairedestock||'—')+' · '+(x.matricule_cni||'');
}
function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{ if(d.status!=='success') throw new Error(d.message||'Introuvable'); fillForm(d.row); })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.'] }));
}

// open
btnOpen.addEventListener('click',()=>{
  const id = idEl.value||'';
  if(!id){ FLASH.open({type:'error',title:'Aucune CNI',messages:['Sélectionnez une CNI.']}); return; }
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Introuvable');
      const files = d.row.files||[];
      if(!files.length) { FLASH.open({type:'error',title:'Aucun fichier',messages:['Aucune pièce jointe.']}); return; }
      window.open(normalizePath(files[0]), '_blank');
    })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Ouverture impossible.']}));
});

// submit (create/update) — exige un fichier à la création
form.addEventListener('submit',function(e){
  e.preventDefault();
  const four=(document.getElementById('gestionnairedestocks_id').value||'').trim();
  const mat =(document.getElementById('matricule_cni').value||'').trim();

  if(!four){
    FLASH.open({type:'error',title:'Champs requis',messages:['Sélectionnez un gestionnairedestock.']});
    return;
  }
  if(!mat){
    FLASH.open({type:'error',title:'Champs requis',messages:['Saisissez le matricule de la CNI.']});
    return;
  }

  const isUpdate=(actionEl.value==='update' && idEl.value);
  if(!isUpdate && (!filesInput.files || filesInput.files.length===0)){
    FLASH.open({type:'error',title:'Pièce manquante',messages:['Soumettez le document CNI (1 fichier).']});
    return;
  }

  btnSave.disabled=true; btnSave.textContent= isUpdate ? 'Mise à jour…' : 'Enregistrement…';
  const fd=new FormData(form);
  fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d; try{d=JSON.parse(txt)}catch(_){d=null}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
      FLASH.open({type:'success',title: isUpdate?'Mis à jour':'Enregistré',messages:[isUpdate?'CNI mise à jour.':'CNI enregistrée ('+(d.matricule||'')+').']});
      resetForm();
      load(qEl.value.trim());
    })
    .catch(err=>FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']}))
    .finally(()=>{ btnSave.disabled=false; btnSave.textContent= 'Enregistrer'; });
});

// delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer',
    messages:['Supprimer la CNI « '+(label||('#'+id))+' » ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('controllers/traitement_gestionnairedestockcni.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{ let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close(); FLASH.open({type:'success',title:'Supprimé',messages:['CNI supprimée.']});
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
