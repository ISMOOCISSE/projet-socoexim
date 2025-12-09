<?php
declare(strict_types=1);

/**
 * SOCOEXIM — Récupération de compte (mysqli, version simple)
 * Requis (POST): email, code_secret
 * Réponse JSON: { status: 'success'|'error', message: string, redirect?: string }
 */

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', '0');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée']);
    exit;
}

include('../../php/socoexim_db.php'); // doit définir $link (mysqli)

function jsonResponse(string $status, string $message, ?string $redirect = null): void {
    echo json_encode(['status' => $status, 'message' => $message, 'redirect' => $redirect], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || !($link instanceof mysqli) || mysqli_connect_errno()) {
    jsonResponse('error', 'Connexion base de données indisponible.');
}

try {
    $email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $code  = isset($_POST['code_secret']) ? trim((string)$_POST['code_secret']) : '';

    if ($email === '' || $code === '') {
        jsonResponse('error', 'Email et code secret requis.');
    }

    // Anti-bruteforce léger
    usleep(random_int(80000, 140000));

    // Récupération de l'utilisateur
    $sql = "SELECT id, surnom, email, code_secret, active FROM users WHERE email = ? LIMIT 1";
    if (!($stmt = mysqli_prepare($link, $sql))) {
        jsonResponse('error', 'Erreur interne. Réessayez.');
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    // Vérification email + code secret
    if (!$user || (string)$user['code_secret'] !== $code) {
        jsonResponse('error', 'Email ou code secret incorrect.');
    }

    // Compte inactif/bloqué
    if ((int)$user['active'] === 0) {
        jsonResponse('error', 'Votre compte est bloqué. Contactez l’administrateur.');
    }

    // Session standard (simple)
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    session_regenerate_id(true);

    // Données de session minimales
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['email']   = (string)$user['email'];
    $_SESSION['surnom']    = (string)($user['surnom'] ?? '');

    // Succès → redirection panneau
    jsonResponse('success', 'Compte récupéré. Bienvenue !', '../pannel.php');

} catch (Throwable $e) {
    // error_log($e->getMessage());
    jsonResponse('error', 'Erreur interne. Réessayez.');
}
