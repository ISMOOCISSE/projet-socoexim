<?php
// export/export_rapportchantier.php
// Fiche de rapport de chantier (PDF FPDF) basée sur le template fiche demande de permission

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
class RapportChantierPDF extends FPDF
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

/**
 * Icône chantier (utilisée à la place d'une photo de profil).
 * On prend le premier fichier image existant parmi les candidats,
 * sinon on retombe sur user.png.
 */
function resolve_chantier_icon_path(): string
{
    $candidates = [
        __DIR__ . '/../img/icon_chantier.png',
        __DIR__ . '/../img/chantier.png',
        __DIR__ . '/../img/user.png',
    ];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];

    foreach ($candidates as $p) {
        if (!file_exists($p)) continue;
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) continue;
        return $p;
    }

    return __DIR__ . '/../img/user.png';
}


/**
 * Photo de l'utilisateur encodeur à partir de users.photo.
 * On attend un raccourci du type "uploads/users/xxx.jpg" en BDD.
 * On renvoie un chemin disque complet, sinon on retombe sur l'icône chantier.
 */
function resolve_user_photo_path(?string $photoRel): string {
    $photoRel = trim((string)$photoRel);
    $allowed  = ['jpg', 'jpeg', 'png', 'gif'];

    if ($photoRel !== '') {
        // ../ + $photo
        $cleanRel = ltrim($photoRel, '/');
        $fullPath = __DIR__ . '/../' . $cleanRel;

        if (file_exists($fullPath)) {
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed, true)) {
                return $fullPath;
            }
        }
    }

    // Fallback : icône chantier / user par défaut
    return resolve_chantier_icon_path();
}


/* ==== Paramètre : ID du rapport ==== */

$rapportId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_GET['rapport_id'] ?? 0);
if ($rapportId <= 0) {
    die('Rapport invalide.');
}

/* ==== Chargement des données (même logique que traitement_rapportchantier.php) ==== */

$sql = "
  SELECT
    r.id,
    r.chantiers_id,
    r.matricule,
    r.titre,
    r.objet,
    r.description,
    r.statut,
    r.users_id,
    r.valide_by,
    DATE_FORMAT(r.create_at,'%Y-%m-%d %H:%i:%s') AS created_at,
    DATE_FORMAT(r.update_at,'%Y-%m-%d %H:%i:%s') AS updated_at,
    c.name AS chantier_name,
    COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.prenom,u.nom)), u.email) AS encodeur_name,
    u.photo AS encodeur_photo,
    COALESCE(NULLIF(v.surnom,''), TRIM(CONCAT_WS(' ',v.prenom,v.nom)), v.email) AS valideur_name
  FROM chantiers_rapport r
  LEFT JOIN chantiers c ON c.id = r.chantiers_id
  LEFT JOIN users u ON u.id = r.users_id
  LEFT JOIN users v ON v.id = r.valide_by
  WHERE r.id = ?
  LIMIT 1
";


if (!($st = mysqli_prepare($link, $sql))) {
    die('Erreur SQL.');
}
mysqli_stmt_bind_param($st, 'i', $rapportId);
mysqli_stmt_execute($st);
$rs = mysqli_stmt_get_result($st);
$r  = $rs ? mysqli_fetch_assoc($rs) : null;
mysqli_stmt_close($st);

if (!$r) {
    die('Rapport introuvable.');
}

/* ==== Normalisation des champs ==== */

$row = [
    'id'            => (int)$r['id'],
    'chantiers_id'  => (int)($r['chantiers_id'] ?? 0),
    'chantier_nom'  => (string)($r['chantier_name'] ?? ''),
    'matricule'     => (string)($r['matricule'] ?? ''),
    'titre'         => (string)($r['titre'] ?? ''),
    'objet'         => (string)($r['objet'] ?? ''),
    'description'   => (string)($r['description'] ?? ''),
    'statut'        => (string)($r['statut'] ?? 'attente'),
    'created_at'    => (string)($r['created_at'] ?? ''),
    'updated_at'    => (string)($r['updated_at'] ?? ''),
    'encodeur_name' => (string)($r['encodeur_name'] ?? ''),
    'encodeur_photo'=> (string)($r['encodeur_photo'] ?? ''),
    'valideur_name' => (string)($r['valideur_name'] ?? ''),
];


// Statut lisible
$statRaw = strtolower($row['statut']);
if ($statRaw === 'valider') {
    $statLabel = 'Validé';
} else {
    $statLabel = 'En attente';
}

$createdFr = format_datetime_fr($row['created_at']);
$updatedFr = format_datetime_fr($row['updated_at']);

$periodeFull = 'Créé le ' . $createdFr;
if ($updatedFr !== '—' && $updatedFr !== $createdFr) {
    $periodeFull .= ' — Mis à jour le ' . $updatedFr;
}
$periodeShort = $createdFr;

$encodeName = trim($row['encodeur_name']) !== '' ? $row['encodeur_name'] : '- Inconnu -';
$validName  = trim($row['valideur_name']) !== '' ? $row['valideur_name'] : '- Non validé -';
$chantierNom = trim($row['chantier_nom']) !== '' ? $row['chantier_nom'] : '—';

/* ==== Construction PDF (design IDENTIQUE au template) ==== */

$pdf = new RapportChantierPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de rapport de chantier'));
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

// Titre principal (même style)
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, to_pdf('FICHE RAPPORT DE CHANTIER'), 0, 1, 'C');
$pdf->Ln(2);

// Période en haut à droite
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf($periodeFull), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + icône chantier (même layout que photo)
$yStart     = $pdf->GetY();
$photoWidth = 40;

// Chemin réel : ../ + $photo (users.photo)
// avec fallback icône chantier si vide ou introuvable
$photoPath = resolve_user_photo_path($row['encodeur_photo'] ?? '');

// Protection : on vérifie que c'est bien une image supportée avant d'appeler FPDF::Image
$imgType = '';
if ($photoPath && file_exists($photoPath)) {
    $imgInfo = @getimagesize($photoPath);
    if ($imgInfo && isset($imgInfo[2])) {
        switch ($imgInfo[2]) {
            case IMAGETYPE_JPEG: $imgType = 'JPG'; break;
            case IMAGETYPE_PNG:  $imgType = 'PNG'; break;
            case IMAGETYPE_GIF:  $imgType = 'GIF'; break;
        }
    }
}

if ($imgType !== '') {
    // On dessine la photo à gauche, même position qu’avant
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth, $imgType);
}


// Protection : on vérifie que c'est bien une image supportée avant d'appeler FPDF::Image
$imgType = '';
if ($photoPath && file_exists($photoPath)) {
    $imgInfo = @getimagesize($photoPath);
    if ($imgInfo && isset($imgInfo[2])) {
        switch ($imgInfo[2]) {
            case IMAGETYPE_JPEG: $imgType = 'JPG'; break;
            case IMAGETYPE_PNG:  $imgType = 'PNG'; break;
            case IMAGETYPE_GIF:  $imgType = 'GIF'; break;
        }
    }
}

if ($imgType !== '') {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth, $imgType);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, to_pdf($chantierNom), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

// Matricule rapport
$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule du rapport : ' . ($row['matricule'] ?: '—')), 0, 1, 'L');

// Titre
$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Titre du rapport : ' . ($row['titre'] ?: '—')), 0, 1, 'L');

// Créé par
$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Créé par : ' . $encodeName), 0, 1, 'L');

// Statut
$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Statut : ' . $statLabel), 0, 1, 'L');

// Objet (MultiCell)
$pdf->SetX(10 + $photoWidth + 10);
$objetTxt = trim($row['objet']) !== '' ? $row['objet'] : '—';
$pdf->MultiCell(0, 5, to_pdf('Objet : ' . $objetTxt), 0, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif du rapport ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif du rapport'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DU RAPPORT'), 1, 1, 'C', true);

// Lignes (label / valeur à droite)
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Chantier'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($chantierNom), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Matricule du rapport'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['matricule'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut du rapport'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statLabel), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Validé par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($validName), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de création'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($createdFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail du rapport (même bloc que "Détail de la demande") ==== */
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail du rapport'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DU RAPPORT'), 1, 1, 'C', true);

// En-têtes colonnes (# / Élément / Valeur)
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10, 6, '#', 1, 0, 'C', true);
$pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

$detailRows = [
    ['Chantier',               $chantierNom],
    ['Matricule du rapport',   $row['matricule'] ?: '—'],
    ['Titre du rapport',       $row['titre'] ?: '—'],
    ['Objet',                  $row['objet'] ?: '—'],
    ['Statut',                 $statLabel],
    ['Créé par',               $encodeName],
    ['Validé par',             $validName],
];

$idx = 1;
foreach ($detailRows as $dRow) {
    if ($pdf->GetY() > $pdf->GetBreakTrigger() - 10) {
        $pdf->AddPage();
        // ré-impression entête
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

// ===== Bloc séparé : Description du rapport (texte long, MultiCell) =====
if ($pdf->GetY() > $pdf->GetBreakTrigger() - 30) {
    // Si on est trop bas, on saute de page avant d'afficher le bloc
    $pdf->AddPage();
}

// Titre section
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Description du rapport'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc (même style soft red)
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DESCRIPTION DU RAPPORT'), 1, 1, 'C', true);

// Texte long
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);

$desc = trim($row['description']) !== '' ? $row['description'] : '—';
// normaliser les retours à la ligne
$desc = str_replace(["\r\n", "\r"], "\n", $desc);

// MultiCell pleine largeur, bordure 1, aligné à gauche
$pdf->MultiCell($usableWidth, 6, to_pdf($desc), 1, 'L');
$pdf->Ln(6);



/* ==== Signature (identique au template) ==== */

// Texte bas de page : signature demandeur / visa direction
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature du responsable de chantier'), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, to_pdf('Visa de la direction'),   0, 1, 'R');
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
$filename = 'fiche_rapport_chantier_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
