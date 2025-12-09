<?php
declare(strict_types=1);

/**
 * Vérifie que la session correspond à un user existant/actif.
 * À inclure tout en haut des pages protégées (ex: pannel.php).
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$LOGIN_URL = 'connexion/connexion.php';

$kick = false;

// 1) Session présente ?
if (empty($_SESSION['user_id']) || empty($_SESSION['email'])) {
    $kick = true;
} else {
    // 2) Vérifie dans la DB
    include 'socoexim_db.php'; // doit définir $link (mysqli)

    if (!isset($link) || !($link instanceof mysqli) || mysqli_connect_errno()) {
        $kick = true;
    } else {
        $uid   = (int)$_SESSION['user_id'];
        $email = (string)$_SESSION['email'];

        $sql = "SELECT id, email, active FROM users WHERE id = ? AND email = ? LIMIT 1";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, 'is', $uid, $email);
            mysqli_stmt_execute($stmt);
            $res  = mysqli_stmt_get_result($stmt);
            $row  = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);

            if (!$row || (int)$row['active'] !== 1) {
                $kick = true;
            }
        } else {
            $kick = true;
        }
    }
}

// 3) Si invalide → détruit et redirige
if ($kick) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . $LOGIN_URL);
    exit;
}

// Sinon: ok, on laisse continuer la page.
