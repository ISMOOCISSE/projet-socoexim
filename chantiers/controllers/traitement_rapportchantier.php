<?php
// rapports/controllers/traitement_rapportchantier.php
// API JSON pour rapports de chantiers : list / get / create / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli) 
 
function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';
$SESSION_USER_ID = (int)($_SESSION['user_id'] ?? 0);
if ($SESSION_USER_ID <= 0) out(false,'Session expirée.');

/* ========================================================================== */
/* LIST                                                                      */
/* ========================================================================== */
if ($action === 'list') {
  $q      = trim((string)($_POST['q'] ?? ''));
  $statut = trim((string)($_POST['statut'] ?? ''));

  // on accepte seulement certains statuts, sinon = tous
  $allowedStatuts = ['attente','valider','refuser','annuler'];
  if (!in_array($statut, $allowedStatuts, true)) {
    $statut = '';
  }

  $sql = "SELECT
            r.id,
            r.chantiers_id,
            r.matricule,
            r.titre,
            r.objet,
            r.description,
            r.users_id,
            r.valide_by,
            r.statut,
            r.update_at,
            r.create_at,
            c.name AS chantier_name,
            COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.prenom,u.nom)), u.email) AS user_name,
            COALESCE(NULLIF(v.surnom,''), TRIM(CONCAT_WS(' ',v.prenom,v.nom)), v.email) AS valide_name
          FROM chantiers_rapport r
          LEFT JOIN chantiers c ON c.id = r.chantiers_id
          LEFT JOIN users u ON u.id = r.users_id
          LEFT JOIN users v ON v.id = r.valide_by
          WHERE (? = ''
             OR c.name      LIKE ?
             OR r.matricule LIKE ?
             OR r.titre     LIKE ?
             OR r.objet     LIKE ?
          )";

            // filtre statut si demandé
  if ($statut !== '') {
    $statutEsc = mysqli_real_escape_string($link, $statut);
    $sql .= " AND r.statut = '".$statutEsc."'";
  }

  $sql .= " ORDER BY r.create_at DESC LIMIT 1000";


  if ($st = mysqli_prepare($link,$sql)) {
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'sssss',$q,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows=[];
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'            => (int)$r['id'],
        'chantiers_id'  => (int)$r['chantiers_id'],
        'chantier_name' => (string)($r['chantier_name'] ?? ''),
        'matricule'     => (string)($r['matricule'] ?? ''),
        'titre'         => (string)($r['titre'] ?? ''),
        'objet'         => (string)($r['objet'] ?? ''),
        'description'   => (string)($r['description'] ?? ''),
        'users_id'      => (int)($r['users_id'] ?? 0),
        'user_name'     => (string)($r['user_name'] ?? ''),
        'valide_by'     => (int)($r['valide_by'] ?? 0),
        'valide_name'   => (string)($r['valide_name'] ?? ''),
        'statut'        => (string)($r['statut'] ?? 'attente'),
        'update_at'     => (string)($r['update_at'] ?? ''),
        'create_at'     => (string)($r['create_at'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

/* ========================================================================== */
/* GET ONE                                                                   */
/* ========================================================================== */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');

  $sql = "SELECT
            r.id,
            r.chantiers_id,
            r.matricule,
            r.titre,
            r.objet,
            r.description,
            r.users_id,
            r.valide_by,
            r.statut,
            r.update_at,
            r.create_at,
            c.name AS chantier_name,
            COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.prenom,u.nom)), u.email) AS user_name,
            COALESCE(NULLIF(v.surnom,''), TRIM(CONCAT_WS(' ',v.prenom,v.nom)), v.email) AS valide_name
          FROM chantiers_rapport r
          LEFT JOIN chantiers c ON c.id = r.chantiers_id
          LEFT JOIN users u ON u.id = r.users_id
          LEFT JOIN users v ON v.id = r.valide_by
          WHERE r.id = ?
          LIMIT 1";

  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if (!$res || $res->num_rows===0){ mysqli_stmt_close($st); out(false,'Rapport introuvable.'); }
    $r = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    out(true,'OK',['row'=>[
      'id'            => (int)$r['id'],
      'chantiers_id'  => (int)$r['chantiers_id'],
      'chantier_name' => (string)($r['chantier_name'] ?? ''),
      'matricule'     => (string)($r['matricule'] ?? ''),
      'titre'         => (string)($r['titre'] ?? ''),
      'objet'         => (string)($r['objet'] ?? ''),
      'description'   => (string)($r['description'] ?? ''),
      'users_id'      => (int)($r['users_id'] ?? 0),
      'user_name'     => (string)($r['user_name'] ?? ''),
      'valide_by'     => (int)($r['valide_by'] ?? 0),
      'valide_name'   => (string)($r['valide_name'] ?? ''),
      'statut'        => (string)($r['statut'] ?? 'attente'),
      'update_at'     => (string)($r['update_at'] ?? ''),
      'create_at'     => (string)($r['create_at'] ?? ''),
    ]]);
  }
  out(false,'Erreur SQL (get).');
}

/* ========================================================================== */
/* helper matricule : rapport_0001/ANNEE                                     */
/* ========================================================================== */
function generate_matricule(mysqli $link): string {
  $year = date('Y');
  $max = 0;

  $sql = "SELECT MAX(
              CAST(
                SUBSTRING_INDEX(SUBSTRING_INDEX(matricule,'/',1),'_',-1) AS UNSIGNED
              )
            ) AS max_seq
          FROM chantiers_rapport
          WHERE SUBSTRING_INDEX(matricule,'/',-1) = ?";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'s',$year);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
      $max = (int)($row['max_seq'] ?? 0);
    }
    mysqli_stmt_close($st);
  }

  $seq = $max + 1;
  // 0001 → 4 chiffres, si un jour on dépasse, on passe à 6
  $width = ($seq < 10000) ? 4 : 6;
  $seqStr = str_pad((string)$seq, $width, '0', STR_PAD_LEFT);

  return 'rapport_'.$seqStr.'/'.$year;
}

/* ========================================================================== */
/* CREATE                                                                    */
/* ========================================================================== */
if ($action === 'create') {
  $chantierId = (int)($_POST['chantiers_id'] ?? 0);
  $titre  = trim($_POST['titre'] ?? '');
  $objet  = trim($_POST['objet'] ?? '');
  $desc   = trim($_POST['description'] ?? '');
  $userId = (int)($_POST['users_id'] ?? 0);
  if ($userId <= 0 && $SESSION_USER_ID > 0) $userId = $SESSION_USER_ID;

  if ($chantierId<=0) out(false,'Chantier requis.');
  if ($titre==='')   out(false,'Le titre est requis.');
  if ($objet==='')   out(false,"L'objet est requis.");
  if ($userId<=0)    out(false,'Utilisateur inconnu.');

  $matricule = generate_matricule($link);

  // Nouveau : on insère aussi valide_by (0 = pas encore validé) + statut 'attente'
  $sql = "INSERT INTO chantiers_rapport
            (chantiers_id, matricule, titre, objet, description,
             users_id, valide_by, statut, update_at, create_at)
          VALUES
            (?, ?, ?, ?, NULLIF(?,''), ?, 0, 'attente',
             CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'issssi',
      $chantierId,$matricule,$titre,$objet,$desc,$userId
    );
    $ok = mysqli_stmt_execute($st);
    if (!$ok) {
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Rapport créé.',['rapport_id'=>$id,'matricule'=>$matricule]);
  }
  out(false,'Erreur SQL (create).');
}

/* ========================================================================== */
/* UPDATE                                                                    */
/* ========================================================================== */
if ($action === 'update') {
  $id         = (int)($_POST['id'] ?? 0);
  $chantierId = (int)($_POST['chantiers_id'] ?? 0);
  $titre      = trim($_POST['titre'] ?? '');
  $objet      = trim($_POST['objet'] ?? '');
  $desc       = trim($_POST['description'] ?? '');
  $userId     = (int)($_POST['users_id'] ?? 0);
  if ($userId <= 0 && $SESSION_USER_ID > 0) $userId = $SESSION_USER_ID;

  if ($id<=0 || $chantierId<=0 || $titre==='' || $objet==='') {
    out(false,'Paramètres invalides.');
  }

  // Ici on met à jour le rapport + on garde users_id comme "dernier modificateur"
  // (valide_by et statut pourront être gérés ailleurs si tu veux un workflow)
  $sql = "UPDATE chantiers_rapport
          SET chantiers_id = ?,
              titre        = ?,
              objet        = ?,
              description  = NULLIF(?, ''),
              users_id     = ?,
              update_at    = CURRENT_TIMESTAMP
          WHERE id = ? LIMIT 1";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'isssii',
      $chantierId,$titre,$objet,$desc,$userId,$id
    );
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff>=0) out(true,'Rapport mis à jour.',['id'=>$id]);
    out(false,'Aucune modification.');
  }
  out(false,'Erreur SQL (update).'); 
}


/* ========================================================================== */
/* VALIDATE                                                                  */
/* ========================================================================== */
if ($action === 'validate') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false,'ID invalide.');
  if ($SESSION_USER_ID <= 0) out(false,'Session expirée.');

  // on valide le rapport : statut = 'valider' et on enregistre le validateur
  $sql = "UPDATE chantiers_rapport
          SET statut = 'valider',
              valide_by = ?,
              update_at = CURRENT_TIMESTAMP
          WHERE id = ? LIMIT 1";

  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'ii',$SESSION_USER_ID,$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);

    if ($aff === 1) out(true,'Rapport validé.',['id'=>$id]);
    out(false,"Rapport introuvable ou déjà validé.");
  }
  out(false,'Erreur SQL (validate).');
}



/* ========================================================================== */
/* DELETE                                                                    */
/* ========================================================================== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');
  if ($st = mysqli_prepare($link,"DELETE FROM chantiers_rapport WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff===1) out(true,'Rapport supprimé.',['id'=>$id]);
    out(false,"Rapport introuvable ou déjà supprimé.");
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
