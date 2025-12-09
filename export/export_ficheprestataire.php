<?php
// export/export_ficheprestataire.php
// Fiche de paiement prestataire (PDF FPDF)

error_reporting(E_ALL & ~E_DEPRECATED);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Sécurité session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    die('Session expirée. Merci de vous reconnecter.');
}

// Connexion DB (comme le reste du projet)
require_once __DIR__ . '/../php/socoexim_db.php';
if (!isset($link) || mysqli_connect_errno()) {
    die('Base de données indisponible.');
}

// FPDF
require_once __DIR__ . '/fpdf.php';

/* ==== Helpers ==== */

// Petite extension FPDF pour récupérer le trigger de saut de page (comme OuvrierPDF)
class PrestatairePDF extends FPDF
{
    public function GetBreakTrigger()
    {
        return $this->PageBreakTrigger;
    }
}

function to_pdf($str)
{
    if ($str === null) return '';
    if (!function_exists('iconv')) return (string)$str;
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$str);
}

function fmt_money_local($v)
{
    if ($v === null) return '';
    return number_format((float)$v, 0, ',', ' ');
}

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

function resolve_photo_path(string $p): string
{
    $p            = trim($p);
    $baseFallback = __DIR__ . '/../img/user.png';

    if ($p === '') return $baseFallback;

    $localPath = '';

    if ($p[0] !== '/' && !preg_match('~^https?://~i', $p)) {
        $localPath = __DIR__ . '/../' . ltrim($p, '/');
    } elseif ($p[0] === '/') {
        $localPath = __DIR__ . '/..' . $p;
    } else {
        // URL distante -> on reste sur l’avatar par défaut
        return $baseFallback;
    }

    if (!file_exists($localPath)) return $baseFallback;

    $ext     = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowed, true)) return $baseFallback;

    return $localPath;
}

/* ==== Récup paramètres (mêmes noms que dans le JS) ==== */

$prestId   = isset($_GET['prestataires_id']) ? (int)$_GET['prestataires_id'] : 0;
$contratId = isset($_GET['prestataires_contrat_id']) ? (int)$_GET['prestataires_contrat_id'] : 0;
$tacheId   = isset($_GET['prestataires_tache_id']) ? (int)$_GET['prestataires_tache_id'] : 0;
$d1        = isset($_GET['date_debut']) ? trim((string)$_GET['date_debut']) : '';
$d2        = isset($_GET['date_fin'])   ? trim((string)$_GET['date_fin'])   : '';

if ($prestId <= 0)   die('Prestataire invalide.');
if ($contratId <= 0) die('Contrat invalide.');

list($d1, $d2) = normalize_dates_range($d1, $d2);
if ($d1 === '' || $d2 === '') die('Dates manquantes.');

$d1Full = $d1 . ' 00:00:00';
$d2Full = $d2 . ' 23:59:59';

/* ==== Chargement des données (copie alignée sur traitement_suividepaiement.php) ==== */

// Infos prestataire
$prest = null;
$sql = "SELECT p.id,
               p.matricule,
               p.name,
               p.photo,
               p.email,
               p.contact,
               p.ville,
               p.description,
               py.nom_fr_fr  AS pays,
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
if (!$prest) die('Prestataire introuvable.');

// Contrat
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
if (!$contrat) die('Contrat introuvable pour ce prestataire.');

$contratLabel = $contrat['matricule_contrat'] . ' — ' . $contrat['nom_du_contrat'];

// Tâches (liste complète pour le tableau + montant théorique)
$tasks = [];
$montantTheorique = 0;
$nbTaches = 0;
$tacheDesignationGlobal = '';

if ($tacheId > 0) {
    $sql = "SELECT id, designation, montant
            FROM prestataires_tache
            WHERE id = ? AND prestataires_contrat_id = ? LIMIT 1";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'ii', $tacheId, $contratId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        if ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $tasks[] = $r;
            $montantTheorique = (int)$r['montant'];
            $nbTaches = 1;
            $tacheDesignationGlobal = $r['designation'];
        }
        mysqli_stmt_close($st);
    }
    if ($nbTaches === 0) {
        $tacheDesignationGlobal = 'Tâche introuvable pour ce contrat';
    }
} else {
    $sql = "SELECT id, designation, montant
            FROM prestataires_tache
            WHERE prestataires_contrat_id = ?
            ORDER BY designation ASC";
    if ($st = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($st, 'i', $contratId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($rs && ($r = mysqli_fetch_assoc($rs))) {
            $tasks[] = $r;
            $montantTheorique += (int)$r['montant'];
        }
        mysqli_stmt_close($st);
    }
    $nbTaches = count($tasks);
    if ($nbTaches > 0) {
        $tacheDesignationGlobal = 'Toutes les tâches du contrat (' . $nbTaches . ')';
    } else {
        $tacheDesignationGlobal = 'Aucune tâche définie pour ce contrat';
    }
}

// Paiements BDC (espèce)
$rows = [];
$totalBDC = 0;

$sql = "SELECT b.id,
               b.numerobon,
               b.date_execution,
               b.cout,
               b.devise,
               b.statut,
               ch.name AS chantier
        FROM prestataires_bondecaisse b
        LEFT JOIN chantiers ch ON ch.id = b.chantier_id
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
            'type'          => 'Espèce',
            'numerobon'     => $r['numerobon'],
            'date_execution'=> $r['date_execution'] ? substr($r['date_execution'], 0, 10) : '',
            'cout'          => $montant,
            'devise'        => $r['devise'],
            'statut'        => $r['statut'],
            'chantier'      => $r['chantier'],
        ];
    }
    mysqli_stmt_close($st);
}

// Paiements chèques
$totalChq = 0;

$sql = "SELECT c.id,
               c.numerobon,
               c.date_execution,
               c.cout,
               c.devise,
               c.statut,
               ch.name AS chantier
        FROM prestataires_cheque c
        LEFT JOIN chantiers ch ON ch.id = c.chantier_id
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
            'type'          => 'Chèque',
            'numerobon'     => $r['numerobon'],
            'date_execution'=> $r['date_execution'] ? substr($r['date_execution'], 0, 10) : '',
            'cout'          => $montant,
            'devise'        => $r['devise'],
            'statut'        => $r['statut'],
            'chantier'      => $r['chantier'],
        ];
    }
    mysqli_stmt_close($st);
}

// Tri global par date
usort($rows, function ($a, $b) {
    return strcmp($a['date_execution'], $b['date_execution']);
});

$totalPaye = $totalBDC + $totalChq;
$reste     = $montantTheorique - $totalPaye;

// Photo prestataire
$photoPath = resolve_photo_path((string)($prest['photo'] ?? ''));

/* ==== Construction PDF (design aligné sur fiche ouvrier) ==== */

$pdf = new PrestatairePDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de paiement prestataire'));
$pdf->SetAuthor('Socoexim');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

$usableWidth = $pdf->GetPageWidth() - 20; // 210 - 10 - 10

// Logo
$logo = __DIR__ . '/logo.png';
if (file_exists($logo)) {
    $pdf->Image($logo, 10, 10, 28);
}

// Titre principal
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, to_pdf('FICHE DE PAIEMENT PRESTATAIRE'), 0, 1, 'C');
$pdf->Ln(2);

// Période
$pdf->SetFont('Arial', '', 10);
$txtPeriode = 'Période : ' . format_date_fr($d1) . ' au ' . format_date_fr($d2);
$pdf->Cell(0, 6, to_pdf($txtPeriode), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + photo
$yStart     = $pdf->GetY();
$photoWidth = 40;

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, to_pdf($prest['name'] ?? '—'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule : ' . ($prest['matricule'] ?? '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Corps d\'état : ' . ($prest['corpsdeta_name'] ?? '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Pays / Ville : ' . (($prest['pays'] ?? '—') . ' / ' . ($prest['ville'] ?? '—'))), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Email : ' . ($prest['email'] ?? '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Contact : ' . ($prest['contact'] ?? '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$desc = trim((string)($prest['description'] ?? ''));
if ($desc === '') $desc = '—';
$pdf->MultiCell(0, 5, to_pdf('Infos complémentaires : ' . $desc), 0, 'L');

$pdf->Ln(2);
$pdf->SetX(10 + $photoWidth + 10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, to_pdf('Contrat : ' . $contratLabel), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Tâches : ' . $tacheDesignationGlobal), 0, 1, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif des statistiques ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif des statistiques'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red (comme ouvrier)
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DES STATISTIQUES'), 1, 1, 'C', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Nombre de tâches (sélection)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf((string)$nbTaches), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Montant théorique des tâches sélectionnées'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(fmt_money_local($montantTheorique) . ' FCFA'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Total payé en espèce (BDC)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(fmt_money_local($totalBDC) . ' FCFA'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Total payé en chèques'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(fmt_money_local($totalChq) . ' FCFA'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Total payé (espèce + chèques)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(fmt_money_local($totalPaye) . ' FCFA'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Reste à payer'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(fmt_money_local($reste) . ' FCFA'), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail des tâches ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail des tâches sélectionnées'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DES TÂCHES'), 1, 1, 'C', true);

// En-têtes colonne
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10,          6, '#',                      1, 0, 'C', true);
$pdf->Cell(120,         6, to_pdf('Désignation de la tâche'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Montant (FCFA)'), 1, 1, 'R', true);

// Lignes
$pdf->SetFont('Arial', '', 9);
$idx = 1;
foreach ($tasks as $t) {
    if ($pdf->GetY() > $pdf->GetBreakTrigger() - 10) {
        $pdf->AddPage();
        // Réimprimer entête colonnes
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(245, 204, 204);
        $pdf->Cell(10,          6, '#',                      1, 0, 'C', true);
        $pdf->Cell(120,         6, to_pdf('Désignation de la tâche'), 1, 0, 'L', true);
        $pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Montant (FCFA)'), 1, 1, 'R', true);
        $pdf->SetFont('Arial', '', 9);
    }

    $pdf->Cell(10, 6, (string)$idx, 1, 0, 'C');
    $pdf->Cell(120, 6, to_pdf($t['designation']), 1, 0, 'L');
    $pdf->Cell($usableWidth - 10 - 120, 6, to_pdf(fmt_money_local($t['montant'])), 1, 1, 'R');
    $idx++;
}

$pdf->Ln(6);

/* ==== Historique des paiements ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Historique des paiements (bons de caisse + chèques)'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('HISTORIQUE DES PAIEMENTS (ESPÈCE + CHÈQUES)'), 1, 1, 'C', true);

// Largeurs colonnes proportionnelles (somme = largeur utile)
$wType   = 18;
$wNum    = 30;
$wDate   = 20;
$wChant  = 60;
$wMont   = 32;
$wDevise = 15;
$wStat   = $usableWidth - ($wType + $wNum + $wDate + $wChant + $wMont + $wDevise);

// En-tête colonnes
$printHeader = function () use ($pdf, $wType, $wNum, $wDate, $wChant, $wMont, $wDevise, $wStat) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(245, 204, 204);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell($wType,   6, to_pdf('Type'),    1, 0, 'C', true);
    $pdf->Cell($wNum,    6, to_pdf('N° bon'),  1, 0, 'C', true);
    $pdf->Cell($wDate,   6, to_pdf('Date'),    1, 0, 'C', true);
    $pdf->Cell($wChant,  6, to_pdf('Chantier'),1, 0, 'C', true);
    $pdf->Cell($wMont,   6, to_pdf('Montant'), 1, 0, 'C', true);
    $pdf->Cell($wDevise, 6, to_pdf('Devise'),  1, 0, 'C', true);
    $pdf->Cell($wStat,   6, to_pdf('Statut'),  1, 1, 'C', true);
};

$printHeader();

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(0, 0, 0);
$lineHeight = 5;

if (!empty($rows)) {
    foreach ($rows as $r) {
        if ($pdf->GetY() + $lineHeight + 4 > $pdf->GetBreakTrigger()) {
            $pdf->AddPage();
            $printHeader();
        }

        $typeLabel = $r['type'] ?? '—';
        $dateLabel = format_date_fr($r['date_execution'] ?? '');
        $numLabel  = $r['numerobon'] ?: '—';
        $chantier  = $r['chantier'] ?: '—';
        $montant   = fmt_money_local($r['cout']) . ' ' . ($r['devise'] ?: '');
        $statut    = $r['statut'] ?: '—';

        $pdf->Cell($wType,   $lineHeight, to_pdf($typeLabel),  1, 0, 'C');
        $pdf->Cell($wNum,    $lineHeight, to_pdf($numLabel),   1, 0, 'C');
        $pdf->Cell($wDate,   $lineHeight, to_pdf($dateLabel),  1, 0, 'C');
        $pdf->Cell($wChant,  $lineHeight, to_pdf($chantier),   1, 0, 'L');
        $pdf->Cell($wMont,   $lineHeight, to_pdf($montant),    1, 0, 'R');
        $pdf->Cell($wDevise, $lineHeight, to_pdf($r['devise'] ?: ''), 1, 0, 'C');
        $pdf->Cell($wStat,   $lineHeight, to_pdf($statut),     1, 1, 'C');
    }
} else {
    $pdf->Cell($usableWidth, 6, to_pdf('Aucun paiement trouvé sur la période sélectionnée.'), 1, 1, 'L');
}

$pdf->Ln(8);

/* ==== Signature DG (même style que fiche ouvrier) + textes ==== */

// Texte "Signature du prestataire" à gauche / "Visa de la direction" à droite
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature du prestataire'), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, to_pdf('Visa de la direction'),    0, 1, 'R');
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
$pdf->Cell($signWidth, 5, to_pdf('Ismael CISSE'), 0, 2, 'C');

$pdf->SetFont('Arial', '', 8);
$pdf->Cell($signWidth, 4, to_pdf('Directeur Général'), 0, 0, 'C');

// Pied de page (comme ouvrier mais adapté prestataire)
$pdf->SetY($signY + 20);
$pdf->Ln(4);
$pdf->SetFont('Arial', 'I', 7);
$pdf->Cell(0, 5, to_pdf('Fiche générée le ' . date('d/m/Y à H:i') . ' — SOCOEXIM'), 0, 1, 'R');

// Sortie
$filename = 'fiche_paiement_prestataire_' . $prestId . '_' . ($d1 ?: 'x') . '_' . ($d2 ?: 'x') . '.pdf';
$pdf->Output('I', $filename);
exit;
