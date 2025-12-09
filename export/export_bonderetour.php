<?php
// export/export_bonderetour.php
// Fiche de bon de retour de matériel (PDF FPDF) — template identique à export_bondesortie.php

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

// Même petite extension que pour DemandePermissionPDF (juste le trigger du saut de page)
class BonDeRetourPDF extends FPDF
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

/* ==== Paramètre : ID du bon de retour ==== */

$bonId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_GET['bon_id'] ?? 0);
if ($bonId <= 0) {
    die('Bon invalide.');
}

/* ==== Chargement des données (synthèse de traitement_bonderetour.php) ==== */

// Même inventaire de profils que pour la vue / le contrôleur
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
      b.id,
      b.users_id,
      b.numerobon,
      DATE_FORMAT(b.`date`, '%Y-%m-%d')              AS date_bon,
      DATE_FORMAT(b.`date`, '%Y-%m-%d %H:%i:%s')     AS created_at,
      DATE_FORMAT(b.update_at, '%Y-%m-%d %H:%i:%s')  AS updated_at,
      b.chantier_id,
      b.materiaux_id,
      b.quantite_demander,
      b.quantite_recu,
      b.description,
      b.demander_par,
      b.receptionner_par,

      c.name      AS chantier_name,
      m.name      AS materiel_name,
      m.unite     AS materiel_unite,

      p_dem.label AS dem_label,
      p_dem.email AS dem_email,
      p_dem.photo AS dem_photo,

      p_rec.label AS rec_label,
      p_rec.email AS rec_email,
      p_rec.photo AS rec_photo,

      COALESCE(NULLIF(u_enc.surnom,''), TRIM(CONCAT_WS(' ',u_enc.prenom,u_enc.nom)), u_enc.email) AS encodeur_name

  FROM bonderetour b
    LEFT JOIN chantiers c ON c.id = b.chantier_id
    LEFT JOIN materiaux m ON m.id = b.materiaux_id
    LEFT JOIN ($PROFIL_SQL) p_dem ON p_dem.matricule = b.demander_par
    LEFT JOIN ($PROFIL_SQL) p_rec ON p_rec.matricule = b.receptionner_par
    LEFT JOIN users u_enc ON u_enc.id = b.users_id
  WHERE b.id = ?
  LIMIT 1
";

if (!($st = mysqli_prepare($link, $sql))) {
    die('Erreur SQL.');
}
mysqli_stmt_bind_param($st, 'i', $bonId);
mysqli_stmt_execute($st);
$rs = mysqli_stmt_get_result($st);
$r  = $rs ? mysqli_fetch_assoc($rs) : null;
mysqli_stmt_close($st);

if (!$r) {
    die('Bon de retour introuvable.');
}

/* ==== Normalisation des champs ==== */

// On prend le DEMANDEUR comme profil principal pour la photo / bloc identité
$profilLabel = (string)($r['dem_label'] ?? '');
$profilNom   = $profilLabel;
$profilRole  = '';

if ($profilLabel !== '' && strpos($profilLabel, '—') !== false) {
    [$profilRole, $profilNom] = array_map('trim', explode('—', $profilLabel, 2));
    if ($profilNom === '') {
        $profilNom = $profilLabel;
    }
}

$row = [
    'id'                   => (int)$r['id'],
    'numerobon'            => (string)($r['numerobon'] ?? ''),
    'date_bon'             => (string)($r['date_bon'] ?? ''),
    'created_at'           => (string)($r['created_at'] ?? ''),
    'updated_at'           => (string)($r['updated_at'] ?? ''),
    'chantier'             => (string)($r['chantier_name'] ?? ''),
    'materiel'             => (string)($r['materiel_name'] ?? ''),
    'unite'                => (string)($r['materiel_unite'] ?? ''),
    'quantite_demander'    => (int)($r['quantite_demander'] ?? 0), // QUANTITÉ SORTIE (info)
    'quantite_recu'        => (int)($r['quantite_recu'] ?? 0),     // QUANTITÉ RETOURNÉE (stock +)
    'description'          => (string)($r['description'] ?? ''),

    'dem_matricule'        => (string)($r['demander_par'] ?? ''),
    'dem_label'            => $profilLabel,
    'dem_nom'              => $profilNom,
    'dem_role'             => $profilRole,
    'dem_email'            => (string)($r['dem_email'] ?? ''),
    'dem_photo'            => (string)($r['dem_photo'] ?? ''),

    'rec_matricule'        => (string)($r['receptionner_par'] ?? ''),
    'rec_label'            => (string)($r['rec_label'] ?? ''),
    'rec_email'            => (string)($r['rec_email'] ?? ''),
    'rec_photo'            => (string)($r['rec_photo'] ?? ''),

    'encodeur_name'        => (string)($r['encodeur_name'] ?? ''),
];

// Labels utiles
$bonDateFr    = format_date_fr($row['date_bon']);
$createdFr    = format_datetime_fr($row['created_at']); // non utilisé mais conservé pour cohérence
$updatedFr    = format_datetime_fr($row['updated_at']);
$materielLbl  = trim(($row['materiel'] ?: '—') . ($row['unite'] ? ' (' . $row['unite'] . ')' : ''));

// Pour un bon de retour :
// - quantite_demander = quantité sortie (historique)
// - quantite_recu     = quantité retournée (stock crédité)
$quantSortieLbl = ($row['quantite_demander'] > 0)
    ? $row['quantite_demander'] . ($row['unite'] ? ' ' . $row['unite'] : '')
    : '—';

$quantRetourLbl = ($row['quantite_recu'] >= 0)
    ? $row['quantite_recu'] . ($row['unite'] ? ' ' . $row['unite'] : '')
    : '—';

$demandeurFull = ($row['dem_label'] ?: '—');
if ($row['dem_matricule'] !== '') {
    $demandeurFull .= ' — Matricule : ' . $row['dem_matricule'];
}

$recepFull = ($row['rec_label'] ?: '—');
if ($row['rec_matricule'] !== '') {
    $recepFull .= ' — Matricule : ' . $row['rec_matricule'];
}

/* ==== Construction PDF (design identique au template) ==== */

$pdf = new BonDeRetourPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de bon de retour'));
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
$pdf->Cell(0, 10, to_pdf('FICHE DE BON DE RETOUR'), 0, 1, 'C');
$pdf->Ln(2);

// Info en haut à droite (même place que la période)
$infoLigne = 'Bon n° ' . ($row['numerobon'] ?: '—') . ' — Date du bon : ' . $bonDateFr;
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf($infoLigne), 0, 1, 'R');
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
$photoPath  = resolve_photo_path($row['dem_photo']);

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, to_pdf($row['dem_nom'] ?: '—'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule demandeur : ' . ($row['dem_matricule'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Profil : ' . ($row['dem_role'] ?: $row['dem_label'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Email : ' . ($row['dem_email'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Chantier : ' . ($row['chantier'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matériel : ' . $materielLbl), 0, 1, 'L');

// Pour un bon de retour : retour / sortie
$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(
    0,
    5,
    to_pdf('Quantités : retour ' . $quantRetourLbl . ' / sortie ' . $quantSortieLbl),
    0,
    1,
    'L'
);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Réceptionné par : ' . ($row['rec_label'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Créé par : ' . ($row['encodeur_name'] ?: '—')), 0, 1, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif du bon (même bloc que "Récapitulatif de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif du bon de retour'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DU BON DE RETOUR'), 1, 1, 'C', true);

// Lignes (même structure label / valeur à droite)
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Bon de retour n°'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['numerobon'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date du bon'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($bonDateFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Chantier'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['chantier'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Matériel'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($materielLbl), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Quantité sortie'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($quantSortieLbl), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Quantité retournée'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($quantRetourLbl), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Créé par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['encodeur_name'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail du bon (version colonnes “dépliées” pour valeurs longues) ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail du bon de retour'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc (identique, bandeau rose)
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DU BON DE RETOUR'), 1, 1, 'C', true);
$pdf->Ln(1);

// On revient en texte normal
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);

// Chaque élément sera :
//  - une ligne pour le titre : "1. Demandeur"
//  - une ligne MultiCell pour la valeur, sur toute la largeur
$detailRows = [
    ['Demandeur',       $demandeurFull],
    ['Réceptionné par', $recepFull],
    ['Chantier',        $row['chantier'] ?: '—'],
    ['Matériel',        $materielLbl],
    [
        'Quantités',
        'Sortie : ' . $quantSortieLbl . ' / Retour : ' . $quantRetourLbl
    ],
    [
        'Description',
        (trim($row['description']) !== '' ? $row['description'] : '—')
    ],
];

$idx = 1;
foreach ($detailRows as $dRow) {

    // On vérifie la hauteur dispo, sinon nouvelle page + re-titre du bloc
    if ($pdf->GetY() > $pdf->GetBreakTrigger() - 20) {
        $pdf->AddPage();

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 7, to_pdf('Détail du bon de retour (suite)'), 0, 1, 'L');
        $pdf->Ln(1);

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(245, 204, 204);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 7, to_pdf('DÉTAIL DU BON DE RETOUR'), 1, 1, 'C', true);
        $pdf->Ln(1);

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(0, 0, 0);
    }

    [$lib, $val] = $dRow;

    // Ligne du titre (# + libellé) sur toute la largeur
    $pdf->SetFont('Arial', 'B', 9);
    $label = $idx . '. ' . $lib;
    $pdf->Cell(0, 6, to_pdf($label), 1, 1, 'L');

    // Ligne de la valeur, MultiCell pleine largeur
    $pdf->SetFont('Arial', '', 9);
    $pdf->MultiCell(0, 6, to_pdf($val), 1, 'L');

    $idx++;
    $pdf->Ln(0);
}

$pdf->Ln(6);

/* ==== Signature (identique au template) ==== */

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
$filename = 'fiche_bon_retour_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
