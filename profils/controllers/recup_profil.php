<?php

declare(strict_types=1);

/**
 * Contrôleur Profil (mysqli, PHP classique)
 * - Gère :
 *    • Mise à jour (surnom, nom, email, mot de passe)
 *    • Upload (drag & drop) de la photo de profil (AJAX -> JSON)
 */

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// DB  ❗️chemin corrigé (depuis profils/controllers/)
include('../../php/socoexim_db.php'); // définit $link (mysqli)

// Aide JSON
function jsonResponse(string $status, string $message, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// Sécurité basique
if (!isset($link) || !($link instanceof mysqli) || mysqli_connect_errno()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && $_POST['action'] === 'upload_photo')) {
        jsonResponse('error', 'Base de données indisponible.');
    }
    $flash = ['type' => 'error', 'messages' => ['Base de données indisponible.']];
    return;
}

// Utilisateur courant
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && $_POST['action'] === 'upload_photo')) {
        jsonResponse('error', 'Session expirée. Reconnectez-vous.');
    }
    // ❗️chemin corrigé (depuis profils/controllers/)
    header('Location: ../../connexion/connexion.php');
    exit;
}

/** Génère un code alphanumérique en MAJ, longueur $len */
function rand_code(int $len = 5): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $chars[random_int(0, strlen($chars) - 1)];
    return $out;
}

/* =======================
 * 1) Upload photo (AJAX)
 * ======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {

    // Récupère infos minimales (matricule + photo existante)
    $u = null;
    if ($stmt = mysqli_prepare($link, "SELECT id, matricule, photo FROM users WHERE id=? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $u = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$u) jsonResponse('error', 'Utilisateur introuvable.');

    if (!isset($_FILES['photo']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) {
        jsonResponse('error', 'Aucun fichier reçu.');
    }

    $file = $_FILES['photo'];
    if ($file['error'] !== UPLOAD_ERR_OK) jsonResponse('error', 'Erreur d’upload.');

    // Taille max ~3Mo
    if ($file['size'] > 3 * 1024 * 1024) jsonResponse('error', 'Fichier trop volumineux (max 3 Mo).');

    // Validation MIME + getimagesize
    $imgInfo = @getimagesize($file['tmp_name']);
    if (!$imgInfo) jsonResponse('error', 'Le fichier n’est pas une image valide.');
    $mime = $imgInfo['mime'] ?? '';
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) jsonResponse('error', 'Format non supporté (jpg, png, webp).');

    $ext = $allowed[$mime];
    $mat = strtoupper((string)($u['matricule'] ?? ''));
    if ($mat === '' || strlen($mat) < 5) $mat = rand_code(5);

    $newName = "users_id_{$userId}_" . substr(preg_replace('~[^A-Z0-9]~', '', $mat), 0, 8) . ".$ext";
    $relativePath = "photo/$newName";

    // Dossier cible (racine du projet)
    $rootDir   = dirname(__DIR__, 2);
    $targetDir = $rootDir . DIRECTORY_SEPARATOR . 'photo';
    if (!is_dir($targetDir)) @mkdir($targetDir, 0775, true);

    $targetFile = $targetDir . DIRECTORY_SEPARATOR . $newName;

    // S'il existe déjà un fichier avec le même nom, on le supprime d'abord pour éviter un échec de move()
    if (is_file($targetFile)) @unlink($targetFile);

    if (!@move_uploaded_file($file['tmp_name'], $targetFile)) {
        jsonResponse('error', 'Impossible d’enregistrer le fichier.');
    }

    // Supprime l’ancienne photo si elle existe et si le chemin diffère
    $oldRel = (string)($u['photo'] ?? '');
    if ($oldRel !== '' && $oldRel !== $relativePath) {
        $oldPath = $rootDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldRel);
        if (is_file($oldPath)) @unlink($oldPath);
    }

    // Met à jour la colonne photo
    if ($stmt = mysqli_prepare($link, "UPDATE users SET photo=?, updated_at=NOW() WHERE id=?")) {
        mysqli_stmt_bind_param($stmt, 'si', $relativePath, $userId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) {
            // rollback fichier si la BDD échoue
            @unlink($targetFile);
            jsonResponse('error', 'Échec de la mise à jour en base.');
        }
    }

    // URL pour la vue (depuis profils/)
    $publicUrl = '../' . $relativePath;

    jsonResponse('success', 'Photo mise à jour.', ['url' => $publicUrl]);
}


/* =============================
 * 2) Mise à jour infos (submit)
 * ============================= */
$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $surnom   = trim((string)($_POST['surnom'] ?? ''));
    $nom      = trim((string)($_POST['nom'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $errs = [];
    if ($surnom === '')   $errs[] = 'Le surnom est requis.';
    if ($nom === '')      $errs[] = 'Le nom est requis.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Adresse email invalide.';

    if (empty($errs)) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET surnom=?, nom=?, email=?, password=?, updated_at=NOW() WHERE id=?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, 'ssssi', $surnom, $nom, $email, $hash, $userId);
                $ok = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if ($ok) {
                    $flash = ['type' => 'success', 'messages' => ['Profil mis à jour.']];
                } else {
                    $flash = ['type' => 'error', 'messages' => ['Échec de la mise à jour.']];
                }
            }
        } else {
            $sql = "UPDATE users SET surnom=?, nom=?, email=?, updated_at=NOW() WHERE id=?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, 'sssi', $surnom, $nom, $email, $userId);
                $ok = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $flash = $ok ? ['type' => 'success', 'messages' => ['Profil mis à jour.']] : ['type' => 'error', 'messages' => ['Échec de la mise à jour.']];
            }
        }
    } else {
        $flash = ['type' => 'error', 'messages' => $errs];
    }
}
