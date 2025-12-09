<?php
// vehicules/controllers/traitement_assigner.php
// API JSON pour l’assignation users ↔ véhicule

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';

/* ===== LISTE (assignations actuelles) ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT
            v.id   AS vehicule_id,
            v.nom  AS vehicule,
            v.matricule,
            u.id   AS users_id,
            u.email, u.contact, u.photo,
            COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) AS uname
          FROM vehicule v
          INNER JOIN users u ON u.id = v.users_id
          WHERE (?=''
                 OR u.surnom     LIKE ?
                 OR u.nom        LIKE ?
                 OR u.prenom     LIKE ?
                 OR u.email      LIKE ?
                 OR u.contact    LIKE ?
                 OR v.nom        LIKE ?
                 OR v.matricule  LIKE ?
          )
          ORDER BY vehicule ASC, uname ASC
          LIMIT 800";
  $rows=[];
  if ($st = mysqli_prepare($link,$sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssssssss',$q,$like,$like,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'vehicule_id' => (int)$r['vehicule_id'],
        'users_id'    => (int)$r['users_id'],
        'uname'       => (string)$r['uname'],
        'email'       => (string)$r['email'],
        'contact'     => (string)$r['contact'],
        'photo'       => (string)$r['photo'],
        'vehicule'    => (string)$r['vehicule'],
        'matricule'   => (string)$r['matricule'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ===== VÉHICULES LIBRES (pour le formulaire + infos lecture seule) ===== */
if ($action === 'free') {
  $rows=[];
  $sql="SELECT v.id, v.nom, v.matricule, v.renouveler_assurance, v.create_at, v.categori_id,
              COALESCE(vc.name,'') AS categorie_name
        FROM vehicule v
        LEFT JOIN vehicule_categorie vc ON vc.id = v.categori_id
        WHERE v.users_id IS NULL OR v.users_id=0
        ORDER BY v.nom ASC";
  if ($rs = mysqli_query($link,$sql)) {
    while($r = $rs->fetch_assoc()){
      $rows[]=[
        'id'                  => (int)$r['id'],
        'nom'                 => (string)$r['nom'],
        'matricule'           => (string)$r['matricule'],
        'renouveler_assurance'=> (string)$r['renouveler_assurance'],
        'create_at'           => (string)$r['create_at'],
        'categori_id'         => (int)$r['categori_id'],
        'categorie_name'      => (string)$r['categorie_name'],
      ];
    }
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ===== CREATION (assigner) ===== */
if ($action === 'create') {
  // CSRF
  $csrf = $_POST['csrf'] ?? '';
  if (!$csrf || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$csrf)) out(false,'Jeton CSRF invalide.');

  $users_id    = (int)($_POST['users_id']    ?? 0);
  $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
  if ($users_id<=0 || $vehicule_id<=0) out(false,'Champs requis manquants.');

  // Existence
  if ($st = mysqli_prepare($link,"SELECT id FROM users WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$users_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st); if(!$r || !$r->num_rows){ mysqli_stmt_close($st); out(false,'Utilisateur introuvable.'); }
    mysqli_stmt_close($st);
  }
  if ($st = mysqli_prepare($link,"SELECT id, users_id FROM vehicule WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$vehicule_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st);
    if(!$r || !$r->num_rows){ mysqli_stmt_close($st); out(false,'Véhicule introuvable.'); }
    $row = mysqli_fetch_assoc($r);
    if (!empty($row['users_id'])) { mysqli_stmt_close($st); out(false,'Ce véhicule est déjà assigné.'); }
    mysqli_stmt_close($st);
  }

  // Assignation
  if ($st = mysqli_prepare($link,"UPDATE vehicule SET users_id=? WHERE id=? AND (users_id IS NULL OR users_id=0) LIMIT 1")) {
    mysqli_stmt_bind_param($st,'ii',$users_id,$vehicule_id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $aff = mysqli_stmt_affected_rows($st); mysqli_stmt_close($st);
    if ($aff<=0) out(false,'Véhicule déjà assigné.');
    out(true,'Assignation créée.');
  }
  out(false,'Erreur SQL.');
}

/* ===== SUPPRESSION (désassigner) ===== */
if ($action === 'delete') {
  $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
  if ($vehicule_id<=0) out(false,'Paramètres invalides.');
  if ($st = mysqli_prepare($link,"UPDATE vehicule SET users_id=NULL WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$vehicule_id); mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st); mysqli_stmt_close($st);
    if ($aff>0) out(true,'Assignation supprimée.');
    out(false,'Assignation introuvable.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
