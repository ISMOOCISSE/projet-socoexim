<?php
// corpsdetat/view_corpsdetat.php
include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }
$SESSION_USER_ID = (int)$_SESSION['user_id'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Socoexim | Corps d’état</title>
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
.scroll .content{max-height:80vh;overflow:auto;padding:8px 6px 10px}

/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs */
.input,input[type="text"],textarea{
  width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px
}
textarea{min-height:120px;resize:vertical}

/* liste */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:flex-start;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.desc{color:#374151;display:-webkit-box;--webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.right{margin-left:auto;display:flex;align-items:center;gap:8px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}

/* Avatar cercle */
.avatar{
  --size: 36px;
  width: var(--size);
  height: var(--size);
  border-radius: 999px;
  overflow: hidden;
  border: 1px solid var(--b);
  background: #f3f4f6;
  display: flex;
  align-items: center;
  justify-content: center;
}
.avatar img{
  width: 70%;
  height: 70%;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}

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
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Corps d’état</b></h2>
    <div class="sub">Créer, modifier, supprimer (table <b>corpsdeta</b>).</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (nom, description…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <div class="grid2">
    <!-- LISTE -->
    <section class="panel scroll">
      <header>
        <strong>Liste des corps d’état</strong>
        <span class="sub" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="sub" style="display:none;margin-top:8px">Aucun corps d’état.</div>
        <div class="moreline">
          <button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- FORM -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau corps d’état</strong>
        <span class="sub" id="selHint" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create">
          <input type="hidden" id="id" name="id">
          <input type="hidden" id="users_id" name="users_id" value="<?= (int)$SESSION_USER_ID ?>">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>
          
          <div>
            <label class="sub" style="display:block;margin-bottom:6px">Nom</label>
            <input class="input" type="text" id="name" name="name" required placeholder="Électricité, Plomberie, etc.">
          </div>

          <div class="full">
            <label class="sub" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" id="description" name="description" placeholder="Notes / précisions…"></textarea>
          </div>

          <!-- Infos système -->
          <div>
            <label class="sub" style="display:block;margin-bottom:6px">Créé par</label>
            <input class="input" type="text" id="created_by" readonly placeholder="—">
          </div>

          <div>
            <label class="sub" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
            <input class="input" type="text" id="update_at" readonly placeholder="—">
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
// ===== FLASH
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');if(!o)return{open:()=>{},close:()=>{}};let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1){c.innerHTML='<p>'+messages[0]+'</p>'}else{c.innerHTML='<ul>'+messages.map(function(m){return '<li>'+m+'</li>'}).join('')}}if(!messages.length){c.innerHTML='<p>—</p>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.style.display='flex';o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');o.style.display='none';cb=null}ok.addEventListener('click',function(){if(cb){const f=cb;cb=null;f(close)}else close()});ca.addEventListener('click',close);cl.addEventListener('click',close);o.addEventListener('click',function(e){if(e.target===o)close()});document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});return{open,close}})();

// ===== helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}

// ===== DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');
var form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
var formTitle=document.getElementById('formTitle'), selHint=document.getElementById('selHint');
var btnSave=document.getElementById('btnSave'), btnNew=document.getElementById('btnNew');
var usersIdEl=document.getElementById('users_id');
var createdByEl=document.getElementById('created_by');
var updateAtEl=document.getElementById('update_at');

// ===== Pagination locale
const BASE_LIMIT=50, STEP=10;
var currentVisible=BASE_LIMIT;
var CACHE=[];

// ===== Sélection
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
    av.innerHTML = '<img src="../img/icon_corpsdeta.png" alt="Corps d’état">';

    var meta=document.createElement('div'); meta.style.minWidth='0';
    meta.innerHTML =
      '<div class="name">'+esc(r.name||('Corps #'+r.id))+'</div>'+
      '<div class="desc">'+esc(r.description||'')+'</div>';

    var right=document.createElement('div'); right.className='right';
    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Supprimer';
    (function(rowData){
      del.addEventListener('click',function(ev){ ev.stopPropagation(); confirmDelete(rowData.id, rowData.name||('#'+rowData.id)); });
    })(r);
    right.appendChild(del);

    (function(rowData,rowEl){
      rowEl.addEventListener('click',function(){ setActive(rowEl); loadOne(rowData.id); });
    })(r,row);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);
    listEl.appendChild(row);
  }

  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible >= CACHE.length);
}
btnMore.addEventListener('click',function(){ currentVisible += STEP; render(CACHE); });

// ===== Chargement
function load(q=''){
  const fd=new FormData(); fd.append('action','list'); fd.append('q',q);
  fetch('controllers/traitement_corpsdetat.php',{method:'POST',body:fd})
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

// ===== Form helpers
function resetForm(){
  form.reset();
  actionEl.value='create'; idEl.value='';
  formTitle.textContent='Nouveau corps d’état'; selHint.textContent='';
  if(usersIdEl) usersIdEl.value = '<?= (int)$SESSION_USER_ID ?>';
  if(createdByEl) createdByEl.value = '';
  if(updateAtEl) updateAtEl.value = '';
}
btnNew.addEventListener('click',resetForm);

function fillForm(x){
  actionEl.value='update'; idEl.value = x.id||'';
  document.getElementById('name').value = x.name||'';
  document.getElementById('description').value = x.description||'';

  if(usersIdEl) usersIdEl.value = x.users_id || usersIdEl.value;
  if(createdByEl) createdByEl.value = x.created_by || '';
  if(updateAtEl) updateAtEl.value = x.update_at || '';

  formTitle.textContent='Modifier le corps d’état';
  selHint.textContent = x.name||'—';
}
function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_corpsdetat.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{ if(d.status!=='success') throw new Error(d.message||'Introuvable'); fillForm(d.row); })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.'] }));
}

// ===== Submit (create/update) — confirmation
form.addEventListener('submit',function(e){
  e.preventDefault();
  const name=(document.getElementById('name').value||'').trim();
  if(!name){ FLASH.open({type:'error',title:'Champs requis',messages:['Le nom est requis.']}); return; }
  const isUpdate=(actionEl.value==='update' && idEl.value);

  FLASH.open({
    type:'success', title: isUpdate?'Confirmer la mise à jour':'Confirmer l’enregistrement',
    messages:[ isUpdate?'Voulez-vous enregistrer les modifications ?':'Créer ce corps d’état ?' ],
    okLabel:'Confirmer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(form);
      fetch('controllers/traitement_corpsdetat.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{let d; try{d=JSON.parse(txt)}catch(_){d=null}
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close();
          FLASH.open({type:'success',title:'Succès',messages:[isUpdate?'Corps d’état mis à jour.':'Corps d’état créé (#'+(d.id||'')+').']});
          if(!isUpdate) resetForm();
          load(qEl.value.trim());
        })
        .catch(err=>{ close(); FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']}); });
    }
  });
});

// ===== Delete (JSON robuste + message si lié à des prestataires)
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer',
    messages:['Supprimer le corps d’état « '+(label||('#'+id))+' » ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('controllers/traitement_corpsdetat.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{ let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close(); FLASH.open({type:'success',title:'Supprimé',messages:['Corps d’état supprimé.']});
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
