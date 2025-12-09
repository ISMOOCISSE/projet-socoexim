<?php
// evaluations/controllers/traitement_enregistrer.php
// CRUD JSON pour la table evaluateurs

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // fournit $link (mysqli)

// Helpers JSON
function out($ok, $msg, $extra = []) {
    echo json_encode(array_merge([
        'status'  => $ok ? 'success' : 'error',
        'message' => $msg
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    out(false, 'Session expirée, veuillez vous reconnecter.');
}
$CURRENT_USER_ID = (int)$_SESSION['user_id'];

$action = $_POST['action'] ?? '';

// petite vérif CSRF pour create / update / delete
function check_csrf() {
    if (!isset($_SESSION['csrf'])) return;
    $csrf = $_POST['csrf'] ?? '';
    if (!$csrf || $csrf !== $_SESSION['csrf']) {
        out(false, 'Jeton CSRF invalide.');
    }
}

/* ============================================================
   LIST
   ============================================================ */
if ($action === 'list') {
    $q = trim((string)($_POST['q'] ?? ''));

    $sql = "
        SELECT 
            e.id,
            e.matricule,
            e.user_id,
            e.created_at,
            e.updated_at,
            u.email,
            u.photo,
            COALESCE(
                NULLIF(u.surnom,''),
                TRIM(CONCAT_WS(' ', u.nom, u.prenom)),
                u.email
            ) AS uname,
            creator.email AS created_by_email,
            COALESCE(
                NULLIF(creator.surnom,''),
                TRIM(CONCAT_WS(' ', creator.nom, creator.prenom)),
                creator.email
            ) AS created_by_name
        FROM evaluateurs e
        LEFT JOIN users u 
            ON u.matricule = e.matricule      -- profil évaluateur
        LEFT JOIN users creator
            ON creator.id = e.user_id         -- qui a enregistré
    ";

    $params = [];
    $types  = '';

    if ($q !== '') {
        $sql .= "
        WHERE 
            u.email      LIKE ?
            OR u.matricule LIKE ?
            OR u.nom     LIKE ?
            OR u.prenom  LIKE ?
            OR u.surnom  LIKE ?
        ";
        $like   = '%' . $q . '%';
        $params = [$like, $like, $like, $like, $like];
        $types  = 'sssss';
    }

    $sql .= " ORDER BY e.created_at DESC, e.id DESC LIMIT 600";

    $rows = [];
    if ($st = mysqli_prepare($link, $sql)) {
        if ($params) {
            mysqli_stmt_bind_param($st, $types, ...$params);
        }
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $rows[] = [
                'id'               => (int)$r['id'],
                'matricule'        => (string)$r['matricule'],
                'user_id'          => (int)$r['user_id'],
                'created_at'       => (string)$r['created_at'],
                'updated_at'       => (string)$r['updated_at'],
                'uname'            => (string)($r['uname'] ?? ''),
                'email'            => (string)($r['email'] ?? ''),
                'photo'            => (string)($r['photo'] ?? ''),
                'created_by_name'  => (string)($r['created_by_name'] ?? ''),
                'created_by_email' => (string)($r['created_by_email'] ?? '')
            ];
        }
        mysqli_stmt_close($st);
        out(true, 'OK', ['rows' => $rows]);
    }

    out(false, 'Erreur SQL (list).');
}

/* ============================================================
   GET
   ============================================================ */
if ($action === 'get') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) out(false, 'ID invalide.');

    $sql = "
        SELECT 
            e.id,
            e.matricule,
            e.user_id,
            e.created_at,
            e.updated_at,
            u.email,
            u.photo,
            COALESCE(
                NULLIF(u.surnom,''),
                TRIM(CONCAT_WS(' ', u.nom, u.prenom)),
                u.email
            ) AS uname,
            creator.email AS created_by_email,
            COALESCE(
                NULLIF(creator.surnom,''),
                TRIM(CONCAT_WS(' ', creator.nom, creator.prenom)),
                creator.email
            ) AS created_by_name
        FROM evaluateurs e
        LEFT JOIN users u 
            ON u.matricule = e.matricule
        LEFT JOIN users creator
            ON creator.id = e.user_id
        WHERE e.id = ?
        LIMIT 1
    ";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);

        if (!$row) out(false, 'Introuvable.');

        out(true, 'OK', ['row' => $row]);
    }

    out(false, 'Erreur SQL (get).');
}

/* ============================================================
   CREATE
   ============================================================ */
if ($action === 'create') {
    check_csrf();

    $matricule = trim((string)($_POST['matricule'] ?? ''));
    if ($matricule === '') {
        out(false, 'Veuillez sélectionner un évaluateur (matricule).');
    }

    // Vérifier que le user existe
    if ($st = mysqli_prepare($link, "SELECT id FROM users WHERE matricule = ? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 's', $matricule);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);
        if (!$row) {
            out(false, "Aucun utilisateur trouvé avec ce matricule.");
        }
    }

    // Empêcher les doublons
    if ($st = mysqli_prepare($link, "SELECT id FROM evaluateurs WHERE matricule = ? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 's', $matricule);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $dup = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);
        if ($dup) {
            out(false, "Cet utilisateur est déjà enregistré comme évaluateur.");
        }
    }

    $sql = "INSERT INTO evaluateurs (matricule, user_id, created_at, updated_at)
            VALUES (?, ?, NOW(), NOW())";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'si', $matricule, $CURRENT_USER_ID);
        $ok = mysqli_stmt_execute($st);
        if (!$ok) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, 'Erreur SQL: ' . $err);
        }
        $id = mysqli_insert_id($link);
        mysqli_stmt_close($st);
        out(true, 'Évaluateur créé.', ['evaluateur_id' => (int)$id]);
    }

    out(false, 'Erreur SQL (create).');
}

/* ============================================================
   UPDATE
   ============================================================ */
if ($action === 'update') {
    check_csrf();

    $id        = (int)($_POST['id'] ?? 0);
    $matricule = trim((string)($_POST['matricule'] ?? ''));

    if ($id <= 0 || $matricule === '') {
        out(false, 'Champs requis manquants (update).');
    }

    // Vérifier que le user existe
    if ($st = mysqli_prepare($link, "SELECT id FROM users WHERE matricule = ? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 's', $matricule);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);
        if (!$row) {
            out(false, "Aucun utilisateur trouvé avec ce matricule.");
        }
    }

    // Empêcher les doublons (autre enregistrement)
    if ($st = mysqli_prepare($link, "SELECT id FROM evaluateurs WHERE matricule = ? AND id <> ? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 'si', $matricule, $id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $dup = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);
        if ($dup) {
            out(false, "Cet utilisateur est déjà enregistré comme évaluateur.");
        }
    }

    $sql = "UPDATE evaluateurs
            SET matricule = ?, updated_at = NOW()
            WHERE id = ?
            LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'si', $matricule, $id);
        $ok = mysqli_stmt_execute($st);
        if (!$ok) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, 'Erreur SQL: ' . $err);
        }
        mysqli_stmt_close($st);
        out(true, 'Évaluateur mis à jour.', ['evaluateur_id' => $id]);
    }

    out(false, 'Erreur SQL (update).');
}

/* ============================================================
   DELETE
   ============================================================ */
if ($action === 'delete') {
    check_csrf();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) out(false, 'ID invalide.');

    $sql = "DELETE FROM evaluateurs WHERE id = ? LIMIT 1";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $aff = mysqli_stmt_affected_rows($st);
        mysqli_stmt_close($st);
        if ($aff > 0) {
            out(true, 'Évaluateur supprimé.', ['id' => $id]);
        }
        out(false, "Impossible de supprimer : introuvable.");
    }

    out(false, 'Erreur SQL (delete).');
}

out(false, 'Action inconnue.');
