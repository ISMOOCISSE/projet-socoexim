<?php 
// notifications/notif_counters.php
// Compteurs globaux de notifications (statut = 'attente' ou équivalent).

if (!isset($link) || !($link instanceof mysqli) || mysqli_connect_errno()) {
    require_once  '../php/socoexim_db.php'; // $link
    if (!isset($link) || mysqli_connect_errno()) {
        // Pas de DB => compteurs vides + on sort proprement.
        $NOTIF = [
            'bondecommande'   => ['total' => 0, 'materiaux' => 0, 'outils' => 0, 'vehicules' => 0],
            'bondereception'  => ['total' => 0, 'materiaux' => 0, 'outils' => 0, 'vehicules' => 0],
            'bondecaisse'     => ['total' => 0, 'par_role' => []],
            'cheque'          => ['total' => 0, 'par_role' => []],
            'contrat'         => ['total' => 0, 'par_role' => [], 'expirer_total' => 0, 'expirer_par_role' => []],
            'chantiers'       => ['en_cours' => 0, 'rapport_attente' => 0],
            'demande'         => ['attente' => 0],
            'attestation'     => ['attente' => 0],
            'stock'           => ['epuise_0_20' => 0],
            'vehicules'       => ['assurance_renouveler' => 0],
            'rh'              => ['total_attente' => 0],
        ];
        return;
    }
}

/**
 * Compte le nombre de lignes avec un statut donné dans une table.
 */
function notif_count_attente(mysqli $link, string $table, string $statutCol = 'statut', string $value = 'attente'): int
{
    $sql = "SELECT COUNT(*) AS nb FROM `{$table}` WHERE `{$statutCol}` = ?";

    $nb = 0;
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 's', $value);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $nb = (int)($row['nb'] ?? 0);
        }
        mysqli_stmt_close($stmt);
    }
    return $nb;
}

/**
 * Compte les contrats expirés (date_expiration_contrat <= NOW() et statut != 'annuler')
 */
function notif_count_contrat_expire(mysqli $link, string $table): int
{
    $sql = "
        SELECT COUNT(*) AS nb
        FROM `{$table}`
        WHERE date_expiration_contrat IS NOT NULL
          AND date_expiration_contrat <> '0000-00-00 00:00:00'
          AND date_expiration_contrat <= NOW()
          AND statut <> 'annuler'
    ";
    $nb = 0;
    if ($res = mysqli_query($link, $sql)) {
        if ($row = mysqli_fetch_assoc($res)) {
            $nb = (int)($row['nb'] ?? 0);
        }
        mysqli_free_result($res);
    }
    return $nb;
}

$NOTIF = [];

/* ============================================================
 * 0) STOCKS ÉPUISÉS (matériaux avec stock <= 20)
 * ============================================================ */
$nbStockFaible = 0;
if ($res = mysqli_query($link, "SELECT COUNT(*) AS nb FROM materiaux WHERE stock <= 20")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $nbStockFaible = (int)($row['nb'] ?? 0);
    }
    mysqli_free_result($res);
}
$NOTIF['stock'] = [
    'epuise_0_20' => $nbStockFaible,
];

/* ============================================================
 * 1) BONS DE COMMANDE
 * ============================================================ */

$bc_mat = notif_count_attente($link, 'fournisseurs_bondecommandemateriaux');
$bc_out = notif_count_attente($link, 'fournisseurs_bondecommandeoutil');
$bc_veh = notif_count_attente($link, 'fournisseurs_bondecommandevehicule');

$NOTIF['bondecommande'] = [
    'materiaux' => $bc_mat,
    'outils'    => $bc_out,
    'vehicules' => $bc_veh,
    'total'     => $bc_mat + $bc_out + $bc_veh,
];

/* ============================================================
 * 2) BONS DE RÉCEPTION
 * ============================================================ */

$br_mat = notif_count_attente($link, 'bondereception_materiaux');
$br_out = notif_count_attente($link, 'bondereception_outil');
$br_veh = notif_count_attente($link, 'bondereception_vehicule');

$NOTIF['bondereception'] = [
    'materiaux' => $br_mat,
    'outils'    => $br_out,
    'vehicules' => $br_veh,
    'total'     => $br_mat + $br_out + $br_veh,
];

/* ============================================================
 * 3) BONS DE CAISSE (tous les profils)
 * ============================================================ */

$roles = [
    'architectes',
    'fournisseurs',
    'prestataires',
    'ouvriers',
    'techniciens',
    'comptables',
    'gestionnairedestocks',
    'chauffeurs',
    'assistantdirections',
    'informaticiens',
];

$NOTIF['bondecaisse'] = ['par_role' => [], 'total' => 0];

foreach ($roles as $r) {
    $table = $r . '_bondecaisse';
    $cnt   = notif_count_attente($link, $table);
    $NOTIF['bondecaisse']['par_role'][$r] = $cnt;
    $NOTIF['bondecaisse']['total']       += $cnt;
}

/* ============================================================
 * 4) CHEQUES (tous les profils)
 * ============================================================ */

$NOTIF['cheque'] = ['par_role' => [], 'total' => 0];

foreach ($roles as $r) {
    $table = $r . '_cheque';
    $cnt   = notif_count_attente($link, $table);
    $NOTIF['cheque']['par_role'][$r] = $cnt;
    $NOTIF['cheque']['total']       += $cnt;
}

/* ============================================================
 * 5) CONTRATS EN ATTENTE (tous les profils)
 * ============================================================ */

$NOTIF['contrat'] = ['par_role' => [], 'total' => 0, 'expirer_total' => 0, 'expirer_par_role' => []];

foreach ($roles as $r) {
    $table = $r . '_contrat';
    $cnt   = notif_count_attente($link, $table);
    $NOTIF['contrat']['par_role'][$r] = $cnt;
    $NOTIF['contrat']['total']       += $cnt;
}

/* ============================================================
 * 5 bis) CONTRATS EXPIRÉS (date_expiration_contrat <= NOW())
 * ============================================================ */

foreach ($roles as $r) {
    $table = $r . '_contrat';
    $cnt   = notif_count_contrat_expire($link, $table);
    $NOTIF['contrat']['expirer_par_role'][$r] = $cnt;
    $NOTIF['contrat']['expirer_total']       += $cnt;
}

/* ============================================================
 * 6) CHANTIERS EN COURS + RAPPORTS EN ATTENTE
 * ============================================================ */

$NOTIF['chantiers'] = [
    'en_cours'        => notif_count_attente($link, 'chantiers', 'statut', 'cours'),
    'rapport_attente' => notif_count_attente($link, 'chantiers_rapport', 'statut', 'attente'),
];

/* ============================================================
 * 7) DEMANDES & ATTESTATIONS EN ATTENTE
 * ============================================================ */

$NOTIF['demande'] = [
    'attente' => notif_count_attente($link, 'users_demande', 'statut', 'attente'),
];

$NOTIF['attestation'] = [
    'attente' => notif_count_attente($link, 'users_attestation', 'statut', 'attente'),
];

/* ============================================================
 * 8) VÉHICULES : ASSURANCE À RENOUVELER
 *      vehicule.renouveler_assurance <= CURDATE()
 * ============================================================ */

$nbVehAss = 0;
$sqlVeh = "
    SELECT COUNT(*) AS nb
    FROM vehicule
    WHERE renouveler_assurance IS NOT NULL
      AND renouveler_assurance <> ''
      AND DATE(renouveler_assurance) <= CURDATE()
";
if ($res = mysqli_query($link, $sqlVeh)) {
    if ($row = mysqli_fetch_assoc($res)) {
        $nbVehAss = (int)($row['nb'] ?? 0);
    }
    mysqli_free_result($res);
}
$NOTIF['vehicules'] = [
    'assurance_renouveler' => $nbVehAss,
];

/* ============================================================
 * 9) RÉSUMÉ GLOBAL RH
 * ============================================================ */

$NOTIF['rh'] = [
    'total_attente' => $NOTIF['demande']['attente'] + $NOTIF['attestation']['attente'],
];
