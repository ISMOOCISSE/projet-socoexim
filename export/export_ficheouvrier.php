<?php
// export/export_ficheouvrier.php
// Génération d'une fiche de paiement ouvrier en PDF (FPDF)

error_reporting(E_ALL & ~E_DEPRECATED);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Protection session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    die('Session expirée. Merci de vous reconnecter.');
}

// FPDF + connexion DB
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../php/socoexim_db.php';

if (!isset($link) || mysqli_connect_errno()) {
    die('Base de données indisponible.');
}

/* ====== Helpers ====== */

/**
 * Petite extension FPDF (comme EvalPDF) pour exposer le trigger
 */
class OuvrierPDF extends FPDF
{
    public function GetBreakTrigger()
    {
        return $this->PageBreakTrigger;
    }
}

/**
 * Convertit une chaîne UTF-8 en ISO-8859-1 pour FPDF
 */
function pdf_str(string $s): string
{
    if (!function_exists('iconv')) {
        return $s;
    }
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
}

/**
 * Formattage nombre (espace milliers)
 */
function nf($v): string
{
    return number_format((float)$v, 0, ',', ' ');
}

/**
 * Normalisation date AAAA-MM-JJ & inversion si besoin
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
 * Format FR pour affichage (d/m/Y)
 */
function format_date_fr(?string $d): string
{
    $d = trim((string)$d);
    if ($d === '' || $d === '0000-00-00') return '—';
    try {
        $dt = new DateTime($d);
        return $dt->format('d/m/Y');
    } catch (Exception $e) {
        return $d;
    }
}

/**
 * Résout la photo de l'ouvrier pour FPDF
 */
function resolve_photo_path(string $p): string
{
    $p            = trim($p);
    $baseFallback = __DIR__ . '/../img/user.png';

    if ($p === '') {
        return $baseFallback;
    }

    $localPath = '';

    // Chemin relatif type "photo/xxx.ext"
    if ($p[0] !== '/' && !preg_match('~^https?://~i', $p)) {
        $localPath = __DIR__ . '/../' . ltrim($p, '/');
    }
    // Chemin absolu serveur "/photo/xxx.ext"
    elseif ($p[0] === '/') {
        $localPath = __DIR__ . '/..' . $p;
    } else {
        // URL distante -> avatar par défaut
        return $baseFallback;
    }

    if (!file_exists($localPath)) {
        return $baseFallback;
    }

    $ext     = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        return $baseFallback;
    }

    return $localPath;
}

/* ====== Récup paramètres ====== */

$ouvriers_id = isset($_GET['ouvriers_id']) ? (int)$_GET['ouvriers_id'] : 0;
$date_debut  = isset($_GET['date_debut']) ? trim((string)$_GET['date_debut']) : '';
$date_fin    = isset($_GET['date_fin']) ? trim((string)$_GET['date_fin']) : '';

if ($ouvriers_id <= 0) {
    die('Ouvrier invalide.');
}

list($date_debut, $date_fin) = normalize_dates_range($date_debut, $date_fin);

/* ====== Fonctions métier (copie adaptées du traitement_suividepaiement) ====== */

/**
 * Salaire journalier (contrat non annulé le plus récent)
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
 * Infos complètes sur l'ouvrier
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
            'photo'          => (string)($r['photo'] ?? ''),
        ];
    }

    return null;
}

/**
 * Paiements (bons de caisse + chèques), statut=valider
 */
function get_ouvrier_payments_rows(mysqli $link, int $ouvriers_id, string $d1, string $d2): array
{
    if ($ouvriers_id <= 0) return [];

    list($d1, $d2) = normalize_dates_range($d1, $d2);
    $ouvId         = (int)$ouvriers_id;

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

    // Bons de caisse
    $sqlBon = "
        SELECT b.id,
               b.numerobon,
               b.name,
               b.description,
               b.date_execution,
               b.cout,
               b.devise,
               b.statut,
               c.name  AS chantier_name
          FROM ouvriers_bondecaisse b
     LEFT JOIN chantiers c ON c.id = b.chantier_id
         WHERE {$condBon}
    ";

    if ($rs = mysqli_query($link, $sqlBon)) {
        while ($r = mysqli_fetch_assoc($rs)) {
            $rows[] = [
                'id'             => (int)$r['id'],
                'type'           => 'bon',
                'numerobon'      => (string)$r['numerobon'],
                'name'           => (string)$r['name'],
                'description'    => (string)$r['description'],
                'date_execution' => (string)$r['date_execution'],
                'cout'           => (int)$r['cout'],
                'devise'         => (string)$r['devise'],
                'statut'         => (string)$r['statut'],
                'chantier'       => (string)($r['chantier_name'] ?? ''),
            ];
        }
    }

    // Chèques
    $sqlChq = "
        SELECT ch.id,
               ch.numerobon,
               ch.name,
               ch.description,
               ch.date_execution,
               ch.cout,
               ch.devise,
               ch.statut,
               c.name  AS chantier_name
          FROM ouvriers_cheque ch
     LEFT JOIN chantiers c ON c.id = ch.chantier_id
         WHERE {$condChq}
    ";

    if ($rs = mysqli_query($link, $sqlChq)) {
        while ($r = mysqli_fetch_assoc($rs)) {
            $rows[] = [
                'id'             => (int)$r['id'],
                'type'           => 'cheque',
                'numerobon'      => (string)$r['numerobon'],
                'name'           => (string)$r['name'],
                'description'    => (string)$r['description'],
                'date_execution' => (string)$r['date_execution'],
                'cout'           => (int)$r['cout'],
                'devise'         => (string)$r['devise'],
                'statut'         => (string)$r['statut'],
                'chantier'       => (string)($r['chantier_name'] ?? ''),
            ];
        }
    }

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

    return $rows;
}

/**
 * Totaux pour l’ouvrier/période
 */
function compute_ouvrier_totals(mysqli $link, int $ouvriers_id, string $d1, string $d2): array
{
    list($d1, $d2) = normalize_dates_range($d1, $d2);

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

    // Bons de caisse
    $sql = "SELECT COALESCE(SUM(cout),0) AS s FROM ouvriers_bondecaisse WHERE $cond";
    if ($rs = mysqli_query($link, $sql)) {
        if ($r = mysqli_fetch_assoc($rs)) $total_bdc = (int)$r['s'];
    }

    // Chèques
    $sql = "SELECT COALESCE(SUM(cout),0) AS s FROM ouvriers_cheque WHERE $cond";
    if ($rs = mysqli_query($link, $sql)) {
        if ($r = mysqli_fetch_assoc($rs)) $total_chq = (int)$r['s'];
    }

    $total_paye = $total_bdc + $total_chq;

    // Salaire + jours
    $salaire = get_salaire_journalier($link, $ouvriers_id);

    $jours     = 0;
    $theorique = 0;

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

/* ====== Chargement données ====== */

$ouvrier = get_ouvrier_info($link, $ouvriers_id);
if (!$ouvrier) {
    die('Ouvrier introuvable.');
}

$rows  = get_ouvrier_payments_rows($link, $ouvriers_id, $date_debut, $date_fin);
$stats = compute_ouvrier_totals($link, $ouvriers_id, $date_debut, $date_fin);

/* ====== Construction du PDF ====== */

$pdf = new OuvrierPDF('P', 'mm', 'A4');
$pdf->SetTitle(pdf_str('Fiche de paiement ouvrier'));
$pdf->SetAuthor('Socoexim');

$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

$usableWidth = $pdf->GetPageWidth() - 20; // 210 - 10 - 10

// Logo (comme export_evaluation.php)
$logoPath = __DIR__ . '/logo.png';
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 10, 10, 28);
}

// Titre
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, pdf_str('FICHE DE PAIEMENT OUVRIER'), 0, 1, 'C');
$pdf->Ln(2);

// Période
$pdf->SetFont('Arial', '', 10);
$txtPeriode = 'Période : ';
if ($date_debut !== '' && $date_fin !== '') {
    $txtPeriode .= format_date_fr($date_debut) . ' au ' . format_date_fr($date_fin);
} elseif ($date_debut !== '') {
    $txtPeriode .= 'à partir du ' . format_date_fr($date_debut);
} elseif ($date_fin !== '') {
    $txtPeriode .= 'jusqu\'au ' . format_date_fr($date_fin);
} else {
    $txtPeriode .= '—';
}
$pdf->Cell(0, 6, pdf_str($txtPeriode), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red, comme prestataire)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Photo + bloc identité
$photoPath  = resolve_photo_path($ouvrier['photo'] ?? '');
$yStart     = $pdf->GetY();
$photoWidth = 35;

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 10, $yStart, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);

// Nom
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, pdf_str($ouvrier['name'] ?: '—'), 0, 1, 'L');

// Infos détaillées
$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, pdf_str('Matricule : ' . ($ouvrier['matricule'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, pdf_str('Corps d\'état : ' . ($ouvrier['corpsdeta_name'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(
    0,
    5,
    pdf_str('Pays / Ville : ' . (($ouvrier['pays'] ?: '—') . ' / ' . ($ouvrier['ville'] ?: '—'))),
    0,
    1,
    'L'
);

$pdf->SetX(10 + $photoWidth + 10);
$line = 'Email : ' . ($ouvrier['email'] ?: '—');
if (!empty($ouvrier['contact'])) {
    $line .= '  |  Contact : ' . $ouvrier['contact'];
}
$pdf->Cell(0, 5, pdf_str($line), 0, 1, 'L');

// Contact urgence (description)
$pdf->SetX(10 + $photoWidth + 10);
$desc = trim((string)$ouvrier['description']);
if ($desc === '') $desc = '—';
$pdf->MultiCell(0, 5, pdf_str('Contact urgence / Remarques : ' . $desc), 0, 'L');

// Se placer sous le bas de la photo ou du texte
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ===== Tableau Récap Statistiques (même esprit que prestataire) ===== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, pdf_str('1. Synthèse des paiements (période sélectionnée)'), 0, 1, 'L');
$pdf->Ln(1);

// Bandeau titre
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // rouge soft
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, pdf_str('RÉCAPITULATIF DES STATISTIQUES'), 1, 1, 'C', true);

// En-têtes colonnes
$cols     = 7;
$colWidth = $usableWidth / $cols;

$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);

$pdf->Cell($colWidth, 7, pdf_str('Salaire j.'),    1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Nb jours'),      1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Théorique'),     1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Payé espèce'),   1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Payé chèques'),  1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Total payé'),    1, 0, 'C', true);
$pdf->Cell($colWidth, 7, pdf_str('Reste à payer'), 1, 1, 'C', true);

// Valeurs
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);

$pdf->Cell($colWidth, 7, pdf_str(($stats['salaire_fmt'] ?? '—') . ' FCFA'), 1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str((string)($stats['jours'] ?? '—')),         1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str(($stats['theorique_fmt'] ?? '—') . ' FCFA'),1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str(($stats['total_bdc_fmt'] ?? '—') . ' FCFA'),1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str(($stats['total_chq_fmt'] ?? '—') . ' FCFA'),1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str(($stats['total_paye_fmt'] ?? '—') . ' FCFA'),1, 0, 'C');
$pdf->Cell($colWidth, 7, pdf_str(($stats['reste_fmt'] ?? '—') . ' FCFA'),    1, 1, 'C');

$pdf->Ln(6);

/* ===== Historique des paiements (design aligné prestataire) ===== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, pdf_str('2. Historique des paiements (bons de caisse + chèques)'), 0, 1, 'L');
$pdf->Ln(1);

// Bandeau titre
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, pdf_str('HISTORIQUE DES PAIEMENTS (BONS DE CAISSE + CHÈQUES)'), 1, 1, 'C', true);

// Définition des largeurs colonnes
$wDate     = 22;
$wType     = 18;
$wNumero   = 32;
$wChantier = 60;
$wMontant  = 30;
$wStatut   = $usableWidth - ($wDate + $wType + $wNumero + $wChantier + $wMontant);

$breakY = $pdf->GetBreakTrigger();

// En-tête tableau
$printHeader = function () use ($pdf, $wDate, $wType, $wNumero, $wChantier, $wMontant, $wStatut) {
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(245, 204, 204);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell($wDate,     7, pdf_str('Date'),     1, 0, 'C', true);
    $pdf->Cell($wType,     7, pdf_str('Type'),     1, 0, 'C', true);
    $pdf->Cell($wNumero,   7, pdf_str('Numéro'),   1, 0, 'C', true);
    $pdf->Cell($wChantier, 7, pdf_str('Chantier'), 1, 0, 'C', true);
    $pdf->Cell($wMontant,  7, pdf_str('Montant'),  1, 0, 'C', true);
    $pdf->Cell($wStatut,   7, pdf_str('Statut'),   1, 1, 'C', true);
};

$printHeader();

$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);

if (!empty($rows)) {
    foreach ($rows as $r) {
        if ($pdf->GetY() + 8 > $breakY) {
            $pdf->AddPage();
            $printHeader();
        }

        $typeLabel = ($r['type'] === 'cheque') ? 'Chèque' : 'Espèce';
        $dateLabel = format_date_fr($r['date_execution'] ?? '');
        $numLabel  = $r['numerobon'] ?: '—';
        $chantier  = $r['chantier'] ?: '—';
        $montant   = nf($r['cout']) . ' ' . ($r['devise'] ?: '');
        $statut    = $r['statut'] ?: '—';

        $pdf->Cell($wDate,     6, pdf_str($dateLabel),  1, 0, 'C');
        $pdf->Cell($wType,     6, pdf_str($typeLabel),  1, 0, 'C');
        $pdf->Cell($wNumero,   6, pdf_str($numLabel),   1, 0, 'L');
        $pdf->Cell($wChantier, 6, pdf_str($chantier),   1, 0, 'L');
        $pdf->Cell($wMontant,  6, pdf_str($montant),    1, 0, 'R');
        $pdf->Cell($wStatut,   6, pdf_str($statut),     1, 1, 'C');
    }
} else {
    $pdf->Cell($usableWidth, 6, pdf_str('Aucun paiement trouvé sur la période sélectionnée.'), 1, 1, 'L');
}

$pdf->Ln(8);

/* ===== Signature (design cohérent prestataire) ===== */

$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, pdf_str('Signature de l\'ouvrier'), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, pdf_str('Visa de la direction'),   0, 1, 'R');
$pdf->Ln(4);

$signaturePath = __DIR__ . '/signature.jpg';
$signWidth     = 70;
$signY         = $pdf->GetY();
$signX         = $pdf->GetPageWidth() - 10 - $signWidth;
$breakY        = $pdf->GetBreakTrigger();

if ($signY + 30 > $breakY) {
    $pdf->AddPage();
    $signY = $pdf->GetY();
    $signX = $pdf->GetPageWidth() - 10 - $signWidth;
}

if (file_exists($signaturePath)) {
    $imgInfo = @getimagesize($signaturePath);
    $sigType = '';

    if ($imgInfo && isset($imgInfo[2])) {
        switch ($imgInfo[2]) {
            case IMAGETYPE_JPEG: $sigType = 'JPG'; break;
            case IMAGETYPE_PNG:  $sigType = 'PNG'; break;
            case IMAGETYPE_GIF:  $sigType = 'GIF'; break;
        }
    }

    if ($sigType !== '') {
        $pdf->Image($signaturePath, $signX, $signY, $signWidth, 0, $sigType);
        $signY += 20;
    } else {
        $signY += 5;
    }
} else {
    $signY += 5;
}

$pdf->SetXY($signX, $signY + 2);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($signWidth, 5, pdf_str('Ismael CISSE'), 0, 2, 'C');

$pdf->SetFont('Arial', '', 8);
$pdf->Cell($signWidth, 4, pdf_str('Directeur Général'), 0, 0, 'C');

// Pied de page
$pdf->SetY($signY + 18);
$pdf->Ln(4);
$pdf->SetFont('Arial', 'I', 8);
$pdf->Cell(0, 5, pdf_str('Document généré automatiquement par le module de suivi des paiements ouvriers Socoexim'), 0, 1, 'C');

// Sortie PDF
$filename = 'fiche_paiement_ouvrier_' . $ouvriers_id . '_' . ($date_debut ?: 'x') . '_' . ($date_fin ?: 'x') . '.pdf';
$pdf->Output('I', $filename);
