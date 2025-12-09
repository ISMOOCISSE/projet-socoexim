<?php
// cataloguebons/view_bondesortie.php
include('../php/verify_session.php'); // $link + session
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../login.php'); exit; }

/* ===== Helpers DB ===== */
function qrows(mysqli $link, string $sql): array {
  $a=[]; if($rs=mysqli_query($link,$sql)){ while($r=$rs->fetch_assoc()) $a[]=$r; } return $a;
}
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Sélections pour <select> */
$CHANTIERS = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Chantier #',id)) AS lib FROM chantiers ORDER BY lib ASC");
$MATS      = qrows($link, "SELECT id, name, COALESCE(NULLIF(unite,''),'u') AS unite FROM materiaux ORDER BY name ASC");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Catalogue — Bon de sortie</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">
<style>
:root{--b:#e5e7eb;--muted:#6b7280}
*{box-sizing:border-box}
html,body{
  margin:0;padding:0;
  background:linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);
  background-attachment:fixed;font:11px system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;color:#111
}
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}

/* panneaux / grille */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.content{padding:0}
.scroll .content{max-height:80vh;overflow:auto;padding:8px 6px 10px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}

/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs */
.input, input[type="text"], input[type="date"], input[type="number"], select, textarea{
  width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px
}
select{appearance:auto}
textarea{min-height:90px;resize:vertical}

/* liste gauche */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer;color:inherit;text-decoration:none}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.avatar{width:44px;height:44px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f1f5f9;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-weight:800}
.avatar img{width:100%;height:100%;display:block;object-fit:cover} /* évite tout dépassement */
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.metaCol{display:flex;flex-direction:column;gap:3px;min-width:0}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
.meta{color:var(--muted)}

/* plus */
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
    <h2><b>Bon de sortie</b></h2>
    <div class="sub">Gérer les sorties de stock (numéro auto, enregistré par le personnel).</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (numéro, chantier, matériel, demandeur, réceptionneur…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>

  <div class="grid2">
    <!-- Liste -->
    <section class="panel scroll">
      <header>
        <strong>Liste des bons</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun bon de sortie.</div>
        <div class="moreline"><button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button></div>
      </div>
    </section>

    <!-- Formulaire -->
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau bon</strong>
        <span class="meta" id="numMeta" style="margin-left:auto"></span>
      </header>
      <div class="content">
        <form id="f" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="action" id="action" value="create">
          <input type="hidden" name="id" id="id">
          <input type="hidden" name="users_id" value="<?= (int)$userId ?>">

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Date</label>
              <input class="input" type="date" name="date" id="date">
            </div>
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Chantier</label>
              <select class="input" name="chantier_id" id="chantier_id">
                <option value="">— Sélectionner —</option>
                <?php foreach($CHANTIERS as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= esc($c['lib']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Matériau</label>
              <select class="input" name="materiaux_id" id="materiaux_id">
                <option value="">— Sélectionner —</option>
                <?php foreach($MATS as $m): ?>
                  <option value="<?= (int)$m['id'] ?>" data-unite="<?= esc($m['unite']) ?>"><?= esc($m['name']) ?> (<?= esc($m['unite']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="flex:1 1 160px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Quantité demandée</label>
              <input class="input" type="number" min="1" step="1" name="quantite_demander" id="quantite_demander" placeholder="Ex: 50">
            </div>
            <div style="flex:1 1 160px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Quantité sortie</label>
              <input class="input" type="number" min="0" step="1" name="quantite_recu" id="quantite_recu" placeholder="Ex: 45">
            </div>
            <div class="meta" id="unitHint" style="padding:0 6px 8px">—</div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Demandé par</label>
              <input class="input" type="text" name="demander_par" id="demander_par" placeholder="Nom de la personne">
            </div>
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Réceptionné par</label>
              <input class="input" type="text" name="receptionner_par" id="receptionner_par" placeholder="Nom de la personne">
            </div>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" name="description" id="description" placeholder="Détails utiles (références, BL, observations...)"></textarea>
          </div>

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnPreview">Vérifier</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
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
    // ===== FLASH (fiable, ES5 only)
var FLASH = (function () {
  var o  = document.getElementById('flashOverlay');
  var t  = document.getElementById('flashTitle');
  var c  = document.getElementById('flashContent');
  var i  = o ? o.querySelector('header img.icon') : null;
  var ok = document.getElementById('flashOk');
  var ca = document.getElementById('flashCancel');
  var cl = document.getElementById('flashClose');

  if (!o) {
    return { open: function(){}, close: function(){} };
  }

  var cb = null;

  function open(opts) {
    opts = opts || {};
    var type        = opts.type        || 'success';
    var title       = opts.title       || 'Information';
    var messages    = opts.messages    || [];
    var html        = opts.html        || '';
    var okLabel     = opts.okLabel     || 'OK';
    var cancelLabel = opts.cancelLabel || 'Fermer';
    var onOk        = (typeof opts.onOk === 'function') ? opts.onOk : null;

    if (i) {
      i.src = (type === 'success') ? '../img/icon_valide.png' : '../img/icon_annuler.png';
    }
    if (t) t.textContent = title;

    if (c) {
      if (html && html.length) {
        c.innerHTML = html;
      } else if (messages && messages.length) {
        if (messages.length === 1) {
          c.innerHTML = '<p>' + messages[0] + '</p>';
        } else {
          c.innerHTML = '<ul>' + messages.map(function(m){ return '<li>'+m+'</li>'; }).join('') + '</ul>';
        }
      } else {
        c.innerHTML = '<p>—</p>';
      }
    }

    if (ok) ok.textContent = okLabel;
    if (ca) ca.textContent = cancelLabel;

    cb = onOk;
    o.style.display = 'flex';
    o.classList.add('open');
    o.setAttribute('aria-hidden', 'false');
  }

  function close() {
    o.classList.remove('open');
    o.setAttribute('aria-hidden', 'true');
    o.style.display = 'none';
    cb = null;
  }

  if (ok) ok.addEventListener('click', function () {
    if (cb) {
      var f = cb; cb = null; f(close);
    } else {
      close();
    }
  });
  if (ca) ca.addEventListener('click', close);
  if (cl) cl.addEventListener('click', close);

  o.addEventListener('click', function (e) {
    if (e.target === o) close();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') close();
  });

  return { open: open, close: close };
})();

// ===== Utils
function normalizePhoto(p){p=(p||'').trim();if(!p) return '../img/user.png';if(/^https?:\/\//i.test(p)) return p;if(/^(\.\.\/|\.\/)/.test(p)) return p;if(p[0]=='/') return '..'+p;return '../'+p.replace(/^\/+/,'');}
const listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q');
const btnFilter=document.getElementById('btnFilter'), btnMore=document.getElementById('btnMore'), totalTxt=document.getElementById('totalTxt');
const form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
const formTitle=document.getElementById('formTitle'), numMeta=document.getElementById('numMeta');
const matSel=document.getElementById('materiaux_id'), unitHint=document.getElementById('unitHint');
const btnSave=document.getElementById('btnSave'), btnPreview=document.getElementById('btnPreview'), btnNew=document.getElementById('btnNew');

if(matSel){ matSel.addEventListener('change',function(){ const u=matSel.options[matSel.selectedIndex] && matSel.options[matSel.selectedIndex].getAttribute('data-unite') || 'u'; unitHint.textContent='Unité : '+u; }); }

// ===== Liste
const BASE_LIMIT=12, STEP=12; let currentVisible=BASE_LIMIT; let cacheRows=[];
function renderList(items){
  cacheRows = items||[];
  totalTxt.textContent='Total : '+cacheRows.length;
  listEl.innerHTML='';
  if(!cacheRows.length){ emptyEl.style.display='block'; btnMore.disabled=true; return; }
  emptyEl.style.display='none';
  const filtered = qEl.value.trim()? cacheRows : cacheRows.slice(0,currentVisible);
  for(var i=0;i<filtered.length;i++){
    const r=filtered[i];
    const row=document.createElement('div'); row.className='item'; row.dataset.id=r.id;
    const av=document.createElement('div'); av.className='avatar'; av.innerHTML='<img src="'+normalizePhoto(r.user_photo)+'" alt="">';
    const meta=document.createElement('div'); meta.className='metaCol';
    meta.innerHTML='' +
      '<div class="name">'+(r.numerobon||'—')+' — '+(r.materiel||'')+' ('+(r.unite||'u')+')</div>' +
      '<div class="line">Qté '+(r.quantite_recu!=null?r.quantite_recu:'—')+' / '+(r.quantite_demander!=null?r.quantite_demander:'—')+' · Chantier : '+(r.chantier||'—')+'</div>' +
      '<div class="line">Date '+(r.date||'—')+' · Demandeur : '+(r.demander_par||'—')+' · Récep. : '+(r.receptionner_par||'—')+'</div>';
    const right=document.createElement('div'); right.className='right';
    const del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Supprimer';
    del.addEventListener('click',function(ev){ ev.stopPropagation(); confirmDelete(r.id, r.numerobon||('#'+r.id)); });
    right.appendChild(del);
    row.appendChild(av); row.appendChild(meta); row.appendChild(right);
    row.addEventListener('click',function(){ setActive(row); loadOne(r.id); });
    listEl.appendChild(row);
  }
  btnMore.disabled = (qEl.value.trim()!=='') || (currentVisible>=cacheRows.length);
}
function setActive(row){ var els=listEl.querySelectorAll('.item.is-active'); for(var i=0;i<els.length;i++) els[i].classList.remove('is-active'); row.classList.add('is-active'); }
btnMore.addEventListener('click',function(){ currentVisible+=STEP; renderList(cacheRows); });

var debT=null;
function applyFilter(){ load(qEl.value.trim()); }
qEl.addEventListener('input',function(){ if(debT) clearTimeout(debT); debT=setTimeout(applyFilter,160); });
btnFilter.addEventListener('click',applyFilter);

function load(q){
  const fd=new FormData(); fd.append('action','list'); fd.append('q', q||'');
  fetch('controllers/traitement_bondesortie.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(function(txt){ var d; try{d=JSON.parse(txt);}catch(_){d=null;}
      if(!d||d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      currentVisible=BASE_LIMIT; renderList(d.rows||[]);
      if((d.rows||[]).length){ var first=listEl.querySelector('.item'); if(first){ first.click(); } } else { resetForm(); }
    })
    .catch(function(e){ listEl.innerHTML=''; emptyEl.style.display='block'; emptyEl.textContent='Erreur : '+(e.message||'chargement impossible'); });
}

// ===== Form helpers
function resetForm(){ form.reset(); actionEl.value='create'; idEl.value=''; formTitle.textContent='Nouveau bon'; numMeta.textContent=''; unitHint.textContent='—'; }
btnNew.addEventListener('click',resetForm);

function fillForm(x){
  actionEl.value='update'; idEl.value=x.id||'';
  document.getElementById('date').value=x.date||'';
  document.getElementById('chantier_id').value=x.chantier_id||'';
  document.getElementById('materiaux_id').value=x.materiaux_id||'';
  document.getElementById('quantite_demander').value = (x.quantite_demander!=null?x.quantite_demander:'');
  document.getElementById('quantite_recu').value     = (x.quantite_recu!=null?x.quantite_recu:'');
  document.getElementById('demander_par').value      = x.demander_par||'';
  document.getElementById('receptionner_par').value  = x.receptionner_par||'';
  document.getElementById('description').value       = x.description||'';
  var opt=document.querySelector('#materiaux_id option:checked');
  var u=(opt && opt.getAttribute('data-unite')) || 'u';
  unitHint.textContent='Unité : '+u;
  formTitle.textContent='Modifier le bon';
  numMeta.textContent = x.numerobon? ('N° '+x.numerobon) : '';
}
function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_bondesortie.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(function(d){ if(d.status!=='success') throw new Error(d.message||'Introuvable'); fillForm(d.row); })
    .catch(function(e){ FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.']}); });
}

// ===== Preview
function getSelTxt(id){var s=document.getElementById(id);return s && s.value ? s.options[s.selectedIndex].text : '—';}
function summaryHTML(){
  return ''+
   '<div><b>Date :</b> '+(document.getElementById('date').value||'—')+'</div>'+
   '<div><b>Chantier :</b> '+getSelTxt('chantier_id')+'</div>'+
   '<div><b>Matériau :</b> '+getSelTxt('materiaux_id')+'</div>'+
   '<div><b>Quantités :</b> '+(document.getElementById('quantite_recu').value||'—')+' / '+(document.getElementById('quantite_demander').value||'—')+'</div>'+
   '<div><b>Demandé par :</b> '+(document.getElementById('demander_par').value||'—')+'</div>'+
   '<div><b>Réceptionné par :</b> '+(document.getElementById('receptionner_par').value||'—')+'</div>'+
   '<div><b>Description :</b> '+(document.getElementById('description').value||'—')+'</div>';
}
btnPreview.addEventListener('click',function(){ FLASH.open({type:'success',title:'Vérification',html:summaryHTML(),okLabel:'OK'}); });

// ===== Submit (create / update)
form.addEventListener('submit',function(e){
  e.preventDefault();
  var errs=[];
  var date=(document.getElementById('date').value||'').trim();
  var chantier_id=parseInt(document.getElementById('chantier_id').value||'0',10);
  var mat_id=parseInt(document.getElementById('materiaux_id').value||'0',10);
  var qd=parseInt(document.getElementById('quantite_demander').value||'0',10);
  var qr=parseInt(document.getElementById('quantite_recu').value||'0',10);
  if(date && !/^\d{4}-\d{2}-\d{2}$/.test(date)) errs.push('La date est invalide (AAAA-MM-JJ).');
  if(!chantier_id) errs.push('Le chantier est requis.');
  if(!mat_id) errs.push('Le matériau est requis.');
  if(!qd || qd<=0) errs.push('La quantité demandée doit être ≥ 1.');
  if(qr<0) errs.push('La quantité sortie ne peut pas être négative.');
  if(qr>qd) errs.push('La quantité sortie ne doit pas dépasser la quantité demandée.');
  if(errs.length){ FLASH.open({type:'error',title:'Champs requis',messages:errs}); return; }

  var isUpdate=(actionEl.value==='update' && idEl.value);
  FLASH.open({
    type:'success', title:isUpdate?'Confirmer la mise à jour':'Confirmation', html:summaryHTML(),
    okLabel:isUpdate?'Mettre à jour':'Enregistrer', cancelLabel:'Annuler',
    onOk: async function(close){
      btnSave.disabled=true; btnSave.textContent=isUpdate?'Mise à jour…':'Enregistrement…';
      try{
        const fd=new FormData(form);
        const r=await fetch('controllers/traitement_bondesortie.php',{method:'POST',body:fd});
        const txt=await r.text(); var d; try{d=JSON.parse(txt);}catch(_){d=null;}
        if(!r.ok || !d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
        close();
        if(isUpdate){ FLASH.open({type:'success',title:'Mis à jour',messages:['Bon de sortie mis à jour.']}); }
        else{ FLASH.open({type:'success',title:'Enregistré',messages:[`Bon #${d.id} créé — N° ${d.numerobon}.`]}); resetForm(); }
        load(qEl.value.trim());
      }catch(err){
        close(); FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']});
      }finally{
        btnSave.disabled=false; btnSave.textContent=isUpdate?'Mettre à jour':'Enregistrer';
      }
    }
  });
});

// ===== Delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer', messages:[`Supprimer le bon de sortie « ${label} » ?`],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk: async function(close){
      try{
        const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
        const r=await fetch('controllers/traitement_bondesortie.php',{method:'POST',body:fd});
        const d=await r.json();
        if(d.status!=='success') throw new Error(d.message||'Suppression impossible');
        close(); FLASH.open({type:'success',title:'Supprimé',messages:['Bon supprimé.']}); load(qEl.value.trim());
      }catch(err){ close(); FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de la suppression.']}); }
    }
  });
}

// init
load('');
</script>
</body>
</html>
