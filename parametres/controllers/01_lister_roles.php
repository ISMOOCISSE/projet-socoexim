<?php
// Liste simple des rôles (JSON) pour l’aperçu
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json;');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok, $msg, $extra = []) {
    echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) out(false, 'Session expirée. Veuillez vous reconnecter.');

// Détection dynamique des colonnes facultatives
function roles_has_col(mysqli $link, string $col): bool {
    static $map = null;
    if ($map === null) {
        $map = [];
        if ($res = mysqli_query($link, "SHOW COLUMNS FROM roles")) {
            while ($row = mysqli_fetch_assoc($res)) $map[$row['Field']] = true;
            mysqli_free_result($res);
        }
    }
    return isset($map[$col]);
}

$fields = ['id', 'name'];
if (roles_has_col($link, 'description')) $fields[] = 'description';
if (roles_has_col($link, 'created_at'))  $fields[] = 'created_at';

$sql = "SELECT " . implode(',', $fields) . " FROM roles ORDER BY id DESC LIMIT 500";

$rows = [];
if ($res = mysqli_query($link, $sql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = [
            'id'          => isset($row['id']) ? (int)$row['id'] : 0,
            'name'        => isset($row['name']) ? (string)$row['name'] : '',
            'description' => isset($row['description']) ? (string)$row['description'] : '',
            'created_at'  => isset($row['created_at']) ? (string)$row['created_at'] : '',
        ];
    }
    mysqli_free_result($res);
    out(true, 'OK', ['rows' => $rows]);
}

out(false, 'Erreur SQL.');
