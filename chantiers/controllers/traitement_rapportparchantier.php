<?php
// chantiers/controllers/traitement_rapportparchantier.php
// API JSON pour la vue "Rapport par chantier"

header('Content-Type: application/json; charset=utf-8');

include('../../php/verify_session.php'); // $link + session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']);
    exit;
}

function jerror($msg){
    echo json_encode(['status' => 'error', 'message' => ($msg ?: 'Erreur inconnue.')]);
    exit;
}

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';

/* ===== LISTE DES CHANTIERS ===== */
if ($action === 'list_chantiers') {
    $q = isset($_POST['q']) ? trim((string)$_POST['q']) : '';
    $like = '%'.$q.'%';

    $sql = "
        SELECT c.id,
               c.name,
               c.description,
               c.statut,
               COALESCE(r.nb,0) AS total_rapports
        FROM chantiers c
        LEFT JOIN (
            SELECT chantiers_id, COUNT(*) AS nb
            FROM chantiers_rapport
            GROUP BY chantiers_id
        ) r ON r.chantiers_id = c.id
        WHERE (? = '' OR c.name LIKE ? OR c.description LIKE ?)
        ORDER BY c.name ASC, c.id DESC
    ";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        jerror('Requête invalide (chantiers).');
    }
    mysqli_stmt_bind_param($stmt, 'sss', $q, $like, $like);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'id'             => (int)$row['id'],
            'name'           => $row['name'],
            'description'    => $row['description'],
            'statut'         => $row['statut'],
            'total_rapports' => (int)$row['total_rapports'],
        ];
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success', 'rows' => $rows]);
    exit;
}

/* ===== LISTE DES RAPPORTS D'UN CHANTIER ===== */
if ($action === 'list_rapports') {
    $chantier_id = isset($_POST['chantier_id']) ? (int)$_POST['chantier_id'] : 0;
    if ($chantier_id <= 0) {
        jerror('Chantier invalide.');
    }

    $q = isset($_POST['q']) ? trim((string)$_POST['q']) : '';
    $like = '%'.$q.'%';

    $sql = "
        SELECT r.id,
               r.chantiers_id,
               r.matricule,
               r.titre,
               r.objet,
               r.description,
               r.statut,
               DATE_FORMAT(r.create_at, '%Y-%m-%d %H:%i') AS created_on,
               DATE_FORMAT(r.update_at, '%Y-%m-%d %H:%i') AS updated_on,
               c.name AS chantier_name,
               CONCAT(u.nom, ' ', u.prenom) AS user_name,
               u.matricule AS user_matricule,
               CONCAT(v.nom, ' ', v.prenom) AS valide_name,
               v.matricule AS valide_matricule
        FROM chantiers_rapport r
        LEFT JOIN chantiers c ON c.id = r.chantiers_id
        LEFT JOIN users u ON u.id = r.users_id
        LEFT JOIN users v ON v.id = r.valide_by
        WHERE r.chantiers_id = ?
          AND (? = '' OR r.matricule LIKE ? OR r.titre LIKE ? OR r.objet LIKE ?)
        ORDER BY r.create_at DESC, r.id DESC
    ";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        jerror('Requête invalide (rapports).');
    }
    mysqli_stmt_bind_param($stmt, 'issss', $chantier_id, $q, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = [
            'id'               => (int)$row['id'],
            'chantiers_id'     => (int)$row['chantiers_id'],
            'matricule'        => $row['matricule'],
            'titre'            => $row['titre'],
            'objet'            => $row['objet'],
            'description'      => $row['description'],
            'statut'           => $row['statut'],
            'created_on'       => $row['created_on'],
            'updated_on'       => $row['updated_on'],
            'chantier_name'    => $row['chantier_name'],
            'user_name'        => $row['user_name'],
            'user_matricule'   => $row['user_matricule'],
            'valide_name'      => $row['valide_name'],
            'valide_matricule' => $row['valide_matricule'],
        ];
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success', 'rows' => $rows]);
    exit;
}

/* ===== Action inconnue ===== */
jerror('Action inconnue.');
