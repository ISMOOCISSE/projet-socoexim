<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once '../../php/socoexim_db.php'; // $link (mysqli)

header('Content-Type: application/json; charset=utf-8');

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Méthode invalide.']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0 || $id === $userId) {
    echo json_encode(['ok' => false, 'message' => 'Utilisateur invalide.']);
    exit;
}

mysqli_begin_transaction($link);
try {
    // Lecture + verrou
    $cur = null;
    if ($st = mysqli_prepare($link, "SELECT active FROM users WHERE id=? FOR UPDATE")) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $r = mysqli_stmt_get_result($st);
        $cur = $r ? mysqli_fetch_assoc($r) : null;
        mysqli_stmt_close($st);
    }
    if (!$cur) {
        mysqli_rollback($link);
        echo json_encode(['ok' => false, 'message' => 'Utilisateur introuvable.']);
        exit;
    }

    $newActive = ((int)$cur['active'] === 1) ? 0 : 1;

    if ($st = mysqli_prepare($link, "UPDATE users SET active=?, updated_at=NOW() WHERE id=?")) {
        mysqli_stmt_bind_param($st, 'ii', $newActive, $id);
        $ok = mysqli_stmt_execute($st);
        mysqli_stmt_close($st);

        if (!$ok) {
            mysqli_rollback($link);
            echo json_encode(['ok' => false, 'message' => 'Échec de la mise à jour.']);
            exit;
        }
    } else {
        mysqli_rollback($link);
        echo json_encode(['ok' => false, 'message' => 'Erreur SQL.']);
        exit;
    }

    mysqli_commit($link);

    echo json_encode([
        'ok'     => true,
        'active' => $newActive,
        'message'=> $newActive ? 'Compte débloqué avec succès.' : 'Compte bloqué avec succès.'
    ]);
} catch (Throwable $e) {
    @mysqli_rollback($link);
    echo json_encode(['ok' => false, 'message' => 'Erreur serveur.']);
}
