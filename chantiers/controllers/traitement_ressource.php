<?php
// chantiers/controllers/traitement_ressource.php
// API JSON pour les ressources déployées par chantier

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=UTF-8');

if (!isset($link) || mysqli_connect_errno()) {
    echo json_encode(['status'=>'error','message'=>'Base de données indisponible.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error','message'=>'Méthode invalide.']);
    exit;
}

$SESSION_USER_ID = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($SESSION_USER_ID <= 0) {
    echo json_encode(['status'=>'error','message'=>'Session expirée.']);
    exit;
}

$action = $_POST['action'] ?? '';

function jout($ok,$msg,$extra=[]){
    echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// Sous-requête commune pour récupérer toutes les personnes potentielles
$PEOPLE_SQL = "
    SELECT 'prestataire' AS source, matricule, name, photo FROM prestataires
    UNION ALL
    SELECT 'technicien' AS source, matricule, name, photo FROM techniciens
    UNION ALL
    SELECT 'chauffeur'  AS source, matricule, name, photo FROM chauffeurs
    UNION ALL
    SELECT 'ouvrier'    AS source, matricule, name, photo FROM ouvriers
    UNION ALL
    SELECT 'architecte' AS source, matricule, name, photo FROM architectes
    UNION ALL
    SELECT 'gest_stock' AS source, matricule, name, photo FROM gestionnairedestocks
";

// ===== LISTE DES CHANTIERS =====
if ($action === 'list_chantiers') {
    $q = trim((string)($_POST['q'] ?? ''));

    $sql = "SELECT c.id,
                   c.name,
                   c.description,
                   c.statut,
                   (SELECT COUNT(*) FROM chantiers_deploiement d WHERE d.chantiers_id=c.id) AS total_deployes
            FROM chantiers c
            WHERE (?='' OR c.name LIKE ? OR c.description LIKE ?)
            ORDER BY c.created_at DESC
            LIMIT 1000";
    if ($st = mysqli_prepare($link,$sql)) {
        $like = '%'.$q.'%';
        mysqli_stmt_bind_param($st,'sss',$q,$like,$like);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = [
                'id'             => (int)$r['id'],
                'name'           => (string)$r['name'],
                'description'    => (string)($r['description'] ?? ''),
                'statut'         => (string)$r['statut'],
                'total_deployes' => (int)($r['total_deployes'] ?? 0),
            ];
        }
        mysqli_stmt_close($st);
        jout(true,'OK',['rows'=>$rows]);
    }
    jout(false,'Erreur SQL (list_chantiers).');
}

// ===== RESSOURCES AFFECTÉES SUR UN CHANTIER =====
if ($action === 'list_affectes') {
    $chantierId = (int)($_POST['chantier_id'] ?? 0);
    if ($chantierId <= 0) jout(false,'Chantier invalide.');
    $q = trim((string)($_POST['q'] ?? ''));

    $sql = "SELECT d.id,
                   d.chantiers_id,
                   d.matricule,
                   d.users_id,
                   DATE(d.create_at) AS created_on,
                   p.source,
                   p.name,
                   p.photo,
                   COALESCE(
                     NULLIF(TRIM(CONCAT_WS(' ', u.nom, u.prenom)),''),
                     u.email,
                     CONCAT('User #',u.id)
                   ) AS added_by
            FROM chantiers_deploiement d
            LEFT JOIN (".$PEOPLE_SQL.") AS p ON p.matricule = d.matricule
            LEFT JOIN users u ON u.id = d.users_id
            WHERE d.chantiers_id = ?
              AND (?='' OR p.name LIKE ? OR d.matricule LIKE ?)
            ORDER BY p.name ASC, d.id ASC
            LIMIT 1000";
    if ($st = mysqli_prepare($link,$sql)) {
        $like = '%'.$q.'%';
        mysqli_stmt_bind_param($st,'isss',$chantierId,$q,$like,$like);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = [
                'id'          => (int)$r['id'],
                'chantiers_id'=> (int)$r['chantiers_id'],
                'matricule'   => (string)$r['matricule'],
                'users_id'    => (int)$r['users_id'],
                'created_on'  => (string)($r['created_on'] ?? ''),
                'source'      => (string)($r['source'] ?? ''),
                'name'        => (string)($r['name'] ?? ''),
                'photo'       => $r['photo'],
                'added_by'    => (string)($r['added_by'] ?? ''), 
            ];
        }
        mysqli_stmt_close($st);
        jout(true,'OK',['rows'=>$rows]);
    }
    jout(false,'Erreur SQL (list_affectes).');
}

// ===== RESSOURCES NON DÉPLOYÉES =====
if ($action === 'list_disponibles') {
    $q = trim((string)($_POST['q'] ?? ''));

    $sql = "SELECT p.source,
                   p.matricule,
                   p.name,
                   p.photo
            FROM (".$PEOPLE_SQL.") AS p
            LEFT JOIN chantiers_deploiement d ON d.matricule = p.matricule
            WHERE d.id IS NULL
              AND (?='' OR p.name LIKE ? OR p.matricule LIKE ?)
            ORDER BY p.name ASC
            LIMIT 1000";
    if ($st = mysqli_prepare($link,$sql)) {
        $like = '%'.$q.'%';
        mysqli_stmt_bind_param($st,'sss',$q,$like,$like);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = [
                'source'    => (string)$r['source'],
                'matricule' => (string)$r['matricule'],
                'name'      => (string)$r['name'],
                'photo'     => $r['photo'],
            ];
        }
        mysqli_stmt_close($st);
        jout(true,'OK',['rows'=>$rows]);
    }
    jout(false,'Erreur SQL (list_disponibles).');
}

// ===== ATTACHER UNE PERSONNE À UN CHANTIER =====
if ($action === 'attach') {
    $chantierId = (int)($_POST['chantier_id'] ?? 0);
    $matricule  = trim((string)($_POST['matricule'] ?? ''));
    if ($chantierId <= 0 || $matricule === '') jout(false,'Paramètres invalides.');

    // Vérifier que la personne existe (dans au moins une table)
    $sqlCheck = "SELECT 1 FROM (".$PEOPLE_SQL.") AS p WHERE p.matricule = ? LIMIT 1";
    if ($st = mysqli_prepare($link,$sqlCheck)) {
        mysqli_stmt_bind_param($st,'s',$matricule);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $exists = ($res && $res->num_rows > 0);
        mysqli_stmt_close($st);
        if (!$exists) jout(false,"Aucune personne trouvée pour ce matricule.");
    } else {
        jout(false,'Erreur SQL (check person).');
    }

    // Vérifier si déjà affecté sur ce chantier
    $sqlDup = "SELECT id FROM chantiers_deploiement WHERE chantiers_id=? AND matricule=? LIMIT 1";
    if ($st = mysqli_prepare($link,$sqlDup)) {
        mysqli_stmt_bind_param($st,'is',$chantierId,$matricule);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        if ($res && $res->num_rows > 0) {
            mysqli_stmt_close($st);
            jout(false,'Cette personne est déjà affectée sur ce chantier.');
        }
        mysqli_stmt_close($st);
    } else {
        jout(false,'Erreur SQL (check doublon).');
    }

    // Insertion
    $sqlIns = "INSERT INTO chantiers_deploiement (chantiers_id, matricule, users_id)
               VALUES (?,?,?)";
    if ($st = mysqli_prepare($link,$sqlIns)) {
        mysqli_stmt_bind_param($st,'isi',$chantierId,$matricule,$SESSION_USER_ID);
        $ok = mysqli_stmt_execute($st);
        if (!$ok) {
            $err = mysqli_error($link);
            mysqli_stmt_close($st);
            jout(false,'Erreur SQL (insert) : '.$err);
        }
        $id = mysqli_insert_id($link);
        mysqli_stmt_close($st);
        jout(true,'Affectation enregistrée.',['id'=>$id]);
    }
    jout(false,'Erreur SQL (attach).');
}

// ===== DÉSAFFECTER (RETIRER) UNE PERSONNE D'UN CHANTIER =====
if ($action === 'detach') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) jout(false,'ID invalide.');

    $sql = "DELETE FROM chantiers_deploiement WHERE id=? LIMIT 1";
    if ($st = mysqli_prepare($link,$sql)) {
        mysqli_stmt_bind_param($st,'i',$id);
        mysqli_stmt_execute($st);
        $aff = mysqli_stmt_affected_rows($st);
        mysqli_stmt_close($st);
        if ($aff === 1) jout(true,'Affectation supprimée.',['id'=>$id]);
        jout(false,'Aucune ligne supprimée (ID introuvable).');
    }
    jout(false,'Erreur SQL (detach).');
}

// ===== action inconnue =====
jout(false,'Action inconnue.');
