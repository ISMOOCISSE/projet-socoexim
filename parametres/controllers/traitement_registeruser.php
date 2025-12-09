<?php
// parametres/controllers/traitement_registeruser.php
// AJAX pour view_registeruser :
// - list_profils : inventaire de tous les profils (architectes, ouvriers, etc.)
// - list_users   : liste des comptes (table users)
// - create_user  : création d’un nouveau compte

header('Content-Type: application/json; charset=utf-8');

require_once('../../php/verify_session.php'); // $link + session

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status'=>'error','message'=>'Session expirée.']); exit;
}
$SESSION_USER_ID = (int)$_SESSION['user_id'];

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

function json_error($msg, $extra = []) {
    $resp = array_merge(['status'=>'error','message'=>$msg], $extra);
    echo json_encode($resp);
    exit;
}
function json_ok($data = []) {
    $resp = array_merge(['status'=>'success'], $data);
    echo json_encode($resp);
    exit;
}
function like_term($s) {
    return '%'.trim((string)$s).'%';
}

// (optionnel) vérif CSRF pour les opérations d’écriture
function check_csrf() {
    if (empty($_POST['csrf']) || empty($_SESSION['csrf'])) return;
    if (!hash_equals($_SESSION['csrf'], (string)$_POST['csrf'])) {
        json_error('Token CSRF invalide, veuillez recharger la page.');
    }
}

// ===================== LISTE DES PROFILS ==========================
if ($action === 'list_profils') {
    $q = isset($_POST['q']) ? trim((string)$_POST['q']) : '';

    // Union de toutes les tables de profil
    $sql = "
      SELECT * FROM (
        SELECT 'architectes'           AS src, id, matricule, name, email, contact, photo, updated_at FROM architectes
        UNION ALL
        SELECT 'ouvriers'              AS src, id, matricule, name, email, contact, photo, updated_at FROM ouvriers
        UNION ALL
        SELECT 'prestataires'          AS src, id, matricule, name, email, contact, photo, updated_at FROM prestataires
        UNION ALL
        SELECT 'gestionnairedestocks'  AS src, id, matricule, name, email, contact, photo, updated_at FROM gestionnairedestocks
        UNION ALL
        SELECT 'assistantdirections'   AS src, id, matricule, name, email, contact, photo, updated_at FROM assistantdirections
        UNION ALL
        SELECT 'chauffeurs'            AS src, id, matricule, name, email, contact, photo, updated_at FROM chauffeurs
        UNION ALL
        SELECT 'comptables'            AS src, id, matricule, name, email, contact, photo, updated_at FROM comptables
        UNION ALL
        SELECT 'informaticiens'        AS src, id, matricule, name, email, contact, photo, updated_at FROM informaticiens
        UNION ALL
        SELECT 'techniciens'           AS src, id, matricule, name, email, contact, photo, updated_at FROM techniciens
      ) AS p
    ";

    $params = [];
    $types  = '';

    if ($q !== '') {
        $sql .= " WHERE (p.matricule LIKE ? OR p.name LIKE ? OR p.email LIKE ? OR p.src LIKE ?)";
        $like = like_term($q);
        $params = [$like,$like,$like,$like]; 
        $types  = 'ssss';
    }

    $sql .= " ORDER BY p.updated_at IS NULL, p.updated_at DESC, p.name ASC LIMIT 300";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        json_error('Erreur requête profils (prepare).');
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'src'        => $row['src'],
            'id'         => (int)$row['id'],
            'matricule'  => $row['matricule'],
            'name'       => $row['name'],
            'email'      => $row['email'],
            'contact'    => $row['contact'],
            'photo'      => $row['photo'],
            'updated_at' => $row['updated_at'],
        ];
    }
    mysqli_stmt_close($stmt);

    json_ok(['rows'=>$rows]);
}

// ===================== LISTE DES UTILISATEURS =====================
if ($action === 'list_users') {
    $q = isset($_POST['q']) ? trim((string)$_POST['q']) : '';

    $sql = "
      SELECT
        u.id,
        u.matricule,
        u.nom,
        u.prenom,
        u.email,
        u.contact,
        u.photo,
        u.active,
        u.created_at,
        u.updated_at,
        u.parrain_id,
        r.name AS role_name,
        p.matricule AS parrain_matricule,
        TRIM(CONCAT_WS(' ', p.prenom, p.nom)) AS parrain_name
      FROM users u
      LEFT JOIN roles r   ON r.id = u.role_id
      LEFT JOIN users p   ON p.id = u.parrain_id
    ";

    $params = [];
    $types  = '';

    if ($q !== '') {
        $like = like_term($q);
        $sql .= "
          WHERE (
            u.matricule LIKE ?
            OR u.nom LIKE ?
            OR u.prenom LIKE ?
            OR u.email LIKE ?
            OR r.name LIKE ?
            OR CONCAT_WS(' ',u.prenom,u.nom) LIKE ?
            OR CONCAT_WS(' ',p.prenom,p.nom) LIKE ?
          )
        ";
        $params = [$like,$like,$like,$like,$like,$like,$like];
        $types  = 'sssssss';
    }

    $sql .= " ORDER BY u.updated_at DESC, u.id DESC LIMIT 300";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        json_error('Erreur requête utilisateurs (prepare).');
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'id'               => (int)$row['id'],
            'matricule'        => $row['matricule'],
            'nom'              => $row['nom'],
            'prenom'           => $row['prenom'],
            'email'            => $row['email'],
            'contact'          => $row['contact'],
            'photo'            => $row['photo'],
            'active'           => (int)$row['active'],
            'created_at'       => $row['created_at'],
            'updated_at'       => $row['updated_at'],
            'parrain_id'       => (int)$row['parrain_id'],
            'role_name'        => $row['role_name'],
            'parrain_matricule'=> $row['parrain_matricule'],
            'parrain_name'     => $row['parrain_name'],
        ];
    }
    mysqli_stmt_close($stmt);

    json_ok(['rows'=>$rows]);
}

// ===================== CREATION D'UN UTILISATEUR ==================
if ($action === 'create_user') {
    check_csrf();

    $profil_src = isset($_POST['profil_src']) ? trim((string)$_POST['profil_src']) : '';
    $profil_id  = isset($_POST['profil_id'])  ? (int)$_POST['profil_id'] : 0;

    $role_id    = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;

    $matricule  = isset($_POST['matricule']) ? trim((string)$_POST['matricule']) : '';
    $code_secret= isset($_POST['code_secret']) ? trim((string)$_POST['code_secret']) : '';
    $password   = isset($_POST['password']) ? trim((string)$_POST['password']) : '';

    $nom        = isset($_POST['nom']) ? trim((string)$_POST['nom']) : '';
    $prenom     = isset($_POST['prenom']) ? trim((string)$_POST['prenom']) : '';
    $email      = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $contact    = isset($_POST['contact']) ? trim((string)$_POST['contact']) : '';
    $photo      = isset($_POST['photo']) ? trim((string)$_POST['photo']) : '';

    $parrain_id = $SESSION_USER_ID;

    if ($profil_src === '' || $profil_id <= 0)  json_error('Profil source manquant.');
    if ($role_id <= 0)                          json_error('Rôle obligatoire.');
    if ($matricule === '' || strlen($matricule) < 3) json_error('Matricule du compte invalide.');
    if ($code_secret === '' || strlen($code_secret) < 3) json_error('Code secret invalide.');
    if ($password === '' || strlen($password) < 4) json_error('Mot de passe invalide.');

    // Unicité du matricule
    if ($st = mysqli_prepare($link,"SELECT COUNT(*) FROM users WHERE matricule=?")) {
        mysqli_stmt_bind_param($st,'s',$matricule);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st,$cnt);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        if ((int)$cnt > 0) json_error('Ce matricule est déjà utilisé pour un compte utilisateur.');
    }

    // Unicité de l'email (si renseigné)
    if ($email !== '' && $st = mysqli_prepare($link,"SELECT COUNT(*) FROM users WHERE email=?")) {
        mysqli_stmt_bind_param($st,'s',$email);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st,$cnt2);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        if ((int)$cnt2 > 0) json_error('Cet email est déjà utilisé pour un compte utilisateur.');
    }

    // Surnom facultatif (laisse vide pour l’instant)
    $surnom = '';

    // Insertion
    $sql = "
      INSERT INTO users
        (role_id, matricule, surnom, nom, prenom, contact, photo, email, active, code_secret, password, created_at, updated_at, parrain_id)
      VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW(), NOW(), ?)
    ";

    if (!$st = mysqli_prepare($link,$sql)) {
        json_error('Erreur lors de la préparation de la requête d’insertion.');
    }

    mysqli_stmt_bind_param(
        $st,
        'isssssssssi',
        $role_id,
        $matricule,
        $surnom,
        $nom,
        $prenom,
        $contact,
        $photo,
        $email,
        $code_secret,
        $password,
        $parrain_id
    );

    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_stmt_error($st);
        mysqli_stmt_close($st);
        json_error('Erreur lors de la création du compte : '.$err);
    }

    $uid = mysqli_insert_id($link);
    mysqli_stmt_close($st);

    json_ok(['user_id'=>$uid]);
}

// ===================== ACTION INCONNUE ============================
json_error('Action inconnue.');
