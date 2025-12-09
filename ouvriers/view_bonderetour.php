<?php
// cataloguebons/view_bonderetour.php
include('../php/verify_session.php'); // $link + session
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../login.php'); exit; }

/* ===== Helpers DB ===== */
function qrows(mysqli $link, string $sql): array {
  $a=[]; if($rs=mysqli_query($link,$sql)){ while($r=$rs->fetch_assoc()) $a[]=$r; } return $a;
}
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Nom complet de l'utilisateur connecté (pour "Enregistré par") */
$currentUserName = '';
if ($userId > 0) {
  if ($rs = mysqli_query($link, "SELECT nom, prenom FROM users WHERE id=".(int)$userId." LIMIT 1")) {
    if ($u = $rs->fetch_assoc()) {
      $currentUserName = trim(($u['nom'] ?? '') . ' ' . ($u['prenom'] ?? ''));
    }
    mysqli_free_result($rs);
  }
}

/* Sélections pour <select> */
$CHANTIERS = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Chantier #',id)) AS lib FROM chantiers ORDER BY lib ASC");
$MATS      = qrows($link, "SELECT id, name, COALESCE(NULLIF(unite,''),'u') AS unite FROM materiaux ORDER BY name ASC");

/* Inventaire de profils (Demandé par / Réceptionné par) via matricule */
$DEMANDEURS = qrows($link, "
   SELECT 'Architecte'       AS role, matricule, name, photo FROM architectes
   UNION ALL SELECT 'Prestataire',      matricule, name, photo FROM prestataires
   UNION ALL SELECT 'Ouvrier',          matricule, name, photo FROM ouvriers
   UNION ALL SELECT 'Technicien',       matricule, name, photo FROM techniciens
   UNION ALL SELECT 'Comptable',        matricule, name, photo FROM comptables
   UNION ALL SELECT 'Gest. stock',      matricule, name, photo FROM gestionnairedestocks
   UNION ALL SELECT 'Chauffeur',        matricule, name, photo FROM chauffeurs
   UNION ALL SELECT 'Assist. dir.',     matricule, name, photo FROM assistantdirections
   UNION ALL SELECT 'Informaticien',    matricule, name, photo FROM informaticiens
   ORDER BY role ASC, name ASC, matricule ASC
");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Catalogue — Bon de retour</title>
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

<?php
// ID du matériau passé en GET (ex: view_bonderetour.php?materiel=790)
$materielId = isset($_GET['materiel']) ? (int)$_GET['materiel'] : 0;
?>
<script>
// Nom complet de l'utilisateur connecté utilisable en JS
const CURRENT_USER_NAME    = <?= json_encode($currentUserName) ?>;
// Filtre éventuel sur un matériau précis (0 = aucun filtre)
const MATERIEL_ID_FILTER   = <?= (int)$materielId ?>;
</script>

</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Bon de retour</b></h2>
    <div class="sub">Gérer les retours de stock (numéro auto, enregistré par le personnel).</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (numéro, chantier, matériau, demandeur, réceptionneur…)" autocomplete="off">
    </div>
    <button class="btn" id="btnFilter" type="button">Filtrer</button>
  </div>


<!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
  <ul class="chip-track"> 
      <li>
        <button class="chip" onclick="window.location.href='../ouvriers/view_bondesortie.php'">
          Afficher tous les bon de sortie de matériel
        </button>
      </li>
      <li>
        <button class="chip" onclick="window.location.href='../ouvriers/view_bonderetour.php'">
          Afficher tous les bon de retour de matériel
        </button>
      </li>
    </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→"> 
    </button>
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
        <div class="meta" id="empty" style="display:none;margin-top:10px">Aucun bon de retour pour cet matériel.</div>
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

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnNew">Nouveau</button>
            <button class="btn" type="button" id="btnPreview">Vérifier</button>
             <button class="btn" type="button" id="btnExport">Exporter</button>
            <button class="btn" id="btnSave" type="submit">Enregistrer</button>
          </div>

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
              <label class="meta" style="display:block;margin-bottom:6px">Quantité sortie</label>
              <input class="input" type="number" min="1" step="1" name="quantite_demander" id="quantite_demander" placeholder="Ex: 50">
            </div>
            <div style="flex:1 1 160px;min-width:160px">
              <label class="meta" style="display:block;margin-bottom:6px">Quantité retour</label>
              <input class="input" type="number" min="0" step="1" name="quantite_recu" id="quantite_recu" placeholder="Ex: 45">
            </div>
            <div class="meta" id="unitHint" style="padding:0 6px 8px">—</div>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Demandé par</label>
              <select class="input" name="demander_par" id="demander_par">
                <option value="">— Sélectionner —</option>
                <?php foreach($DEMANDEURS as $d): ?>
                  <option value="<?= esc($d['matricule']) ?>">
                    [<?= esc($d['role']) ?>] <?= esc($d['name']) ?> — <?= esc($d['matricule']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="flex:1 1 260px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Réceptionné par</label>
              <select class="input" name="receptionner_par" id="receptionner_par">
                <option value="">— Sélectionner —</option>
                <?php foreach($DEMANDEURS as $d): ?>
                  <option value="<?= esc($d['matricule']) ?>">
                    [<?= esc($d['role']) ?>] <?= esc($d['name']) ?> — <?= esc($d['matricule']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div>
            <label class="meta" style="display:block;margin-bottom:6px">Description</label>
            <textarea class="input" name="description" id="description" placeholder="Détails utiles (références, observations...)"></textarea>
          </div>

          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Enregistré par</label>
              <input class="input" type="text" id="enregistre_par"
                     value="<?= esc($currentUserName) ?>" readonly>
            </div>
            <div style="flex:1 1 220px;min-width:220px">
              <label class="meta" style="display:block;margin-bottom:6px">Dernière mise à jour</label>
              <input class="input" type="text" id="update_at" value="—" readonly>
            </div>
          </div>

        </form> 
      </div>
    </section>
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
function normalizePhoto(p){
  p=(p||'').trim();
  if(!p) return '../img/user.png';
  if(/^https?:\/\//i.test(p)) return p;
  if(/^(\.\.\/|\.\/)/.test(p)) return p;
  if(p[0]=='/') return '..'+p;
  return '../'+p.replace(/^\/+/,'');
}

const listEl=document.getElementById('list'), emptyEl=document.getElementById('empty'), qEl=document.getElementById('q');
const btnFilter=document.getElementById('btnFilter'), btnMore=document.getElementById('btnMore'), totalTxt=document.getElementById('totalTxt');
const form=document.getElementById('f'), actionEl=document.getElementById('action'), idEl=document.getElementById('id');
const formTitle=document.getElementById('formTitle'), numMeta=document.getElementById('numMeta');
const matSel=document.getElementById('materiaux_id'), unitHint=document.getElementById('unitHint');
const btnSave   = document.getElementById('btnSave'),
      btnPreview= document.getElementById('btnPreview'),
      btnNew    = document.getElementById('btnNew'),
      btnExport = document.getElementById('btnExport');
const enregistreParEl = document.getElementById('enregistre_par');
const updateAtEl      = document.getElementById('update_at');

if(matSel){
  matSel.addEventListener('change',function(){
    const opt = matSel.options[matSel.selectedIndex];
    const u   = opt && opt.getAttribute('data-unite') || 'u';
    unitHint.textContent='Unité : '+u;
  });
}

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

    const demandeurLabel   = r.demander_nom || r.demander_par || '—';
    const receptionLabel   = r.receptionner_nom || r.receptionner_par || '—';

    meta.innerHTML='' +
      '<div class="name">'+(r.numerobon||'—')+' — '+(r.materiel||'')+' ('+(r.unite||'u')+')</div>' +
      '<div class="line">Qté retour/sortie : '+(r.quantite_recu!=null?r.quantite_recu:'—')+' / '+(r.quantite_demander!=null?r.quantite_demander:'—')+' · Chantier : '+(r.chantier||'—')+'</div>' +
      '<div class="line">Date '+(r.date||'—')+' · Demandeur : '+demandeurLabel+' · Récep. : '+receptionLabel+'</div>';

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
function setActive(row){
  var els=listEl.querySelectorAll('.item.is-active');
  for(var i=0;i<els.length;i++) els[i].classList.remove('is-active');
  row.classList.add('is-active');
}
btnMore.addEventListener('click',function(){ currentVisible+=STEP; renderList(cacheRows); });

var debT=null;
function applyFilter(){ load(qEl.value.trim()); }
qEl.addEventListener('input',function(){ if(debT) clearTimeout(debT); debT=setTimeout(applyFilter,160); });
btnFilter.addEventListener('click',applyFilter);

function load(q){
  const fd = new FormData();
  fd.append('action','list');
  fd.append('q', q || '');

  // Si on a ouvert la vue avec ?materiel=ID, on filtre sur ce matériau
  if (typeof MATERIEL_ID_FILTER !== 'undefined' && MATERIEL_ID_FILTER > 0) {
    fd.append('materiaux_id', MATERIEL_ID_FILTER);
  }

  fetch('controllers/traitement_bonderetour.php',{method:'POST',body:fd})
    .then(r => r.text())
    .then(function(txt){
      var d;
      try { d = JSON.parse(txt); } catch(_){ d = null; }
      if(!d || d.status!=='success') throw new Error((d && d.message) || 'Réponse invalide');

      currentVisible = BASE_LIMIT;
      renderList(d.rows || []);

      if((d.rows || []).length){
        var first = listEl.querySelector('.item');
        if(first){ first.click(); }
      } else {
        resetForm();
      }
    })
    .catch(function(e){
      listEl.innerHTML = '';
      emptyEl.style.display = 'block';
      emptyEl.textContent = 'Erreur : ' + (e.message || 'chargement impossible');
    });
}


// ===== Form helpers
function resetForm(){
  form.reset();
  actionEl.value='create'; idEl.value='';
  formTitle.textContent='Nouveau bon'; numMeta.textContent=''; unitHint.textContent='—';
  if(enregistreParEl){
    enregistreParEl.value = CURRENT_USER_NAME || '—';
  }
  if(updateAtEl){
    updateAtEl.value = '—';
  }
}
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

  if(enregistreParEl){
    enregistreParEl.value = x.enregistre_par_nom || (CURRENT_USER_NAME || '—');
  }
  if(updateAtEl){
    updateAtEl.value = x.update_at || '—';
  }

  formTitle.textContent='Modifier le bon';
  numMeta.textContent = x.numerobon? ('N° '+x.numerobon) : '';
}
function loadOne(id){
  const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
  fetch('controllers/traitement_bonderetour.php',{method:'POST',body:fd})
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
   '<div><b>Quantités (retour/sortie) :</b> '+(document.getElementById('quantite_recu').value||'—')+' / '+(document.getElementById('quantite_demander').value||'—')+'</div>'+
   '<div><b>Demandé par :</b> '+getSelTxt('demander_par')+'</div>'+
   '<div><b>Réceptionné par :</b> '+getSelTxt('receptionner_par')+'</div>'+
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
  if(!qd || qd<=0) errs.push('La quantité sortie doit être ≥ 1.');
  if(qr<0) errs.push('La quantité retour ne peut pas être négative.');
  if(qr>qd) errs.push('La quantité retour ne doit pas dépasser la quantité sortie.');
  if(errs.length){ FLASH.open({type:'error',title:'Champs requis',messages:errs}); return; }

  var isUpdate=(actionEl.value==='update' && idEl.value);
  FLASH.open({
    type: 'success', title: isUpdate?'Confirmer la mise à jour':'Confirmation', html: summaryHTML(),
    okLabel: isUpdate?'Mettre à jour':'Enregistrer', cancelLabel: 'Annuler',
    onOk: async function(close){
      btnSave.disabled=true; btnSave.textContent=isUpdate?'Mise à jour…':'Enregistrement…';
      try{
        const fd=new FormData(form);
        const r=await fetch('controllers/traitement_bonderetour.php',{method:'POST',body:fd});
        const txt=await r.text(); var d; try{d=JSON.parse(txt);}catch(_){d=null;}
        if(!r.ok || !d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
        close();
        if(isUpdate){ FLASH.open({type:'success',title:'Mis à jour',messages:['Bon de retour mis à jour.']}); }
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

// ===== Export PDF bon de sortie
if (btnExport) {
  btnExport.addEventListener('click', function () {
    var id = (idEl.value || '').trim();
    if (!id) {
      FLASH.open({
        type: 'error',
        title: 'Aucun bon sélectionné',
        messages: ['Sélectionnez d’abord un bon de sortie dans la liste à gauche avant d’exporter.']
      });
      return;
    }

    var url = '../export/export_bonderetour.php?id=' + encodeURIComponent(id);
    window.open(url, '_blank');
  });
}

// ===== Delete
function confirmDelete(id,label){
  FLASH.open({
    type:'error', title:'Supprimer', messages:[`Supprimer le bon de retour « ${label} » ?`],
    okLabel:'Supprimer', cancelLabel:'Annuler',
    onOk: async function(close){
      try{
        const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
        const r=await fetch('controllers/traitement_bonderetour.php',{method:'POST',body:fd});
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
