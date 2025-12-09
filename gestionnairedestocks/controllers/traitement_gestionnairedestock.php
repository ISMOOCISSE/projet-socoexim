<?php
// gestionnairedestocks/controllers/traitement_gestionnairedestock.php 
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
          FROM gestionnairedestocks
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
    if ($st = mysqli_prepare($link, "SELECT 1 FROM gestionnairedestocks WHERE matricule=? LIMIT 1")) {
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
              o.id,
              o.matricule,
              o.name,
              o.pays_id,
              o.email,
              o.contact,
              o.description,
              o.nationalite,
              o.photo,
              o.users_id,
              o.updated_at,
              o.civilite,
              o.date_naissance,
              o.lieu_naissance,
              o.date_embauche,
              o.salaire,
              o.situation_matrimo,
              o.nbre_enfant,
              o.type_contrat,
              COALESCE(NULLIF(py.nom_fr_fr,''), py.nom_en_gb, py.alpha2) AS pays,
              (
                SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
                FROM users uu
                WHERE uu.id = o.users_id
                LIMIT 1
              ) AS users_fullname
            FROM gestionnairedestocks o
            LEFT JOIN pays py ON py.id = o.pays_id
            WHERE (? = '' 
                OR o.name LIKE ?
                OR o.email LIKE ?
                OR o.contact LIKE ?
                OR o.description LIKE ?
                OR o.nationalite LIKE ?
                OR py.nom_fr_fr LIKE ?
                OR py.nom_en_gb LIKE ?
                OR py.alpha2 LIKE ?
                OR o.matricule LIKE ?
            )
            ORDER BY o.updated_at DESC, o.id DESC
            LIMIT 1000";

    $rows = [];

    if ($st = mysqli_prepare($link, $sql)) {

        $like = '%' . $q . '%';

        mysqli_stmt_bind_param(
            $st,
            'ssssssssss',
            $q, $like, $like, $like, $like, $like, $like, $like, $like, $like
        );

        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);

        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $rows[] = [
                'id'                => (int)$r['id'],
                'matricule'         => (string)($r['matricule'] ?? ''),
                'name'              => (string)$r['name'],
                'pays_id'           => (int)($r['pays_id'] ?? 0),
                'pays'              => (string)($r['pays'] ?? ''),
                'email'             => (string)$r['email'],
                'contact'           => (string)($r['contact'] ?? ''),
                'description'       => (string)$r['description'],
                'nationalite'       => (string)$r['nationalite'],
                'photo'             => normalize_photo_path($r['photo']),
                'civilite'          => (string)$r['civilite'],
                'date_naissance'    => (string)($r['date_naissance'] ?? ''),
                'lieu_naissance'    => (string)$r['lieu_naissance'],
                'date_embauche'     => (string)($r['date_embauche'] ?? ''),
                'salaire'           => (string)$r['salaire'],
                'situation_matrimo' => (string)$r['situation_matrimo'],
                'nbre_enfant'       => (string)$r['nbre_enfant'],
                'type_contrat'      => (string)$r['type_contrat'],
                'users_id'          => (string)$r['users_id'],
                'users_fullname'    => (string)($r['users_fullname'] ?? ''),
                'updated_at'        => (string)($r['updated_at'] ?? '')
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
              o.id,
              o.matricule,
              o.name,
              o.pays_id,
              o.email,
              o.contact,
              o.description,
              o.nationalite,
              o.photo,
              o.users_id,
              o.updated_at,
              o.civilite,
              o.date_naissance,
              o.lieu_naissance,
              o.date_embauche,
              o.salaire,
              o.situation_matrimo,
              o.nbre_enfant,
              o.type_contrat,
              COALESCE(NULLIF(py.nom_fr_fr,''), py.nom_en_gb, py.alpha2) AS pays,
              (
                SELECT TRIM(CONCAT_WS(' ', uu.nom, uu.prenom))
                FROM users uu
                WHERE uu.id = o.users_id
                LIMIT 1
              ) AS users_fullname
            FROM gestionnairedestocks o
            LEFT JOIN pays py ON py.id = o.pays_id
            WHERE o.id = ?
            LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);

        if (!$row) out(false, 'Introuvable.');

        out(true, 'OK', ['row' => [
            'id'                => (int)$row['id'],
            'matricule'         => $row['matricule'],
            'name'              => $row['name'],
            'pays_id'           => (int)$row['pays_id'],
            'pays'              => $row['pays'],
            'email'             => $row['email'],
            'contact'           => $row['contact'],
            'description'       => $row['description'],
            'nationalite'       => $row['nationalite'],
            'photo'             => normalize_photo_path($row['photo']),
            'civilite'          => $row['civilite'],
            'date_naissance'    => $row['date_naissance'],
            'lieu_naissance'    => $row['lieu_naissance'],
            'date_embauche'     => $row['date_embauche'],
            'salaire'           => $row['salaire'],
            'situation_matrimo' => $row['situation_matrimo'],
            'nbre_enfant'       => $row['nbre_enfant'],
            'type_contrat'      => $row['type_contrat'],
            'users_id'          => $row['users_id'],
            'users_fullname'    => $row['users_fullname'],
            'updated_at'        => $row['updated_at']
        ]]);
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
  $destDir = __DIR__ . '/../../gestionnairedestocks_photo';
  if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
  $nameFile = 'f_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
  $dest = $destDir . '/' . $nameFile;
  if (!move_uploaded_file($f['tmp_name'], $dest)) {
    $err = 'Upload impossible.';
    return '';
  }
  return 'gestionnairedestocks_photo/' . $nameFile;
}

/* ===== CREATE ===== */
if ($action === 'create') {

    $name              = trim($_POST['name'] ?? '');
    $pays_id           = (int)($_POST['pays_id'] ?? 0);
    $email             = trim($_POST['email'] ?? '');
    $contact           = trim($_POST['contact'] ?? '');
    $description       = trim($_POST['description'] ?? '');
    $nationalite       = trim($_POST['nationalite'] ?? '');
    $civilite          = trim($_POST['civilite'] ?? '');
    $date_naissance    = trim($_POST['date_naissance'] ?? '');
    $lieu_naissance    = trim($_POST['lieu_naissance'] ?? '');
    $date_embauche     = trim($_POST['date_embauche'] ?? '');
    $salaire           = (int)($_POST['salaire'] ?? 0);
    $situation_matrimo = trim($_POST['situation_matrimo'] ?? '');
    $nbre_enfant       = trim($_POST['nbre_enfant'] ?? '');
    $type_contrat      = trim($_POST['type_contrat'] ?? '');
    $userId            = (int)($_SESSION['user_id'] ?? 0);

    if ($name === '') out(false, 'Le nom du gestionnaire de stock est requis.');
    if ($userId <= 0) out(false, 'Session invalide.');

    $matricule = "gestionnairestock_".generate_matricule($link);

    // Upload
    $upErr = '';
    $photo_path = handle_upload($upErr);
    if ($upErr !== '') out(false, $upErr);

    // Defaults
    if ($email === '') $email = '-';
    if ($contact === '') $contact = '-';
    if ($description === '') $description = '-';
    if ($nationalite === '') $nationalite = '-';
    if ($civilite === '') $civilite = 'm';
    if ($lieu_naissance === '') $lieu_naissance = '-';
    if ($situation_matrimo === '') $situation_matrimo = 'celibatire';
    if ($nbre_enfant === '') $nbre_enfant = '0';
    if ($type_contrat === '') $type_contrat = 'CDD';
    if ($pays_id <= 0) $pays_id = 0;

    $sql = "INSERT INTO gestionnairedestocks
            (matricule, name, pays_id, email, contact, description, nationalite, civilite,
             date_naissance, lieu_naissance, date_embauche, salaire, situation_matrimo, 
             nbre_enfant, type_contrat, photo, users_id, updated_at)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";

    if ($st = mysqli_prepare($link, $sql)) {

        mysqli_stmt_bind_param(
            $st,
            "ssissssssssisisss",
            $matricule, $name, $pays_id, $email, $contact, $description, $nationalite, $civilite,
            $date_naissance, $lieu_naissance, $date_embauche, $salaire, $situation_matrimo,
            $nbre_enfant, $type_contrat, $photo_path, $userId
        );

        if (!mysqli_stmt_execute($st)) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, 'Erreur SQL: ' . $err);
        }

        $id = mysqli_insert_id($link);

        mysqli_stmt_close($st);
        out(true, 'gestionnaire de stock enregistré.', [
            'id'        => $id,
            'matricule' => $matricule,
            'photo'     => $photo_path
        ]);
    }

    out(false, 'Erreur SQL (create).');
}



/* ===== UPDATE ===== */
if ($action === 'update') {

    $id                = (int)($_POST['id'] ?? 0);
    $name              = trim($_POST['name'] ?? '');
    $pays_id           = (int)($_POST['pays_id'] ?? 0);
    $email             = trim($_POST['email'] ?? '');
    $contact           = trim($_POST['contact'] ?? '');
    $description       = trim($_POST['description'] ?? '');
    $nationalite       = trim($_POST['nationalite'] ?? '');
    $civilite          = trim($_POST['civilite'] ?? '');
    $date_naissance    = trim($_POST['date_naissance'] ?? '');
    $lieu_naissance    = trim($_POST['lieu_naissance'] ?? '');
    $date_embauche     = trim($_POST['date_embauche'] ?? '');
    $salaire           = (int)($_POST['salaire'] ?? 0);
    $situation_matrimo = trim($_POST['situation_matrimo'] ?? '');
    $nbre_enfant       = trim($_POST['nbre_enfant'] ?? '');
    $type_contrat      = trim($_POST['type_contrat'] ?? '');

    if ($id <= 0 || $name === '') out(false, 'Champs requis manquants.');

    /* ===== 1) récupérer l’ancienne photo ===== */
    $old_photo = '';
    if ($st = mysqli_prepare($link, "SELECT photo FROM gestionnairedestocks WHERE id=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $old_photo);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
    }

    /* ===== 2) upload éventuel de la nouvelle photo ===== */
    $upErr = '';
    $new_photo = handle_upload($upErr);
    if ($upErr !== '') out(false, $upErr);

    /* ===== 3) suppression ancienne photo si nouvelle ===== */
    if ($new_photo !== '') {
        if ($old_photo !== '' && file_exists(__DIR__ . '/../../' . $old_photo)) {
            @unlink(__DIR__ . '/../../' . $old_photo);
        }
        $photo_to_save = $new_photo; // nouvelle photo
    } else {
        $photo_to_save = $old_photo; // garder l’ancienne
    }

    /* ===== 4) valeurs défaut ===== */
    if ($email === '') $email = '-';
    if ($contact === '') $contact = '-';
    if ($description === '') $description = '-';
    if ($nationalite === '') $nationalite = '-';
    if ($civilite === '') $civilite = 'm';
    if ($lieu_naissance === '') $lieu_naissance = '-';
    if ($situation_matrimo === '') $situation_matrimo = 'celibatire';
    if ($nbre_enfant === '') $nbre_enfant = '0';
    if ($type_contrat === '') $type_contrat = 'CDD';
    if ($pays_id <= 0) $pays_id = 0;

    /* ===== 5) UPDATE ===== */
    $sql = "UPDATE gestionnairedestocks SET
                name=?, pays_id=?, email=?, contact=?, description=?,
                nationalite=?, civilite=?, date_naissance=?, lieu_naissance=?,
                date_embauche=?, salaire=?, situation_matrimo=?, nbre_enfant=?,
                type_contrat=?, photo=?, updated_at=CURRENT_TIMESTAMP
            WHERE id=? LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {

        mysqli_stmt_bind_param(
            $st,
            "sisssssssisssssi",
            $name, $pays_id, $email, $contact, $description,
            $nationalite, $civilite, $date_naissance, $lieu_naissance,
            $date_embauche, $salaire, $situation_matrimo, $nbre_enfant,
            $type_contrat, $photo_to_save, $id
        );

        if (!mysqli_stmt_execute($st)) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, "Erreur SQL : $err");
        }

        mysqli_stmt_close($st);
        out(true, "gestionnaire de stock mis à jour.", [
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
         (SELECT COUNT(*) FROM gestionnairedestocks_contrat WHERE gestionnairedestocks_id=?) AS nb_contrats,
         (SELECT COUNT(*) FROM gestionnairedestocks_cni     WHERE gestionnairedestocks_id=?) AS nb_cni"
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
    out(false, "Suppression impossible : ce gestionnaire de stock possède encore {$detail}. Supprimez d'abord ces éléments.");
  }

  $sql = "DELETE FROM gestionnairedestocks WHERE id=? LIMIT 1";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    if ($aff > 0) out(true, 'gestionnairedestock supprimé.', ['id' => $id]);
    if ($err) out(false, 'Suppression impossible: ' . $err);
    out(false, 'Introuvable ou déjà supprimé.');
  }
  out(false, 'Erreur SQL (delete).');
}

out(false, 'Action inconnue.');
