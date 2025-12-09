<?php
// export/export_demandepermission.php
// Fiche de demande de permission (PDF FPDF) basée sur le template fiche prestataire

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

// Même petite extension que pour PrestatairePDF (juste le trigger du saut de page)
class DemandePermissionPDF extends FPDF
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

/* ==== Paramètre : ID de la demande ==== */

$demandeId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_GET['demande_id'] ?? 0);
if ($demandeId <= 0) {
    die('Demande invalide.');
}

/* ==== Chargement des données (même logique que traitement_demande.php) ==== */

$PROFIL_SQL = "
  SELECT 
      a.matricule,
      CONCAT('Architecte — ', a.name) AS label,
      a.email,
      COALESCE(a.photo,'') AS photo
  FROM architectes a

  UNION ALL
  SELECT 
      t.matricule,
      CONCAT('Technicien — ', t.name) AS label,
      t.email,
      COALESCE(t.photo,'') AS photo
  FROM techniciens t

  UNION ALL
  SELECT 
      o.matricule,
      CONCAT('Ouvrier — ', o.name) AS label,
      o.email,
      COALESCE(o.photo,'') AS photo
  FROM ouvriers o

  UNION ALL
  SELECT 
      p.matricule,
      CONCAT('Prestataire — ', p.name) AS label,
      p.email,
      COALESCE(p.photo,'') AS photo
  FROM prestataires p

  UNION ALL
  SELECT 
      i.matricule,
      CONCAT('Informaticien — ', i.name) AS label,
      i.email,
      COALESCE(i.photo,'') AS photo
  FROM informaticiens i

  UNION ALL
  SELECT 
      c.matricule,
      CONCAT('Comptable — ', c.name) AS label,
      c.email,
      COALESCE(c.photo,'') AS photo
  FROM comptables c

  UNION ALL
  SELECT 
      g.matricule,
      CONCAT('Gestionnaire de stock — ', g.name) AS label,
      g.email,
      COALESCE(g.photo,'') AS photo
  FROM gestionnairedestocks g

  UNION ALL
  SELECT 
      ch.matricule,
      CONCAT('Chauffeur — ', ch.name) AS label,
      ch.email,
      COALESCE(ch.photo,'') AS photo
  FROM chauffeurs ch

  UNION ALL
  SELECT 
      ad.matricule,
      CONCAT('Assistant de direction — ', ad.name) AS label,
      ad.email,
      COALESCE(ad.photo,'') AS photo
  FROM assistantdirections ad
";

$sql = "
  SELECT 
      d.id,
      d.users_id,
      d.matricule,
      d.type_de_demande,
      d.objet,
      d.description,
      d.statut,
      d.accepte_by,
      DATE_FORMAT(d.date_depart,'%Y-%m-%d %H:%i:%s') AS date_depart,
      DATE_FORMAT(d.date_retour,'%Y-%m-%d %H:%i:%s') AS date_retour,
      DATE_FORMAT(d.create_at,'%Y-%m-%d %H:%i:%s') AS created_at,
      DATE_FORMAT(d.update_at,'%Y-%m-%d %H:%i:%s') AS updated_at,

      p.label AS profil_label,
      p.email AS profil_email,
      p.photo AS profil_photo,

      COALESCE(NULLIF(u_enc.surnom,''), TRIM(CONCAT_WS(' ',u_enc.prenom,u_enc.nom)), u_enc.email) AS encodeur_name,
      COALESCE(NULLIF(u_val.surnom,''), TRIM(CONCAT_WS(' ',u_val.prenom,u_val.nom)), u_val.email) AS valideur_name
  FROM users_demande d
    LEFT JOIN ($PROFIL_SQL) p
           ON p.matricule = d.matricule
    LEFT JOIN users u_enc
           ON u_enc.id = d.users_id
    LEFT JOIN users u_val
           ON u_val.id = d.accepte_by
  WHERE d.id = ?
  LIMIT 1
";

if (!($st = mysqli_prepare($link, $sql))) {
    die('Erreur SQL.');
}
mysqli_stmt_bind_param($st, 'i', $demandeId);
mysqli_stmt_execute($st);
$rs = mysqli_stmt_get_result($st);
$r  = $rs ? mysqli_fetch_assoc($rs) : null;
mysqli_stmt_close($st);

if (!$r) {
    die('Demande introuvable.');
}

/* ==== Normalisation des champs ==== */

$profilLabel = (string)($r['profil_label'] ?? '');
$profilNom   = $profilLabel;
$profilRole  = '';

if ($profilLabel !== '' && strpos($profilLabel, '—') !== false) {
    [$profilRole, $profilNom] = array_map('trim', explode('—', $profilLabel, 2));
    if ($profilNom === '') {
        $profilNom = $profilLabel;
    }
}

$row = [
    'id'              => (int)$r['id'],
    'matricule'       => (string)($r['matricule'] ?? ''),
    'profil_label'    => $profilLabel,
    'profil_nom'      => $profilNom,
    'profil_role'     => $profilRole,
    'profil_email'    => (string)($r['profil_email'] ?? ''),
    'profil_photo'    => (string)($r['profil_photo'] ?? ''),
    'type_de_demande' => (string)($r['type_de_demande'] ?? ''),
    'objet'           => (string)($r['objet'] ?? ''),
    'description'     => (string)($r['description'] ?? ''),
    'statut'          => (string)($r['statut'] ?? 'attente'),
    'date_depart'     => (string)($r['date_depart'] ?? ''),
    'date_retour'     => (string)($r['date_retour'] ?? ''),
    'created_at'      => (string)($r['created_at'] ?? ''),
    'updated_at'      => (string)($r['updated_at'] ?? ''),
    'encodeur_name'   => (string)($r['encodeur_name'] ?? ''),
    'valideur_name'   => (string)($r['valideur_name'] ?? ''),
];

// Statut lisible
$statRaw = strtolower($row['statut']);
if ($statRaw === 'accepté') {
    $statLabel = 'Accepté';
} elseif ($statRaw === 'refusé') {
    $statLabel = 'Refusé';
} else {
    $statLabel = 'En attente';
}

$departDT   = $row['date_depart'] ?: '';
$retourDT   = $row['date_retour'] ?: '';
$departDate = $departDT ? substr($departDT, 0, 10) : '';
$retourDate = $retourDT ? substr($retourDT, 0, 10) : '';

$periodeShort = '—';
if ($departDate !== '' || $retourDate !== '') {
    $periodeShort = format_date_fr($departDate) . ' au ' . format_date_fr($retourDate);
}
$periodeFull = 'Période : ' . format_datetime_fr($departDT) . ' au ' . format_datetime_fr($retourDT);

$createdFr = format_datetime_fr($row['created_at']);
$updatedFr = format_datetime_fr($row['updated_at']);

$validName = trim($row['valideur_name']) !== '' ? $row['valideur_name'] : '- Non traité -';

/* ==== Construction PDF (design IDENTIQUE à la fiche prestataire) ==== */

$pdf = new DemandePermissionPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de demande de permission'));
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
$pdf->Cell(0, 10, to_pdf('FICHE DE DEMANDE DE PERMISSION'), 0, 1, 'C');
$pdf->Ln(2);

// Période en haut à droite (même place que pour prestataire)
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf($periodeFull), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + photo (même layout)
$yStart     = $pdf->GetY();
$photoWidth = 40;
$photoPath  = resolve_photo_path($row['profil_photo']);

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, to_pdf($row['profil_nom'] ?: '—'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule : ' . ($row['matricule'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Profil : ' . ($row['profil_role'] ?: $row['profil_label'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Email : ' . ($row['profil_email'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Créée par : ' . ($row['encodeur_name'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Type de demande : ' . ($row['type_de_demande'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$objetTxt = trim($row['objet']) !== '' ? $row['objet'] : '—';
$pdf->MultiCell(0, 5, to_pdf('Objet : ' . $objetTxt), 0, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif de la demande (même bloc que "Récapitulatif des statistiques") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif de la demande'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DE LA DEMANDE'), 1, 1, 'C', true);

// Lignes (même structure label / valeur à droite)
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Type de demande'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['type_de_demande'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Période de la demande'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($periodeShort), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut de la demande'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statLabel), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Validé / refusé par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($validName), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de création'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($createdFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail de la demande (même bloc que "Détail des tâches") ==== */
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail de la demande'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DE LA DEMANDE'), 1, 1, 'C', true);

// En-têtes colonnes (# / Élément / Valeur)
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10, 6, '#', 1, 0, 'C', true);
$pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

// Labels de dates séparés
$departLabel = $departDT ? format_datetime_fr($departDT) : '—';
$retourLabel = $retourDT ? format_datetime_fr($retourDT) : '—';

$detailRows = [
    ['Type de demande', $row['type_de_demande'] ?: '—'],
    ['Objet',           $row['objet'] ?: '—'],
    ['Date de départ',  $departLabel],
    ['Date de retour',  $retourLabel],
    ['Description',     (trim($row['description']) !== '' ? $row['description'] : '—')],
    ['Statut',          $statLabel],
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

/* ==== Signature (identique fiche prestataire mais adapté demandeur) ==== */

// Texte bas de page : signature demandeur / visa direction
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature du demandeur'), 0, 0, 'L');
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
$filename = 'fiche_demande_permission_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
