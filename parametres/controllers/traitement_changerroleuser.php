<?php
// parametres/controllers/traitement_changerroleuser.php
// AJAX pour changer le rôle d'un utilisateur

include('../../php/verify_session.php'); // fournit $link + session
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$sessionCsrf = $_SESSION['csrf'];
$postCsrf    = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';

if ($sessionCsrf === '' || $postCsrf === '' || !hash_equals($sessionCsrf, $postCsrf)) {
    echo json_encode(['status' => 'error', 'message' => 'Jeton CSRF invalide, veuillez recharger la page.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';

function json_error($msg){
    echo json_encode(['status'=>'error','message'=>$msg], JSON_UNESCAPED_UNICODE);
    exit;
}

switch ($action) {

    // ===== LISTE DES UTILISATEURS =================================================
    case 'list':
        $q = trim((string)($_POST['q'] ?? ''));

        $sql = "SELECT u.id,
                       u.matricule,
                       u.nom,
                       u.prenom,
                       u.surnom,
                       u.email,
                       u.updated_at,
                       u.created_at,
                       u.role_id,
                       r.name AS role_name
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id";
        $types = '';
        $params = [];

        if ($q !== '') {
            $sql .= " WHERE (u.matricule LIKE ? 
                     OR u.nom LIKE ? 
                     OR u.prenom LIKE ? 
                     OR u.surnom LIKE ?
                     OR u.email LIKE ?)";
            $like = '%'.$q.'%';
            $types = 'sssss';
            $params = [$like,$like,$like,$like,$like];
        }

        $sql .= " ORDER BY u.nom ASC, u.prenom ASC, u.matricule ASC";

        if (!$stmt = mysqli_prepare($link, $sql)) {
            json_error('Requête impossible.');
        }

        if ($types !== '' && $params) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }

        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        $rows = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);

        echo json_encode(['status'=>'success','rows'=>$rows], JSON_UNESCAPED_UNICODE);
        break;

    // ===== UN UTILISATEUR =========================================================
    case 'get':
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) json_error('ID invalide.');

        $sql = "SELECT u.id,
                       u.matricule,
                       u.nom,
                       u.prenom,
                       u.surnom,
                       u.email,
                       u.updated_at,
                       u.created_at,
                       u.role_id,
                       r.name AS role_name
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                WHERE u.id = ?
                LIMIT 1";

        if (!$stmt = mysqli_prepare($link, $sql)) {
            json_error('Requête impossible.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$row) json_error('Utilisateur introuvable.');

        echo json_encode(['status'=>'success','row'=>$row], JSON_UNESCAPED_UNICODE);
        break;

    // ===== CHANGER LE RÔLE ========================================================
    case 'update':
        $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;

        if ($id <= 0)      json_error('Utilisateur invalide.');
        if ($role_id <= 0) json_error('Rôle invalide.');

        // Vérifier que le rôle existe
        $check = mysqli_prepare($link, "SELECT id FROM roles WHERE id=? LIMIT 1");
        if (!$check) json_error('Erreur lors de la vérification du rôle.');
        mysqli_stmt_bind_param($check, 'i', $role_id);
        mysqli_stmt_execute($check);
        $resC = mysqli_stmt_get_result($check);
        $roleRow = $resC ? mysqli_fetch_assoc($resC) : null;
        mysqli_stmt_close($check);
        if (!$roleRow) json_error('Rôle introuvable.');

        // Mise à jour du rôle
        $stmt = mysqli_prepare($link, "UPDATE users SET role_id = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
        if (!$stmt) json_error('Erreur lors de la mise à jour.');
        mysqli_stmt_bind_param($stmt, 'ii', $role_id, $id);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected < 0) json_error('Aucune modification effectuée.');

        echo json_encode([
            'status'  => 'success',
            'user_id' => $id,
            'role_id' => $role_id
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        json_error('Action inconnue.');
}
