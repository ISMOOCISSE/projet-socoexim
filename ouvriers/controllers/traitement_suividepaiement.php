<?php
// ouvriers/controllers/traitement_suividepaiement.php
// JSON API — Suivi des paiements ouvriers (bons de caisse + chèques)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../php/socoexim_db.php'; // $link

function out($ok, $msg, $extra = [])
{
    echo json_encode(array_merge([ 
        'status'  => $ok ? 'success' : 'error',
        'message' => $msg
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$action = $_POST['action'] ?? '';

function nf($v)
{
    return number_format((float)$v, 0, ',', ' ');
}

function normalize_photo_user($p)
{
    $p = trim((string)$p);
    if ($p === '') return '../img/user.png';
    if (preg_match('~^https?://~i', $p)) return $p;
    if ($p[0] == '/') return '..' . $p;
    return '../' . ltrim($p, '/');
}

/**
 * Normalise un intervalle de dates AAAA-MM-JJ.
 * Si une des dates est invalide => ''.
 * Si début > fin, on échange.
 */
function normalize_dates_range(string $d1, string $d2): array
{
    if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $d1)) $d1 = '';
    if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $d2)) $d2 = '';

    if ($d1 !== '' && $d2 !== '' && $d1 > $d2) {
        $tmp = $d1;
        $d1  = $d2;
        $d2  = $tmp;
    }
    return [$d1, $d2];
}

/**
 * Récupère le salaire journalier (contrat le plus récent, non annulé).
 */
function get_salaire_journalier(mysqli $link, int $ouvriers_id): int
{
    if ($ouvriers_id <= 0) return 0;

    $sql = "
        SELECT salaire_journalier
          FROM ouvriers_contrat
         WHERE ouvriers_id = $ouvriers_id
           AND statut <> 'annuler'
      ORDER BY update_at DESC
         LIMIT 1
    ";

    if ($rs = mysqli_query($link, $sql)) {
        if ($r = mysqli_fetch_assoc($rs)) { 
            return (int)$r['salaire_journalier']; 
        }
    }
    return 0;
}

 /**
 * Retourne les paiements (bons + chèques) pour un ouvrier / période (statut = valider).
 */
function get_ouvrier_payments_rows(mysqli $link, int $ouvriers_id, string $d1, string $d2): array
{
    if ($ouvriers_id <= 0) return [];

    [$d1, $d2] = normalize_dates_range($d1, $d2);
    $ouvId     = (int)$ouvriers_id;

    // Conditions séparées pour éviter l'ambiguïté (b.statut / ch.statut / c.statut)
    $condBon = "b.statut='valider' AND b.ouvriers_id={$ouvId}";
    $condChq = "ch.statut='valider' AND ch.ouvriers_id={$ouvId}";

    if ($d1 !== '' && $d2 !== '') {
        $e1 = mysqli_real_escape_string($link, $d1);
        $e2 = mysqli_real_escape_string($link, $d2);
        $condBon .= " AND b.date_execution BETWEEN '{$e1}' AND '{$e2}'";
        $condChq .= " AND ch.date_execution BETWEEN '{$e1}' AND '{$e2}'";
    } elseif ($d1 !== '') {
        $e1 = mysqli_real_escape_string($link, $d1);
        $condBon .= " AND b.date_execution >= '{$e1}'";
        $condChq .= " AND ch.date_execution >= '{$e1}'";
    } elseif ($d2 !== '') {
        $e2 = mysqli_real_escape_string($link, $d2);
        $condBon .= " AND b.date_execution <= '{$e2}'";
        $condChq .= " AND ch.date_execution <= '{$e2}'";
    }

    $rows = [];

    // ===== Bons de caisse
    $sqlBon = "
        SELECT b.id,
               b.numerobon,
               b.name,
               b.description,
               b.date_execution,
               b.cout,
               b.devise,
               b.statut,
               c.name  AS chantier_name,
               o.photo AS ouvrier_photo
          FROM ouvriers_bondecaisse b
     LEFT JOIN ouvriers  o ON o.id = b.ouvriers_id
     LEFT JOIN chantiers c ON c.id = b.chantier_id
         WHERE {$condBon}
    ";

    if ($rs = mysqli_query($link, $sqlBon)) {
        while ($r = mysqli_fetch_assoc($rs)) {
            $rows[] = [
                'id'             => (int)$r['id'],
                'type'           => 'bon',
                'numerobon'      => $r['numerobon'],
                'name'           => $r['name'],
                'description'    => $r['description'],
                'date_execution' => $r['date_execution'],
                'cout'           => (int)$r['cout'],
                'cout_fmt'       => nf((int)$r['cout']),
                'devise'         => $r['devise'],
                'statut'         => $r['statut'],
                'chantier'       => $r['chantier_name'] ?? '',
                'user_photo'     => normalize_photo_user($r['ouvrier_photo'] ?? '')
            ];
        }
    }

    // ===== Chèques
    $sqlChq = "
        SELECT ch.id,
               ch.numerobon,
               ch.name,
               ch.description,
               ch.date_execution,
               ch.cout,
               ch.devise,
               ch.statut,
               c.name  AS chantier_name,
               o.photo AS ouvrier_photo
          FROM ouvriers_cheque ch
     LEFT JOIN ouvriers  o ON o.id = ch.ouvriers_id
     LEFT JOIN chantiers c ON c.id = ch.chantier_id
         WHERE {$condChq}
    ";

    if ($rs = mysqli_query($link, $sqlChq)) {
        while ($r = mysqli_fetch_assoc($rs)) {
            $rows[] = [
                'id'             => (int)$r['id'],
                'type'           => 'cheque',
                'numerobon'      => $r['numerobon'],
                'name'           => $r['name'],
                'description'    => $r['description'],
                'date_execution' => $r['date_execution'],
                'cout'           => (int)$r['cout'],
                'cout_fmt'       => nf((int)$r['cout']),
                'devise'         => $r['devise'],
                'statut'         => $r['statut'],
                'chantier'       => $r['chantier_name'] ?? '',
                'user_photo'     => normalize_photo_user($r['ouvrier_photo'] ?? '')
            ];
        }
    }

    // Tri commun par date desc, puis id desc
    if (count($rows) > 1) {
        usort($rows, function ($a, $b) {
            $da = $a['date_execution'] ?? '';
            $db = $b['date_execution'] ?? '';
            if ($da === $db) {
                return $b['id'] <=> $a['id'];
            }
            return strcmp($db, $da); // desc
        });
    }

    // Limite raisonnable
    if (count($rows) > 800) {
        $rows = array_slice($rows, 0, 800);
    }

    return $rows;
}

/**
 * Totaux pour un ouvrier / période.
 */
function compute_ouvrier_totals(mysqli $link, int $ouvriers_id, string $d1, string $d2): array
{
    [$d1, $d2] = normalize_dates_range($d1, $d2);

    $condBase = "statut='valider' AND ouvriers_id=" . (int)$ouvriers_id;
    if ($d1 !== '' && $d2 !== '') {
        $e1  = mysqli_real_escape_string($link, $d1);
        $e2  = mysqli_real_escape_string($link, $d2);
        $cond = $condBase . " AND date_execution BETWEEN '$e1' AND '$e2'";
    } elseif ($d1 !== '') {
        $e1  = mysqli_real_escape_string($link, $d1);
        $cond = $condBase . " AND date_execution >= '$e1'";
    } elseif ($d2 !== '') {
        $e2  = mysqli_real_escape_string($link, $d2);
        $cond = $condBase . " AND date_execution <= '$e2'";
    } else {
        $cond = $condBase;
    }

    $total_bdc = 0;
    $total_chq = 0;

    // Somme bons de caisse
    $sql = "SELECT COALESCE(SUM(cout),0) AS s FROM ouvriers_bondecaisse WHERE $cond";
    if ($rs = mysqli_query($link, $sql)) {
        if ($r = mysqli_fetch_assoc($rs)) $total_bdc = (int)$r['s'];
    }

    // Somme chèques
    $sql = "SELECT COALESCE(SUM(cout),0) AS s FROM ouvriers_cheque WHERE $cond";
    if ($rs = mysqli_query($link, $sql)) {
        if ($r = mysqli_fetch_assoc($rs)) $total_chq = (int)$r['s'];
    }

    $total_paye = $total_bdc + $total_chq;

    // Salaire + jours
    $salaire = get_salaire_journalier($link, $ouvriers_id);

    $jours      = 0;
    $theorique  = 0;

    if ($d1 !== '' && $d2 !== '') {
        try {
            $dt1  = new DateTime($d1);
            $dt2  = new DateTime($d2);
            $diff = $dt1->diff($dt2);
            $jours = (int)$diff->days + 1; // inclusif
            if ($jours < 0) $jours = 0;
        } catch (Exception $e) {
            $jours = 0;
        }
    }

    if ($salaire > 0 && $jours > 0) {
        $theorique = $salaire * $jours;
    }

    $reste = $theorique - $total_paye;

    return [
        'salaire_journalier' => $salaire,
        'salaire_fmt'        => nf($salaire),
        'jours'              => $jours,
        'theorique'          => $theorique,
        'theorique_fmt'      => nf($theorique),
        'total_bdc'          => $total_bdc,
        'total_bdc_fmt'      => nf($total_bdc),
        'total_chq'          => $total_chq,
        'total_chq_fmt'      => nf($total_chq),
        'total_paye'         => $total_paye,
        'total_paye_fmt'     => nf($total_paye),
        'reste'              => $reste,
        'reste_fmt'          => nf($reste),
    ];
}






/**
 * Infos complètes d'un ouvrier (pour le bloc Statistiques).
 */
function get_ouvrier_info(mysqli $link, int $ouvriers_id): ?array
{
    if ($ouvriers_id <= 0) return null;

    $sql = "
        SELECT
            o.id,
            o.matricule,
            o.name,
            o.name_societe,
            o.ville,
            o.email,
            o.contact,
            o.description,
            o.photo,
            o.pays_id,
            o.corpsdeta_id,
            COALESCE(NULLIF(py.nom_fr_fr,''), py.nom_en_gb, py.alpha2) AS pays,
            cd.name AS corpsdeta_name
        FROM ouvriers o
        LEFT JOIN pays      py ON py.id = o.pays_id
        LEFT JOIN corpsdeta cd ON cd.id = o.corpsdeta_id 
        WHERE o.id = ?
        LIMIT 1
    ";

    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $ouvriers_id);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $r   = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($st);

        if (!$r) return null;

        return [
            'id'             => (int)($r['id'] ?? 0), 
            'matricule'      => (string)($r['matricule'] ?? ''), 
            'name'           => (string)($r['name'] ?? ''),
            'name_societe'   => (string)($r['name_societe'] ?? ''),
            'pays_id'        => (int)($r['pays_id'] ?? 0),
            'pays'           => (string)($r['pays'] ?? ''),
            'corpsdeta_id'   => (int)($r['corpsdeta_id'] ?? 0),
            'corpsdeta_name' => (string)($r['corpsdeta_name'] ?? ''),
            'ville'          => (string)($r['ville'] ?? ''),
            'email'          => (string)($r['email'] ?? ''),
            'contact'        => (string)($r['contact'] ?? ''),
            'description'    => (string)($r['description'] ?? ''),
            // on normalise pour l’avatar
            'photo'          => normalize_photo_user($r['photo'] ?? ''),
        ];
    }

    return null;
}





/* ============================================================
 * LIST : renvoie juste les lignes (bons + chèques) pour un
 * ouvrier + période (si tu veux l’utiliser ailleurs).
 * ============================================================ */
if ($action === 'list') {
    $ouvriers_id = (int)($_POST['ouvriers_id'] ?? 0);
    $date_debut  = trim((string)($_POST['date_debut'] ?? ''));
    $date_fin    = trim((string)($_POST['date_fin'] ?? ''));

    $rows = get_ouvrier_payments_rows($link, $ouvriers_id, $date_debut, $date_fin);

    out(true, 'OK', [
        'rows' => $rows
    ]);
}

/* ============================================================
 * STATS : renvoie lignes + statistiques complètes
 * (total bon de caisse, total chèque, total payé, théorique,
 * reste à payer, salaire journalier, nombre de jours, etc.).
 * ============================================================ */
if ($action === 'stats') {
    $ouvriers_id = (int)($_POST['ouvriers_id'] ?? 0);
    $date_debut  = trim((string)($_POST['date_debut'] ?? ''));
    $date_fin    = trim((string)($_POST['date_fin'] ?? ''));

    if ($ouvriers_id <= 0) {
        out(false, 'Ouvrier invalide.');
    }

    $rows   = get_ouvrier_payments_rows($link, $ouvriers_id, $date_debut, $date_fin);
    $stats  = compute_ouvrier_totals($link, $ouvriers_id, $date_debut, $date_fin);
    $ouvier = get_ouvrier_info($link, $ouvriers_id);

    out(true, 'OK', [
        'rows'   => $rows,
        'stats'  => $stats,
        'ouvrier'=> $ouvier
    ]);
}


out(false, 'Action inconnue.');
