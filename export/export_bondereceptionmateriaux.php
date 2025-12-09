<?php
// export/export_bondereceptionmateriaux.php
// Fiche de bon de réception matériaux (PDF FPDF) — même template que demande de permission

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
class BonReceptionMateriauxPDF extends FPDF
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

/* ==== Paramètre : ID du bon de réception ==== */

$bonId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_GET['bon_id'] ?? 0);
if ($bonId <= 0) {
    die('Bon de réception invalide.');
}

/* ==== Chargement des données (synthèse de traitement_bondereception_materiaux.php) ==== */
/*
   On récupère :
   - Ligne bondereception_materiaux (bon de réception ciblé)
   - Bon de commande fournisseurs_bondecommandemateriaux
   - Chantier, matériel, fournisseur
   - Profil "réceptionné par" via matricule
   - User encodeur (users)
*/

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
      b.bondecommandemateriaux_id,
      b.users_id,
      b.numerobon,
      DATE_FORMAT(b.`date`,'%Y-%m-%d') AS date_reception,
      b.chantier_id,
      b.materiaux_id,
      b.fournisseur_id,
      b.quantite_demander,
      b.quantite_recu,
      b.statut,
      b.description,
      b.receptionner_par,
      DATE_FORMAT(b.update_at,'%Y-%m-%d %H:%i:%s') AS updated_at,

      c.name  AS chantier_name,
      m.name  AS materiel_name,
      m.unite AS materiel_unite,
      f.name  AS fournisseur_name,
      f.photo AS fournisseur_photo,

      bc.numerobon         AS bc_numerobon,
      bc.quantite_demander AS bc_quantite_demander,
      bc.description       AS bc_description,

      p.label AS receptionner_label,
      p.email AS receptionner_email,
      p.photo AS receptionner_photo,

      COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.prenom,u.nom)), u.email) AS encodeur_name
  FROM bondereception_materiaux b
    LEFT JOIN chantiers c    ON c.id = b.chantier_id
    LEFT JOIN materiaux m    ON m.id = b.materiaux_id
    LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
    LEFT JOIN fournisseurs_bondecommandemateriaux bc
           ON bc.id = b.bondecommandemateriaux_id
    LEFT JOIN ($PROFIL_SQL) p
           ON p.matricule = b.receptionner_par
    LEFT JOIN users u
           ON u.id = b.users_id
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
    die('Bon de réception introuvable.');
}

/* ==== Normalisation des champs ==== */

// Découper le label du réceptionneur en rôle + nom
$recLabel = (string)($r['receptionner_label'] ?? '');
$recNom   = $recLabel;
$recRole  = '';

if ($recLabel !== '' && strpos($recLabel, '—') !== false) {
    [$recRole, $recNom] = array_map('trim', explode('—', $recLabel, 2));
    if ($recNom === '') {
        $recNom = $recLabel;
    }
}

$row = [
    'id'                     => (int)$r['id'],
    'bon_cmd_id'             => (int)($r['bondecommandemateriaux_id'] ?? 0),
    'numerobon'              => (string)($r['numerobon'] ?? ''),
    'date_reception'         => (string)($r['date_reception'] ?? ''),
    'chantier_id'            => (int)($r['chantier_id'] ?? 0),
    'materiaux_id'           => (int)($r['materiaux_id'] ?? 0),
    'fournisseur_id'         => (int)($r['fournisseur_id'] ?? 0),
    'quantite_demander_ligne'=> (int)($r['quantite_demander'] ?? 0),
    'quantite_recu'          => (int)($r['quantite_recu'] ?? 0),
    'statut'                 => (string)($r['statut'] ?? 'attente'),
    'description'            => (string)($r['description'] ?? ''),
    'receptionner_par'       => (string)($r['receptionner_par'] ?? ''),
    'updated_at'             => (string)($r['updated_at'] ?? ''),

    'chantier_name'          => (string)($r['chantier_name'] ?? ''),
    'materiel_name'          => (string)($r['materiel_name'] ?? ''),
    'materiel_unite'         => (string)($r['materiel_unite'] ?? ''),
    'fournisseur_name'       => (string)($r['fournisseur_name'] ?? ''),
    'fournisseur_photo'      => (string)($r['fournisseur_photo'] ?? ''),

    'bc_numerobon'           => (string)($r['bc_numerobon'] ?? ''),
    'bc_quantite_demander'   => (int)($r['bc_quantite_demander'] ?? 0),
    'bc_description'         => (string)($r['bc_description'] ?? ''),

    'receptionner_label'     => $recLabel,
    'receptionner_nom'       => $recNom,
    'receptionner_role'      => $recRole,
    'receptionner_email'     => (string)($r['receptionner_email'] ?? ''),
    'receptionner_photo'     => (string)($r['receptionner_photo'] ?? ''),

    'encodeur_name'          => (string)($r['encodeur_name'] ?? ''),
];

/* ==== Données complémentaires : total reçu & statut global du BC ==== */

$bcId = $row['bon_cmd_id'];
$totalRecu = 0;

if ($bcId > 0) {
    $sqlTot = "
      SELECT COALESCE(SUM(quantite_recu),0) AS total_recu
      FROM bondereception_materiaux
      WHERE bondecommandemateriaux_id = ?
    ";
    if ($st = mysqli_prepare($link, $sqlTot)) {
        mysqli_stmt_bind_param($st, 'i', $bcId);
        mysqli_stmt_execute($st);
        $resTot = mysqli_stmt_get_result($st);
        if ($resTot && ($rt = mysqli_fetch_assoc($resTot))) {
            $totalRecu = (int)$rt['total_recu'];
        }
        mysqli_stmt_close($st);
    }
}

// Quantité demandée globale sur le BC
$qdBC = $row['bc_quantite_demander'] > 0
    ? $row['bc_quantite_demander']
    : $row['quantite_demander_ligne'];

$statRaw = strtolower($row['statut']);

// Statut global : on recalcule comme dans le traitement
if ($qdBC > 0 && $totalRecu >= $qdBC) {
    $statGlobal = 'Réceptionné';
} else {
    $statGlobal = 'En attente';
}

// Statut ligne (tel que stocké)
if ($statRaw === 'receptionner' || $statRaw === 'réceptionner' || $statRaw === 'receptionne' || $statRaw === 'réceptionné') {
    $statLigne = 'Réceptionné';
} else {
    $statLigne = 'En attente';
}

$resteARecevoir = max($qdBC - $totalRecu, 0);

/* ==== Construction PDF (design IDENTIQUE à la fiche de demande) ==== */

$pdf = new BonReceptionMateriauxPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche de bon de réception matériaux'));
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
$pdf->Cell(0, 10, to_pdf('BON DE RÉCEPTION MATÉRIAUX'), 0, 1, 'C');
$pdf->Ln(2);

// Ligne d’info en haut à droite (comme la période)
$rightInfo = 'Bon de réception : ' . ($row['numerobon'] ?: '—');
if ($row['date_reception'] !== '') {
    $rightInfo .= '  ·  Réception le ' . format_date_fr($row['date_reception']);
}
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf($rightInfo), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + photo (même layout)
// On met en avant le profil qui a réceptionné (réceptionné par)
$yStart     = $pdf->GetY();
$photoWidth = 40;

$photoPath = $row['receptionner_photo'] !== ''
    ? resolve_photo_path($row['receptionner_photo'])
    : resolve_photo_path($row['fournisseur_photo']);

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$displayName = $row['receptionner_nom'] ?: $row['receptionner_label'] ?: '—';
$pdf->Cell(0, 6, to_pdf($displayName), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule : ' . ($row['receptionner_par'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Profil : ' . ($row['receptionner_role'] ?: $row['receptionner_label'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Email : ' . ($row['receptionner_email'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Chantier : ' . ($row['chantier_name'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Fournisseur : ' . ($row['fournisseur_name'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$matTxt = trim($row['materiel_name']) !== ''
    ? $row['materiel_name'] . ' (' . ($row['materiel_unite'] ?: 'u') . ')'
    : '—';
$pdf->Cell(0, 5, to_pdf('Matériau : ' . $matTxt), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Bon de commande : ' . ($row['bc_numerobon'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Enregistré par : ' . ($row['encodeur_name'] ?: '—')), 0, 1, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif du bon (même bloc que "Récapitulatif de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif du bon de réception'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DU BON DE RÉCEPTION'), 1, 1, 'C', true);

// Lignes (label / valeur à droite)
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Bon de réception n°'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['numerobon'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Bon de commande n°'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['bc_numerobon'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de réception'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf(format_date_fr($row['date_reception'] ?: '')), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Matériau'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($matTxt), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Chantier'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['chantier_name'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Fournisseur'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['fournisseur_name'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Quantité demandée (BC)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($qdBC > 0 ? (string)$qdBC : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Total déjà réceptionné (BC)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf((string)$totalRecu), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Quantité reçue sur ce bon'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf((string)$row['quantite_recu']), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Reste à recevoir'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf((string)$resteARecevoir), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut du bon de réception'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statLigne), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut global du BC'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statGlobal), 1, 1, 'R');

$updatedFr = format_datetime_fr($row['updated_at']);
$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail du bon (même bloc que "Détail de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail du bon de réception'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DU BON DE RÉCEPTION'), 1, 1, 'C', true);

// En-têtes colonnes (# / Élément / Valeur)
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10, 6, '#', 1, 0, 'C', true);
$pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

$detailRows = [
    ['Chantier', $row['chantier_name'] ?: '—'],
    ['Matériau', $matTxt],
    ['Fournisseur', $row['fournisseur_name'] ?: '—'],
    ['Quantité demandée (BC)', $qdBC > 0 ? (string)$qdBC : '—'],
    ['Total déjà réceptionné', (string)$totalRecu],
    ['Quantité reçue sur ce bon', (string)$row['quantite_recu']],
    ['Reste à recevoir', (string)$resteARecevoir],

    // ✅ ICI : uniquement nom + prénom du réceptionnaire
    ['Réceptionné par', $row['receptionner_nom'] ?: '—'],

    ['Enregistré par', $row['encodeur_name'] ?: '—'],
];
$idx = 1;
foreach ($detailRows as $dRow) {
    if ($pdf->GetY() > $pdf->GetBreakTrigger() - 10) {
        $pdf->AddPage();
        // ré-impression entête du tableau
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

/* ====== NOUVEAU BLOC : DESCRIPTION DU BC SÉPARÉE ====== */

// On récupère le texte de la description du BC
$descBC = trim($row['bc_description']) !== '' ? $row['bc_description'] : '—';

$pdf->Ln(6);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Description du bon de commande'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête rose comme les autres blocs
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DESCRIPTION DU BON DE COMMANDE'), 1, 1, 'C', true);

// Contenu dans un tableau unique, largeur complète
$pdf->SetFont('Arial', '', 9);
$pdf->MultiCell(0, 6, to_pdf($descBC), 1, 'L');

$pdf->Ln(6);


/* ==== Signature (identique fiche prestataire / demande) ==== */

// Texte bas de page : signature réceptionnaire / visa direction
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature du réceptionnaire'), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, to_pdf('Visa de la direction'),        0, 1, 'R');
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
$filename = 'fiche_bon_reception_materiaux_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
