<?php
// export/export_cheque_assistantdirection.php
// Fiche de chèque assistant de direction (PDF FPDF) basée sur le template chauffeur/comptable

error_reporting(E_ALL & ~E_DEPRECATED);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Sécurité session
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    die('Session expirée. Merci de vous reconnecter.');
}

// Connexion DB
require_once __DIR__ . '/../php/socoexim_db.php';
if (!isset($link) || mysqli_connect_errno()) {
    die('Base de données indisponible.');
}

// FPDF
require_once __DIR__ . '/fpdf.php';

/* ==== Helpers ==== */

// Petite extension pour récupérer le trigger de saut de page
class ChequeAssistantDirectionPDF extends FPDF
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

function format_datetime_fr(?string $d): string
{
    $d = trim((string)$d);
    if ($d === '' || $d === '0000-00-00 00:00:00') return '—';
    try {
        $dt = new DateTime($d);
        return $dt->format('d/m/Y H:i');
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

function format_money(?string $v, string $devise = ''): string
{
    $n = (float)$v;
    if ($n <= 0) return '—';
    $m = number_format($n, 0, ',', ' ');
    return trim($m . ' ' . $devise);
}

/* ==== Paramètre : ID du chèque ==== */

$chequeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($chequeId <= 0) {
    die('Chèque invalide.');
}

/* ==== Chargement des données (basé sur assistantdirections/controllers/traitement_cheque.php) ==== */

$sql = "
    SELECT 
        b.id,
        b.numerobon,
        b.name,
        b.description,
        b.date_execution,
        b.cout,
        b.devise,
        b.statut,
        b.chantier_id,
        b.assistantdirections_id,
        b.bank_id,
        DATE_FORMAT(b.created_at,'%Y-%m-%d %H:%i:%s') AS created_at,
        DATE_FORMAT(b.updated_at,'%Y-%m-%d %H:%i:%s') AS updated_at,

        f.name               AS assistantdirection_name,
        COALESCE(f.photo,'') AS assistantdirection_photo,

        c.name               AS chantier_name,
        bk.name              AS bank_name,

        TRIM(CONCAT_WS(' ', u_enc.prenom, u_enc.nom)) AS encodeur_name,
        TRIM(CONCAT_WS(' ', u_val.prenom, u_val.nom)) AS valideur_name

    FROM assistantdirections_cheque b
    LEFT JOIN assistantdirections f ON f.id = b.assistantdirections_id
    LEFT JOIN chantiers c           ON c.id = b.chantier_id
    LEFT JOIN bank bk               ON bk.id = b.bank_id
    LEFT JOIN users u_enc           ON u_enc.id = b.user_id
    LEFT JOIN users u_val           ON u_val.id = b.valide_by
    WHERE b.id = ?
    LIMIT 1
";

if (!($st = mysqli_prepare($link, $sql))) {
    die('Erreur SQL.');
}
mysqli_stmt_bind_param($st, 'i', $chequeId);
mysqli_stmt_execute($st);
$rs = mysqli_stmt_get_result($st);
$r  = $rs ? mysqli_fetch_assoc($rs) : null;
mysqli_stmt_close($st);

if (!$r) {
    die('Chèque introuvable.');
}

/* ==== Normalisation des champs ==== */

$statRaw = strtolower((string)($r['statut'] ?? 'attente'));
switch ($statRaw) {
    case 'valider':
    case 'validé':
        $statLabel = 'Validé';
        break;
    case 'terminer':
    case 'terminé':
        $statLabel = 'Terminé';
        break;
    case 'annuler':
    case 'annulé':
        $statLabel = 'Annulé';
        break;
    default:
        $statLabel = 'En attente';
        break;
}

$dateExec       = (string)($r['date_execution'] ?? '');
$dateExecFr     = $dateExec ? format_date_fr($dateExec) : '—';
$createdFr      = format_datetime_fr((string)($r['created_at'] ?? ''));
$updatedFr      = format_datetime_fr((string)($r['updated_at'] ?? ''));
$montantLabel   = format_money((string)($r['cout'] ?? '0'), (string)($r['devise'] ?? ''));
$chantierNomRaw = (string)($r['chantier_name'] ?? '');
$chantierNom    = $chantierNomRaw !== '' ? $chantierNomRaw : 'SOCOEXIM'; // cohérent avec ta vue

$encodeurName = trim((string)($r['encodeur_name'] ?? ''));
$valideurName = trim((string)($r['valideur_name'] ?? '')) !== '' ? $r['valideur_name'] : '- Non traité -';

$assistantdirectionNom   = (string)($r['assistantdirection_name'] ?? '');
$assistantdirectionPhoto = (string)($r['assistantdirection_photo'] ?? '');
$bankName                = (string)($r['bank_name'] ?? '');
$description             = trim((string)($r['description'] ?? ''));

/* ==== Construction PDF (design identique au template chauffeur) ==== */

$pdf = new ChequeAssistantDirectionPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de chèque assistant de direction'));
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
$pdf->Cell(0, 10, to_pdf('FICHE CHÈQUE — ASSISTANT DE DIRECTION'), 0, 1, 'C');
$pdf->Ln(2);

// Ligne info en haut à droite : numéro + date d’exécution
$pdf->SetFont('Arial', '', 10);
$headerRight = 'Chèque N° ' . ($r['numerobon'] ?: '—');
if ($dateExecFr !== '—') {
    $headerRight .= ' — Exécution : ' . $dateExecFr;
}
$pdf->Cell(0, 6, to_pdf($headerRight), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + photo (assistant de direction)
$yStart     = $pdf->GetY();
$photoWidth = 40;
$photoPath  = resolve_photo_path($assistantdirectionPhoto);

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(
    0,
    6,
    to_pdf($assistantdirectionNom !== '' ? $assistantdirectionNom : 'Assistant de direction non défini'),
    0,
    1,
    'L'
);

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Profil : Assistant de direction'), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Chèque : SOCOEXIM'), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Banque : ' . ($bankName !== '' ? $bankName : '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Date d’exécution : ' . $dateExecFr), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Créé par : ' . ($encodeurName ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Montant : ' . $montantLabel), 0, 1, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif du chèque ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif du chèque'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DU CHÈQUE'), 1, 1, 'C', true);

// Lignes label / valeur
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Numéro du chèque'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($r['numerobon'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Nom du chèque'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($r['name'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Montant total'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($montantLabel), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut du chèque'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statLabel), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Assistant de direction'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($assistantdirectionNom !== '' ? $assistantdirectionNom : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Banque'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($bankName !== '' ? $bankName : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Chèque émis par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($chantierNom), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date d’exécution'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($dateExecFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Validé / annulé par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($valideurName), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de création'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($createdFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail du chèque ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail du chèque'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DU CHÈQUE'), 1, 1, 'C', true);

// En-têtes colonnes (# / Élément / Valeur)
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10, 6, '#', 1, 0, 'C', true);
$pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

$detailRows = [
    ['Numéro du chèque',         $r['numerobon'] ?: '—'],
    ['Nom du chèque',            $r['name'] ?: '—'],
    ['Assistant de direction',   $assistantdirectionNom !== '' ? $assistantdirectionNom : '—'],
    ['Banque',                   $bankName !== '' ? $bankName : '—'],
    ['Chèque émis par',          $chantierNom],
    ['Montant',                  $montantLabel],
    ['Devise',                   $r['devise'] ?: '—'],
    ['Date d’exécution',         $dateExecFr],
    ['Statut',                   $statLabel],
    ['Créé par',                 $encodeurName !== '' ? $encodeurName : '—'],
    ['Validé / annulé par',      $valideurName],
    ['Description',              ($description !== '' ? $description : '—')],
];

$idx          = 1;
$breakTrigger = $pdf->GetBreakTrigger();

foreach ($detailRows as $dRow) {
    if ($pdf->GetY() > $breakTrigger - 10) {
        $pdf->AddPage();
        // ré-afficher l'entête du tableau
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(245, 204, 204);
        $pdf->Cell(10, 6, '#', 1, 0, 'C', true);
        $pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
        $pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);
        $pdf->SetFont('Arial', '', 9);
    }

    [$lib, $val] = $dRow;

    $pdf->Cell(10, 6, (string)$idx, 1, 0, 'C');
    $pdf->Cell(120, 6, to_pdf($lib), 1, 0, 'L');
    $pdf->Cell($usableWidth - 10 - 120, 6, to_pdf($val), 1, 1, 'L');

    $idx++;
}

$pdf->Ln(6);

/* ==== Signature ==== */

$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf("Signature de l'assistant de direction / bénéficiaire"), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, to_pdf('Visa de la direction'), 0, 1, 'R');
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

// Pied de page
$pdf->SetY($signY + 20);
$pdf->Ln(4);
$pdf->SetFont('Arial', 'I', 7);
$pdf->Cell(0, 5, to_pdf('Fiche générée le ' . date('d/m/Y à H:i') . ' — SOCOEXIM'), 0, 1, 'R');

// Sortie
$filename = 'fiche_cheque_assistantdirection_' . $r['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
