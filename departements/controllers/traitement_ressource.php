<?php
// departements/controllers/traitement_ressource.php
// JSON API pour le déploiement du personnel par département
// Utilisé par departements/view_ressource.php (3 blocs)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // fournit $link (mysqli)

function out($ok, $msg, $extra = []) {
    echo json_encode(array_merge([
        'status'  => $ok ? 'success' : 'error',
        'message' => $msg,
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || mysqli_connect_errno()) {
    out(false, 'Base de données indisponible.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(false, 'Méthode invalide.');
}

$action = $_POST['action'] ?? '';

// Petite fonction pour nom complet utilisateur
function user_display_name(array $u): string {
    $surnom = trim((string)($u['surnom'] ?? ''));
    if ($surnom !== '') return $surnom;
    $full = trim(implode(' ', array_filter([
        trim((string)($u['nom'] ?? '')),
        trim((string)($u['prenom'] ?? '')),
    ])));
    if ($full !== '') return $full;
    return (string)($u['email'] ?? '');
}

/* ============================================================
 * 1) LISTE DES DÉPARTEMENTS (Bloc 1)  action = list_chantiers
 *    -> on garde le nom d’action pour ne pas toucher ton JS
 * ============================================================ */
if ($action === 'list_chantiers') {
    $q    = trim((string)($_POST['q'] ?? ''));
    $rows = [];

    if ($q === '') {
        $sql = "
            SELECT d.id,
                   COALESCE(NULLIF(d.name,''), CONCAT('Département #', d.id)) AS name,
                   COALESCE(d.description,'') AS description,
                   COUNT(dd.id) AS total_deployes
            FROM departements d
            LEFT JOIN departements_deploiement dd
                   ON dd.departements_id = d.id
            GROUP BY d.id, d.name, d.description
            ORDER BY name ASC
            LIMIT 1000
        ";
        if ($rs = mysqli_query($link, $sql)) {
            while ($r = $rs->fetch_assoc()) {
                $rows[] = $r;
            }
        }
    } else {
        $like = '%' . $q . '%';
        $sql  = "
            SELECT d.id,
                   COALESCE(NULLIF(d.name,''), CONCAT('Département #', d.id)) AS name,
                   COALESCE(d.description,'') AS description,
                   COUNT(dd.id) AS total_deployes
            FROM departements d
            LEFT JOIN departements_deploiement dd
                   ON dd.departements_id = d.id
            WHERE d.name LIKE ? OR d.description LIKE ?
            GROUP BY d.id, d.name, d.description
            ORDER BY name ASC
            LIMIT 1000
        ";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'ss', $like, $like);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            while ($rs && ($r = $rs->fetch_assoc())) {
                $rows[] = $r;
            }
            mysqli_stmt_close($st);
        }
    }

    // Pas de colonne statut sur departements : on force "en cours"
    foreach ($rows as &$r) {
        $r['statut'] = 'en-cours';
    }

    out(true, 'OK', ['rows' => $rows]);
}

/* ============================================================
 * 2) LISTE DU PERSONNEL AFFECTÉ AU DÉPARTEMENT (Bloc 2)
 *    action = list_affectes
 * ============================================================ */
 if ($action === 'list_affectes') {
    $depId = (int)($_POST['chantier_id'] ?? 0); // on garde le nom de param
    if ($depId <= 0) {
        out(false, 'Département manquant.');
    }

    $q    = trim((string)($_POST['q'] ?? ''));
    $rows = [];

    $baseSql = "
        SELECT dd.id,
               dd.departements_id,
               dd.users_id,
               u.matricule,
               u.surnom,
               u.nom,
               u.prenom,
               u.email,
               u.contact,
               u.photo,
               r.name AS role_name,
               DATE_FORMAT(dd.create_at, '%d/%m/%Y %H:%i') AS created_on
        FROM departements_deploiement dd
        INNER JOIN users u        ON u.id = dd.users_id
        LEFT JOIN roles r         ON r.id = u.role_id
        WHERE dd.departements_id = ?
    ";

    if ($q !== '') {
        $like = '%' . $q . '%';
        $baseSql .= "
          AND (
                u.matricule LIKE ?
             OR u.nom       LIKE ?
             OR u.prenom    LIKE ?
             OR u.surnom    LIKE ?
             OR u.email     LIKE ?
             OR r.name      LIKE ?
          )
        ";
    }

    $baseSql .= " ORDER BY u.nom ASC, u.prenom ASC, u.surnom ASC LIMIT 1000";

    if ($q === '') {
        if ($st = mysqli_prepare($link, $baseSql)) {
            mysqli_stmt_bind_param($st, 'i', $depId);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            while ($rs && ($r = $rs->fetch_assoc())) {
                $uName = user_display_name($r);
                $rows[] = [
                    'id'         => (int)$r['id'],                // id de departements_deploiement
                    'matricule'  => (string)$r['matricule'],
                    'name'       => $uName,
                    'source'     => (string)($r['role_name'] ?? ''), // badge rôle
                    'photo'      => (string)($r['photo'] ?? ''),
                    'added_by'   => '',                           // pas de colonne, on laisse vide
                    'created_on' => (string)$r['created_on'],
                ];
            }
            mysqli_stmt_close($st);
        }
    } else {
        if ($st = mysqli_prepare($link, $baseSql)) {
            $like = '%' . $q . '%';
            mysqli_stmt_bind_param($st, 'issssss',
                $depId, $like, $like, $like, $like, $like, $like
            );
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            while ($rs && ($r = $rs->fetch_assoc())) {
                $uName = user_display_name($r);
                $rows[] = [
                    'id'         => (int)$r['id'],
                    'matricule'  => (string)$r['matricule'],
                    'name'       => $uName,
                    'source'     => (string)($r['role_name'] ?? ''),
                    'photo'      => (string)($r['photo'] ?? ''),
                    'added_by'   => '',
                    'created_on' => (string)$r['created_on'],
                ];
            }
            mysqli_stmt_close($st);
        }
    }

    out(true, 'OK', ['rows' => $rows]);
}


/* ============================================================
 * 3) LISTE DU PERSONNEL NON DÉPLOYÉ (Bloc 3)
 *    action = list_disponibles
 * ============================================================ */
 if ($action === 'list_disponibles') {
    $q    = trim((string)($_POST['q'] ?? ''));
    $rows = [];

    $baseSql = "
        SELECT u.id,
               u.matricule,
               u.surnom,
               u.nom,
               u.prenom,
               u.email,
               u.photo,
               r.name AS role_name
        FROM users u
        LEFT JOIN departements_deploiement dd
               ON dd.users_id = u.id
        LEFT JOIN roles r
               ON r.id = u.role_id
        WHERE dd.id IS NULL
          AND u.active = 1
    ";

    if ($q !== '') {
        $like = '%' . $q . '%';
        $baseSql .= "
          AND (
                u.matricule LIKE ?
             OR u.nom       LIKE ?
             OR u.prenom    LIKE ?
             OR u.surnom    LIKE ?
             OR u.email     LIKE ?
             OR r.name      LIKE ?
          )
        ";
    }

    $baseSql .= " ORDER BY u.nom ASC, u.prenom ASC, u.surnom ASC LIMIT 1000";

    if ($q === '') {
        if ($st = mysqli_prepare($link, $baseSql)) {
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            while ($rs && ($r = $rs->fetch_assoc())) {
                $uName = user_display_name($r);
                $rows[] = [
                    'id'        => (int)$r['id'],
                    'matricule' => (string)$r['matricule'],
                    'name'      => $uName,
                    'source'    => (string)($r['role_name'] ?? ''), // badge rôle
                    'photo'     => (string)($r['photo'] ?? ''),
                ];
            }
            mysqli_stmt_close($st);
        }
    } else {
        if ($st = mysqli_prepare($link, $baseSql)) {
            $like = '%' . $q . '%';
            mysqli_stmt_bind_param($st, 'ssssss',
                $like, $like, $like, $like, $like, $like
            );
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            while ($rs && ($r = $rs->fetch_assoc())) {
                $uName = user_display_name($r);
                $rows[] = [
                    'id'        => (int)$r['id'],
                    'matricule' => (string)$r['matricule'],
                    'name'      => $uName,
                    'source'    => (string)($r['role_name'] ?? ''),
                    'photo'     => (string)($r['photo'] ?? ''),
                ];
            }
            mysqli_stmt_close($st);
        }
    }

    out(true, 'OK', ['rows' => $rows]);
}

/* ============================================================
 * 4) ATTACH : ajouter un utilisateur dans un département
 *    action = attach
 * ============================================================ */
if ($action === 'attach') {
    $depId    = (int)($_POST['chantier_id'] ?? 0); // le JS envoie chantier_id
    $matricule = trim((string)($_POST['matricule'] ?? ''));

    if ($depId <= 0 || $matricule === '') {
        out(false, 'Paramètres manquants.');
    }

    // Chercher l'utilisateur
    $userId = null;
    if ($st = mysqli_prepare($link, "SELECT id, surnom, nom, prenom, email FROM users WHERE matricule=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 's', $matricule);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        if ($rs && ($u = $rs->fetch_assoc())) {
            $userId = (int)$u['id'];
        }
        mysqli_stmt_close($st);
    }
    if (!$userId) {
        out(false, 'Utilisateur introuvable pour ce matricule.');
    }

    // Vérifier s'il n'est pas déjà affecté à ce département
    if ($st = mysqli_prepare($link, "SELECT id FROM departements_deploiement WHERE departements_id=? AND users_id=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 'ii', $depId, $userId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        if ($rs && $rs->fetch_row()) {
            mysqli_stmt_close($st);
            out(false, 'Cette personne est déjà affectée à ce département.');
        }
        mysqli_stmt_close($st);
    }

    // Insert
    if ($st = mysqli_prepare($link, "INSERT INTO departements_deploiement (departements_id, users_id, update_at, create_at) VALUES (?, ?, NOW(), NOW())")) {
        mysqli_stmt_bind_param($st, 'ii', $depId, $userId);
        $ok = mysqli_stmt_execute($st);
        if (!$ok) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, 'Erreur SQL : ' . $err);
        }
        $id = mysqli_insert_id($link);
        mysqli_stmt_close($st);
        out(true, 'Affectation enregistrée.', ['id' => (int)$id]);
    }

    out(false, 'Erreur SQL lors de l’affectation.');
}

/* ============================================================ 
 * 5) DETACH : retirer un utilisateur d’un département
 *    action = detach
 * ============================================================ */
if ($action === 'detach') {
    $id = (int)($_POST['id'] ?? 0); // id de departements_deploiement
    if ($id <= 0) {
        out(false, 'ID manquant.');
    }

    if ($st = mysqli_prepare($link, "DELETE FROM departements_deploiement WHERE id=? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        if (mysqli_stmt_affected_rows($st) < 1) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            out(false, 'Introuvable ou déjà supprimé. ' . $err);
        }
        mysqli_stmt_close($st);
        out(true, 'Ressource retirée du département.', ['id' => $id]);
    }

    out(false, 'Erreur SQL lors de la suppression.');
}

out(false, 'Action inconnue.');
