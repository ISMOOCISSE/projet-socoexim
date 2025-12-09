<?php
// gestionnairedestocks/view_gestionnairedestockcontrat.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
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
<title>Socoexim | Contrats gestionnairedestocks</title> 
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

/* Badge statut (11px, affiché SOUS le nom de contrat dans la liste) */
.badge{font-size:11px;padding:2px 6px;border-radius:999px;border:1px solid rgba(0,0,0,.06);display:inline-block}
.badge.attente{background:#fff7ed;color:#b45309;border-color:#f5d2a8}
.badge.valider{background:#ecfdf5;color:#047857;border-color:#b6ead5}
.badge.annuler{background:#fef2f2;color:#b91c1c;border-color:#f7b4b4}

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

<?php
// On considère que l'admin a l'ID 34
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] !== 33) {
    // Tous les NON-admins : on masque les boutons Accepter / Refuser
    echo '<style>
        #btnValider,
        #btnAnnuler {
            display: none !important;
        }
    </style>';
}
?>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Contrats gestionnaire de stock</b></h2>
    <div class="sub">Créer, modifier, supprimer, consulter les pièces.</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (gestionnairedestock, matricule, contrat…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>
 
  <!-- Chips -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent"><img src="../img/icon_arrowleft.png" alt="←"></button>
      <ul class="chip-track">
  <li>
    <button class="chip" onclick="window.location.href='../prestataires/view_prestatairecontrat.php'">
      Dossier des contrats des prestataires
      <?php if (!empty($NOTIF['contrat']['par_role']['prestataires'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['prestataires']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_fournisseurcontrat.php'">
      Dossier des contrats des fournisseurs
      <?php if (!empty($NOTIF['contrat']['par_role']['fournisseurs'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['fournisseurs']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../ouvriers/view_ouvriercontrat.php'">
      Dossier des fiches de paiement ouvriers
      <?php if (!empty($NOTIF['contrat']['par_role']['ouvriers'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['ouvriers']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../techniciens/view_techniciencontrat.php'">
      Dossier des contrats des techniciens
      <?php if (!empty($NOTIF['contrat']['par_role']['techniciens'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['techniciens']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../architectes/view_architectecontrat.php'">
      Dossier des contrats des architectes
      <?php if (!empty($NOTIF['contrat']['par_role']['architectes'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['architectes']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../comptables/view_comptablecontrat.php'">
      Dossier des contrats des comptables
      <?php if (!empty($NOTIF['contrat']['par_role']['comptables'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['comptables']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../gestionnairedestocks/view_gestionnairedestockcontrat.php'">
      Dossier des contrats des gestionnaire de stocks
      <?php if (!empty($NOTIF['contrat']['par_role']['gestionnairedestocks'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['gestionnairedestocks']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../chauffeurs/view_chauffeurcontrat.php'">
      Dossier des contrats des chauffeurs
      <?php if (!empty($NOTIF['contrat']['par_role']['chauffeurs'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['chauffeurs']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../assistantdirections/view_assistantdirectioncontrat.php'">
      Dossier des contrats des assistant de directions
      <?php if (!empty($NOTIF['contrat']['par_role']['assistantdirections'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['assistantdirections']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../informaticiens/view_informaticiencontrat.php'">
      Dossier des contrats des informaticiens
      <?php if (!empty($NOTIF['contrat']['par_role']['informaticiens'])): ?>
        <span class="badge-notif"><?= $NOTIF['contrat']['par_role']['informaticiens']; ?></span>
      <?php endif; ?>
    </button>
  </li>
</ul>

    <button class="chip-nav chip-nav--right" aria-label="Suivant"><img src="../img/icon_arrowright.png" alt="→"></button>
  </div>

  <div class="grid2">
    <!-- LISTE -->
    <section class="panel scroll">
      <header>
        <strong>Liste des contrats</strong>
        <span class="meta" id="totalTxt">—</span>
      </header>
      <div class="content">
        <div id="list" class="list"></div>
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun contrat.</div>
        <div class="moreline"><button id="btnMore" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button></div>
      </div>
    </section>

    <!-- FORM --> 
    <section class="panel scroll">
      <header style="gap:8px">
        <strong id="formTitle">Nouveau contrat</strong>
        <span class="meta" id="selHint" style="margin-left:auto"></span>
      </header>

      <div class="content">
        <form id="f" autocomplete="off" enctype="multipart/form-data" style="display:grid;gap:10px">
          <input type="hidden" id="action" name="action" value="create">
          <input type="hidden" id="id" name="id">
          <input type="hidden" id="users_id" name="users_id" value="<?= (int)$SESSION_USER_ID ?>">
          <input type="hidden" id="validateurs_id" name="validateurs_id" value="">
          <input type="hidden" id="statut" name="statut" value="attente">

             <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px;flex-wrap:wrap">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnOpen">Ouvrir le contrat</button>
            <button class="btn" type="button" id="btnValider">Valider</button>
            <button class="btn" type="button" id="btnAnnuler">Annuler</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>
          
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">gestionnairedestock</label>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="avatar" style="width:32px;height:32px"><img id="supplierAvatar" src="../img/user.png" alt=""></div>
              <select class="input" id="gestionnairedestocks_id" name="gestionnairedestocks_id" required>
                <option value="">— Sélectionner —</option>
                <?php foreach($gestionnairedestockS as $f): ?>
                  <option value="<?= (int)$f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                <?php endforeach; ?>
              </select>   
            </div>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Matricule</label>
              <input class="input" type="text" id="matricule_contrat" name="matricule_contrat" placeholder="auto" readonly>
            </div>
            <div>
              <label class="meta" style="display:block;margin-bottom:6px">Nom du contrat</label>
              <input class="input" type="text" id="nom_du_contrat" name="nom_du_contrat" placeholder="Ex: Marché de fourniture ...">
            </div>
          </div>

          <!-- AJOUT: Date d'expiration -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Date d’expiration du contrat</label>
            <input class="input" type="date" id="date_expiration_contrat" name="date_expiration_contrat" placeholder="YYYY-MM-DD">
          </div>

          <!-- Salaire journalier -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Salaire mensuel (FCFA)</label>
            <input class="input" type="number" id="salaire_journalier" name="salaire_journalier"
                   min="0" step="1" placeholder="Ex : 25000">
          </div>


          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" id="description" name="description" placeholder="Notes / résumé du contrat"></textarea>
          </div>

          <!-- Enregistré par -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Ce contrat a été enregistré par</label>
            <input class="input" type="text" id="created_by" readonly placeholder="—">
          </div>

          <!-- Validé/annulé par -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Validé/annulé par</label>
            <input class="input" type="text" id="validated_by" readonly placeholder="—">
          </div>

          <!-- Dernière mise à jour -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
            <input class="input" type="text" id="update_at" readonly placeholder="—">
          </div>

          <!-- Uploader multi (3 fichiers max) -->
          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Pièces jointes (max 3) — PDF, DOCX, XLSX, JPG, PNG…</label>
            <div class="uploader">
              <label class="drop" style="width:100%">
                <div>
                  <div><b>Glissez-déposez</b> ici, ou cliquez pour sélectionner.</div>
                  <small>Jusqu’à 3 fichiers • 20 Mo / fichier</small>
                </div>
                <button type="button" class="btn" id="btnPick">Choisir</button>
                <input type="file" id="files" name="files[]" multiple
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
function badgeHtml(st){st=(st||'attente').toLowerCase();return '<span class="badge '+st+'">'+esc(st)+'</span>';}

// DOM
var listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q'), totalTxt=document.getElementById('totalTxt');
var btnMore=document.getElementById('btnMore');
var form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
var formTitle=document.getElementById('formTitle'), selHint=document.getElementById('selHint');
var btnSave=document.getElementById('btnSave'), btnNew=document.getElementById('btnNew'), btnOpen=document.getElementById('btnOpen');
var btnValider=document.getElementById('btnValider'), btnAnnuler=document.getElementById('btnAnnuler');
var filesInput=document.getElementById('files'), filesList=document.getElementById('filesList');

// files preview
function refreshFilesList(files){
  if(!files || !files.length){ filesList.textContent=''; return; }
  const arr=[...files].slice(0,3);
  filesList.innerHTML = arr.map(f => '• '+esc(f.name)+' ('+Math.ceil(f.size/1024)+' Ko)').join('<br>');
}
document.getElementById('btnPick').addEventListener('click',()=>filesInput.click());
filesInput.addEventListener('change',()=>{
  if(filesInput.files.length>3){ FLASH.open({type:'error',title:'Trop de fichiers',messages:['Maximum 3 fichiers.']}); filesInput.value=''; filesList.textContent=''; return; }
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

// rendu liste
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
    meta.innerHTML =
      '<div class="name">'+esc(r.gestionnairedestock||('gestionnairedestock #'+r.gestionnairedestocks_id))+' · '+esc(r.matricule_contrat||'')+'</div>'
    + '<div class="line">'+esc(r.nom_du_contrat||'—')+'</div>'
    + '<div class="line">'+badgeHtml(r.statut)+'</div>';

    var right=document.createElement('div'); right.className='right';
    var open=document.createElement('img'); open.src='../img/eye.png'; open.className='ico'; open.title='Ouvrir';
    (function(rowData){
      open.addEventListener('click',function(ev){
        ev.stopPropagation();
        if(!rowData.files || !rowData.files.length){ FLASH.open({type:'error',title:'Aucun fichier',messages:['Aucune pièce jointe.']}); return; }
        window.open(normalizePath(rowData.files[0]),'_blank');
      });
    })(r);
    var del=document.createElement('img'); del.src='../img/icon_poubelle.png'; del.className='ico'; del.title='Supprimer';
    (function(rowData){
      del.addEventListener('click',function(ev){ ev.stopPropagation(); confirmDelete(rowData.id, rowData.matricule_contrat||('#'+rowData.id)); });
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
  fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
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
  if(!fid){ document.getElementById('supplierAvatar').src='../img/user.png'; return; }
  const fd=new FormData(); fd.append('action','get'); fd.append('id',fid);
  fetch('controllers/traitement_gestionnairedestock.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success'){
        document.getElementById('supplierAvatar').src = d.row.photo ? (d.row.photo.match(/^https?:\/\//)? d.row.photo : '../'+d.row.photo.replace(/^\/+/,'').replace(/^([^/])/, (m)=>m)) : '../img/user.png';
      }
    }).catch(()=>{});
}
document.getElementById('gestionnairedestocks_id').addEventListener('change',e=>updateSupplierAvatar(e.target.value));

// form helpers
function resetForm(){
  form.reset();
  actionEl.value='create'; idEl.value='';
  document.getElementById('users_id').value = '<?= (int)$SESSION_USER_ID ?>';
  document.getElementById('validateurs_id').value='';
  document.getElementById('statut').value='attente';
  document.getElementById('validated_by').value='';
  document.getElementById('created_by').value='';
  document.getElementById('update_at').value='';
  document.getElementById('date_expiration_contrat').value='';
  document.getElementById('salaire_journalier').value='';
  filesInput.value=''; filesList.textContent='';
  formTitle.textContent='Nouveau contrat'; selHint.textContent='';
  document.getElementById('supplierAvatar').src='../img/user.png';
  fetchMatricule();
}
document.getElementById('btnNew').addEventListener('click',resetForm);

function fillForm(x){
  actionEl.value='update'; idEl.value = x.id||'';
  document.getElementById('gestionnairedestocks_id').value = x.gestionnairedestocks_id||'';
  updateSupplierAvatar(x.gestionnairedestocks_id||'');
  document.getElementById('matricule_contrat').value = x.matricule_contrat||'';
  document.getElementById('nom_du_contrat').value = x.nom_du_contrat||'';
  document.getElementById('description').value = x.description||'';
  // AJOUT: date d'expiration -> input type="date" attend YYYY-MM-DD
  document.getElementById('date_expiration_contrat').value = (x.date_expiration_contrat||'').slice(0,10);
   document.getElementById('salaire_journalier').value = x.salaire_journalier || '';
  document.getElementById('users_id').value = x.users_id||'';
  document.getElementById('validateurs_id').value = x.validateurs_id||'';
  document.getElementById('statut').value = (x.statut||'attente');
  document.getElementById('validated_by').value = x.validateur || '';
  document.getElementById('created_by').value   = x.auteur || '';
  document.getElementById('update_at').value    = x.update_at || '';
  filesInput.value='';
  filesList.innerHTML = (x.files||[]).map(f=>'• '+esc(f)).join('<br>');
  formTitle.textContent='Modifier le contrat';
  selHint.textContent = (x.gestionnairedestock||'—')+' · '+(x.matricule_contrat||'');
}
function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{ if(d.status!=='success') throw new Error(d.message||'Introuvable'); fillForm(d.row); })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Chargement impossible.'] }));
}

// matricule auto
function fetchMatricule(){
  const fd=new FormData(); fd.append('action','next_matricule');
  fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status==='success' && d.matricule) document.getElementById('matricule_contrat').value = d.matricule;
    }).catch(()=>{});
}
fetchMatricule();

// open
btnOpen.addEventListener('click',()=>{
  const id = idEl.value||'';
  if(!id){ FLASH.open({type:'error',title:'Aucun contrat',messages:['Sélectionnez un contrat.']}); return; }
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(d=>{
      if(d.status!=='success') throw new Error(d.message||'Introuvable');
      const files = d.row.files||[];
      if(!files.length) { FLASH.open({type:'error',title:'Aucun fichier',messages:['Aucune pièce jointe.']}); return; }
      window.open(normalizePath(files[0]), '_blank');
    })
    .catch(e=>FLASH.open({type:'error',title:'Erreur',messages:[e.message||'Ouverture impossible.']}));
});

// submit (create/update)
form.addEventListener('submit',function(e){
  e.preventDefault();
  const four=(document.getElementById('gestionnairedestocks_id').value||'').trim();
  if(!four){ FLASH.open({type:'error',title:'Champs requis',messages:['Sélectionnez un gestionnairedestock.']}); return; }
  const isUpdate=(actionEl.value==='update' && idEl.value);

  btnSave.disabled=true; btnSave.textContent= isUpdate ? 'Mise à jour…' : 'Enregistrement…';
  const fd=new FormData(form);
  fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{let d; try{d=JSON.parse(txt)}catch(_){d=null}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
      FLASH.open({type:'success',title: isUpdate?'Mis à jour':'Enregistré',messages:[isUpdate?'Contrat mis à jour.':'Contrat enregistré ('+(d.matricule||'')+').']});
      resetForm();
      load(qEl.value.trim());
    })
    .catch(err=>FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de l’opération.']}))
    .finally(()=>{ btnSave.disabled=false; btnSave.textContent= 'Enregistrer'; });
});

// Valider / Annuler -> si "Nouveau contrat", on prévient et on stoppe 
function setStatusAndSubmit(newStatus){
  if (actionEl.value === 'create' || !idEl.value) {
    const msg = newStatus==='valider'
      ? 'Terminez l’enregistrement du nouveau contrat avant de le valider.'
      : 'Terminez l’enregistrement du nouveau contrat avant de l’annuler.';
    FLASH.open({type:'error',title:'Action indisponible',messages:[msg]});
    return;
  }
  document.getElementById('statut').value = newStatus;
  document.getElementById('validateurs_id').value = document.getElementById('users_id').value;
  form.requestSubmit(btnSave);
}
btnValider.addEventListener('click',()=>setStatusAndSubmit('valider'));
btnAnnuler.addEventListener('click',()=>setStatusAndSubmit('annuler'));

// delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer',
    messages:['Supprimer le contrat « '+(label||('#'+id))+' » ?'],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk:function(close){
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('controllers/traitement_gestionnairedestockcontrat.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{ let d; try{ d=JSON.parse(txt); }catch(_){ d=null; }
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close(); FLASH.open({type:'success',title:'Supprimé',messages:['Contrat supprimé.']});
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
