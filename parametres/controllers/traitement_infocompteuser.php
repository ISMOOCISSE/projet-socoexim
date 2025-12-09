<?php
// parametres/controllers/traitement_infocompteuser.php
// Gestion AJAX des comptes utilisateurs (liste / update / delete)

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée.']);
    exit;
}

$action = $_POST['action'] ?? '';

/**
 * Réponse JSON helper
 */
function respond($status, $data = []) {
    $data['status'] = $status;
    echo json_encode($data);
    exit;
}

/**
 * Liste des users pour la colonne de gauche
 */
function handle_list(mysqli $link) {
    $q = trim($_POST['q'] ?? '');

    $sql = "
      SELECT
        u.id,
        u.matricule,
        u.surnom,
        u.nom,
        u.prenom,
        u.contact,
        u.photo,
        u.email,
        u.active,
        u.code_secret,
        u.role_id,
        u.created_at,
        u.updated_at,
        r.name AS role_name
      FROM users u
      LEFT JOIN roles r ON r.id = u.role_id
      WHERE 1
    ";

    if ($q !== '') {
        $sql .= " AND (u.matricule LIKE ? OR u.surnom LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? OR r.name LIKE ?)";
    }

    $sql .= " ORDER BY u.created_at IS NULL, u.created_at DESC, u.id ASC";

    if (!$st = mysqli_prepare($link, $sql)) {
        respond('error', ['message' => 'Erreur SQL (list).']);
    }

    if ($q !== '') {
        $like = '%'.$q.'%';
        mysqli_stmt_bind_param($st, 'ssssss', $like, $like, $like, $like, $like, $like);
    }

    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);

    $rows = [];
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'id'          => (int)$r['id'],
            'matricule'   => $r['matricule'],
            'surnom'      => $r['surnom'],
            'nom'         => $r['nom'],
            'prenom'      => $r['prenom'],
            'contact'     => $r['contact'],
            'photo'       => $r['photo'],
            'email'       => $r['email'],
            'active'      => (int)$r['active'],
            'code_secret' => $r['code_secret'],
            'role_id'     => (int)$r['role_id'],
            'role_name'   => $r['role_name'],
            'created_at'  => $r['created_at'],
            'updated_at'  => $r['updated_at'],
        ];
    }

    mysqli_stmt_close($st);

    respond('success', ['rows' => $rows]);
}

/**
 * Mise à jour d’un user (sans toucher à matricule / active / parrain_id)
 * Mot de passe seulement si un nouveau est saisi.
 */
function handle_update(mysqli $link) {
    if (empty($_SESSION['csrf']) || ($_POST['csrf'] ?? '') !== $_SESSION['csrf']) {
        respond('error', ['message' => 'Jeton de sécurité invalide. Rechargez la page.']);
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        respond('error', ['message' => 'Identifiant utilisateur invalide.']);
    }

    $surnom      = trim($_POST['surnom'] ?? '');
    $nom         = trim($_POST['nom'] ?? '');
    $prenom      = trim($_POST['prenom'] ?? '');
    $contact     = trim($_POST['contact'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $code_secret = trim($_POST['code_secret'] ?? '');
    $role_id     = (int)($_POST['role_id'] ?? 0);
    $password    = trim($_POST['password'] ?? '');

    $errs = [];

    if ($surnom === '') $errs[] = "Le surnom est obligatoire.";
    if ($email === '') {
        $errs[] = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errs[] = "Email invalide.";
    }
    if ($role_id <= 0) $errs[] = "Le rôle est obligatoire.";

    // Vérifier que le rôle existe
    if ($role_id > 0) {
        if ($st = mysqli_prepare($link, "SELECT id FROM roles WHERE id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($st, 'i', $role_id);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            if (!$res || !mysqli_fetch_assoc($res)) {
                $errs[] = "Rôle introuvable.";
            }
            mysqli_stmt_close($st);
        }
    }

    // Email unique
    if ($email !== '') {
        if ($st = mysqli_prepare($link, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1")) {
            mysqli_stmt_bind_param($st, 'si', $email, $id);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            if ($res && mysqli_fetch_assoc($res)) {
                $errs[] = "Cet email est déjà utilisé par un autre compte.";
            }
            mysqli_stmt_close($st);
        }
    }

    if ($errs) {
        respond('error', ['message' => implode(" ", $errs)]);
    }

    // Update sans / avec mot de passe
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $sql = "
          UPDATE users
             SET role_id = ?,
                 surnom = ?,
                 nom = ?,
                 prenom = ?,
                 contact = ?,
                 email = ?,
                 code_secret = ?,
                 password = ?,
                 updated_at = NOW()
           WHERE id = ?
           LIMIT 1
        ";
        $st = mysqli_prepare($link, $sql);
        if (!$st) respond('error', ['message' => 'Erreur SQL (update + password).']);
        mysqli_stmt_bind_param(
            $st,
            'isssssssi',
            $role_id,
            $surnom,
            $nom,
            $prenom,
            $contact,
            $email,
            $code_secret,
            $hash,
            $id
        );
    } else {
        $sql = "
          UPDATE users
             SET role_id = ?,
                 surnom = ?,
                 nom = ?,
                 prenom = ?,
                 contact = ?,
                 email = ?,
                 code_secret = ?,
                 updated_at = NOW()
           WHERE id = ?
           LIMIT 1
        ";
        $st = mysqli_prepare($link, $sql);
        if (!$st) respond('error', ['message' => 'Erreur SQL (update).']);
        mysqli_stmt_bind_param(
            $st,
            'issssssi',
            $role_id,
            $surnom,
            $nom,
            $prenom,
            $contact,
            $email,
            $code_secret,
            $id
        );
    }

    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($link);
        mysqli_stmt_close($st);
        respond('error', ['message' => "Échec de la mise à jour : ".$err]);
    }
    mysqli_stmt_close($st);

    // Renvoyer les infos mises à jour pour éventuellement rafraîchir
    if ($st2 = mysqli_prepare($link, "
        SELECT
          u.id,
          u.matricule,
          u.surnom,
          u.nom,
          u.prenom,
          u.contact,
          u.photo,
          u.email,
          u.active,
          u.code_secret,
          u.role_id,
          u.created_at,
          u.updated_at,
          r.name AS role_name
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        WHERE u.id = ?
        LIMIT 1
    ")) {
        mysqli_stmt_bind_param($st2, 'i', $id);
        mysqli_stmt_execute($st2);
        $res2 = mysqli_stmt_get_result($st2);
        $r = $res2 ? mysqli_fetch_assoc($res2) : null;
        mysqli_stmt_close($st2);
    } else {
        $r = null;
    }

    if (!$r) {
        respond('success', ['message' => 'Utilisateur mis à jour.']);
    }

    $user = [
        'id'          => (int)$r['id'],
        'matricule'   => $r['matricule'],
        'surnom'      => $r['surnom'],
        'nom'         => $r['nom'],
        'prenom'      => $r['prenom'],
        'contact'     => $r['contact'],
        'photo'       => $r['photo'],
        'email'       => $r['email'],
        'active'      => (int)$r['active'],
        'code_secret' => $r['code_secret'],
        'role_id'     => (int)$r['role_id'],
        'role_name'   => $r['role_name'],
        'created_at'  => $r['created_at'],
        'updated_at'  => $r['updated_at'],
    ];

    respond('success', [
        'message' => 'Utilisateur mis à jour.',
        'row'     => $user
    ]);
}

/**
 * Suppression d’un user
 */
function handle_delete(mysqli $link) {
    if (empty($_SESSION['csrf']) || ($_POST['csrf'] ?? '') !== $_SESSION['csrf']) {
        respond('error', ['message' => 'Jeton de sécurité invalide. Rechargez la page.']);
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        respond('error', ['message' => 'Identifiant utilisateur invalide.']);
    }

    $currentId = (int)($_SESSION['user_id'] ?? 0);
    if ($id === $currentId) {
        respond('error', ['message' => 'Vous ne pouvez pas supprimer votre propre compte.']);
    }

    // On protège éventuellement l’ID 1 (super admin) si besoin
    if ($id === 1) {
        respond('error', ['message' => 'Impossible de supprimer ce compte.']);
    }

    if (!$st = mysqli_prepare($link, "DELETE FROM users WHERE id = ? LIMIT 1")) {
        respond('error', ['message' => 'Erreur SQL (delete).']);
    }

    mysqli_stmt_bind_param($st, 'i', $id);

    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($link);
        mysqli_stmt_close($st);
        respond('error', ['message' => "Impossible de supprimer l'utilisateur (peut-être lié à d'autres données). Détail : ".$err]);
    }

    mysqli_stmt_close($st);
    respond('success', ['message' => 'Utilisateur supprimé.']);
}

// ===== Router actions
switch ($action) {
    case 'list':
        handle_list($link);
        break;
    case 'update':
        handle_update($link);
        break;
    case 'delete':
        handle_delete($link);
        break;
    default:
        respond('error', ['message' => 'Action invalide.']);
}
