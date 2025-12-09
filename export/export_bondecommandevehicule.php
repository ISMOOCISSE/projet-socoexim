<?php
// export/export_bondecommandevehicule.php
// Fiche d'un bon de commande véhicule (PDF FPDF) — template identique à export_demandepermission.php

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

// Même principe que DemandePermissionPDF (juste le trigger du saut de page)
class BonCommandeVehiculePDF extends FPDF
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

    // Chemins relatifs / absolus
    if ($p[0] !== '/' && !preg_match('~^https?://~i', $p)) {
        $localPath = __DIR__ . '/../' . ltrim($p, '/');
    } elseif ($p[0] === '/') {
        $localPath = __DIR__ . '/..' . $p;
    } else {
        // URL distante -> on garde l’avatar par défaut
        return $baseFallback;
    }

    if (!file_exists($localPath)) return $baseFallback;

    $ext     = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowed, true)) return $baseFallback;

    return $localPath;
}

function format_number_fr($n): string
{
    if ($n === null || $n === '') return '—';
    if (!is_numeric($n)) return (string)$n;
    return number_format((float)$n, 0, ',', ' ');
}

function format_money_fcfa($n): string
{
    if ($n === null || $n === '') return '—';
    if (!is_numeric($n)) return (string)$n;
    return format_number_fr($n) . ' FCFA';
}

/* ==== Paramètre : ID du bon ==== */

$bonId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($bonId <= 0) {
    die('Bon invalide.');
}

/* ==== Chargement des données du bon (même logique que traitement_bondecommandevehicule.php) ==== */

// Inventaire des profils avec labels (comme dans export_demandepermission)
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
      b.numerobon,
      b.vehicule_id,
      b.chantier_id,
      b.fournisseur_id,
      b.matricule,
      DATE_FORMAT(b.date,'%Y-%m-%d') AS date_bon,
      b.quantite_demander,
      b.prix_unitaire,
      b.description,
      b.statut,
      b.users_id,
      b.valide_by,
      DATE_FORMAT(b.create_at,'%Y-%m-%d %H:%i:%s') AS created_at,
      DATE_FORMAT(b.update_at,'%Y-%m-%d %H:%i:%s') AS updated_at,

      v.nom       AS vehicule_nom,
      v.matricule AS vehicule_matricule,
      c.name      AS chantier,
      f.name      AS fournisseur,

      p.label AS profil_label,
      p.email AS profil_email,
      p.photo AS profil_photo,

      COALESCE(NULLIF(u_rec.surnom,''), TRIM(CONCAT_WS(' ',u_rec.prenom,u_rec.nom)), u_rec.email) AS encodeur_name,
      COALESCE(NULLIF(u_val.surnom,''), TRIM(CONCAT_WS(' ',u_val.prenom,u_val.nom)), u_val.email) AS valideur_name
  FROM fournisseurs_bondecommandevehicule b
    LEFT JOIN vehicule      v ON v.id = b.vehicule_id
    LEFT JOIN chantiers     c ON c.id = b.chantier_id
    LEFT JOIN fournisseurs  f ON f.id = b.fournisseur_id
    LEFT JOIN ($PROFIL_SQL) p
           ON p.matricule = b.matricule
    LEFT JOIN users u_rec
           ON u_rec.id = b.users_id
    LEFT JOIN users u_val
           ON u_val.id = b.valide_by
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
    die('Bon introuvable.');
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
    'id'                => (int)$r['id'],
    'numerobon'         => (string)($r['numerobon'] ?? ''),
    'vehicule_id'       => (int)($r['vehicule_id'] ?? 0),
    'chantier_id'       => (int)($r['chantier_id'] ?? 0),
    'fournisseur_id'    => (int)($r['fournisseur_id'] ?? 0),
    'matricule'         => (string)($r['matricule'] ?? ''),
    'date_bon'          => (string)($r['date_bon'] ?? ''),
    'quantite_demander' => (int)($r['quantite_demander'] ?? 0),
    'prix_unitaire'     => (int)($r['prix_unitaire'] ?? 0),
    'description'       => (string)($r['description'] ?? ''),
    'statut'            => (string)($r['statut'] ?? 'attente'),

    'vehicule_nom'       => (string)($r['vehicule_nom'] ?? ''),
    'vehicule_matricule' => (string)($r['vehicule_matricule'] ?? ''),
    'chantier'           => (string)($r['chantier'] ?? ''),
    'fournisseur'        => (string)($r['fournisseur'] ?? ''),

    'profil_label'      => $profilLabel,
    'profil_nom'        => $profilNom,
    'profil_role'       => $profilRole,
    'profil_email'      => (string)($r['profil_email'] ?? ''),
    'profil_photo'      => (string)($r['profil_photo'] ?? ''),

    'encodeur_name'     => (string)($r['encodeur_name'] ?? ''),
    'valideur_name'     => (string)($r['valideur_name'] ?? ''),

    'created_at'        => (string)($r['created_at'] ?? ''),
    'updated_at'        => (string)($r['updated_at'] ?? ''),
];

$quantite   = (int)$row['quantite_demander'];
$prixUnit   = (int)$row['prix_unitaire'];
$coutTotal  = $quantite * $prixUnit;

$statRaw = strtolower($row['statut']);
if ($statRaw === 'valider') {
    $statLabel = 'Validé';
} elseif ($statRaw === 'refuser') {
    $statLabel = 'Refusé';
} else {
    $statLabel = 'En attente';
}

$dateBonFr  = format_date_fr($row['date_bon']);
$createdFr  = format_datetime_fr($row['created_at']);
$updatedFr  = format_datetime_fr($row['updated_at']);
$validName  = trim($row['valideur_name']) !== '' ? $row['valideur_name'] : '- Non traité -';

// Libellé véhicule (nom + matricule)
$vehTxtParts = [];
if (trim($row['vehicule_nom']) !== '') {
    $vehTxtParts[] = $row['vehicule_nom'];
}
if (trim($row['vehicule_matricule']) !== '') {
    $vehTxtParts[] = '(' . $row['vehicule_matricule'] . ')';
}
$vehTxt = count($vehTxtParts) ? implode(' ', $vehTxtParts) : '—';

/* ==== Construction PDF (design IDENTIQUE au template demande permission) ==== */

$pdf = new BonCommandeVehiculePDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche bon de commande véhicule'));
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

// Titre principal (même style que le template)
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, to_pdf('FICHE BON DE COMMANDE VÉHICULE'), 0, 1, 'C');
$pdf->Ln(2);

// Ligne en haut à droite : N° du bon + date
$topRight = 'Bon n° ' . ($row['numerobon'] ?: '—') . ' — Date : ' . $dateBonFr;
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf($topRight), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red, comme le template)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

// Bloc identité + photo (même layout que demande permission)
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
$pdf->Cell(0, 5, to_pdf('Chantier : ' . ($row['chantier'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Fournisseur : ' . ($row['fournisseur'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->MultiCell(0, 5, to_pdf('Véhicule : ' . $vehTxt), 0, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif du bon (même bloc que "Récapitulatif de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif du bon de commande'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DU BON DE COMMANDE'), 1, 1, 'C', true);

// Lignes (label / valeur à droite)
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Numéro du bon'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['numerobon'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de commande'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($dateBonFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Chantier'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['chantier'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Fournisseur'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['fournisseur'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Véhicule'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($vehTxt), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Quantité demandée'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($quantite ? format_number_fr($quantite) : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Prix unitaire'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($prixUnit ? format_money_fcfa($prixUnit) : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Coût estimé (Qté × PU)'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($coutTotal ? format_money_fcfa($coutTotal) : '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Statut du bon'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($statLabel), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Enregistré par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($row['encodeur_name'] ?: '—'), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Validé / refusé par'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($validName), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Date de création'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($createdFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Dernière mise à jour'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($updatedFr), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail du bon (même bloc que "Détail de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail du bon de commande'), 0, 1, 'L');
$pdf->Ln(1);

// Titre bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('DÉTAIL DU BON DE COMMANDE'), 1, 1, 'C', true);

// En-têtes colonnes (# / Élément / Valeur)
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(245, 204, 204);
$pdf->Cell(10, 6, '#', 1, 0, 'C', true);
$pdf->Cell(120, 6, to_pdf('Élément'), 1, 0, 'L', true);
$pdf->Cell($usableWidth - 10 - 120, 6, to_pdf('Valeur'), 1, 1, 'L', true);

// Lignes
$pdf->SetFont('Arial', '', 9);

$detailRows = [
    ['Demandeur',         $row['profil_nom'] ?: '—'],
    ['Matricule',         $row['matricule'] ?: '—'],
    ['Profil',            $row['profil_role'] ?: $row['profil_label'] ?: '—'],
    ['Chantier',          $row['chantier'] ?: '—'],
    ['Fournisseur',       $row['fournisseur'] ?: '—'],
    ['Véhicule',          $vehTxt],
    ['Quantité demandée', $quantite ? format_number_fr($quantite) : '—'],
    ['Prix unitaire',     $prixUnit ? format_money_fcfa($prixUnit) : '—'],
    ['Coût estimé',       $coutTotal ? format_money_fcfa($coutTotal) : '—'],
    ['Description',       (trim($row['description']) !== '' ? $row['description'] : '—')],
    ['Statut',            $statLabel],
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

$pdf->Ln(6);

/* ==== Signature (identique au template, adapté au bon) ==== */

$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature du demandeur / émetteur'), 0, 0, 'L');
$pdf->Cell($usableWidth / 2, 5, to_pdf('Visa de la direction'),               0, 1, 'R');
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
$filename = 'fiche_bon_commande_vehicule_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
