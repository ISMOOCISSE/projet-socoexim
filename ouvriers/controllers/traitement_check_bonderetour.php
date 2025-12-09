<?php
// ouvriers/controllers/traitement_check_bonderetour.php
// Renvoie en JSON la liste des matériaux (avec stock + catégorie)
// pour la sélection d'un matériel avant création d'un bon de retour

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

// sécurité session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Session expirée.'
    ]);
    exit;
}

// méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action !== 'list') {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Action invalide.'
    ]);
    exit;
}

$q = trim($_POST['q'] ?? '');

// SQL de base : matériaux + catégorie
$sql = "
    SELECT
        m.id,
        m.name,
        m.stock,
        m.unite,
        m.description,
        c.name        AS categorie_name,
        c.description AS categorie_description
    FROM materiaux m
    LEFT JOIN materiaux_categories c ON c.id = m.categorie_id
";

$params = [];
$types  = '';

// filtre de recherche
if ($q !== '') {
    $sql .= "
        WHERE
            m.name        LIKE ?
        OR  c.name        LIKE ?
        OR  m.unite       LIKE ?
        OR  m.description LIKE ?
    ";
    $like  = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
    $types  = 'ssss';
}

$sql .= " ORDER BY c.name ASC, m.name ASC";

$rows = [];

if ($stmt = mysqli_prepare($link, $sql)) {

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    if ($res = mysqli_stmt_get_result($stmt)) {
        while ($r = mysqli_fetch_assoc($res)) {
            // cast du stock en entier pour le JS
            $r['stock'] = (int)$r['stock'];
            $rows[] = $r;
        }
        mysqli_free_result($res);
    }

    mysqli_stmt_close($stmt);
}

echo json_encode([
    'status' => 'success',
    'rows'   => $rows
], JSON_UNESCAPED_UNICODE);

exit;
