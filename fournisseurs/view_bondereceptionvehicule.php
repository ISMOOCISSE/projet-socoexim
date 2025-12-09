<?php
// fournisseurs/view_bondereceptionvehicule.php
include('../php/verify_session.php'); // $link + session
include('../notifications/notif_counters.php');
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { header('Location: ../connexion/connexion.php'); exit; }

/* ===== Helpers DB ===== */
function qrows(mysqli $link, string $sql): array {
  $arr=[]; if($rs=mysqli_query($link,$sql)){ while($r=$rs->fetch_assoc()) $arr[]=$r; }
  return $arr;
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
$VEHICULES = qrows($link, "
  SELECT
    id,
    COALESCE(NULLIF(nom,''), CONCAT('Véhicule #',id)) AS name,
    'vehicule' AS unite
  FROM vehicule
  ORDER BY name ASC
");
$FOURS     = qrows($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Fournisseur #',id)) AS lib FROM fournisseurs ORDER BY lib ASC");

/* Inventaire de profils (réceptionné par) via matricule */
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


/* Bon de commande sélectionné (via la vue de vérification) */
$BONCMD_ID = (int)($_SESSION['selected_bondecommandevehicule_id'] ?? 0);

$BONCMD_DEFAULTS = [
  'chantier_id'       => null,
  'vehicule_id'       => null,
  'fournisseur_id'    => null,
  'quantite_demander' => null,
  'description'       => '',
  'numerobon'         => '',
];

if ($BONCMD_ID > 0) {
  $sql = "SELECT b.*,
                 ch.name AS chantier_name,
                 v.nom  AS vehicule_name,
                 f.name AS fournisseur_name
          FROM fournisseurs_bondecommandevehicule b
          LEFT JOIN chantiers   ch ON ch.id = b.chantier_id
          LEFT JOIN vehicule    v  ON v.id = b.vehicule_id
          LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
          WHERE b.id = ? LIMIT 1";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $BONCMD_ID);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($r = mysqli_fetch_assoc($res))) {
      $BONCMD_DEFAULTS = [
        'chantier_id'       => (int)$r['chantier_id'],
        'vehicule_id'       => (int)$r['vehicule_id'],
        'fournisseur_id'    => (int)$r['fournisseur_id'],
        'quantite_demander' => (int)$r['quantite_demander'],
        'description'       => (string)($r['description'] ?? ''),
        'numerobon'         => (string)($r['numerobon'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
  }
}


?>
<!doctype html>
<html lang="fr"> 
<head> 
<meta charset="utf-8">
<title>Catalogue — Bon de réception</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="../img/icon.png" sizes="32x32">
<style>
:root{--b:#e5e7eb;--muted:#6b7280}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:linear-gradient(0deg,#ced0d3 0%,#dee0e3 30%,#f7f8fc 65%,#fff 100%);background-attachment:fixed;font:11px system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial;color:#111}
.wrap{max-width:1200px;margin:0 auto;padding:18px 22px 40px}
h2{margin:0 0 2px;font-size:20px;line-height:1.15}
.sub{color:var(--muted)}

/* panneaux */
.panel{background:#fff;border:1px solid var(--b);border-radius:16px;padding:16px;box-shadow:0 12px 28px rgba(0,0,0,.06)}
.panel>header{display:flex;justify-content:space-between;align-items:center;padding:0 0 12px;border-bottom:1px solid var(--b);margin:-4px 0 12px}
.grid2{display:grid;grid-template-columns:360px 1fr;gap:12px}
@media (max-width:740px){.grid2{grid-template-columns:1fr}}
.scroll .content{height:57vh;overflow:auto;padding:8px 6px 10px}

/* barre recherche */
.toolbar{display:flex;align-items:center;gap:10px;margin:12px 0 14px}
.searchbox{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 10px 24px rgba(0,0,0,.05)}
.searchbox img{width:14px;height:14px;opacity:.6}
.searchbox input{flex:1;border:none;outline:none;font-size:11px;background:transparent}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border:0;border-radius:14px;cursor:pointer;color:#fff;background:linear-gradient(0deg,#000 10%,#2e2e2e 65%,#474747 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 6px 18px rgba(0,0,0,.18);font-weight:700}

/* inputs */
.input,input[type="text"],input[type="date"],input[type="number"],select,textarea{width:100%;border:1px solid #e8e8e8;border-radius:.35rem;padding:10px;background:#fff;outline:none;font-size:11px}
select{appearance:auto} textarea{min-height:90px;resize:vertical}

/* liste gauche */
.list{display:flex;flex-direction:column;gap:8px}
.item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--b);border-radius:14px;padding:10px 12px;box-shadow:0 8px 20px rgba(0,0,0,.06);cursor:pointer;color:inherit;text-decoration:none}
.item:hover{transform:translateY(-1px)}
.item.is-active{outline:2px solid #111;outline-offset:0}
.avatar{width:44px;height:44px;border-radius:999px;overflow:hidden;border:1px solid var(--b);background:#f1f5f9;flex:0 0 auto;display:flex;align-items:center;justify-content:center;font-weight:800}
.avatar img{width:100%;height:100%;display:block;object-fit:cover}
.name{font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.metaCol{display:flex;flex-direction:column;gap:3px;min-width:0}
.line{color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.right{margin-left:auto;display:flex;align-items:center;gap:10px}
.ico{width:20px;height:20px;display:block;cursor:pointer;opacity:.95}
.ico:hover{opacity:1;transform:scale(1.05)}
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
.meta{color:var(--muted)}

/* Statuts */
.status-pill{
  display:inline-flex;
  align-items:center;
  padding:3px 8px;
  border-radius:999px;
  font-size:9px;
  font-weight:600;
  border:1px solid transparent;
  white-space:nowrap;
}
.status-attente{
  background:#FFF7ED;
  border-color:#FDBA74;
  color:#C2410C;
}
.status-receptionner{
  background:#DCFCE7;
  border-color:#4ADE80;
  color:#166534;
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

.badge-role{
  background:#eef2ff;
  border-color:#c7d2fe;
  color:#1d4ed8;
}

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

<script>
// Données utilisables en JS
const CURRENT_USER_NAME = <?= json_encode($currentUserName) ?>;
const BON_CMD_ID        = <?= (int)$BONCMD_ID ?>;
const BON_CMD_DEFAULTS  = <?= json_encode($BONCMD_DEFAULTS, JSON_UNESCAPED_UNICODE) ?>;
</script>

</head>
<body>
<div class="wrap">
  <div>
    <h2><b>Bon de réception (véhicule)</b></h2>
    <div class="sub">Gérer les entrées de stock (numéro auto, enregistré par le personnel).</div>
  </div>

  <div class="toolbar">
    <div class="searchbox">
      <img src="../img/icon_search.png" alt="">
      <input id="q" type="search" placeholder="Rechercher (numéro, chantier, matériel, fournisseur, réceptionneur…)" autocomplete="off">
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
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondereceptionmateriaux.php'">
      Reception des commandes de matériaux
      <?php if (!empty($NOTIF['bondereception']['materiaux'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondereception']['materiaux']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondereceptionvehicule.php'">
      Reception des commandes de vehicule
      <?php if (!empty($NOTIF['bondereception']['vehicules'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondereception']['vehicules']; ?></span>
      <?php endif; ?>
    </button>
  </li>

  <li>
    <button class="chip" onclick="window.location.href='../fournisseurs/view_bondereceptionoutil.php'">
      Reception des commandes d'outil
      <?php if (!empty($NOTIF['bondereception']['outils'])): ?>
        <span class="badge-notif"><?= $NOTIF['bondereception']['outils']; ?></span>
      <?php endif; ?>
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
        <div id="empty" class="meta" style="display:none;margin-top:10px">Aucun bon de réception enregistré pour le bon de commande sélèctionné.</div>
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
  <input type="hidden" name="bondecommandevehicule_id"
         id="bondecommandevehicule_id"
         value="<?= (int)$BONCMD_ID ?>">

  <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:4px;flex-wrap:wrap">
    <button class="btn" type="button" id="btnNew">Nouveau</button>
    <button class="btn" type="button" id="btnExport">Exporter</button>
    <button class="btn" type="button" id="btnPreview">Vérifier</button>
    <button class="btn" id="btnSave" type="submit">Enregistrer</button>
  </div>

  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <div style="flex:1 1 220px;min-width:220px">
      <label class="meta" style="display:block;margin-bottom:6px">Date de réception</label>
      <input class="input" type="date" name="date" id="date">
    </div>
    <div style="flex:1 1 220px;min-width:220px">
      <label class="meta" style="display:block;margin-bottom:6px">Chantier</label>
      <select class="input" name="chantier_id" id="chantier_id">
        <option value="">— Sélectionner —</option>
        <?php foreach($CHANTIERS as $c): ?>
          <option value="<?= (int)$c['id'] ?>"
            <?= ($BONCMD_DEFAULTS['chantier_id'] == (int)$c['id']) ? 'selected' : '' ?>>
            <?= esc($c['lib']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <div style="flex:1 1 260px;min-width:220px">
      <label class="meta" style="display:block;margin-bottom:6px">Véhicule</label>
      <select class="input" name="vehicule_id" id="vehicule_id">
        <option value="">— Sélectionner —</option>
        <?php foreach($VEHICULES as $v): ?>
          <option value="<?= (int)$v['id'] ?>"
                  data-unite="<?= esc($v['unite']) ?>"
                  <?= ($BONCMD_DEFAULTS['vehicule_id'] == (int)$v['id']) ? 'selected' : '' ?>>
            <?= esc($v['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex:1 1 260px;min-width:220px">
      <label class="meta" style="display:block;margin-bottom:6px">Fournisseur</label>
      <select class="input" name="fournisseur_id" id="fournisseur_id">
        <option value="">— Sélectionner —</option>
        <?php foreach($FOURS as $f): ?>
          <option value="<?= (int)$f['id'] ?>"
            <?= ($BONCMD_DEFAULTS['fournisseur_id'] == (int)$f['id']) ? 'selected' : '' ?>>
            <?= esc($f['lib']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div style="flex:1 1 160px;min-width:160px">
      <label class="meta" style="display:block;margin-bottom:6px">Quantité demandée</label>
      <input class="input" type="number" min="1" step="1"
             name="quantite_demander" id="quantite_demander"
             placeholder="Ex: 1"
             value="<?= $BONCMD_DEFAULTS['quantite_demander'] ? (int)$BONCMD_DEFAULTS['quantite_demander'] : '' ?>" readonly>
    </div>
    <div style="flex:1 1 160px;min-width:160px">
      <label class="meta" style="display:block;margin-bottom:6px">Quantité reçue</label>
      <input class="input" type="number" min="0" step="1" name="quantite_recu" id="quantite_recu" placeholder="Ex: 1">
    </div>
    <div class="meta" id="unitHint" style="padding:0 6px 8px">—</div>
  </div>

  <div>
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

  <div>
    <label class="meta" style="display:block;margin-bottom:6px">Description</label>
    <textarea class="input" name="description" id="description"
              placeholder="Détails utiles (références, BL, observations...)"><?= esc($BONCMD_DEFAULTS['description']) ?></textarea>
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
const FLASH = (() => {
  const o = document.getElementById('flashOverlay'),
        t = document.getElementById('flashTitle'),
        c = document.getElementById('flashContent'),
        i = o.querySelector('header img.icon'),
        ok = document.getElementById('flashOk'),
        ca = document.getElementById('flashCancel'),
        cl = document.getElementById('flashClose');
  if (!o) return { open: () => {}, close: () => {} };
  let cb = null;
  function open({
    type='success',
    title='Information',
    messages=[],
    html='',
    okLabel='OK',
    cancelLabel='Fermer',
    onOk=null
  } = {}) {
    i.src = type === 'success' ? '../img/icon_valide.png' : '../img/icon_annuler.png';
    t.textContent = title;
    c.innerHTML = html || '';
    if (!html) {
      if (messages && messages.length) {
        if (messages.length === 1) {
          c.innerHTML = '<p>' + messages[0] + '</p>';
        } else {
          c.innerHTML = '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
        }
      }
      if (!messages.length) {
        c.innerHTML = '<p>—</p>';
      }
    }
    ok.textContent = okLabel;
    ca.textContent = cancelLabel;
    cb = typeof onOk === 'function' ? onOk : null;
    o.style.display = 'flex';
    o.classList.add('open');
    o.setAttribute('aria-hidden','false');
  }
  function close() {
    o.classList.remove('open');
    o.setAttribute('aria-hidden','true');
    o.style.display = 'none';
    cb = null;
  }
  ok?.addEventListener('click', () => {
    if (cb) {
      const f = cb;
      cb = null;
      f(close);
    } else {
      close();
    }
  });
  ca?.addEventListener('click', close);
  cl?.addEventListener('click', close);
  o?.addEventListener('click', e => {
    if (e.target === o) close();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') close();
  });
  return { open, close };
})();

// ===== Utils
function normalizePhoto(p) {
  p = (p || '').trim();
  if (!p) return '../img/user.png';
  if (/^https?:\/\//i.test(p)) return p;
  if (/^(\.\.\/|\.\/)/.test(p)) return p;
  if (p[0] === '/') return '..' + p;
  return '../' + p.replace(/^\/+/, '');
}

function statusInfoFromRow(r) {
  // On lit le statut renvoyé par l’API (bondereception_vehicule.statut)
  const raw = (r.statut || '').toString().toLowerCase().trim();

  // Cas “réceptionné”
  if (
    raw === 'receptionner' ||
    raw === 'réceptionner' ||
    raw === 'receptionne' ||
    raw === 'réceptionné' ||
    raw === 'receptionné'
  ) {
    return {
      label: 'Réceptionné',
      cls: 'status-pill status-receptionner'
    };
  }

  // Cas “en attente” explicite
  if (raw === 'attente' || raw === 'en attente') {
    return {
      label: 'En attente',
      cls: 'status-pill status-attente'
    };
  }

  // Fallback
  const qd = Number(r.quantite_demander || 0);
  const qr = Number(r.quantite_recu || 0);
  if (qd > 0 && qr >= qd) {
    return {
      label: 'Réceptionné',
      cls: 'status-pill status-receptionner'
    };
  }

  return {
    label: 'En attente',
    cls: 'status-pill status-attente'
  };
}

const listEl   = document.getElementById('list'),
      emptyEl  = document.getElementById('empty'),
      qEl      = document.getElementById('q');
const btnFilter = document.getElementById('btnFilter'),
      btnMore   = document.getElementById('btnMore'),
      totalTxt  = document.getElementById('totalTxt');
const form     = document.getElementById('f'),
      actionEl = document.getElementById('action'),
      idEl     = document.getElementById('id');
const formTitle = document.getElementById('formTitle'),
      numMeta   = document.getElementById('numMeta');
const vehSel   = document.getElementById('vehicule_id'),
      unitHint = document.getElementById('unitHint');
const btnSave    = document.getElementById('btnSave'),
      btnPreview = document.getElementById('btnPreview'),
      btnNew     = document.getElementById('btnNew'),
      btnExport  = document.getElementById('btnExport');
const enregistreParEl = document.getElementById('enregistre_par');
const updateAtEl      = document.getElementById('update_at');

vehSel?.addEventListener('change', () => {
  const u = vehSel.options[vehSel.selectedIndex]?.dataset?.unite || 'véhicule';
  unitHint.textContent = 'Unité : ' + u;
});

// ===== Liste
const BASE_LIMIT = 12,
      STEP        = 12;
let currentVisible = BASE_LIMIT;
let cacheRows      = [];

function renderList(items) {
  cacheRows = items || [];
  totalTxt.textContent = 'Total : ' + cacheRows.length;
  listEl.innerHTML = '';
  if (!cacheRows.length) {
    emptyEl.style.display = 'block';
    btnMore.disabled = true;
    return;
  }
  emptyEl.style.display = 'none';

  const filtered = qEl.value.trim() ? cacheRows : cacheRows.slice(0, currentVisible);
  for (const r of filtered) {
    const row = document.createElement('div');
    row.className = 'item';
    row.dataset.id = r.id;

    const av = document.createElement('div');
    av.className = 'avatar';
    av.innerHTML = `<img src="${normalizePhoto(r.user_photo)}" alt="">`; // photo du fournisseur

    const meta = document.createElement('div');
    meta.className = 'metaCol';
    meta.innerHTML = `
      <div class="name">${(r.numerobon || '—')} — ${(r.vehicule || '').substring(0,60)}</div>
      <div class="line">Qté ${r.quantite_recu ?? '—'} / ${r.quantite_demander ?? '—'} · Fournisseur : ${r.fournisseur || '—'}</div>
      <div class="line">Chantier : ${r.chantier || '—'} · Date ${(r.date || '—')}</div>
    `;

    const right = document.createElement('div');
    right.className = 'right';

    const st = statusInfoFromRow(r);
    const badge = document.createElement('span');
    badge.className = st.cls;
    badge.textContent = st.label;
    right.appendChild(badge);

    const del = document.createElement('img');
    del.src = '../img/icon_poubelle.png';
    del.className = 'ico';
    del.title = 'Supprimer';
    del.addEventListener('click', ev => {
      ev.stopPropagation();
      confirmDelete(r.id, r.numerobon || ('#' + r.id));
    });
    right.appendChild(del);

    row.appendChild(av);
    row.appendChild(meta);
    row.appendChild(right);
    row.addEventListener('click', () => {
      setActive(row);
      loadOne(r.id);
    });
    listEl.appendChild(row);
  }
  btnMore.disabled = (qEl.value.trim() !== '') || (currentVisible >= cacheRows.length);
}

function setActive(row) {
  listEl.querySelectorAll('.item.is-active').forEach(x => x.classList.remove('is-active'));
  row.classList.add('is-active');
}

btnMore.addEventListener('click', () => {
  currentVisible += STEP;
  renderList(cacheRows);
});

let aborter = null;
function load(q = '') {
  if (aborter) aborter.abort();
  aborter = new AbortController();
  const fd = new FormData();
  fd.append('action','list');
  fd.append('q',q);
  fetch('controllers/traitement_bondereceptionvehicule.php', { method:'POST', body:fd, signal:aborter.signal })
    .then(r => r.text())
    .then(txt => {
      let d;
      try { d = JSON.parse(txt); } catch(_) { d = null; }
      if (!d || d.status !== 'success') throw new Error((d && d.message) || 'Réponse invalide');
      currentVisible = BASE_LIMIT;
      renderList(d.rows || []);
      if ((d.rows || []).length) {
        const first = listEl.querySelector('.item');
        if (first) { first.click(); }
      } else {
        resetForm();
      }
    })
    .catch(e => {
      listEl.innerHTML = '';
      emptyEl.style.display = 'block';
      emptyEl.textContent = 'Erreur : ' + (e.message || 'chargement impossible');
    });
}
let debT;
const applyFilter = () => load(qEl.value.trim());
qEl.addEventListener('input', () => {
  clearTimeout(debT);
  debT = setTimeout(applyFilter,160);
});
btnFilter.addEventListener('click', applyFilter);

function applyBonCmdDefaults() {
  if (!BON_CMD_ID || !BON_CMD_DEFAULTS) return;

  const bc = BON_CMD_DEFAULTS;

  const bcInput = document.getElementById('bondecommandevehicule_id');
  if (bcInput) bcInput.value = BON_CMD_ID;

  if (bc.chantier_id)    document.getElementById('chantier_id').value    = String(bc.chantier_id);
  if (bc.vehicule_id)    document.getElementById('vehicule_id').value    = String(bc.vehicule_id);
  if (bc.fournisseur_id) document.getElementById('fournisseur_id').value = String(bc.fournisseur_id);
  if (bc.quantite_demander !== null && bc.quantite_demander !== undefined) {
    document.getElementById('quantite_demander').value = bc.quantite_demander;
  }
  if (bc.description) {
    document.getElementById('description').value = bc.description;
  }

  const opt = document.querySelector('#vehicule_id option:checked');
  const u   = (opt && opt.dataset ? (opt.dataset.unite || 'véhicule') : 'véhicule');
  unitHint.textContent = 'Unité : ' + u;

  if (bc.numerobon && numMeta) {
    numMeta.textContent = 'Bon de commande : ' + bc.numerobon;
  }
}

// ===== Form helpers
function resetForm() {
  form.reset();
  actionEl.value = 'create';
  idEl.value     = '';

  formTitle.textContent = 'Nouveau bon';
  if (BON_CMD_DEFAULTS && BON_CMD_DEFAULTS.numerobon) {
    numMeta.textContent = 'Bon de commande : ' + BON_CMD_DEFAULTS.numerobon;
  } else {
    numMeta.textContent = '';
  }

  unitHint.textContent = '—';

  if (enregistreParEl) {
    enregistreParEl.value = CURRENT_USER_NAME || '—';
  }
  if (updateAtEl) {
    updateAtEl.value = '—';
  }

  applyBonCmdDefaults();
}
btnNew.addEventListener('click', resetForm);

function fillForm(x) {
  actionEl.value = 'update';
  idEl.value     = x.id || '';
  document.getElementById('date').value        = x.date || '';
  document.getElementById('chantier_id').value = x.chantier_id || '';
  document.getElementById('vehicule_id').value = x.vehicule_id || '';
  document.getElementById('fournisseur_id').value = x.fournisseur_id || '';
  document.getElementById('quantite_demander').value = x.quantite_demander ?? '';
  document.getElementById('quantite_recu').value     = x.quantite_recu ?? '';
  document.getElementById('receptionner_par').value  = x.receptionner_par || '';
  document.getElementById('description').value       = x.description || '';

  const bcInput = document.getElementById('bondecommandevehicule_id');
  if (bcInput) {
    bcInput.value = x.bondecommandevehicule_id || BON_CMD_ID || '';
  }

  const u = document.querySelector('#vehicule_id option:checked')?.dataset?.unite || 'véhicule';
  unitHint.textContent = 'Unité : ' + u;

  if (enregistreParEl) {
    enregistreParEl.value = x.enregistre_par_nom || (CURRENT_USER_NAME || '—');
  }
  if (updateAtEl) {
    updateAtEl.value = x.update_at || '—';
  }

  formTitle.textContent = 'Modifier le bon';
  numMeta.textContent = x.numerobon ? ('N° ' + x.numerobon) : '';
}
function loadOne(id) {
  const fd = new FormData();
  fd.append('action','get');
  fd.append('id',id);
  fetch('controllers/traitement_bondereceptionvehicule.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status !== 'success') throw new Error(d.message || 'Introuvable');
      fillForm(d.row);
    })
    .catch(e => FLASH.open({ type:'error', title:'Erreur', messages:[e.message || 'Chargement impossible.'] }));
}

// ===== Preview
function getSelTxt(id) {
  const s = document.getElementById(id);
  return s && s.value ? s.options[s.selectedIndex].text : '—';
}
function summaryHTML() {
  return `
    <div><b>Date :</b> ${document.getElementById('date').value || '—'}</div>
    <div><b>Chantier :</b> ${getSelTxt('chantier_id')}</div>
    <div><b>Véhicule :</b> ${getSelTxt('vehicule_id')}</div>
    <div><b>Fournisseur :</b> ${getSelTxt('fournisseur_id')}</div>
    <div><b>Quantités :</b> ${document.getElementById('quantite_recu').value || '—'} / ${document.getElementById('quantite_demander').value || '—'}</div>
    <div><b>Réceptionné par :</b> ${getSelTxt('receptionner_par')}</div>
    <div><b>Enregistré par :</b> ${(enregistreParEl && enregistreParEl.value) || '—'}</div>
    <div><b>Description :</b> ${document.getElementById('description').value || '—'}</div>
  `;
}
btnPreview.addEventListener('click', () =>
  FLASH.open({ type:'success', title:'Vérification', html:summaryHTML(), okLabel:'OK' })
);

// ===== Submit (create / update)
form.addEventListener('submit', e => {
  e.preventDefault();
  const errs = [];
  const date = (document.getElementById('date').value || '').trim();
  const chantier_id = parseInt(document.getElementById('chantier_id').value || '0', 10);
  const veh_id      = parseInt(document.getElementById('vehicule_id').value || '0', 10);
  const four_id     = parseInt(document.getElementById('fournisseur_id').value || '0', 10);
  const qd          = parseInt(document.getElementById('quantite_demander').value || '0', 10);
  const qr          = parseInt(document.getElementById('quantite_recu').value || '0', 10);

  if (date && !/^\d{4}-\d{2}-\d{2}$/.test(date)) errs.push('La date est invalide (AAAA-MM-JJ).');
  if (!chantier_id) errs.push('Le chantier est requis.');
  if (!veh_id)      errs.push('Le véhicule est requis.');
  if (!four_id)     errs.push('Le fournisseur est requis.');
  if (!qd || qd <= 0) errs.push('La quantité demandée doit être ≥ 1.');
  if (qr < 0)         errs.push('La quantité reçue ne peut pas être négative.');
  if (qr > qd)        errs.push('La quantité reçue ne doit pas dépasser la quantité demandée.');
  if (errs.length) return FLASH.open({ type:'error', title:'Champs requis', messages:errs });

  const isUpdate = (actionEl.value === 'update' && idEl.value);
  FLASH.open({
    type:'success',
    title: isUpdate ? 'Confirmer la mise à jour' : 'Confirmation', 
    html: summaryHTML(),
    okLabel: isUpdate ? 'Mettre à jour' : 'Enregistrer',
    cancelLabel: 'Annuler',
    onOk: async (close) => {
      btnSave.disabled = true;
      btnSave.textContent = isUpdate ? 'Mise à jour…' : 'Enregistrement…';
      try {
        const fd = new FormData(form);
        const r  = await fetch('controllers/traitement_bondereceptionvehicule.php', { method:'POST', body:fd });
        const txt = await r.text();
        let d;
        try { d = JSON.parse(txt); } catch(_) { d = null; }
        if (!r.ok || !d || d.status !== 'success') throw new Error((d && d.message) || txt.slice(0,300));
        close();
        if (isUpdate) {
          FLASH.open({ type:'success', title:'Mis à jour', messages:['Bon de réception mis à jour.'] });
        } else {
          FLASH.open({ type:'success', title:'Enregistré', messages:[`Bon #${d.id} créé — N° ${d.numerobon}.`] });
          resetForm();
        }
        load(qEl.value.trim());
      } catch(err) {
        close();
        FLASH.open({ type:'error', title:'Erreur', messages:[err.message || 'Échec de l’opération.'] });
      } finally {
        btnSave.disabled = false;
        btnSave.textContent = isUpdate ? 'Mettre à jour' : 'Enregistrer';
      }
    }
  });
});

// ===== Export PDF bon de réception (véhicules)
if (btnExport) {
  btnExport.addEventListener('click', function () {
    const id = (idEl.value || '').trim();
    if (!id) {
      FLASH.open({
        type: 'error',
        title: 'Aucun bon sélectionné',
        messages: ['Sélectionnez d’abord un bon de réception dans la liste à gauche avant d’exporter.']
      });
      return;
    }

    const url = '../export/export_bondereceptionvehicule.php?id=' + encodeURIComponent(id);
    window.open(url, '_blank');
  });
}

// ===== Delete
function confirmDelete(id, label) {
  FLASH.open({
    type:'error',
    title:'Supprimer',
    messages:[`Supprimer le bon de réception « ${label} » ?`],
    okLabel:'Supprimer',
    cancelLabel:'Annuler',
    onOk: async (close) => {
      try {
        const fd = new FormData(); 
        fd.append('action','delete');
        fd.append('id',id);
        const r = await fetch('controllers/traitement_bondereceptionvehicule.php', { method:'POST', body:fd });
        const d = await r.json();
        if (d.status !== 'success') throw new Error(d.message || 'Suppression impossible');
        close();
        FLASH.open({ type:'success', title:'Supprimé', messages:['Bon supprimé.'] });
        load(qEl.value.trim());
      } catch(err) {
        close();
        FLASH.open({ type:'error', title:'Erreur', messages:[err.message || 'Échec de la suppression.'] });
      }
    }
  });
}

applyBonCmdDefaults();
// init
load();
</script>

</body>
</html>
