<?php
// personnels/controllers/traitement_personnel.php
// List / Get / Create / Update (delete volontairement inactif)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // définit $link (mysqli)

function out($ok, $msg, $extra = []) {
  echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$action = $_POST['action'] ?? '';

/* ===== LIST */
if ($action === 'list') {
  $q = trim($_POST['q'] ?? '');
  $where = "1";
  $params = []; $types = "";

  if ($q !== '') {
    $where = "(u.matricule LIKE CONCAT('%',?,'%')
              OR u.surnom LIKE CONCAT('%',?,'%')
              OR u.nom LIKE CONCAT('%',?,'%')
              OR u.prenom LIKE CONCAT('%',?,'%')
              OR u.email LIKE CONCAT('%',?,'%')
              OR u.contact LIKE CONCAT('%',?,'%'))";
    $params = [$q,$q,$q,$q,$q,$q];
    $types  = "ssssss";
  }

  $sql = "SELECT u.id,u.role_id,u.matricule,u.surnom,u.nom,u.prenom,u.contact,u.photo,u.email,u.active,u.code_secret,
                 r.name AS role_name
          FROM users u
          LEFT JOIN roles r ON r.id=u.role_id
          WHERE $where
          ORDER BY COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) ASC";

  $rows = [];
  if ($st = mysqli_prepare($link, $sql)) {
    if ($types) mysqli_stmt_bind_param($st, $types, ...$params);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($row = mysqli_fetch_assoc($res))) $rows[] = $row;
    mysqli_stmt_close($st);
  } else out(false,'Préparation SQL impossible.');

  out(true,'OK',['rows'=>$rows]);
}

/* ===== GET (détails user + users_info) */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'Identifiant invalide.');

  $u=null; $info=null;

  if ($st = mysqli_prepare($link, "SELECT id,role_id,matricule,surnom,nom,prenom,contact,photo,email,active,code_secret FROM users WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $u = $res? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($st);
  }
  if (!$u) out(false,'Utilisateur introuvable.');

  if ($st = mysqli_prepare($link, "SELECT users_id,pays_id,civilite,naissance,lieu_n,email,cnps,cmu,embauche,poste,departement_id,salaire,st_matri,enfant,contrat
                                   FROM users_info WHERE users_id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $info = $res? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($st);
  }
  if (!$info) $info = new stdClass();

  $u['info'] = $info;
  out(true,'OK',['row'=>$u]);
}

/* ===== CREATE or UPDATE ===== */
function gen_matricule(mysqli $link): string {
  $alphabet = 'ABCDEFGHJKLMNPQRSTUVXYZ23456789';
  do {
    $m = '';
    for ($i=0;$i<6;$i++) $m .= $alphabet[random_int(0, strlen($alphabet)-1)];
    $dup = mysqli_query($link, "SELECT 1 FROM users WHERE matricule='".mysqli_real_escape_string($link,$m)."' LIMIT 1");
  } while ($dup && mysqli_num_rows($dup) > 0);
  return $m;
}
function gen_code(): string {
  return str_pad((string)random_int(0,9999), 4, '0', STR_PAD_LEFT);
}

function save_photo(?array $file, ?string $oldPath): string {
  if (!$file || !is_uploaded_file($file['tmp_name'])) return (string)$oldPath;
  if ($file['error'] !== UPLOAD_ERR_OK) return (string)$oldPath;

  $mime = @mime_content_type($file['tmp_name']);
  if (!preg_match('~^image/(png|jpe?g|gif|webp)$~i', (string)$mime)) return (string)$oldPath;

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg');
  $name = 'u_'.date('Ymd_His').'_'.bin2hex(random_bytes(4)).'.'.$ext;

  // dossier /photo à la racine du projet
  $destDir = realpath(__DIR__.'/../../photo');
  if (!$destDir) $destDir = __DIR__.'/../../photo';
  @mkdir($destDir, 0775, true);
  $dest = rtrim($destDir,'/').'/'.$name;

  if (move_uploaded_file($file['tmp_name'], $dest)) {
    // supprimer l'ancienne si fournie et différente
    if ($oldPath) {
      $old = realpath(__DIR__.'/../../'.ltrim($oldPath,'/'));
      if ($old && strpos($old, realpath(__DIR__.'/../../'))===0 && is_file($old)) @unlink($old);
    }
    return 'photo/'.$name; // chemin relatif stocké en DB
  }
  return (string)$oldPath;
}

if ($action === 'create' || $action === 'update') {
  $isUpdate = ($action === 'update');
  $id       = (int)($_POST['id'] ?? 0);

  // USERS
  $role_id     = (int)($_POST['role_id'] ?? 0);
  $matricule   = trim($_POST['matricule'] ?? '');
  $surnom      = trim($_POST['surnom'] ?? '');
  $nom         = trim($_POST['nom'] ?? '');
  $prenom      = trim($_POST['prenom'] ?? '');
  $contact     = trim($_POST['contact'] ?? '');
  $email       = trim($_POST['email'] ?? '');
  $active      = isset($_POST['active']) ? (int)$_POST['active'] : 1;
  $code_secret = trim($_POST['code_secret'] ?? '');

  // INFO
  $pays_id         = (int)($_POST['pays_id'] ?? 0);
  $civilite        = trim($_POST['civilite'] ?? 'm');
  $naissance       = trim($_POST['naissance'] ?? '');
  $lieu_n          = trim($_POST['lieu_n'] ?? '');
  $email_info      = trim($_POST['email_info'] ?? '');
  $cnps            = trim($_POST['cnps'] ?? '');
  $cmu             = trim($_POST['cmu'] ?? '');
  $embauche        = trim($_POST['embauche'] ?? '');
  $poste           = trim($_POST['poste'] ?? '');
  $departement_id  = (int)($_POST['departement_id'] ?? 0);
  $salaire         = trim($_POST['salaire'] ?? '');
  $st_matri        = trim($_POST['st_matri'] ?? '');
  $enfant          = (int)($_POST['enfant'] ?? 0);
  $contrat         = trim($_POST['contrat'] ?? '');

  if ($role_id<=0) out(false,'Rôle requis.');
  if ($email==='') out(false,'Email requis.');

  if (!$isUpdate) {
    if ($matricule==='' || strlen($matricule)<4) $matricule = gen_matricule($link);
    if ($code_secret==='' || strlen($code_secret)<4) $code_secret = gen_code();
  }

  if ($email_info==='') $email_info = $email;

  // Unicité email
  if ($isUpdate) {
    if ($st = mysqli_prepare($link, "SELECT 1 FROM users WHERE email=? AND id<>? LIMIT 1")) {
      mysqli_stmt_bind_param($st,'si',$email,$id);
      mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
      if ($res && $res->num_rows>0){ mysqli_stmt_close($st); out(false,'Email déjà utilisé.'); }
      mysqli_stmt_close($st);
    }
  } else {
    if ($st = mysqli_prepare($link, "SELECT 1 FROM users WHERE email=? LIMIT 1")) {
      mysqli_stmt_bind_param($st,'s',$email);
      mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
      if ($res && $res->num_rows>0){ mysqli_stmt_close($st); out(false,'Email déjà utilisé.'); }
      mysqli_stmt_close($st);
    }
  }

  if ($isUpdate) {
    // récupérer ancienne photo
    $oldPhoto = '';
    if ($st = mysqli_prepare($link, "SELECT photo FROM users WHERE id=? LIMIT 1")) {
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
      $old = $res? mysqli_fetch_row($res)[0] ?? '' : '';
      $oldPhoto = (string)$old;
      mysqli_stmt_close($st);
    }
    $photo_path = save_photo($_FILES['photo'] ?? null, $oldPhoto);

    // Mise à jour users  (types corrigés : 11 variables)
    $sqlU = "UPDATE users SET role_id=?, matricule=?, surnom=?, nom=?, prenom=?, contact=?, photo=?, email=?, active=?, code_secret=?, updated_at=CURRENT_TIMESTAMP WHERE id=?";
    if ($st = mysqli_prepare($link,$sqlU)) {
      mysqli_stmt_bind_param($st,'isssssssisi',
        $role_id,$matricule,$surnom,$nom,$prenom,$contact,$photo_path,$email,$active,$code_secret,$id
      );
      $ok = mysqli_stmt_execute($st);
      if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL (users/upd): '.$err); }
      mysqli_stmt_close($st);
    } else out(false,'Préparation SQL users/upd impossible.');

    // Upsert users_info
    $exists=false;
    if ($st = mysqli_prepare($link,"SELECT 1 FROM users_info WHERE users_id=? LIMIT 1")) {
      mysqli_stmt_bind_param($st,'i',$id); mysqli_stmt_execute($st);
      $res=mysqli_stmt_get_result($st); $exists=$res&&$res->num_rows>0; mysqli_stmt_close($st);
    }

    if ($exists) {
      $sqlI = "UPDATE users_info SET pays_id=NULLIF(?,0), civilite=?, naissance=NULLIF(?,''), lieu_n=NULLIF(?,''), email=NULLIF(?,''), cnps=NULLIF(?,''), cmu=NULLIF(?,''), embauche=NULLIF(?,''), poste=NULLIF(?,''), departement_id=NULLIF(?,0), salaire=NULLIF(?,''), st_matri=NULLIF(?,''), enfant=?, contrat=NULLIF(?,''), updated_at=CURRENT_TIMESTAMP WHERE users_id=?";
      if ($st = mysqli_prepare($link,$sqlI)) {
        mysqli_stmt_bind_param($st,'issssssssissisi',
          $pays_id,$civilite,$naissance,$lieu_n,$email_info,$cnps,$cmu,$embauche,$poste,$departement_id,$salaire,$st_matri,$enfant,$contrat,$id
        );
        $ok=mysqli_stmt_execute($st);
        if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL (users_info/upd): '.$err); }
        mysqli_stmt_close($st);
      } else out(false,'Préparation SQL users_info/upd impossible.');
    } else {
      $sqlI = "INSERT INTO users_info (users_id,pays_id,civilite,naissance,lieu_n,email,cnps,cmu,embauche,poste,departement_id,salaire,st_matri,enfant,contrat,created_at,updated_at)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)";
      if ($st = mysqli_prepare($link,$sqlI)) {
        mysqli_stmt_bind_param($st,'iissssssssissis',
          $id,$pays_id,$civilite,$naissance,$lieu_n,$email_info,$cnps,$cmu,$embauche,$poste,$departement_id,$salaire,$st_matri,$enfant,$contrat
        );
        $ok=mysqli_stmt_execute($st);
        if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL (users_info/ins): '.$err); }
        mysqli_stmt_close($st);
      } else out(false,'Préparation SQL users_info/ins impossible.');
    }

    out(true,'Utilisateur mis à jour.',['user_id'=>$id]);
  }
  else { // CREATE
    $photo_path = save_photo($_FILES['photo'] ?? null, '');

    $sqlU = "INSERT INTO users (role_id,matricule,surnom,nom,prenom,contact,photo,email,active,code_secret,password,created_at,updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)";
    if ($st = mysqli_prepare($link,$sqlU)) {
      $pwd = password_hash($code_secret ?: '0000', PASSWORD_BCRYPT);
      // types corrigés : 11 variables exactement
      mysqli_stmt_bind_param($st,'isssssssiss',
        $role_id,$matricule,$surnom,$nom,$prenom,$contact,$photo_path,$email,$active,$code_secret,$pwd
      );
      $ok=mysqli_stmt_execute($st);
      if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL (users/ins): '.$err); }
      $user_id = mysqli_insert_id($link);
      mysqli_stmt_close($st);
    } else out(false,'Préparation SQL users/ins impossible.');

    $sqlI = "INSERT INTO users_info (users_id,pays_id,civilite,naissance,lieu_n,email,cnps,cmu,embauche,poste,departement_id,salaire,st_matri,enfant,contrat,created_at,updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)";
    if ($st = mysqli_prepare($link,$sqlI)) {
      mysqli_stmt_bind_param($st,'iissssssssissis',
        $user_id,$pays_id,$civilite,$naissance,$lieu_n,$email_info,$cnps,$cmu,$embauche,$poste,$departement_id,$salaire,$st_matri,$enfant,$contrat
      );
      $ok=mysqli_stmt_execute($st);
      if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL (users_info/ins): '.$err); }
      mysqli_stmt_close($st);
    } else out(false,'Préparation SQL users_info/ins impossible.');

    out(true,'Utilisateur enregistré.',['user_id'=>$user_id]);
  }
}

/* ===== DELETE (désactivé volontairement) */
if ($action === 'delete') { out(false,'Suppression désactivée sur cette vue.'); }

out(false,'Action inconnue.');
