<?php
declare(strict_types=1);

/**
 * SOCOEXIM — Auth AJAX endpoint (mysqli, version simple)
 * Requis (POST): email, mdp
 * Réponse JSON: { status: 'success'|'error', message: string, redirect?: string }
 */

header('Content-Type: application/json; charset=utf-8');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée']);
    exit;
}

// Chemin depuis /connexion/controllers/login_process.php vers /php/socoexim_db.php
include('../../php/socoexim_db.php'); // doit définir $link (mysqli)

function jsonResponse(string $status, string $message, ?string $redirect = null): void {
    echo json_encode(['status' => $status, 'message' => $message, 'redirect' => $redirect], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || !($link instanceof mysqli) || mysqli_connect_errno()) {
    jsonResponse('error', 'Connexion base de données indisponible.');
}

try {
    // Entrées
    $email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $mdp   = isset($_POST['mdp'])   ? (string)$_POST['mdp']         : '';

    if ($email === '' || $mdp === '') {
        jsonResponse('error', 'Email et mot de passe requis.');
    }

    // Anti-bruteforce léger
    usleep(random_int(80000, 140000));

    // Lookup utilisateur (colonne nom + prenom au lieu de name)
    $sql = "SELECT id, nom, prenom, email, password, active
            FROM users
            WHERE email = ?
            LIMIT 1";
    if (!($stmt = mysqli_prepare($link, $sql))) {
        jsonResponse('error', 'Erreur interne. Réessayez.');
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    // Vérif identifiants
    if (!$user || !password_verify($mdp, (string)$user['password'])) {
        jsonResponse('error', 'Identifiants incorrects.');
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
    // Concatène prenom + nom si dispo
    $fullName = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
    $_SESSION['name']    = $fullName;

    // Succès → redirection panneau
    jsonResponse('success', 'Vous êtes connecté', '../pannel.php');

} catch (Throwable $e) {
    // error_log($e->getMessage());
    jsonResponse('error', 'Erreur interne. Réessayez.');
}
