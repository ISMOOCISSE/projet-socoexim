<?php
// fournisseurs/controllers/traitement_fournisseur.php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok, $msg, $extra = [])
{
  echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');
$action = $_POST['action'] ?? 'create';

function normalize_photo_path($p)
{
  $p = trim((string)$p);
  if ($p === '') return '';
  if (preg_match('~^https?://~i', $p)) return $p;
  if ($p[0] === '/') return ltrim($p, '/');
  return $p;
}

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT
            f.id, f.name, f.pays_id, f.ville, f.email, f.contact, f.photo, f.users_id, f.updated_at,
            COALESCE(NULLIF(py.nom_fr_fr,''), py.nom_en_gb, py.alpha2) AS pays,
            (
              SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
              FROM users uu
              WHERE uu.id = f.users_id
                 OR uu.matricule = CAST(f.users_id AS CHAR)
              LIMIT 1
            ) AS users_fullname
          FROM fournisseurs f
          LEFT JOIN pays py ON py.id = f.pays_id
          WHERE (?='' OR f.name LIKE ? OR f.ville LIKE ? OR f.contact LIKE ? OR f.email LIKE ?
                 OR py.nom_fr_fr LIKE ? OR py.nom_en_gb LIKE ? OR py.alpha2 LIKE ?)
          ORDER BY f.updated_at DESC, f.id DESC
          LIMIT 1000";
  $rows = [];
  if ($st = mysqli_prepare($link, $sql)) {
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st, 'ssssssss', $q,$like,$like,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $rows[] = [
        'id'             => (int)$r['id'],
        'name'           => (string)$r['name'],
        'pays_id'        => (int)($r['pays_id'] ?? 0),
        'pays'           => (string)($r['pays'] ?? ''),
        'ville'          => (string)($r['ville'] ?? ''),
        'email'          => (string)($r['email'] ?? ''),
        'contact'        => (string)($r['contact'] ?? ''),
        'photo'          => normalize_photo_path($r['photo']),
        'users_id'       => (string)($r['users_id'] ?? ''),
        'users_fullname' => (string)($r['users_fullname'] ?? ''),
        'updated_at'     => (string)($r['updated_at'] ?? '')
      ];
    }
    mysqli_stmt_close($st);
    out(true, 'OK', ['rows' => $rows]);
  }
  out(false, 'Erreur SQL (list).');
}




 /* ===== GET ===== */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  $sql = "SELECT
            f.id, f.name, f.pays_id, f.ville, f.email, f.contact, f.photo, f.users_id, f.updated_at,
            (
              SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
              FROM users uu
              WHERE uu.id = f.users_id
                 OR uu.matricule = CAST(f.users_id AS CHAR)
              LIMIT 1
            ) AS users_fullname
          FROM fournisseurs f
          WHERE f.id = ?
          LIMIT 1";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = $res ? mysqli_fetch_assoc($res) : null;  // ✅ ne pas écraser $st
    mysqli_stmt_close($st);

    if (!$row) out(false, 'Introuvable.');
    $row['photo'] = normalize_photo_path($row['photo']);

    out(true, 'OK', ['row' => $row]);
  }
  out(false, 'Erreur SQL (get).');
}




/* ===== UPLOAD (optionnel) ===== */
function handle_upload(&$err)
{
  $err = '';
  if (!isset($_FILES['photo']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) return '';
  $f = $_FILES['photo'];
  if ($f['error'] !== UPLOAD_ERR_OK) return '';
  $mime = @mime_content_type($f['tmp_name']);
  if (!preg_match('~^image/(png|jpe?g|gif|webp)$~i', (string)$mime)) {
    $err = 'Format image invalide.';
    return '';
  }
  $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  $destDir = __DIR__ . '/../../fournisseurs_photo';
  if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
  $nameFile = 'f_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
  $dest = $destDir . '/' . $nameFile;
  if (!move_uploaded_file($f['tmp_name'], $dest)) {
    $err = 'Upload impossible.';
    return '';
  }
  return 'fournisseurs_photo/' . $nameFile;
}

/* ===== CREATE ===== */
if ($action === 'create') {
  $name    = trim($_POST['name'] ?? '');
  $pays_id = (int)($_POST['pays_id'] ?? 0);
  $ville   = trim($_POST['ville'] ?? '');
  $email   = trim($_POST['email'] ?? '');
  $contact = trim($_POST['contact'] ?? '');
  $userId  = (int)($_SESSION['user_id'] ?? 0);

  if ($name === '') out(false, 'Le nom du fournisseur est requis.');
  if ($userId <= 0) out(false, 'Session invalide : utilisateur non connecté.');

  $upErr = '';
  $photo_path = handle_upload($upErr);
  if ($upErr !== '') out(false, $upErr);

  $sql = "INSERT INTO fournisseurs (name,pays_id,ville,email,contact,photo,users_id,updated_at)
        VALUES ( ?, NULLIF(?,0), NULLIF(?,''), NULLIF(?,''), NULLIF(?,''), NULLIF(?,''), ?, CURRENT_TIMESTAMP )";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'sissssi', $name, $pays_id, $ville, $email, $contact, $photo_path, $userId);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) {
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false, 'Erreur SQL: ' . $err);
    }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true, 'Fournisseur enregistré.', ['id' => $id, 'photo' => $photo_path]);
  }
  out(false, 'Erreur SQL (create).');
}


/* ===== UPDATE ===== */
 /* ===== UPDATE ===== */
if ($action === 'update') {

    $id      = (int)($_POST['id'] ?? 0);
    $name    = trim($_POST['name'] ?? '');
    $pays_id = (int)($_POST['pays_id'] ?? 0);
    $ville   = trim($_POST['ville'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');

    if ($id <= 0 || $name === '') out(false, 'Champs requis manquants.');

    /* ===== 1) Récupérer l’ancienne photo ===== */
    $old_photo = '';
    if ($st = mysqli_prepare($link, "SELECT photo FROM fournisseurs WHERE id=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $old_photo);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
    }

    /* ===== 2) Upload éventuel ===== */
    $upErr = '';
    $new_photo = handle_upload($upErr);
    if ($upErr !== '') out(false, $upErr);

    /* ===== 3) Si nouvelle photo → supprimer l’ancienne ===== */
    if ($new_photo !== '') {

        if ($old_photo !== '' && file_exists(__DIR__ . '/../../' . $old_photo)) {
            @unlink(__DIR__ . '/../../' . $old_photo);
        }

        $photo_to_save = $new_photo;

    } else {

        // on garde l’ancienne photo
        $photo_to_save = $old_photo;
    }

    /* ===== 4) Nettoyage valeurs ===== */
    $email   = ($email   !== '') ? $email   : '-';
    $contact = ($contact !== '') ? $contact : '-';
    $ville   = ($ville   !== '') ? $ville   : '-';
    $pays_id = ($pays_id > 0) ? $pays_id : 0;

    /* ===== 5) UPDATE FINAL ===== */
    $sql = "UPDATE fournisseurs SET
              name=?,
              pays_id=?,
              ville=?,
              email=?,
              contact=?,
              photo=?,
              updated_at=CURRENT_TIMESTAMP
            WHERE id=? LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {

        mysqli_stmt_bind_param(
            $st,
            "sissssi",
            $name,
            $pays_id,
            $ville,
            $email,
            $contact,
            $photo_to_save,
            $id
        );

        if (!mysqli_stmt_execute($st)) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, "Erreur SQL: $err");
        }

        mysqli_stmt_close($st);
        out(true, "Fournisseur mis à jour.", [
            "id"    => $id,
            "photo" => $photo_to_save
        ]);
    }

    out(false, "Erreur SQL (update).");
}



/* ===== DELETE ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  // Vérifier l'absence de dépendances dans les tables annexes
  $nb_contrats = 0;
  $nb_cni      = 0;

  if ($st = mysqli_prepare(
    $link,
    "SELECT
         (SELECT COUNT(*) FROM fournisseurs_contrat WHERE fournisseurs_id=?) AS nb_contrats,
         (SELECT COUNT(*) FROM fournisseurs_cni     WHERE fournisseurs_id=?) AS nb_cni"
  )) {
    mysqli_stmt_bind_param($st, 'ii', $id, $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $nb_contrats, $nb_cni);
    mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
  } else {
    out(false, 'Erreur SQL (vérification dépendances).');
  }

  if (($nb_contrats ?? 0) > 0 || ($nb_cni ?? 0) > 0) {
    $msgParts = [];
    if (($nb_contrats ?? 0) > 0) $msgParts[] = "{$nb_contrats} contrat(s)";
    if (($nb_cni ?? 0) > 0)      $msgParts[] = "{$nb_cni} CNI";
    $detail = implode(' et ', $msgParts);
    out(false, "Suppression impossible : ce fournisseur possède encore {$detail}. Supprimez d'abord ces éléments.");
  }

  $sql = "DELETE FROM fournisseurs WHERE id=? LIMIT 1";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    if ($aff > 0) out(true, 'Fournisseur supprimé.', ['id' => $id]);
    if ($err) out(false, 'Suppression impossible: ' . $err);
    out(false, 'Introuvable ou déjà supprimé.');
  }
  out(false, 'Erreur SQL (delete).');
}

out(false, 'Action inconnue.');
