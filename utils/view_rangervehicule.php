<?php
// vehicules/view_enregistrervehicule.php
// Deux colonnes : catégories (gauche) + véhicules (droite) + bloc "sans catégorie" en bas.
include('../php/verify_session.php'); // $link + session
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Véhicules — Catégories & Parc</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">
<style>
:root{--bg:#f8fafc;--card:#fff;--b:#e5e7eb;--muted:#6b7280}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:linear-gradient(0deg,rgba(240,240,240,1) 0%,rgba(250,250,250,1) 22%,#fff 100%);background-attachment:fixed;background-repeat:no-repeat;background-size:cover;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;font-size:11px;color:#1f2937}
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
.pagehead{margin-bottom:10px}
.pagehead h2{margin:0 0 2px 0;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}
.cols{display:grid;grid-template-columns:500px 1fr;gap:14px;margin-top:12px}
@media (max-width:900px){.cols{grid-template-columns:1fr}}
.card{background:#fff;border:1px solid var(--b);border-radius:16px;box-shadow:0 12px 28px rgba(0,0,0,.06);position:relative;overflow:hidden}
.h25{height:50vh;padding:12px}
.h25 .headerline{position:absolute;left:12px;right:12px;top:12px;z-index:3;background:#fff}
.h25 .searchbox{position:absolute;left:12px;right:12px;top:48px;z-index:3;background:#fff}
.scrollbox{position:absolute;left:12px;right:12px;bottom:12px;overflow:auto}
#catList,#toolList{top:88px}
#noneList{top:48px}
.headerline{display:flex;align-items:center;gap:8px}
.headerline .title{font-weight:800}
.headerline .grow{margin-left:auto}
.searchbox{display:flex;align-items:center;gap:10px;border:1px solid var(--b);border-radius:14px;padding:8px 10px;box-shadow:0 8px 20px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{padding:8px 12px;border:1px solid var(--b);border-radius:12px;background:#111;color:#fff;cursor:pointer}
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:var(--card);border:1px solid var(--b);border-radius:14px;padding:10px 12px}
.ava{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#f1f5f9;border:1px solid var(--b)}
.ava img{width:22px;height:22px;opacity:.9}
.meta{display:flex;flex-direction:column;gap:2px;min-width:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:8px}
.badge{padding:5px 9px;border-radius:999px;border:1px solid var(--b);background:#fff;font-weight:700}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.9}
.ico:hover{opacity:1;transform:scale(1.05)}
.active{outline:2px solid #111}
.block-title{margin:18px 0 8px 0;font-weight:800}
.flash-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.45);z-index:2000}
.flash-overlay.open{display:flex}
.flash-modal{width:640px;max-width:94vw;background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25)}
.flash-modal header{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #f0f0f0;font-weight:700}
.flash-modal header .icon{width:22px;height:22px}
.flash-modal .content{padding:16px;line-height:1.55;color:#333}
.flash-modal .actions{display:flex;justify-content:flex-end;gap:10px;padding:0 16px 16px}
.btnx{padding:8px 12px;border:0;border-radius:12px;background:#111;color:#fff;cursor:pointer}
</style>
</head>
<body>
<div class="wrap">
  <div class="pagehead">
    <h2><b>Véhicules</b></h2>
    <div class="sub">Catégories à gauche, véhicules à droite. Ajoute/retire via les icônes.</div>
  </div>

  <div class="cols">
    <!-- Colonne gauche : catégories -->
    <section class="card h25">
      <div class="headerline">
        <div class="title">Catégories</div>
        <div class="grow"></div>
        <a class="btn" onclick="window.location.href='02_enregistrer_categorievehicule.php'">Nouvelle catégorie</a>
      </div>
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="qCat" type="search" placeholder="Rechercher une catégorie…" autocomplete="off">
      </div>
      <div id="catList" class="list scrollbox"></div>
      <div id="catEmpty" class="sub" style="display:none;position:absolute;left:12px;right:12px;top:88px">Aucune catégorie.</div>
    </section>

    <!-- Colonne droite : véhicules de la catégorie sélectionnée -->
    <section class="card h25">
      <div class="headerline">
        <div class="title" id="toolTitle">Véhicules de la catégorie —</div>
        <div class="grow"></div>
        <a class="btn" onclick="window.location.href='03_form_enregistrer_vehicule.php'">Nouveau véhicule</a>
      </div>
      <div class="searchbox">
        <img src="../img/icon_search.png" alt="">
        <input id="qTool" type="search" placeholder="Rechercher dans cette catégorie…" autocomplete="off">
      </div>
      <div id="toolList" class="list scrollbox"></div>
      <div id="toolEmpty" class="sub" style="display:none;position:absolute;left:12px;right:12px;top:88px">Aucun véhicule pour cette catégorie.</div>
    </section>
  </div>

  <!-- Bloc bas : sans catégorie -->
  <div class="block-title">Véhicules sans catégorie</div>
  <section class="card h25">
    <div class="searchbox" style="top:12px">
      <img src="../img/icon_search.png" alt="">
      <input id="qNone" type="search" placeholder="Rechercher dans les non classés…" autocomplete="off">
    </div>
    <div id="noneList" class="list scrollbox"></div>
    <div id="noneEmpty" class="sub" style="display:none;position:absolute;left:12px;right:12px;top:48px">Aucun véhicule non classé.</div>
  </section>
</div>

<!-- FLASH -->
<div class="flash-overlay" id="flashOverlay" aria-hidden="true">
  <div class="flash-modal" role="dialog" aria-labelledby="flashTitle" aria-modal="true" tabindex="-1">
    <header>
      <img class="icon" src="../img/icon_valide.png" alt="">
      <div id="flashTitle">Information</div>
      <button class="btnx" style="margin-left:auto" id="flashClose">×</button>
    </header>
    <div class="content" id="flashContent"></div>
    <div class="actions">
      <button type="button" class="btnx" id="flashCancel">Fermer</button>
      <button type="button" class="btnx" id="flashOk">OK</button>
    </div>
  </div>
</div>

<script>
// ===== FLASH util
const FLASH=(()=>{const o=document.getElementById('flashOverlay'),t=document.getElementById('flashTitle'),c=document.getElementById('flashContent'),i=o.querySelector('header img.icon'),ok=document.getElementById('flashOk'),ca=document.getElementById('flashCancel'),cl=document.getElementById('flashClose');let cb=null;function open({type='success',title='Information',messages=[],html='',okLabel='OK',cancelLabel='Fermer',onOk=null}={}){i.src=type==='success'?'../img/icon_valide.png':'../img/icon_annuler.png';t.textContent=title;c.innerHTML=html||'';if(!html){if(messages&&messages.length){if(messages.length===1)c.innerHTML='<p>'+messages[0]+'</p>';else c.innerHTML='<ul>'+messages.map(m=>'<li>'+m+'</li>').join('')+'</ul>'}}ok.textContent=okLabel;ca.textContent=cancelLabel;cb=typeof onOk==='function'?onOk:null;o.classList.add('open');o.setAttribute('aria-hidden','false')}function close(){o.classList.remove('open');o.setAttribute('aria-hidden','true');cb=null}ok.addEventListener('click',()=>{if(cb){const f=cb;cb=null;f(close)}else close()});ca.addEventListener('click',close);cl.addEventListener('click',close);o.addEventListener('click',e=>{if(e.target===o)close()});document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});return{open,close}})();

// ===== DOM
const catList=document.getElementById('catList'), catEmpty=document.getElementById('catEmpty'), qCat=document.getElementById('qCat');
const toolList=document.getElementById('toolList'), toolEmpty=document.getElementById('toolEmpty'), qTool=document.getElementById('qTool'), toolTitle=document.getElementById('toolTitle');
const noneList=document.getElementById('noneList'), noneEmpty=document.getElementById('noneEmpty'), qNone=document.getElementById('qNone');

let CATS=[], TOOLS=[], NONE=[], SELECTED=null;

// ===== Load helpers
function loadCats(q=''){
  const fd=new FormData(); fd.append('action','cats'); fd.append('q',q);
  fetch('controllers/02_enregistrer_vehicule.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d;try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      CATS=d.rows||[];
      renderCats(CATS);
      if(!SELECTED && CATS.length){ SELECTED=CATS[0].id; highlightCat(); loadTools(''); }
      else if(SELECTED){ highlightCat(); loadTools(qTool.value.trim()); }
    })
    .catch(err=>{catList.innerHTML='';catEmpty.style.display='block';catEmpty.textContent='Erreur : '+(err.message||'chargement impossible')});
}
function loadTools(q=''){
  if(!SELECTED){ toolList.innerHTML=''; toolEmpty.style.display='block'; return; }
  const fd=new FormData(); fd.append('action','tools'); fd.append('cat_id',SELECTED); fd.append('q',q);
  fetch('controllers/02_enregistrer_vehicule.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d;try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      TOOLS=d.rows||[]; toolTitle.textContent='Véhicules de la catégorie — '+(d.category_name||'—'); renderTools(TOOLS);
    })
    .catch(err=>{toolList.innerHTML='';toolEmpty.style.display='block';toolEmpty.textContent='Erreur : '+(err.message||'chargement impossible')});
}
function loadNone(q=''){
  const fd=new FormData(); fd.append('action','uncat'); fd.append('q',q);
  fetch('controllers/02_enregistrer_vehicule.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d;try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      NONE=d.rows||[]; renderNone(NONE);
    })
    .catch(err=>{noneList.innerHTML='';noneEmpty.style.display='block';noneEmpty.textContent='Erreur : '+(err.message||'chargement impossible')});
}

// ===== Render
function renderCats(items){
  catList.innerHTML='';
  if(!items.length){ catEmpty.style.display='block'; return; }
  catEmpty.style.display='none';
  for(const c of items){
    const row=document.createElement('div'); row.className='item'; row.tabIndex=0;
    if(SELECTED===c.id) row.classList.add('active');
    const ava=document.createElement('div'); ava.className='ava'; ava.innerHTML='<img src="../img/icon_outil.png" alt="">';
    const meta=document.createElement('div'); meta.className='meta';
    meta.innerHTML=`<div class="name">${c.name||''}</div><div class="line">${c.description||''}</div>`;
    const right=document.createElement('div'); right.className='right';
    const badge=document.createElement('span'); badge.className='badge'; badge.textContent=c.nb||0;

    row.addEventListener('click',()=>{SELECTED=c.id; highlightCat(); loadTools('');});

    right.appendChild(badge);
    row.appendChild(ava); row.appendChild(meta); row.appendChild(right);
    catList.appendChild(row);
  }
}
function highlightCat(){
  [...catList.children].forEach(el=>el.classList.remove('active'));
  const idx=CATS.findIndex(x=>x.id===SELECTED);
  if(idx>=0 && catList.children[idx]) catList.children[idx].classList.add('active');
}

function renderTools(items){
  toolList.innerHTML='';
  if(!items.length){ toolEmpty.style.display='block'; return; }
  toolEmpty.style.display='none';
  for(const m of items){
    const row=document.createElement('div'); row.className='item';
    const ava=document.createElement('div'); ava.className='ava'; ava.innerHTML='<img src="../img/icon_reglages.png" alt="">';
    const meta=document.createElement('div'); meta.className='meta';
    meta.innerHTML=`<div class="name">${m.nom||''} — <span class="line" style="font-weight:600">${m.matricule||'—'}</span></div>
                    <div class="line">Assurance : ${m.renouveler_assurance||'—'}</div>`;
    const right=document.createElement('div'); right.className='right';
    const del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Retirer de la catégorie';
    del.addEventListener('click',()=>removeFromCategory(m.id));
    right.appendChild(del);
    row.appendChild(ava); row.appendChild(meta); row.appendChild(right);
    toolList.appendChild(row);
  }
}

function renderNone(items){
  noneList.innerHTML='';
  if(!items.length){ noneEmpty.style.display='block'; return; }
  noneEmpty.style.display='none';
  for(const m of items){
    const row=document.createElement('div'); row.className='item';
    const ava=document.createElement('div'); ava.className='ava'; ava.innerHTML='<img src="../img/icon_reglages.png" alt="">';
    const meta=document.createElement('div'); meta.className='meta';
    meta.innerHTML=`<div class="name">${m.nom||''} — <span class="line" style="font-weight:600">${m.matricule||'—'}</span></div>
                    <div class="line">Assurance : ${m.renouveler_assurance||'—'}</div>`;
    const right=document.createElement('div'); right.className='right';
    const add=document.createElement('img'); add.src='../img/icon_add.png'; add.className='ico'; add.title='Ajouter à la catégorie sélectionnée';
    add.addEventListener('click',()=>addToCategory(m.id));
    right.appendChild(add);
    row.appendChild(ava); row.appendChild(meta); row.appendChild(right);
    noneList.appendChild(row);
  }
}

// ===== Actions
function removeFromCategory(id){
  FLASH.open({
    type:'error',
    title:'Confirmation',
    messages:['Retirer ce véhicule de la catégorie sélectionnée ?'],
    okLabel:'Retirer',
    onOk:(close)=>{
      const fd=new FormData(); fd.append('action','remove_from_cat'); fd.append('id',id);
      fetch('controllers/02_enregistrer_vehicule.php',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
          if(d.status!=='success') throw new Error(d.message||'Échec.');
          loadCats(qCat.value.trim());
          loadTools(qTool.value.trim());
          loadNone(qNone.value.trim());
          FLASH.open({type:'success',title:'Info',messages:['Véhicule retiré de la catégorie.']});
        })
        .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Impossible de retirer.']}))
        .finally(close);
    }
  });
}

function addToCategory(id){
  if(!SELECTED){
    FLASH.open({type:'error',title:'Erreur',messages:['Sélectionnez d’abord une catégorie à gauche.']});
    return;
  }
  const fd=new FormData(); fd.append('action','add_to_cat'); fd.append('id',id); fd.append('cat_id',SELECTED);
  fetch('controllers/02_enregistrer_vehicule.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Échec.');
      loadCats(qCat.value.trim());
      loadTools(qTool.value.trim());
      loadNone(qNone.value.trim());
    })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Impossible d’ajouter.']}));
}

// ===== debounce
let d1=null,d2=null,d3=null;
qCat.addEventListener('input',()=>{clearTimeout(d1); d1=setTimeout(()=>loadCats(qCat.value.trim()),220);});
qTool.addEventListener('input',()=>{clearTimeout(d2); d2=setTimeout(()=>loadTools(qTool.value.trim()),220);});
qNone.addEventListener('input',()=>{clearTimeout(d3); d3=setTimeout(()=>loadNone(qNone.value.trim()),220);});

// init
loadCats('');
loadNone('');
</script>
</body>
</html>
