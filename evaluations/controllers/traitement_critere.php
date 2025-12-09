<?php
// evaluations/controllers/traitement_critere.php
// Traitement Ajax pour catégories & critères d'évaluation

include('../../php/verify_session.php'); // fournit $link + session
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']); exit;
}

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

// Vérification CSRF pour les actions d'écriture uniquement
function require_csrf() {
    if (empty($_POST['csrf']) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        echo json_encode(['status' => 'error', 'message' => 'Jeton CSRF invalide.']); exit;
    }
}

function json_error($msg) {
    echo json_encode(['status'=>'error','message'=>$msg]); exit;
}

switch ($action) {

    // ==================== LISTE CATEGORIES ====================
    case 'list_categories':
        $q = isset($_POST['q']) ? trim($_POST['q']) : '';
        $rows = [];

        if ($q !== '') {
            $sql = "SELECT id, nom, description, created_at
                    FROM evaluation_categorie
                    WHERE nom LIKE ? OR description LIKE ?
                    ORDER BY nom ASC";
            if ($st = mysqli_prepare($link, $sql)) {
                $like = '%'.$q.'%';
                mysqli_stmt_bind_param($st, 'ss', $like, $like);
                mysqli_stmt_execute($st);
                $res = mysqli_stmt_get_result($st);
                while ($res && ($r = mysqli_fetch_assoc($res))) {
                    $rows[] = $r;
                }
                mysqli_stmt_close($st);
            }
        } else {
            $sql = "SELECT id, nom, description, created_at
                    FROM evaluation_categorie
                    ORDER BY nom ASC";
            if ($st = mysqli_prepare($link, $sql)) {
                mysqli_stmt_execute($st);
                $res = mysqli_stmt_get_result($st);
                while ($res && ($r = mysqli_fetch_assoc($res))) {
                    $rows[] = $r;
                }
                mysqli_stmt_close($st);
            }
        }

        echo json_encode(['status'=>'success','rows'=>$rows]); exit;


    // ==================== LISTE CRITERES D'UNE CATEGORIE ====================
    case 'list_criteres':
        $categorie_id = isset($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : 0;
        if ($categorie_id <= 0) json_error("Catégorie invalide.");

        $rows = [];
        $sql = "SELECT c.id,
                       c.categorie_id,
                       c.name,
                       c.created_at,
                       ec.nom AS categorie_nom
                FROM criteres c
                INNER JOIN evaluation_categorie ec ON ec.id = c.categorie_id
                WHERE c.categorie_id = ?
                ORDER BY c.name ASC";

        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $categorie_id);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            while ($res && ($r = mysqli_fetch_assoc($res))) {
                $rows[] = $r;
            }
            mysqli_stmt_close($st);
        }

        echo json_encode(['status'=>'success','rows'=>$rows]); exit;


    // ==================== GET UN CRITERE ====================
    case 'get_critere':
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) json_error("Identifiant invalide.");

        $row = null;
        $sql = "SELECT c.id,
                       c.categorie_id,
                       c.name,
                       c.created_at,
                       ec.nom AS categorie_nom
                FROM criteres c
                INNER JOIN evaluation_categorie ec ON ec.id = c.categorie_id
                WHERE c.id = ?
                LIMIT 1";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            if ($res && ($r = mysqli_fetch_assoc($res))) {
                $row = $r;
            }
            mysqli_stmt_close($st);
        }

        if (!$row) json_error("Critère introuvable.");
        echo json_encode(['status'=>'success','row'=>$row]); exit;


    // ==================== CREER UN CRITERE ====================
    case 'create_critere':
        require_csrf();

        $categorie_id = isset($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';

        if ($categorie_id <= 0) json_error("Catégorie d'évaluation manquante.");
        if ($name === '') json_error("L'intitulé du critère est obligatoire.");

        // Vérifier que la catégorie existe
        $sql = "SELECT id FROM evaluation_categorie WHERE id = ? LIMIT 1";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $categorie_id);
            mysqli_stmt_execute($st);
            mysqli_stmt_store_result($st);
            if (mysqli_stmt_num_rows($st) === 0) {
                mysqli_stmt_close($st);
                json_error("Catégorie d'évaluation introuvable.");
            }
            mysqli_stmt_close($st);
        }

        $sql = "INSERT INTO criteres (categorie_id, name, created_at, updated_at)
                VALUES (?,?,NOW(),NOW())";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'is', $categorie_id, $name);
            if (!mysqli_stmt_execute($st)) {
                $err = mysqli_error($link);
                mysqli_stmt_close($st);
                json_error("Échec de l'enregistrement du critère. ".$err);
            }
            $newId = mysqli_insert_id($link);
            mysqli_stmt_close($st);
        } else {
            json_error("Erreur de préparation de la requête.");
        }

        echo json_encode([
            'status'     => 'success',
            'critere_id' => $newId
        ]);
        exit;


    // ==================== METTRE A JOUR UN CRITERE ====================
    case 'update_critere':
        require_csrf();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $categorie_id = isset($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';

        if ($id <= 0) json_error("Identifiant du critère manquant.");
        if ($categorie_id <= 0) json_error("Catégorie d'évaluation manquante.");
        if ($name === '') json_error("L'intitulé du critère est obligatoire.");

        // Vérifier que le critère existe
        $sql = "SELECT id FROM criteres WHERE id = ? LIMIT 1";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            mysqli_stmt_store_result($st);
            if (mysqli_stmt_num_rows($st) === 0) {
                mysqli_stmt_close($st);
                json_error("Critère introuvable.");
            }
            mysqli_stmt_close($st);
        }

        // Vérifier la catégorie
        $sql = "SELECT id FROM evaluation_categorie WHERE id = ? LIMIT 1";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $categorie_id);
            mysqli_stmt_execute($st);
            mysqli_stmt_store_result($st);
            if (mysqli_stmt_num_rows($st) === 0) {
                mysqli_stmt_close($st);
                json_error("Catégorie d'évaluation introuvable.");
            }
            mysqli_stmt_close($st);
        }

        $sql = "UPDATE criteres
                SET categorie_id = ?, name = ?, updated_at = NOW()
                WHERE id = ?";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'isi', $categorie_id, $name, $id);
            if (!mysqli_stmt_execute($st)) {
                $err = mysqli_error($link);
                mysqli_stmt_close($st);
                json_error("Échec de la mise à jour du critère. ".$err);
            }
            mysqli_stmt_close($st);
        } else {
            json_error("Erreur de préparation de la requête.");
        }

        echo json_encode([
            'status'     => 'success',
            'critere_id' => $id
        ]);
        exit;


    // ==================== ACTION INCONNUE ====================
    default:
        json_error("Action invalide.");
}
