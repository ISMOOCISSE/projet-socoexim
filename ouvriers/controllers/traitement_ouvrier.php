<?php
// ouvriers/controllers/traitement_ouvrier.php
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

/**
 * Génère un matricule unique au format {N}{YYYY} (ex: 12025, 22025).
 * N = max existant pour l'année en cours + 1 (sur la base du préfixe numérique).
 */
function generate_matricule(mysqli $link): string
{
  $year = date('Y');

  // Récupère la plus grande partie numérique avant les 4 derniers chiffres (année)
  $sql = "SELECT MAX(CAST(SUBSTRING(matricule, 1, GREATEST(CHAR_LENGTH(matricule)-4,1)) AS UNSIGNED)) AS mx
          FROM ouvriers
          WHERE RIGHT(matricule,4)=?";
  $mx = 0;
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 's', $year);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $mx);
    mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
  }
  $next = (int)$mx + 1;
  $candidate = (string)$next . $year;

  // Sécurité: boucle tant que collision (très rare)
  while (true) {
    if ($st = mysqli_prepare($link, "SELECT 1 FROM ouvriers WHERE matricule=? LIMIT 1")) {
      mysqli_stmt_bind_param($st, 's', $candidate);
      mysqli_stmt_execute($st);
      mysqli_stmt_store_result($st);
      $exists = mysqli_stmt_num_rows($st) > 0;
      mysqli_stmt_close($st);
      if (!$exists) break;
      $next++;
      $candidate = (string)$next . $year;
    } else break;
  }

  return $candidate;
}


/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
    $sql = "SELECT
            o.id, o.matricule, o.name, o.name_societe, o.pays_id, o.corpsdeta_id,
            o.ville, o.email, o.contact, o.description, o.photo, o.users_id, o.updated_at,
            COALESCE(NULLIF(py.nom_fr_fr,''), py.nom_en_gb, py.alpha2) AS pays,
            cd.name AS corpsdeta_name,

            (
              SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
              FROM users uu
              WHERE uu.id = o.users_id
                 OR uu.matricule = CAST(o.users_id AS CHAR)
              LIMIT 1
            ) AS users_fullname
          FROM ouvriers o
          LEFT JOIN pays py      ON py.id = o.pays_id
          LEFT JOIN corpsdeta cd ON cd.id = o.corpsdeta_id
                    WHERE (?='' OR o.name LIKE ? OR o.name_societe LIKE ? OR o.ville LIKE ? OR o.contact LIKE ? OR o.email LIKE ?
                 OR o.description LIKE ?
                 OR py.nom_fr_fr LIKE ? OR py.nom_en_gb LIKE ? OR py.alpha2 LIKE ? OR cd.name LIKE ? OR o.matricule LIKE ?)
          ORDER BY o.updated_at DESC, o.id DESC
          LIMIT 1000";

  $rows = []; 
if ($st = mysqli_prepare($link, $sql)) {
    $like = '%' . $q . '%';
    mysqli_stmt_bind_param(
      $st,
      'ssssssssssss',
      $q, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like
    );
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $rows[] = [
        'id'             => (int)$r['id'],
        'matricule'      => (string)($r['matricule'] ?? ''),
        'name'           => (string)$r['name'],
        'name_societe'   => (string)($r['name_societe'] ?? ''),
        'pays_id'        => (int)($r['pays_id'] ?? 0),
        'corpsdeta_id'   => (int)($r['corpsdeta_id'] ?? 0),
        'corpsdeta_name' => (string)($r['corpsdeta_name'] ?? ''),
        'pays'           => (string)($r['pays'] ?? ''),
        'ville'          => (string)($r['ville'] ?? ''),
        'email'          => (string)($r['email'] ?? ''),
        'contact'        => (string)($r['contact'] ?? ''),
        'description'    => (string)($r['description'] ?? ''),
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
            o.id, o.matricule, o.name, o.name_societe, o.pays_id, o.corpsdeta_id,
            o.ville, o.email, o.contact, o.description, o.photo, o.users_id, o.updated_at,
            cd.name AS corpsdeta_name,
            (
              SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
              FROM users uu
              WHERE uu.id = o.users_id
                 OR uu.matricule = CAST(o.users_id AS CHAR)
              LIMIT 1
            ) AS users_fullname
          FROM ouvriers o
          LEFT JOIN corpsdeta cd ON cd.id = o.corpsdeta_id
          WHERE o.id = ?
          LIMIT 1";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = $res ? mysqli_fetch_assoc($res) : null;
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
  $destDir = __DIR__ . '/../../ouvriers_photo';
  if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
  $nameFile = 'f_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
  $dest = $destDir . '/' . $nameFile;
  if (!move_uploaded_file($f['tmp_name'], $dest)) {
    $err = 'Upload impossible.';
    return '';
  }
  return 'ouvriers_photo/' . $nameFile;
}


/* ===== CREATE ===== */
if ($action === 'create') {

    $name          = trim($_POST['name'] ?? '');
    $name_societe  = trim($_POST['name_societe'] ?? '');
    $pays_id       = (int)($_POST['pays_id'] ?? 0);
    $corpsdeta_id  = (int)($_POST['corpsdeta_id'] ?? 0);
    $ville         = trim($_POST['ville'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $contact       = trim($_POST['contact'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $userId        = (int)($_SESSION['user_id'] ?? 0);

    if ($name === '') out(false, 'Le nom du ouvrier est requis.');
    if ($userId <= 0) out(false, 'Session invalide : utilisateur non connecté.');

    // Matricule auto
    $matricule = "ouvrier_" . generate_matricule($link);

    // Upload
    $upErr = '';
    $photo_path = handle_upload($upErr);
    if ($upErr !== '') out(false, $upErr);

    // Defaults propre
    if ($name_societe === '') $name_societe = '-';
    if ($ville === '') $ville = '-';
    if ($email === '') $email = '-';
    if ($contact === '') $contact = '-';
    if ($description === '') $description = '-';

    $pays_id      = ($pays_id > 0) ? $pays_id : 0;
    $corpsdeta_id = ($corpsdeta_id > 0) ? $corpsdeta_id : 0;

    $sql = "INSERT INTO ouvriers
            (matricule, name, name_societe, pays_id, corpsdeta_id, ville,
             email, contact, description, photo, users_id, updated_at)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";

    if ($st = mysqli_prepare($link, $sql)) {

          mysqli_stmt_bind_param(
        $st,
        "sssiisssssi",
        $matricule, $name, $name_societe,
        $pays_id, $corpsdeta_id, $ville,
        $email, $contact, $description,
        $photo_path, $userId
    );

        if (!mysqli_stmt_execute($st)) {
            out(false, 'Erreur SQL: ' . mysqli_error($link));
        }

        $id = mysqli_insert_id($link);
        mysqli_stmt_close($st);

        out(true, 'ouvrier enregistré.', [
            'id'        => $id,
            'matricule' => $matricule,
            'photo'     => $photo_path
        ]);
    }

    out(false, 'Erreur SQL (create).');
}




/* ===== UPDATE ===== */
if ($action === 'update') {

    $id           = (int)($_POST['id'] ?? 0);
    $name         = trim($_POST['name'] ?? '');
    $name_societe = trim($_POST['name_societe'] ?? '');
    $pays_id      = (int)($_POST['pays_id'] ?? 0);
    $corpsdeta_id = (int)($_POST['corpsdeta_id'] ?? 0);
    $ville        = trim($_POST['ville'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $contact      = trim($_POST['contact'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    if ($id <= 0 || $name === '') out(false, 'Champs requis manquants.');

    /* ===== 1) ancienne photo ===== */
    $old_photo = '';
    if ($st = mysqli_prepare($link, "SELECT photo FROM ouvriers WHERE id=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $old_photo);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
    }

    /* ===== 2) upload nouvelle ===== */
    $upErr = '';
    $new_photo = handle_upload($upErr);
    if ($upErr !== '') out(false, $upErr);

    if ($new_photo !== '') {
        if ($old_photo !== '' && file_exists(__DIR__ . '/../../' . $old_photo)) {
            @unlink(__DIR__ . '/../../' . $old_photo);
        }
        $photo_to_save = $new_photo;
    } else {
        $photo_to_save = $old_photo;
    }

    /* ===== 3) valeurs propres ===== */
    if ($name_societe === '') $name_societe = '-';
    if ($ville === '') $ville = '-';
    if ($email === '') $email = '-';
    if ($contact === '') $contact = '-';
    if ($description === '') $description = '-';

    $pays_id      = ($pays_id > 0) ? $pays_id : 0;
    $corpsdeta_id = ($corpsdeta_id > 0) ? $corpsdeta_id : 0;

    /* ===== 4) UPDATE ===== */
    $sql = "UPDATE ouvriers SET
                name=?,
                name_societe=?,
                pays_id=?,
                corpsdeta_id=?,
                ville=?,
                email=?,
                contact=?,
                description=?,
                photo=?,
                updated_at=CURRENT_TIMESTAMP
            WHERE id=? LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {

        mysqli_stmt_bind_param(
            $st,
            "ssiisssssi",
            $name, $name_societe,
            $pays_id, $corpsdeta_id,
            $ville, $email, $contact,
            $description, $photo_to_save,
            $id
        );

        if (!mysqli_stmt_execute($st)) {
            out(false, "Erreur SQL : " . mysqli_error($link));
        }

        mysqli_stmt_close($st);

        out(true, "Ouvrier mis à jour.", [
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
         (SELECT COUNT(*) FROM ouvriers_contrat WHERE ouvriers_id=?) AS nb_contrats,
         (SELECT COUNT(*) FROM ouvriers_cni     WHERE ouvriers_id=?) AS nb_cni"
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
    out(false, "Suppression impossible : ce ouvrier possède encore {$detail}. Supprimez d'abord ces éléments.");
  }

  $sql = "DELETE FROM ouvriers WHERE id=? LIMIT 1";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    if ($aff > 0) out(true, 'ouvrier supprimé.', ['id' => $id]);
    if ($err) out(false, 'Suppression impossible: ' . $err);
    out(false, 'Introuvable ou déjà supprimé.');
  }
  out(false, 'Erreur SQL (delete).');
}

out(false, 'Action inconnue.');
