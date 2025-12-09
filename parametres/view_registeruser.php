<?php
// parametres/view_registeruser.php
// Bloc 1 : inventaire de profils (architectes, ouvriers, prestataires, etc.)
// Bloc 2 : formulaire de création de compte (table users)
// Bloc 3 : liste des comptes déjà créés

include('../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { header('Location: ../login.php'); exit; }

$SESSION_USER_ID = (int)$_SESSION['user_id'];

// CSRF
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

/* ===== Libellé utilisateur courant (parrain) ===== */
$CURRENT_USER_LABEL = 'Utilisateur #'.$SESSION_USER_ID;
if ($SESSION_USER_ID > 0) {
  if ($st = mysqli_prepare($link,"SELECT TRIM(CONCAT_WS(' ', prenom, nom)) AS label FROM users WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$SESSION_USER_ID);
    mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st);
    if ($r && ($row = mysqli_fetch_assoc($r))) {
      $lab = trim((string)($row['label'] ?? ''));
      if ($lab !== '') $CURRENT_USER_LABEL = $lab;
    }
    mysqli_stmt_close($st);
  }
}

/* ===== Rôles pour le <select> ===== */
$ROLES = [];
if ($st = mysqli_prepare($link,"SELECT id, name FROM roles ORDER BY name ASC")) {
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
<title>Socoexim | Paramètres — Enregistrer un utilisateur</title>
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
.scroll .content{max-height:60vh;overflow:auto;padding:8px 6px 10px;position:relative}

/* search fixé dans les panels */
.search-row{
  position:sticky;
  top:-8px;
  z-index:10;
  padding-bottom:8px;
  background:linear-gradient(180deg,#fff 0%,#fff 80%,rgba(255,255,255,0) 100%);
}

/* barre recherche interne aux panels */
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:7px 10px;box-shadow:0 8px 18px rgba(0,0,0,.04)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs / labels */
label{display:block;margin-bottom:3px;font-size:10px;font-weight:600;color:#4b5563}
.input,input[type="text"],input[type="password"],select,textarea{
  width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:8px 10px;background:#fff;outline:none;font-size:11px
}
input[readonly],textarea[readonly]{background:#f9fafb}
textarea{min-height:110px;resize:vertical}

/* petite ligne info */
.meta{color:var(--muted)}

/* inline input + bouton */
.inline-input{display:flex;align-items:center;gap:6px}
.inline-input input{flex:1}
.btn-mini{
  padding:6px 9px;border-radius:999px;border:0;cursor:pointer;
  font-size:9px;font-weight:700;white-space:nowrap;
  background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);
  color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 4px 10px rgba(0,0,0,.18);
}
.btn-mini:hover{transform:translateY(-1px)}

/* liste */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:6px}
.ico{width:18px;height:18px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}

/* avatar 36px centré */
.avatar{
  width:36px;height:36px;border-radius:999px;overflow:hidden;border:1px solid var(--b);
  background:#f3f4f6;flex:0 0 auto;display:flex;align-items:center;justify-content:center;
  font-weight:800;font-size:13px;color:#4b5563;
}
.avatar img{
  width:100%;
  height:100%;
  display:block;
  object-fit:cover;
}


.profile-photo{
  width:150px;
  height:150px;
  border-radius:999px;
  object-fit:cover;
  border:1px solid #e5e7eb;
  background:#f3f4f6;
}

/* badges type / état */
.badge{
  display:inline-block;
  font-weight:800;
  border-radius:999px;
  padding:3px 8px;
  border:1px solid transparent;
  font-size:10px;
}
.badge.type{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}
.badge.user{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.badge.inactif{background:#fef2f2;border-color:#fecaca;color:#b91c1c}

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

/* Photo de profil dans le formulaire */
.profile-photo{
  width:150px;
  height:150px;
  border-radius:100%;
  object-fit:cover;
  border:2px solid var(--b);
  background:#f3f4f6;
}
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
</style>
</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Ajouter un nouvel utilisateur</b></h2>
    <div class="sub">Sélectionner un profil dans l’inventaire et créer son compte de connexion à la plateforme.</div>
  </div>

  <!-- Chips Slider -->
  <div class="chip-slider" id="chipSlider" tabindex="0" aria-label="Catégories">
    <button class="chip-nav chip-nav--left" aria-label="Précédent">
      <img src="../img/icon_arrowleft.png" alt="←">
    </button>
     <ul class="chip-track">
      <li><button class="chip" onclick="window.location.href='../parametres/view_bloquercompte.php'">Bloquer / débloquer un compte</button></li>
      <li><button class="chip" onclick="window.location.href='../parametres/view_infocompteuser.php'">Infos compte utilisateur</button></li>
      <li><button class="chip" onclick="window.location.href='../parametres/view_registeruser.php'">Enregistrer un utilisateur</button></li>
    </ul>
    <button class="chip-nav chip-nav--right" aria-label="Suivant">
      <img src="../img/icon_arrowright.png" alt="→">
    </button>
  </div>

  <div class="grid2">
    <!-- BLOC 1 : INVENTAIRE PROFILS -->
    <section class="panel scroll">
      <header>
        <strong>Inventaire des profils</strong>
        <span class="meta" id="totalProfilTxt">—</span>
      </header>
      <div class="content">
        <div class="search-row">
          <div class="searchbox">
            <img src="../img/icon_search.png" alt="">
            <input id="qProfil" type="search" placeholder="Rechercher (nom, matricule, type…)" autocomplete="off">
          </div>
        </div>
        <div id="listProfils" class="list"></div>
        <div id="emptyProfils" class="meta" style="display:none;margin-top:10px">Aucun profil trouvé.</div>
        <div class="moreline">
          <button id="btnMoreProfils" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
        </div>
      </div>
    </section>

    <!-- BLOC 2 : FORMULAIRE UTILISATEUR -->
    <section class="panel">
      <header style="gap:8px">
        <strong>Compte utilisateur à créer</strong>
        <span class="meta" id="profilLabel" style="margin-left:auto">Sélectionnez un profil à gauche.</span>
      </header>
      <div class="content" style="max-height:none;overflow:visible;padding:4px 2px 0">
        <form id="fUser" autocomplete="off" style="display:grid;gap:10px">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
          <input type="hidden" id="action" name="action" value="create_user">
          <input type="hidden" id="profil_src" name="profil_src">
          <input type="hidden" id="profil_id" name="profil_id">
          <input type="hidden" id="user_id" name="user_id" value="">
          <input type="hidden" id="parrain_id" name="parrain_id" value="<?= (int)$SESSION_USER_ID ?>">
          <!-- champ photo caché (chemin) -->
          <input type="hidden" id="uPhoto" name="photo">

          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px">
            <button class="btn" type="button" id="btnReset">Vider le formulaire</button>
            <button class="btn" id="btnSave" type="submit">Créer le compte</button>
          </div>

        <!-- Aperçu photo de profil entre les boutons et les champs -->
<div style="display:flex;justify-content:center;margin:8px 0 4px">
  <img id="photoPreview"
       class="profile-photo"
       alt="Photo du profil"
       src="../img/user.png">
</div>

          <div class="meta">Parrain du compte : <b><?= htmlspecialchars($CURRENT_USER_LABEL) ?></b></div>

          <div>
            <label for="role_id">Rôle de l’utilisateur</label>
            <select class="input" id="role_id" name="role_id" required>
              <option value="">— Sélectionner un rôle —</option>
              <?php foreach($ROLES as $r): ?>
                <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
            <div>
              <label for="uNom">Nom</label>
              <input class="input" type="text" id="uNom" name="nom" readonly>
            </div>
            <div>
              <label for="uPrenom">Prénom</label>
              <input class="input" type="text" id="uPrenom" name="prenom" readonly>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
            <div>
              <label for="uEmail">Email</label>
              <input class="input" type="text" id="uEmail" name="email" readonly>
            </div>
            <div>
              <label for="uContact">Contact</label>
              <input class="input" type="text" id="uContact" name="contact" readonly>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px">
            <div>
              <label for="uMatricule">Matricule du compte</label>
              <div class="inline-input">
                <input class="input" type="text" id="uMatricule" name="matricule" placeholder="Généré automatiquement ou saisir…" maxlength="32" disabled>
                <button class="btn-mini" type="button" id="btnGenMatricule" disabled>Générer</button>
              </div>
            </div>
            <div>
              <label for="uCodeSecret">Code secret</label>
              <div class="inline-input">
                <input class="input" type="text" id="uCodeSecret" name="code_secret" placeholder="Code à 5 caractères" maxlength="8">
                <button class="btn-mini" type="button" id="btnGenCodeSecret">Générer</button>
              </div>
            </div>
            <div>
              <label for="uPassword">Mot de passe</label>
              <div class="inline-input">
                <input class="input" type="text" id="uPassword" name="password" placeholder="Définir le mot de passe…" maxlength="255">
                <button class="btn-mini" type="button" id="btnGenPassword">Générer</button>
              </div>
            </div>
          </div>

          <div class="meta" id="profilInfo">Aucun profil sélectionné.</div>
        </form>
      </div>
    </section>
  </div>

  <!-- BLOC 3 : LISTE DES UTILISATEURS -->
  <section class="panel scroll" style="margin-top:14px">
    <header style="gap:8px">
      <strong>Utilisateurs déjà enregistrés</strong>
      <span class="meta" id="totalUserTxt" style="margin-left:auto">—</span>
    </header>
    <div class="content">
      <div class="search-row">
        <div class="searchbox">
          <img src="../img/icon_search.png" alt="">
          <input id="qUser" type="search" placeholder="Filtrer par matricule, nom, rôle, parrain…" autocomplete="off">
        </div>
      </div>
      <div id="listUsers" class="list"></div>
      <div id="emptyUsers" class="meta" style="display:none;margin-top:10px">Aucun utilisateur enregistré.</div>
      <div class="moreline">
        <button id="btnMoreUsers" type="button"><img src="../img/icon_plus.png" alt=""><span>Afficher plus</span></button>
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

// ===== helpers
function esc(s){return (s||'').toString().replace(/[&<>"']/g,function(m){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])});}
function debounce(fn,delay){let to=null;return function(){const args=arguments,ctx=this;clearTimeout(to);to=setTimeout(()=>fn.apply(ctx,args),delay||200);};}
function fmtDateShort(s){s=(s||'').toString(); if(!s) return '—'; return s.replace('T',' ').slice(0,16);}
function profilTypeLabel(src){
  switch((src||'').toLowerCase()){
    case 'architectes':return 'Architecte';
    case 'ouvriers':return 'Ouvrier';
    case 'prestataires':return 'Prestataire';
    case 'gestionnairedestocks':return 'Gest. stock';
    case 'assistantdirections':return 'Assistant direction';
    case 'chauffeurs':return 'Chauffeur';
    case 'comptables':return 'Comptable';
    default:return src||'Profil';
  }
}
function randomCode(len){
  const chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let out=''; for(let i=0;i<len;i++) out+=chars.charAt(Math.floor(Math.random()*chars.length));
  return out;
}

// ===== DOM refs
const listProfilsEl=document.getElementById('listProfils');
const emptyProfilsEl=document.getElementById('emptyProfils');
const totalProfilTxt=document.getElementById('totalProfilTxt');
const qProfilEl=document.getElementById('qProfil');
const btnMoreProfils=document.getElementById('btnMoreProfils');

const fUser=document.getElementById('fUser');
const btnSave=document.getElementById('btnSave');
const btnReset=document.getElementById('btnReset');
const profilLabelEl=document.getElementById('profilLabel');
const profilInfoEl=document.getElementById('profilInfo');

const profilSrcEl=document.getElementById('profil_src');
const profilIdEl=document.getElementById('profil_id');
const roleEl=document.getElementById('role_id'); // <== ajout


const uNomEl=document.getElementById('uNom');
const uPrenomEl=document.getElementById('uPrenom');
const uEmailEl=document.getElementById('uEmail');
const uContactEl=document.getElementById('uContact');
const uPhotoEl=document.getElementById('uPhoto');           // input hidden
const photoPreviewEl=document.getElementById('photoPreview'); // img preview
const uMatriculeEl=document.getElementById('uMatricule');
const uCodeSecretEl=document.getElementById('uCodeSecret');
const uPasswordEl=document.getElementById('uPassword');


const btnGenMatricule=document.getElementById('btnGenMatricule');
const btnGenCodeSecret=document.getElementById('btnGenCodeSecret');
const btnGenPassword=document.getElementById('btnGenPassword');

const listUsersEl=document.getElementById('listUsers');
const emptyUsersEl=document.getElementById('emptyUsers');
const totalUserTxt=document.getElementById('totalUserTxt');
const qUserEl=document.getElementById('qUser');
const btnMoreUsers=document.getElementById('btnMoreUsers');

// ===== caches / pagination
const BASE_LIMIT=30, STEP=10;
let PROFILS_CACHE=[], PROFILS_VISIBLE=BASE_LIMIT;
let USERS_CACHE=[], USERS_VISIBLE=BASE_LIMIT;

// ===== sélection visuelle
function setActiveProfil(rowEl){
  const act=listProfilsEl.querySelectorAll('.item.is-active');
  for(let i=0;i<act.length;i++) act[i].classList.remove('is-active');
  if(rowEl) rowEl.classList.add('is-active');
}

// ===== rendu profils
function renderProfils(items){
  PROFILS_CACHE=items||[];
  totalProfilTxt.textContent='Total : '+PROFILS_CACHE.length;
  listProfilsEl.innerHTML='';

  if(!PROFILS_CACHE.length){
    emptyProfilsEl.style.display='block';
    emptyProfilsEl.textContent='Aucun profil trouvé.';
    btnMoreProfils.disabled=true;
    return;
  }
  emptyProfilsEl.style.display='none';

  const subset=PROFILS_CACHE.slice(0,PROFILS_VISIBLE);
  subset.forEach(function(r){
    const row=document.createElement('div');
    row.className='item';
    row.dataset.src=r.src;
    row.dataset.id=r.id;

    // ==== AVATAR AVEC PHOTO ====
    const av=document.createElement('div');
    av.className='avatar';

    let photoSrc = '../img/user.png';
    if (r.photo && r.photo.trim() !== '') {
      photoSrc = '../' + r.photo.replace(/^\.?\//,'');
    }

    const img = document.createElement('img');
    img.src = photoSrc;
    img.alt = (r.name || r.matricule || 'Photo profil');
    av.appendChild(img);
    // ============================

    let line1=esc(r.name||'');
    let line2=(r.matricule?esc(r.matricule)+' • ':'')+esc(r.email||'');
    let line3=''+profilTypeLabel(r.src);
    if(r.updated_at) line3+=' • '+fmtDateShort(r.updated_at);

    const meta=document.createElement('div');
    meta.style.minWidth='0';
    meta.innerHTML=
      '<div class="name">'+line1+'</div>'+ 
      '<div class="line"><span class="meta">'+line2+'</span></div>'+
      '<div class="line"><span class="meta">'+esc(line3)+'</span></div>';

    const right=document.createElement('div');
    right.className='right';
    const badge=document.createElement('span');
    badge.className='badge type';
    badge.textContent=profilTypeLabel(r.src);
    right.appendChild(badge);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    row.addEventListener('click',function(){
      setActiveProfil(row);
      selectProfil(r);
    });

    listProfilsEl.appendChild(row);
  });

  btnMoreProfils.disabled=(PROFILS_VISIBLE>=PROFILS_CACHE.length);
}


// ===== reset formulaire
function resetForm(){
  fUser.reset();
  profilSrcEl.value='';
  profilIdEl.value='';
  profilLabelEl.textContent='Sélectionnez un profil à gauche.';
  profilInfoEl.textContent='Aucun profil sélectionné.';

  // vider le chemin stocké et remettre la photo par défaut
  if(uPhotoEl) uPhotoEl.value='';
  if(photoPreviewEl) photoPreviewEl.src='../img/user.png';
}


// ===== pré-remplir depuis profil
function selectProfil(r){
  profilSrcEl.value=r.src||'';
  profilIdEl.value=r.id||'';

  const full=(r.name||'').toString().trim();
  const parts=full.split(/\s+/);
  let prenom='', nom='';
  if(parts.length>1){
    prenom=parts[0];
    nom=parts.slice(1).join(' ');
  }else{
    nom=full;
  }

  uNomEl.value=nom;
  uPrenomEl.value=prenom;
  uEmailEl.value=r.email||'';
  uContactEl.value=r.contact||'';

  // on stocke le chemin brut dans la BDD (sans ../)
  uPhotoEl.value = r.photo || '';

  // pour l'affichage, on ajoute ../ et fallback sur ../img/user.png
  let previewSrc = '../img/user.png';
  if(r.photo && r.photo.trim() !== ''){
    previewSrc = '../' + r.photo.replace(/^\.?\//,'');
  }
  if(photoPreviewEl) photoPreviewEl.src = previewSrc;

  profilLabelEl.textContent=profilTypeLabel(r.src)+' • '+(r.matricule||'');

  let info='Matricule profil : '+(r.matricule||'—');
  if(r.updated_at) info+=' • Dernière mise à jour : '+fmtDateShort(r.updated_at);
  profilInfoEl.textContent=info;

  // ====== IMPORTANT : matricule du compte = matricule du profil ======
  uMatriculeEl.value = (r.matricule && r.matricule.trim() !== '') ? r.matricule : '';
  // (le bouton "Générer" reste pour changer manuellement si besoin)

  // on continue à générer automatiquement code secret + mot de passe seulement
  uCodeSecretEl.value = randomCode(5);
  uPasswordEl.value = randomCode(8);
}



// ===== loaders AJAX
function loadProfils(q){
  const fd=new FormData();
  fd.append('action','list_profils');
  fd.append('q',q||'');

  fetch('controllers/traitement_registeruser.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      PROFILS_VISIBLE=BASE_LIMIT;
      renderProfils(d.rows||[]);
    })
    .catch(e=>{
      listProfilsEl.innerHTML='';
      emptyProfilsEl.style.display='block';
      emptyProfilsEl.textContent='Erreur : '+(e.message||'chargement impossible');
      btnMoreProfils.disabled=true;
    });
}

function loadUsers(q){
  const fd=new FormData();
  fd.append('action','list_users');
  fd.append('q',q||'');

  fetch('controllers/traitement_registeruser.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(txt=>{
      let d; try{d=JSON.parse(txt);}catch(e){d=null;}
      if(!d || d.status!=='success') throw new Error((d&&d.message)||'Réponse invalide');
      USERS_CACHE=d.rows||[];
      USERS_VISIBLE=BASE_LIMIT;
      renderUsers();
    })
    .catch(e=>{
      listUsersEl.innerHTML='';
      emptyUsersEl.style.display='block';
      emptyUsersEl.textContent='Erreur : '+(e.message||'chargement impossible');
      btnMoreUsers.disabled=true;
    });
}

// ===== rendu utilisateurs
function renderUsers(){
  const items=USERS_CACHE||[];
  totalUserTxt.textContent='Total : '+items.length;
  listUsersEl.innerHTML='';

  if(!items.length){
    emptyUsersEl.style.display='block';
    emptyUsersEl.textContent='Aucun utilisateur enregistré.';
    btnMoreUsers.disabled=true;
    return;
  }
  emptyUsersEl.style.display='none';

  const subset=items.slice(0,USERS_VISIBLE);
  subset.forEach(function(u){
    const row=document.createElement('div');
    row.className='item';

    // ==== AVATAR AVEC PHOTO ====
    const av=document.createElement('div');
    av.className='avatar';

    let photoSrc = '../img/user.png';
    if (u.photo && u.photo.trim() !== '') {
      photoSrc = '../' + u.photo.replace(/^\.?\//,'');
    }

    const img = document.createElement('img');
    img.src = photoSrc;
    img.alt = ((u.nom||'') + ' ' + (u.prenom||'')).trim() || 'Utilisateur';
    av.appendChild(img);
    // ============================

    const meta=document.createElement('div');
    meta.style.minWidth='0';

    const fullName=(u.nom||'')+(u.prenom?(' '+u.prenom):'');
    const titre=(u.matricule?esc(u.matricule)+' — ':'')+esc(fullName||('Utilisateur #'+u.id));

    let line2='';
    if(u.role_name) line2+=u.role_name;
    if(u.email){ line2+=(line2?' • ':'')+u.email; }
    if(typeof u.active!=='undefined'){
      line2+=(line2?' • ':'')+(u.active==1?'Actif':'Inactif');
    }

    let parrain='—';
    if(u.parrain_name || u.parrain_matricule){
      parrain='';
      if(u.parrain_matricule) parrain+=u.parrain_matricule+' — ';
      parrain+=(u.parrain_name||'');
    }

    let line3='Parrain : '+parrain;
    if(u.created_at){
      line3+=' • Créé le '+fmtDateShort(u.created_at);
    }

    meta.innerHTML=
      '<div class="name">'+titre+'</div>'+
      '<div class="line"><span class="meta">'+esc(line2)+'</span></div>'+
      '<div class="line"><span class="meta">'+esc(line3)+'</span></div>';

    const right=document.createElement('div');
    right.className='right';
    const badge=document.createElement('span');
    badge.className='badge user'+(u.active==1?'':' inactif');
    badge.textContent=(u.active==1?'Utilisateur':'Inactif');
    right.appendChild(badge);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);

    listUsersEl.appendChild(row);
  });

  btnMoreUsers.disabled=(USERS_VISIBLE>=USERS_CACHE.length);
}


// ===== events
btnMoreProfils.addEventListener('click',function(){ PROFILS_VISIBLE+=STEP; renderProfils(PROFILS_CACHE); });
btnMoreUsers.addEventListener('click',function(){ USERS_VISIBLE+=STEP; renderUsers(); });

qProfilEl.addEventListener('input',debounce(function(){ loadProfils(qProfilEl.value.trim()); },200));
qUserEl.addEventListener('input',debounce(function(){ loadUsers(qUserEl.value.trim()); },200));

btnGenMatricule.addEventListener('click',function(){ uMatriculeEl.value=randomCode(5); });
btnGenCodeSecret.addEventListener('click',function(){ uCodeSecretEl.value=randomCode(5); });
btnGenPassword.addEventListener('click',function(){ uPasswordEl.value=randomCode(8); });

btnReset.addEventListener('click',function(){ resetForm(); });

// ===== submit
fUser.addEventListener('submit',function(e){
  e.preventDefault();

  const src=(profilSrcEl.value||'').trim();
  const pid=(profilIdEl.value||'').trim();
  const roleId=(roleEl.value||'').trim();
  const matricule=(uMatriculeEl.value||'').trim();
  const codeSecret=(uCodeSecretEl.value||'').trim();
  const pwd=(uPasswordEl.value||'').trim();
  const nom=(uNomEl.value||'').trim();

  if(!src || !pid){
    FLASH.open({type:'error',title:'Profil manquant',messages:['Sélectionnez d’abord un profil dans l’inventaire.']});
    return;
  }
  if(!roleId){
    FLASH.open({type:'error',title:'Rôle manquant',messages:['Sélectionnez un rôle pour le compte.']});
    return;
  }
  if(!matricule || matricule.length<3){
    FLASH.open({type:'error',title:'Matricule invalide',messages:['Le matricule du compte est requis (au moins 3 caractères).']});
    return;
  }
  if(!codeSecret || codeSecret.length<3){
    FLASH.open({type:'error',title:'Code secret invalide',messages:['Le code secret est requis.']});
    return;
  }
  if(!pwd || pwd.length<4){
    FLASH.open({type:'error',title:'Mot de passe invalide',messages:['Le mot de passe est requis (au moins 4 caractères).']});
    return;
  }

  const recap = `
    <div><b>Confirmer la création du compte</b> ?</div>
    <ul>
      <li>Profil source : <b>${esc(profilTypeLabel(src))}</b></li>
      <li>Matricule compte : <b>${esc(matricule)}</b></li>
      <li>Nom : <b>${esc(nom||'—')}</b></li>
    </ul>`;

  FLASH.open({
    type:'success',
    title:'Créer ce compte ?',
    html:recap,
    okLabel:'Créer',
    cancelLabel:'Annuler',
    onOk:function(close){
      btnSave.disabled=true;
      btnSave.textContent='Création…';

      const fd = new FormData(fUser);
      fd.set('action','create_user');

      fetch('controllers/traitement_registeruser.php',{method:'POST',body:fd})
        .then(r=>r.text())
        .then(txt=>{
          let d; try{d=JSON.parse(txt);}catch(e){d=null;}
          if(!d || d.status!=='success') throw new Error((d&&d.message)||txt.slice(0,300));
          close();
          FLASH.open({type:'success',title:'Compte créé',messages:['Utilisateur enregistré (#'+d.user_id+').']});
          resetForm();
          setActiveProfil(null);
          loadUsers(qUserEl.value.trim());
        })
        .catch(err=>{
          close();
          FLASH.open({type:'error',title:'Erreur',messages:[err.message||'Échec de la création du compte.']});
        })
        .finally(()=>{
          btnSave.disabled=false;
          btnSave.textContent='Créer le compte';
        });
    }
  });
});

// init
resetForm();
loadProfils('');
loadUsers('');
</script>
</body>
</html>
