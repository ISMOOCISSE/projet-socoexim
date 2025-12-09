 <?php
// finances/controllers/traitement_suividepaiement.php
include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)($_SESSION['user_id'] ?? 0) <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée.']);
    exit;
}

$action = $_POST['action'] ?? '';

function json_out($status, $data = []) {
    $data['status'] = $status;
    echo json_encode($data);
    exit;
}

/**
 * Configuration des différents profils
 * On s'appuie sur la nomenclature de ta base :
 * - tables principales (fournisseurs, prestataires, ouvriers, techniciens, architectes, comptables, gestionnairedestocks, chauffeurs, assistantdirections, informaticiens)
 * - tables de contrat pour salaire_journalier
 * - tables bon de caisse / chèques pour l'historique
 */
$PROFILS = [
    'fournisseur' => [
        'label'         => 'Fournisseur',
        'table'         => 'fournisseurs',
        'fk'            => 'fournisseurs_id',
        'bon_table'     => 'fournisseurs_bondecaisse',
        'cheque_table'  => 'fournisseurs_cheque',
        'contract_table'=> null,
        'contract_fk'   => null,
        'has_salaire'   => false,
    ],
    'prestataire' => [
        'label'         => 'Prestataire',
        'table'         => 'prestataires',
        'fk'            => 'prestataires_id',
        'bon_table'     => 'prestataires_bondecaisse',
        'cheque_table'  => 'prestataires_cheque',
        'contract_table'=> 'prestataires_contrat',
        'contract_fk'   => 'prestataires_id',
        'has_salaire'   => false,
    ],
    'ouvrier' => [
        'label'         => 'Ouvrier',
        'table'         => 'ouvriers',
        'fk'            => 'ouvriers_id',
        'bon_table'     => 'ouvriers_bondecaisse',
        'cheque_table'  => 'ouvriers_cheque',
        'contract_table'=> 'ouvriers_contrat',
        'contract_fk'   => 'ouvriers_id',
        'has_salaire'   => false,
    ],
    'technicien' => [
        'label'         => 'Technicien',
        'table'         => 'techniciens',
        'fk'            => 'techniciens_id',
        'bon_table'     => 'techniciens_bondecaisse',
        'cheque_table'  => 'techniciens_cheque',
        'contract_table'=> 'techniciens_contrat',
        'contract_fk'   => 'techniciens_id',
        'has_salaire'   => true, // table techniciens contient salaire mensuel
    ],
    'architecte' => [
        'label'         => 'Architecte',
        'table'         => 'architectes',
        'fk'            => 'architectes_id',
        'bon_table'     => 'architectes_bondecaisse',
        'cheque_table'  => 'architectes_cheque',
        'contract_table'=> 'architectes_contrat',
        'contract_fk'   => 'architectes_id',
        'has_salaire'   => true,
    ],
    'comptable' => [
        'label'         => 'Comptable',
        'table'         => 'comptables',
        'fk'            => 'comptables_id',
        'bon_table'     => 'comptables_bondecaisse',
        'cheque_table'  => 'comptables_cheque',
        'contract_table'=> 'comptables_contrat',
        'contract_fk'   => 'comptables_id',
        'has_salaire'   => true,
    ],
    'gestionnaire' => [
        'label'         => 'Gestionnaire de stock',
        'table'         => 'gestionnairedestocks',
        'fk'            => 'gestionnairedestocks_id',
        'bon_table'     => 'gestionnairedestocks_bondecaisse',
        'cheque_table'  => 'gestionnairedestocks_cheque',
        'contract_table'=> 'gestionnairedestocks_contrat',
        'contract_fk'   => 'gestionnairedestocks_id',
        'has_salaire'   => true,
    ],
    'chauffeur' => [
        'label'         => 'Chauffeur',
        'table'         => 'chauffeurs',
        'fk'            => 'chauffeurs_id',
        'bon_table'     => 'chauffeurs_bondecaisse',
        'cheque_table'  => 'chauffeurs_cheque',
        'contract_table'=> 'chauffeurs_contrat',
        'contract_fk'   => 'chauffeurs_id',
        'has_salaire'   => true,
    ],
    'assistantdirection' => [
        'label'         => 'Assistant de direction',
        'table'         => 'assistantdirections',
        'fk'            => 'assistantdirections_id',
        'bon_table'     => 'assistantdirections_bondecaisse',
        'cheque_table'  => 'assistantdirections_cheque',
        'contract_table'=> 'assistantdirections_contrat',
        'contract_fk'   => 'assistantdirections_id',
        'has_salaire'   => true,
    ],
    'informaticien' => [
        'label'         => 'Informaticien',
        'table'         => 'informaticiens',
        'fk'            => 'informaticiens_id',
        'bon_table'     => 'informaticiens_bondecaisse',
        'cheque_table'  => 'informaticiens_cheque',
        'contract_table'=> 'informaticiens_contrat',
        'contract_fk'   => 'informaticiens_id',
        'has_salaire'   => true,
    ],
];

/**
 * Helper prepared statement pour une seule ligne
 */
function prepared_row(mysqli $link, string $sql, array $params = []): ?array {
    if (!$stmt = $link->prepare($sql)) {
        return null;
    }
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

/**
 * Helper pour plusieurs lignes
 */
function prepared_rows(mysqli $link, string $sql, array $params = []): array {
    $rows = [];
    if (!$stmt = $link->prepare($sql)) {
        return $rows;
    }
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return $rows;
    }
    $res = $stmt->get_result();
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    $stmt->close();
    return $rows;
}

/**
 * Calcul des totaux par profil (bons + chèques)
 * - $start / $end : filtres de période optionnels
 * - on compte uniquement les statuts valider / terminer pour le total
 */
function get_totaux(mysqli $link, array $cfg, int $profilId, string $start = '', string $end = ''): array {
    $fk         = $cfg['fk'];
    $bon_table  = $cfg['bon_table'];
    $cheque_table = $cfg['cheque_table'];

    $total = 0.0;
    $nb    = 0;
    $dev   = '';

    $where = " {$fk} = ? AND statut IN ('valider','terminer')";
    $params = [$profilId];

    if ($start !== '') {
        $where .= " AND date_execution >= ?";
        $params[] = $start;
    }
    if ($end !== '') {
        $where .= " AND date_execution <= ?";
        $params[] = $end;
    }

    if ($bon_table) {
        $sql = "SELECT SUM(cout) AS s, COUNT(*) AS n, MAX(devise) AS d FROM {$bon_table} WHERE {$where}";
        $row = prepared_row($link, $sql, $params);
        if ($row) {
            $total += (float)($row['s'] ?? 0);
            $nb    += (int)($row['n'] ?? 0);
            if (!$dev && !empty($row['d'])) $dev = $row['d'];
        }
    }

    if ($cheque_table) {
        $sql = "SELECT SUM(cout) AS s, COUNT(*) AS n, MAX(devise) AS d FROM {$cheque_table} WHERE {$where}";
        $row = prepared_row($link, $sql, $params);
        if ($row) {
            $total += (float)($row['s'] ?? 0);
            $nb    += (int)($row['n'] ?? 0);
            if (!$dev && !empty($row['d'])) $dev = $row['d'];
        }
    }

    return [
        'total'  => $total,
        'nb'     => $nb,
        'devise' => $dev,
    ];
}

/**
 * Historique des paiements (bons + chèques) paginé
 * $statut : '' ou 'tous' => pas de filtre,
 *           sinon valeur exacte de la colonne (attente, valider, terminer, annuler)
 */
function get_history(
    mysqli $link,
    array $cfg,
    int $profilId,
    string $start,
    string $end,
    string $statut,
    int $offset,
    int $limit
): array {
    $fk           = $cfg['fk'];
    $bon_table    = $cfg['bon_table'];
    $cheque_table = $cfg['cheque_table'];

    if (!$bon_table && !$cheque_table) return [];

    // base : tout l'historique du profil
    $where  = " {$fk} = ?";
    $params = [$profilId];

    // filtre de période (si tu gardes les dates)
    if ($start !== '') {
        $where   .= " AND date_execution >= ?";
        $params[] = $start;
    }
    if ($end !== '') {
        $where   .= " AND date_execution <= ?";
        $params[] = $end;
    }

    // filtre de statut (picker : tous / attente / valider / terminer / annuler)
    if ($statut !== '' && $statut !== 'tous') {
        $where   .= " AND statut = ?";
        $params[] = $statut;
    }

    // paramètres dupliqués pour UNION (bon + chèque)
    $paramsUnion = array_merge($params, $params, [$offset, $limit]);

    $sqlParts = [];

    // Bons de caisse
    if ($bon_table) {
        $sqlParts[] = "SELECT 'bondecaisse' AS source, 'Bon de caisse' AS kind,
                              id, numerobon AS numero, name, cout, devise, date_execution, statut
                       FROM {$bon_table}
                       WHERE {$where}";
    }

    // Chèques
    if ($cheque_table) {
        $sqlParts[] = "SELECT 'cheque' AS source, 'Chèque' AS kind,
                              id, numerobon AS numero, name, cout, devise, date_execution, statut
                       FROM {$cheque_table}
                       WHERE {$where}";
    }

    $sql = implode(" UNION ALL ", $sqlParts) . "
            ORDER BY date_execution DESC, id DESC
            LIMIT ?, ?";

    return prepared_rows($link, $sql, $paramsUnion);
}




// ================= ACTIONS =================

if ($action === 'list') {
    $q = trim($_POST['q'] ?? '');

    $rows = [];

    foreach ($PROFILS as $type => $cfg) {
        $table = $cfg['table'];

        $sql = "SELECT * FROM {$table} ORDER BY name ASC";
        if (!$res = mysqli_query($link, $sql)) {
            continue;
        }

        while ($r = $res->fetch_assoc()) {
            $name      = trim($r['name'] ?? '');
            $matricule = trim($r['matricule'] ?? '');
            $photo     = trim($r['photo'] ?? '');

            if ($q !== '') {
                $haystack = mb_strtolower($name . ' ' . $matricule . ' ' . $cfg['label']);
                if (mb_stripos($haystack, mb_strtolower($q)) === false) {
                    continue;
                }
            }

            $rows[] = [
                'profil_type'  => $type,
                'profil_label' => $cfg['label'],
                'profil_id'    => (int)($r['id'] ?? 0),
                'name'         => $name,
                'matricule'    => $matricule,
                'photo'        => $photo,
            ];
        }
        mysqli_free_result($res);
    }

    // tri par nom
    usort($rows, function ($a, $b) {
        return strcasecmp($a['name'], $b['name']);
    });

    json_out('success', ['rows' => $rows]);
}

if ($action === 'recap') {
    global $PROFILS, $link;

    $type = $_POST['profil_type'] ?? '';
    $id   = (int)($_POST['profil_id'] ?? 0);
    $start = trim($_POST['date_debut'] ?? '');
    $statut= $_POST['statut'] ?? '';
    $end   = trim($_POST['date_fin'] ?? '');
    $offset = max(0, (int)($_POST['offset'] ?? 0));
    $limit  = (int)($_POST['limit'] ?? 20);
        // Normalisation du filtre de statut provenant du picker
    $statut = trim($statut);
    $allowedStatus = ['attente', 'valider', 'terminer', 'annuler'];

    // "tous" ou valeur inconnue => pas de filtre
    if ($statut === 'tous' || !in_array($statut, $allowedStatus, true)) {
        $statut = '';
    }

    if ($limit <= 0) $limit = 20;
    if ($limit > 100) $limit = 100;

    if ($id <= 0 || !isset($PROFILS[$type])) {
        json_out('error', ['message' => 'Profil invalide.']);
    }

    $cfg   = $PROFILS[$type];
    $table = $cfg['table'];

    // Récup données du profil
    $row = prepared_row($link, "SELECT * FROM {$table} WHERE id = ? LIMIT 1", [$id]);
    if (!$row) {
        json_out('error', ['message' => 'Profil introuvable.']);
    }

    $name      = trim($row['name'] ?? '');
    $matricule = trim($row['matricule'] ?? '');
    $photo     = trim($row['photo'] ?? '');
    $deviseBase = 'FCFA'; // par défaut

    $salaireMois = 0.0;
    if (!empty($cfg['has_salaire']) && isset($row['salaire'])) {
        $salaireMois = (float)$row['salaire'];
    }

    // Salaire journalier via contrat si table définie
    $salaireJour = 0.0;
    if (!empty($cfg['contract_table']) && !empty($cfg['contract_fk'])) {
        $sql = "SELECT salaire_journalier
                FROM {$cfg['contract_table']}
                WHERE {$cfg['contract_fk']} = ?
                ORDER BY date_expiration_contrat DESC, id DESC
                LIMIT 1";
        $cRow = prepared_row($link, $sql, [$id]);
        if ($cRow && isset($cRow['salaire_journalier'])) {
            $salaireJour = (float)$cRow['salaire_journalier'];
        }
    }

    // Si pas de salaire mensuel mais un salaire jour => approx salaire mois
    if ($salaireMois <= 0 && $salaireJour > 0) {
        // approx 30 jours, à ajuster si besoin
        $salaireMois = $salaireJour * 30;
    }

    // Totaux (global + période)
    $totAll = get_totaux($link, $cfg, $id, '', '');
    $totPer = get_totaux($link, $cfg, $id, $start, $end);

        // Calcul du nombre de jours dans l'intervalle sélectionné
    $nbJours = 0;
    if ($start !== '' && $end !== '') {
        try {
            $d1 = new DateTime($start);
            $d2 = new DateTime($end);
            if ($d2 >= $d1) {
                // +1 pour avoir un intervalle inclusif (du 01 au 10 => 10 jours)
                $nbJours = $d1->diff($d2)->days + 1;
            }
        } catch (Exception $e) {
            $nbJours = 0;
        }
    }

    // Salaire journalier = total payé sur la période / nombre de jours
    $salaireJourCalcule = ($nbJours > 0 && $totPer['total'] > 0)
        ? $totPer['total'] / $nbJours
        : 0.0;


    // Historique (on va chercher limit+1 pour savoir s'il y a encore)
    $histLimit = $limit + 1;
        $history = get_history($link, $cfg, $id, $start, $end, $statut, $offset, $histLimit);
    $hasMore = false;
    if (count($history) > $limit) {
        $hasMore = true;
        array_pop($history);
    }

    // formatage montants
    $fmt = function($v) {
        return $v > 0 ? number_format($v, 0, ',', ' ') : '';
    };

       $recap = [
        'profil_type'          => $type,
        'profil_label'         => $cfg['label'],
        'profil_id'            => $id,
        'name'                 => $name,
        'matricule'            => $matricule,
        'photo'                => $photo,

        'devise_base'          => $deviseBase,

        // Total global (non affiché pour l'instant mais conservé si tu en as besoin)
        'total_all'            => $totAll['total'],
        'total_all_fmt'        => $fmt($totAll['total']),
        'devise_all'           => $totAll['devise'] ?: $deviseBase,

        // Données sur la période sélectionnée
        'total_periode'        => $totPer['total'],
        'total_periode_fmt'    => $fmt($totPer['total']),
        'devise_periode'       => $totPer['devise'] ?: $deviseBase,
        'nb_paiements_periode' => $totPer['nb'],

        // Intervalle et salaire journalier calculé
        'nb_jours_periode'     => $nbJours,
        'salaire_jour'         => $salaireJourCalcule,
        'salaire_jour_fmt'     => $fmt($salaireJourCalcule),
    ];


    // Nettoyage / typage history
    $histClean = [];
    foreach ($history as $h) {
        $histClean[] = [
            'source'        => $h['source'] ?? '',
            'kind'          => $h['kind'] ?? '',
            'id'            => (int)($h['id'] ?? 0),
            'numero'        => $h['numero'] ?? '',
            'name'          => $h['name'] ?? '',
            'cout'          => (float)($h['cout'] ?? 0),
            'devise'        => $h['devise'] ?? '',
            'date_execution'=> $h['date_execution'] ?? '',
            'statut'        => $h['statut'] ?? '',
        ];
    }

    json_out('success', [
        'recap'    => $recap,
        'history'  => $histClean,
        'has_more' => $hasMore,
    ]);
}

// Action inconnue
json_out('error', ['message' => 'Action invalide.']);
