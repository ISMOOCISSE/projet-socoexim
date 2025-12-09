<?php
// fournisseurs/controllers/traitement_bondecommandemateriaux.php

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

/* ===== Helpers ===== */
function out($ok, $msg, $extra = []) 
{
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

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    out(false, 'Utilisateur non authentifié.');
}

$action = trim((string)($_POST['action'] ?? ''));

/**
 * Génère le prochain numéro de bon : 00001/2025, 00002/2025, ...
 * Numéro incrémental global + année courante.
 */
function generate_numerobon(mysqli $link): string
{
    $year = date('Y');
    $lastNum = 0;

    $sql = "SELECT numerobon 
            FROM fournisseurs_bondecommandemateriaux 
            ORDER BY id DESC 
            LIMIT 1";
    if ($rs = mysqli_query($link, $sql)) {
        if ($row = $rs->fetch_assoc()) {
            $raw = (string)$row['numerobon'];
            // attend "00001/2025" -> on récupère la partie gauche
            $parts = explode('/', $raw, 2);
            $numPart = $parts[0] ?? '';
            $numPart = preg_replace('/\D/', '', $numPart);
            if ($numPart !== '') {
                $lastNum = (int)$numPart;
            }
        }
        mysqli_free_result($rs);
    }

    $next = $lastNum + 1;
    // 1 => 00001, 100000 => 100000 (pas tronqué)
    $prefix = str_pad((string)$next, 5, '0', STR_PAD_LEFT);

    return $prefix . '/' . $year;
}

/**
 * Base SELECT avec tous les JOIN utiles (liste + get)
 */
 function base_select_sql(): string
{
    // Sous-requête pour l'inventaire de profils (demandeur) via matricule
    $profilUnion = "
        SELECT matricule, name, photo FROM architectes
        UNION ALL SELECT matricule, name, photo FROM prestataires
        UNION ALL SELECT matricule, name, photo FROM ouvriers
        UNION ALL SELECT matricule, name, photo FROM techniciens
        UNION ALL SELECT matricule, name, photo FROM comptables
        UNION ALL SELECT matricule, name, photo FROM gestionnairedestocks
        UNION ALL SELECT matricule, name, photo FROM chauffeurs
        UNION ALL SELECT matricule, name, photo FROM assistantdirections
        UNION ALL SELECT matricule, name, photo FROM informaticiens
    ";

    return "
        SELECT 
            b.id,
            b.numerobon,
            b.materiaux_id,
            b.chantier_id,
            b.fournisseur_id,
            b.matricule,
            b.date,
            b.quantite_demander,
            b.prix_unitaire,
            b.description,
            b.statut,
            b.users_id,
            b.valide_by,
            m.name  AS materiel,
            m.unite AS unite,
            c.name  AS chantier,
            f.name  AS fournisseur,
            p.photo AS user_photo,
            p.name  AS demandeur_nom,
            CONCAT_WS(' ', u_rec.nom, u_rec.prenom) AS enregistre_par_nom,
            CONCAT_WS(' ', u_val.nom, u_val.prenom) AS valide_par_nom
        FROM fournisseurs_bondecommandemateriaux b
        LEFT JOIN materiaux   m ON m.id = b.materiaux_id
        LEFT JOIN chantiers   c ON c.id = b.chantier_id
        LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
        LEFT JOIN (
            $profilUnion
        ) p ON p.matricule = b.matricule
        LEFT JOIN users u_rec ON u_rec.id = b.users_id
        LEFT JOIN users u_val ON u_val.id = b.valide_by
        WHERE 1
    ";
}


/* ===== Router ===== */
switch ($action) {
    case 'list':
        $q = trim((string)($_POST['q'] ?? ''));
    $statut = strtolower(trim((string)($_POST['statut'] ?? '')));

           $sql = base_select_sql();

    // Filtre statut (attente / valider / refuser / annuler)
    if ($statut !== '') {
        $allowed = ['attente', 'valider', 'refuser', 'annuler'];
        if (in_array($statut, $allowed, true)) {
            $statutEsc = mysqli_real_escape_string($link, $statut);
            $sql .= " AND b.statut = '$statutEsc'";
        }
    }

    // Filtre texte
    if ($q !== '') {
        $qEsc = mysqli_real_escape_string($link, $q);
        $like = "'%$qEsc%'";
        $sql .= "
            AND (
                b.numerobon LIKE $like
                OR c.name LIKE $like
                OR f.name LIKE $like
                OR m.name LIKE $like
                OR b.matricule LIKE $like
                OR b.description LIKE $like
            )
        ";
    }

        $sql .= " ORDER BY b.id DESC";

        $rows = [];
        if ($rs = mysqli_query($link, $sql)) {
            while ($r = $rs->fetch_assoc()) {
                // cast minimal propre pour le JSON
                           $rows[] = [
                    'id'                => (int)$r['id'],
                    'numerobon'         => $r['numerobon'],
                    'materiaux_id'      => (int)$r['materiaux_id'],
                    'chantier_id'       => (int)$r['chantier_id'],
                    'fournisseur_id'    => (int)$r['fournisseur_id'],
                    'matricule'         => $r['matricule'],
                    'date'              => $r['date'],
                    'quantite_demander' => (int)$r['quantite_demander'],
                    'prix_unitaire'     => (int)$r['prix_unitaire'],
                    'description'       => $r['description'],
                    'statut'            => $r['statut'],
                    'users_id'          => (int)$r['users_id'],
                    'valide_by'         => (int)$r['valide_by'],
                    'materiel'          => $r['materiel'],
                    'unite'             => $r['unite'],
                    'chantier'          => $r['chantier'],
                    'fournisseur'       => $r['fournisseur'],
                    'user_photo'        => $r['user_photo'],   // utilisé dans le renderList (avatar)
                    'demandeur_nom'     => $r['demandeur_nom'],
                    'enregistre_par_nom'=> $r['enregistre_par_nom'],
                    'valide_par_nom'    => $r['valide_par_nom'],
                ];

            }
            mysqli_free_result($rs);
        }

        out(true, 'OK', ['rows' => $rows]);
        break;

    case 'get':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            out(false, 'ID invalide.');
        }

        $sql = base_select_sql() . " AND b.id = $id LIMIT 1";
        $row = null;
        if ($rs = mysqli_query($link, $sql)) {
            $row = $rs->fetch_assoc();
            mysqli_free_result($rs);
        }

        if (!$row) {
            out(false, 'Bon introuvable.');
        }

         $data = [
            'id'                => (int)$row['id'],
            'numerobon'         => $row['numerobon'],
            'materiaux_id'      => (int)$row['materiaux_id'],
            'chantier_id'       => (int)$row['chantier_id'],
            'fournisseur_id'    => (int)$row['fournisseur_id'],
            'matricule'         => $row['matricule'],
            'date'              => $row['date'],
            'quantite_demander' => (int)$row['quantite_demander'],
            'prix_unitaire'     => (int)$row['prix_unitaire'],
            'description'       => $row['description'],
            'statut'            => $row['statut'],
            'users_id'          => (int)$row['users_id'],
            'valide_by'         => (int)$row['valide_by'],
            'materiel'          => $row['materiel'],
            'unite'             => $row['unite'],
            'chantier'          => $row['chantier'],
            'fournisseur'       => $row['fournisseur'],
            'user_photo'        => $row['user_photo'],
            'demandeur_nom'     => $row['demandeur_nom'],
            'enregistre_par_nom'=> $row['enregistre_par_nom'],
            'valide_par_nom'    => $row['valide_par_nom'],
        ];


        out(true, 'OK', ['row' => $data]);
        break;

    case 'create':
        // Champs
        $date              = trim((string)($_POST['date'] ?? ''));
        $chantier_id       = (int)($_POST['chantier_id'] ?? 0);
        $materiaux_id      = (int)($_POST['materiaux_id'] ?? 0);
        $fournisseur_id    = (int)($_POST['fournisseur_id'] ?? 0);
        $quantite_demander = (int)($_POST['quantite_demander'] ?? 0);
        $prix_unitaire     = (int)($_POST['prix_unitaire'] ?? 0);
        $matricule         = trim((string)($_POST['matricule'] ?? ''));
        $description       = trim((string)($_POST['description'] ?? ''));

        // Validation serveur (même logique que JS)
        $errs = [];
        if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) {
            $errs[] = 'La date est invalide (AAAA-MM-JJ).';
        }
        if ($chantier_id <= 0)        $errs[] = 'Le chantier est requis.';
        if ($materiaux_id <= 0)       $errs[] = 'Le matériau est requis.';
        if ($fournisseur_id <= 0)     $errs[] = 'Le fournisseur est requis.';
        if ($quantite_demander <= 0)  $errs[] = 'La quantité demandée doit être ≥ 1.';
        if ($prix_unitaire < 0)       $errs[] = 'Le prix unitaire ne peut pas être négatif.';
        if ($matricule === '')        $errs[] = 'Le demandeur est requis.';

        if ($errs) {
            out(false, 'Champs invalides.', ['errors' => $errs]);
        }

        $numerobon = generate_numerobon($link);
        $valide_by = 0; // pas encore validé

        $sql = "INSERT INTO fournisseurs_bondecommandemateriaux
                (numerobon, materiaux_id, chantier_id, fournisseur_id, matricule, date,
                 quantite_demander, prix_unitaire, description, users_id, valide_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)";

        if (!$stmt = mysqli_prepare($link, $sql)) {
            out(false, 'Préparation échouée : ' . mysqli_error($link));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'siiissiisii',
            $numerobon,
            $materiaux_id,
            $chantier_id,
            $fournisseur_id,
            $matricule,
            $date,
            $quantite_demander,
            $prix_unitaire,
            $description,
            $userId,
            $valide_by
        );

        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            out(false, 'Insertion impossible : ' . $err);
        }

        $newId = (int)mysqli_insert_id($link);
        mysqli_stmt_close($stmt);

        out(true, 'Bon créé.', [
            'id'        => $newId,
            'numerobon' => $numerobon,
        ]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            out(false, 'ID invalide pour la mise à jour.');
        }

        // Champs
        $date              = trim((string)($_POST['date'] ?? ''));
        $chantier_id       = (int)($_POST['chantier_id'] ?? 0);
        $materiaux_id      = (int)($_POST['materiaux_id'] ?? 0);
        $fournisseur_id    = (int)($_POST['fournisseur_id'] ?? 0);
        $quantite_demander = (int)($_POST['quantite_demander'] ?? 0);
        $prix_unitaire     = (int)($_POST['prix_unitaire'] ?? 0);
        $matricule         = trim((string)($_POST['matricule'] ?? ''));
        $description       = trim((string)($_POST['description'] ?? ''));

        $errs = [];
        if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) {
            $errs[] = 'La date est invalide (AAAA-MM-JJ).';
        }
        if ($chantier_id <= 0)        $errs[] = 'Le chantier est requis.';
        if ($materiaux_id <= 0)       $errs[] = 'Le matériau est requis.';
        if ($fournisseur_id <= 0)     $errs[] = 'Le fournisseur est requis.';
        if ($quantite_demander <= 0)  $errs[] = 'La quantité demandée doit être ≥ 1.';
        if ($prix_unitaire < 0)       $errs[] = 'Le prix unitaire ne peut pas être négatif.';
        if ($matricule === '')        $errs[] = 'Le demandeur est requis.';

        if ($errs) {
            out(false, 'Champs invalides.', ['errors' => $errs]);
        }

        // On NE touche pas au numerobon, statut, users_id, valide_by ici
        $sql = "UPDATE fournisseurs_bondecommandemateriaux
                SET materiaux_id = ?,
                    chantier_id = ?,
                    fournisseur_id = ?,
                    matricule = ?,
                    date = ?,
                    quantite_demander = ?,
                    prix_unitaire = ?,
                    description = ?,
                    update_at = CURRENT_TIMESTAMP()
                WHERE id = ?";

        if (!$stmt = mysqli_prepare($link, $sql)) {
            out(false, 'Préparation échouée : ' . mysqli_error($link));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'iiissiisi',
            $materiaux_id,
            $chantier_id,
            $fournisseur_id,
            $matricule,
            $date,
            $quantite_demander,
            $prix_unitaire,
            $description,
            $id
        );

        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            out(false, 'Mise à jour impossible : ' . $err);
        }

        $aff = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($aff <= 0) {
            out(false, 'Aucune ligne modifiée (ID introuvable ?).');
        }

        out(true, 'Bon mis à jour.', ['id' => $id]);
        break;

    case 'status':
        $id     = (int)($_POST['id'] ?? 0);
        $statut = strtolower(trim((string)($_POST['statut'] ?? '')));

        if ($id <= 0) {
            out(false, 'ID invalide pour le changement de statut.');
        }

        if (!in_array($statut, ['attente', 'valider', 'refuser', 'annuler'], true)) {

            out(false, 'Statut invalide.');
        }

        $sql = "UPDATE fournisseurs_bondecommandemateriaux
                SET statut = ?,
                    valide_by = ?,
                    update_at = CURRENT_TIMESTAMP()
                WHERE id = ?";
        if (!$stmt = mysqli_prepare($link, $sql)) {
            out(false, 'Préparation échouée : ' . mysqli_error($link));
        }

        // si on repasse en "attente", on remet valide_by à 0, sinon id du validateur
        $valide_by = ($statut === 'attente') ? 0 : $userId;

        mysqli_stmt_bind_param($stmt, 'sii', $statut, $valide_by, $id);

        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            out(false, 'Changement de statut impossible : ' . $err);
        }

        $aff = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($aff <= 0) {
            out(false, 'Aucun bon trouvé pour ce statut.');
        }

        out(true, 'Statut mis à jour.', [
            'id'     => $id,
            'statut' => $statut,
        ]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            out(false, 'ID invalide pour la suppression.');
        }

        $sql = "DELETE FROM fournisseurs_bondecommandemateriaux WHERE id = ? LIMIT 1";
        if (!$stmt = mysqli_prepare($link, $sql)) {
            out(false, 'Préparation échouée : ' . mysqli_error($link));
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);

        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            out(false, 'Suppression impossible : ' . $err);
        }

        $aff = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($aff <= 0) {
            out(false, 'Aucun bon supprimé (ID introuvable ?).');
        }

        out(true, 'Bon supprimé.', ['id' => $id]);
        break;

    default:
        out(false, 'Action inconnue.');
}
