<?php
declare(strict_types=1);

/**
 * SOCOEXIM — Logout
 * Détruit proprement la session et redirige vers la page de connexion.
 */

// Démarre la session si nécessaire
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Vide toutes les variables de session
$_SESSION = [];

// Supprime le cookie de session PHP
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Supprime d’éventuels cookies de l’app (si utilisés)
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
foreach (['soco_uid', 'soco_session', 'soco_remember'] as $cname) {
    if (isset($_COOKIE[$cname])) {
        setcookie($cname, '', time() - 3600, '/', '', $secure, true);
    }
}

// Détruit la session côté serveur
session_destroy();

// Redirige vers la page de connexion
header('Location: ../connexion/connexion.php'); // logout.php est dans /php/
exit;
