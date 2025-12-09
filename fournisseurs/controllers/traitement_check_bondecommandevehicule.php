<?php
// fournisseurs/controllers/traitement_check_bondecommandevehicule.php
// Liste + sélection d'un bon de commande véhicule pour la réception

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée.']);
    exit;
}

$action = $_POST['action'] ?? '';

/**
 * Réponse d’erreur JSON + exit
 */
function json_error(string $msg): void {
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

if ($action === 'list') {
    $q    = trim($_POST['q'] ?? '');
    $rows = [];

    /*
     * Colonnes réelles (véhicules) :
     * - fournisseurs_bondecommandevehicule.numerobon
     * - chantiers.name
     * - fournisseurs.name
     * - vehicule.nom
     * - vehicule.matricule
     * - statut (enum: attente / valider / refuser)
     *
     * On ajoute un LEFT JOIN sur un agrégat de bondereception_vehicule
     * pour connaître l'état de réception du bon de commande.
     */
    $sql = "
        SELECT 
            b.id,
            b.numerobon,
            b.date,
            b.quantite_demander,
            b.description,
            b.statut,
            ch.name AS chantier_name,
            f.name  AS fournisseur_name,
            v.nom   AS vehicule_name,
            v.matricule AS vehicule_matricule,
            COALESCE(br.nb_recep_attente, 0) AS nb_recep_attente,
            COALESCE(br.nb_recep_ok,      0) AS nb_recep_ok,
            COALESCE(br.nb_recep_total,   0) AS nb_recep_total
        FROM fournisseurs_bondecommandevehicule AS b
        LEFT JOIN chantiers    AS ch ON ch.id = b.chantier_id
        LEFT JOIN fournisseurs AS f  ON f.id  = b.fournisseur_id
        LEFT JOIN vehicule     AS v  ON v.id  = b.vehicule_id
        LEFT JOIN (
            SELECT 
                bondecommandevehicule_id,
                SUM(CASE WHEN statut = 'attente'      THEN 1 ELSE 0 END) AS nb_recep_attente,
                SUM(CASE WHEN statut = 'receptionner' THEN 1 ELSE 0 END) AS nb_recep_ok,
                COUNT(*) AS nb_recep_total
            FROM bondereception_vehicule
            GROUP BY bondecommandevehicule_id
        ) AS br ON br.bondecommandevehicule_id = b.id
        WHERE 1
    ";

    $params = [];
    $types  = '';

    if ($q !== '') {
        $sql .= " AND (
            b.numerobon   LIKE ?
            OR ch.name    LIKE ?
            OR f.name     LIKE ?
            OR v.nom      LIKE ?
            OR v.matricule LIKE ?
        )";
        $types   = 'sssss';
        $like    = '%' . $q . '%';
        $params  = [$like, $like, $like, $like, $like];
    }

    // Tri du plus récent au plus ancien
    $sql .= " ORDER BY b.create_at DESC, b.id DESC";

    $st = mysqli_prepare($link, $sql);
    if (!$st) {
        json_error('Erreur SQL (prepare) : ' . mysqli_error($link));
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }

    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($link);
        mysqli_stmt_close($st);
        json_error('Erreur SQL (execute) : ' . $err);
    }

    $res = mysqli_stmt_get_result($st);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {

            // ===== Calcul de l'état de réception du bon de commande =====
            $nbAtt = (int)($r['nb_recep_attente'] ?? 0);
            $nbOk  = (int)($r['nb_recep_ok'] ?? 0);
            $nbTot = (int)($r['nb_recep_total'] ?? 0);

            $receptionState = '';
            $statutBon = strtolower((string)$r['statut']);

            // Si le bon est refusé / annulé -> pas de badge de réception
            if ($statutBon !== 'refuser' && $statutBon !== 'annuler') {
                if ($nbTot === 0) {
                    // Aucun bon de réception lié
                    // -> "En cours de traitement" (orange)
                    $receptionState = 'en_cours_traitement';
                } elseif ($nbAtt > 0) {
                    // Au moins un bon de réception en attente
                    // -> "En cours de réception" (orange)
                    $receptionState = 'en_cours_reception';
                } elseif ($nbOk > 0) {
                    // Aucun en attente et au moins un réceptionné
                    // -> "Réception terminée" (vert)
                    $receptionState = 'reception_terminee';
                }
            }

            $rows[] = [
                'id'                => (int) $r['id'],
                'numerobon'         => $r['numerobon'],
                'date'              => $r['date'],
                'quantite_demander' => $r['quantite_demander'],
                'description'       => $r['description'],
                'statut'            => $r['statut'],          // pour le badge statut
                'chantier_name'     => $r['chantier_name'],
                'fournisseur_name'  => $r['fournisseur_name'],
                'vehicule_name'     => $r['vehicule_name'],
                'vehicule_matricule'=> $r['vehicule_matricule'],
                // nouveau champ pour la vue
                'reception_state'   => $receptionState,
            ];
        }
    }
    mysqli_stmt_close($st);

    echo json_encode([
        'status' => 'success',
        'rows'   => $rows,
    ]);
    exit;
}


if ($action === 'select') {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        json_error('ID invalide.');
    }

    // (Optionnel) vérification de l'existence du bon :
    /*
    if ($st = mysqli_prepare($link, "SELECT id FROM fournisseurs_bondecommandevehicule WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        if (!$res || !mysqli_fetch_row($res)) {
            mysqli_stmt_close($st);
            json_error('Bon de commande introuvable.');
        }
        mysqli_stmt_close($st);
    }
    */

    // On stocke l’ID du bon de commande choisi en session (version véhicule)
    $_SESSION['selected_bondecommandevehicule_id'] = $id;

    echo json_encode([
        'status'  => 'success',
        'message' => 'Bon sélectionné.',
    ]);
    exit;
}

json_error('Action inconnue.');
