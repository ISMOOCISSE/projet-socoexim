<?php
// prestataires/controllers/traitement_suividepaiement.php

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Session expirée. Veuillez vous reconnecter.'
    ]);
    exit;
}

$action = $_POST['action'] ?? ''; 

function jerr(string $msg)
{
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

function fmt_money($v)
{
    if ($v === null) return null;
    return number_format((float)$v, 0, ',', ' ');
}

if ($action === 'contrats') {
    // Charger les contrats d'un prestataire
    $prestId = (int)($_POST['prestataires_id'] ?? 0);
    if ($prestId <= 0) jerr('Prestataire invalide.');

    $rows = [];
    $sql = "SELECT id, matricule_contrat, nom_du_contrat
            FROM prestataires_contrat
            WHERE prestataires_id = ?
            ORDER BY matricule_contrat ASC, nom_du_contrat ASC";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $prestId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $label = $r['matricule_contrat'] . ' — ' . $r['nom_du_contrat'];
            $rows[] = [
                'id'    => (int)$r['id'],
                'label' => $label,
            ];
        }
        mysqli_stmt_close($st);
    }

    echo json_encode([
        'status'  => 'success',
        'contrats' => $rows,
    ]);
    exit;
}

if ($action === 'taches') {
    // Charger les tâches d'un contrat
    $contratId = (int)($_POST['prestataires_contrat_id'] ?? 0);
    if ($contratId <= 0) jerr('Contrat invalide.');

    $rows = [];
    $sql = "SELECT id, designation, montant
            FROM prestataires_tache
            WHERE prestataires_contrat_id = ?
            ORDER BY designation ASC";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $contratId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $rows[] = [
                'id'    => (int)$r['id'],
                'label' => $r['designation'] . ' — ' . fmt_money($r['montant']) . ' FCFA',
                'montant' => (int)$r['montant'],
            ];
        }
        mysqli_stmt_close($st);
    }

    echo json_encode([
        'status' => 'success',
        'taches' => $rows,
    ]);
    exit;
}

if ($action === 'stats') {
    $prestId   = (int)($_POST['prestataires_id'] ?? 0);
    $contratId = (int)($_POST['prestataires_contrat_id'] ?? 0);
    $tacheId   = (int)($_POST['prestataires_tache_id'] ?? 0);
    $d1        = trim((string)($_POST['date_debut'] ?? ''));
    $d2        = trim((string)($_POST['date_fin'] ?? ''));

    if ($prestId <= 0)   jerr('Prestataire invalide.');
    if ($contratId <= 0) jerr('Contrat invalide.');
    if ($d1 === '' || $d2 === '') jerr('Dates manquantes.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1)) jerr('Date de début invalide.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2)) jerr('Date de fin invalide.');

    $d1Full = $d1 . ' 00:00:00';
    $d2Full = $d2 . ' 23:59:59';

    // ===== Infos prestataire
    $prest = null;
    $sql = "SELECT p.id,
               p.matricule,
               p.name,
               p.photo,
               p.email,
               p.contact,
               p.ville,
               p.description,
               py.nom_fr_fr  AS pays,          -- ICI on utilise nom_fr_fr
               cd.name       AS corpsdeta_name
        FROM prestataires p
        LEFT JOIN pays      py ON py.id = p.pays_id
        LEFT JOIN corpsdeta cd ON cd.id = p.corpsdeta_id
        WHERE p.id = ? LIMIT 1";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $prestId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        $prest = $rs ? mysqli_fetch_assoc($rs) : null;
        mysqli_stmt_close($st);
    }
    if (!$prest) jerr('Prestataire introuvable.');


    // ===== Contrat
    $contrat = null;
    $sql = "SELECT id, matricule_contrat, nom_du_contrat
            FROM prestataires_contrat
            WHERE id = ? AND prestataires_id = ? LIMIT 1";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'ii', $contratId, $prestId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        $contrat = $rs ? mysqli_fetch_assoc($rs) : null;
        mysqli_stmt_close($st);
    }
    if (!$contrat) jerr('Contrat introuvable pour ce prestataire.');

    $contratLabel = $contrat['matricule_contrat'] . ' — ' . $contrat['nom_du_contrat'];

    // ===== Tâches (sélection + somme)
    $nbTaches = 0;
    $montantTheorique = 0;
    $tacheDesignation = '';

    if ($tacheId > 0) {
        // Une seule tâche sélectionnée
        $sql = "SELECT id, designation, montant
                FROM prestataires_tache
                WHERE id = ? AND prestataires_contrat_id = ? LIMIT 1";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'ii', $tacheId, $contratId);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            if ($rs && ($r = mysqli_fetch_assoc($rs))) {
                $nbTaches = 1;
                $montantTheorique = (int)$r['montant'];
                $tacheDesignation = $r['designation'];
            }
            mysqli_stmt_close($st);
        }
        if ($nbTaches === 0) {
            $tacheDesignation = 'Tâche introuvable pour ce contrat';
        }
    } else {
        // Toutes les tâches du contrat
        $sql = "SELECT COUNT(*) AS nb, COALESCE(SUM(montant),0) AS total
                FROM prestataires_tache
                WHERE prestataires_contrat_id = ?";
        if ($st = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($st, 'i', $contratId);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            if ($rs && ($r = mysqli_fetch_assoc($rs))) {
                $nbTaches = (int)$r['nb'];
                $montantTheorique = (int)$r['total'];
            }
            mysqli_stmt_close($st);
        }
        if ($nbTaches > 0) {
            $tacheDesignation = 'Toutes les tâches du contrat (' . $nbTaches . ')';
        } else {
            $tacheDesignation = 'Aucune tâche définie pour ce contrat';
        }
    }

    // ===== Paiements BDC (espèces)
    $rows = [];
    $totalBDC = 0;
    $sql = "SELECT b.id,
                   b.numerobon,
                   b.date_execution,
                   b.cout,
                   b.devise,
                   b.statut,
                   ch.name AS chantier,
                   p.name  AS prestataire_name,
                   u.photo AS user_photo
            FROM prestataires_bondecaisse b
            LEFT JOIN chantiers   ch ON ch.id = b.chantier_id
            LEFT JOIN prestataires p ON p.id = b.prestataires_id
            LEFT JOIN users       u ON u.id = b.user_id
            WHERE b.prestataires_id = ?
              AND b.date_execution BETWEEN ? AND ?
            ORDER BY b.date_execution ASC";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'iss', $prestId, $d1Full, $d2Full);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $montant = (int)$r['cout'];
            $totalBDC += $montant;

            $rows[] = [
                'id'            => (int)$r['id'],
                'type'          => 'bon',
                'numerobon'     => $r['numerobon'],
                'date_execution' => $r['date_execution'] ? substr($r['date_execution'], 0, 10) : '',
                'cout'          => $montant,
                'cout_fmt'      => fmt_money($montant),
                'devise'        => $r['devise'],
                'statut'        => $r['statut'],
                'chantier'      => $r['chantier'],
                'name'          => $r['prestataire_name'],
                'user_photo'    => $r['user_photo'],
            ];
        }
        mysqli_stmt_close($st);
    }

    // ===== Paiements chèques
    $totalChq = 0;
    $sql = "SELECT c.id,
                   c.numerobon,
                   c.date_execution,
                   c.cout,
                   c.devise,
                   c.statut,
                   ch.name AS chantier,
                   p.name  AS prestataire_name,
                   u.photo AS user_photo
            FROM prestataires_cheque c
            LEFT JOIN chantiers   ch ON ch.id = c.chantier_id
            LEFT JOIN prestataires p ON p.id = c.prestataires_id
            LEFT JOIN users       u ON u.id = c.user_id
            WHERE c.prestataires_id = ?
              AND c.date_execution BETWEEN ? AND ?
            ORDER BY c.date_execution ASC";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'iss', $prestId, $d1Full, $d2Full);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $montant = (int)$r['cout'];
            $totalChq += $montant;

            $rows[] = [
                'id'            => (int)$r['id'],
                'type'          => 'cheque',
                'numerobon'     => $r['numerobon'],
                'date_execution' => $r['date_execution'] ? substr($r['date_execution'], 0, 10) : '',
                'cout'          => $montant,
                'cout_fmt'      => fmt_money($montant),
                'devise'        => $r['devise'],
                'statut'        => $r['statut'],
                'chantier'      => $r['chantier'],
                'name'          => $r['prestataire_name'],
                'user_photo'    => $r['user_photo'],
            ];
        }
        mysqli_stmt_close($st);
    }

    // On peut trier les lignes par date si on veut un ordre global
    usort($rows, function ($a, $b) {
        return strcmp($a['date_execution'], $b['date_execution']);
    });

    $totalPaye = $totalBDC + $totalChq;
    $reste = $montantTheorique - $totalPaye;

    $out = [
        'status' => 'success',
        // on garde la clé "ouvrier" pour réutiliser le JS existant (moins de changements)
        'ouvrier' => [
            'photo'          => $prest['photo'] ?? null,
            'matricule'      => $prest['matricule'] ?? '',
            'name'           => $prest['name'] ?? '',
            'corpsdeta_name' => $prest['corpsdeta_name'] ?? '',
            'pays'           => $prest['pays'] ?? '',
            'ville'          => $prest['ville'] ?? '',
            'email'          => $prest['email'] ?? '',
            'contact'        => $prest['contact'] ?? '',
            'description'    => $prest['description'] ?? '',
            'contrat_label'  => $contratLabel,
            'tache_designation' => $tacheDesignation,
        ],
        'stats' => [
            'nb_taches'      => $nbTaches,
            'theorique'      => $montantTheorique,
            'theorique_fmt'  => fmt_money($montantTheorique),
            'total_bdc'      => $totalBDC,
            'total_bdc_fmt'  => fmt_money($totalBDC),
            'total_chq'      => $totalChq,
            'total_chq_fmt'  => fmt_money($totalChq),
            'total_paye'     => $totalPaye,
            'total_paye_fmt' => fmt_money($totalPaye),
            'reste'          => $reste,
            'reste_fmt'      => fmt_money($reste),
        ],
        'rows' => $rows,
    ];

    echo json_encode($out);
    exit;
}

// Action inconnue
jerr('Action inconnue.');
