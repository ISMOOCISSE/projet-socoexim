<?php
// export/export_evaluation.php
// Fiche d'évaluation du personnel (PDF FPDF) basée sur le template fiche de demande / prestataire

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

// Petite extension FPDF : trigger de saut de page + NbLines (comme ancienne fiche évaluation)
class EvaluationPDF extends FPDF
{
    public function GetBreakTrigger()
    {
        return $this->PageBreakTrigger;
    }

    // Calcule le nombre de lignes d'un texte pour une MultiCell
    public function NbLines($w, $txt)
    {
        $cw = $this->CurrentFont['cw'];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s    = str_replace("\r", '', (string)$txt);
        $nb   = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") {
            $nb--;
        }
        $sep = -1;
        $i   = 0;
        $j   = 0;
        $l   = 0;
        $nl  = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j   = $i;
                $l   = 0;
                $nl++;
                continue;
            }
            if ($c == ' ') {
                $sep = $i;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j   = $i;
                $l   = 0;
                $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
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
    if ($d === '' || $d === '0000-00-00' || $d === '0000-00-00 00:00:00') return '—';

    // On ne garde que la partie date si jamais il y a l'heure
    if (strlen($d) >= 10) {
        $d = substr($d, 0, 10);
    }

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

    // Chemin relatif type "photo/xxx.ext"
    if ($p[0] !== '/' && !preg_match('~^https?://~i', $p)) {
        $localPath = __DIR__ . '/../' . ltrim($p, '/');
    }
    // Chemin absolu serveur "/photo/xxx.ext"
    elseif ($p[0] === '/') {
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

/* ==== Paramètre : ID de l'évaluation ==== */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('ID d\'évaluation invalide.');
}

/* ==== Chargement de la fiche d'évaluation ==== */

$sql = "SELECT e.*,
               u.matricule, u.email, u.contact, u.photo, u.role_id,
               COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) AS uname,
               r.name AS role_label
        FROM evaluations e
          LEFT JOIN users u ON u.id = e.users_id
          LEFT JOIN roles r ON r.id = u.role_id
        WHERE e.id = ?
        LIMIT 1";

if (!($st = mysqli_prepare($link, $sql))) {
    die('Erreur SQL.');
}
mysqli_stmt_bind_param($st, 'i', $id);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$r   = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($st);

if (!$r) {
    die('Évaluation introuvable.');
}

/* ==== Décodage des notes + libellés catégories / critères ==== */

$notes_struct = [];
$decoded      = @json_decode($r['notes'] ?? '', true);

if (is_array($decoded) && !empty($decoded)) {
    $catIds  = array_map('intval', array_keys($decoded));
    $critIds = [];

    foreach ($decoded as $cid => $arr) {
        if (is_array($arr)) {
            $critIds = array_merge($critIds, array_keys($arr));
        }
    }

    $critIds = array_map('intval', array_unique($critIds));
    $catIds  = array_map('intval', array_unique($catIds));

    $catMap  = [];
    $critMap = [];

    if (!empty($catIds)) {
        $in = implode(',', $catIds);
        if ($rs2 = mysqli_query($link, "SELECT id, nom FROM evaluation_categorie WHERE id IN ($in)")) {
            while ($x = $rs2->fetch_assoc()) {
                $catMap[(int)$x['id']] = $x['nom'];
            }
        }
    }

    if (!empty($critIds)) {
        $in = implode(',', $critIds);
        if ($rs2 = mysqli_query($link, "SELECT id, name FROM criteres WHERE id IN ($in)")) {
            while ($x = $rs2->fetch_assoc()) {
                $critMap[(int)$x['id']] = $x['name'];
            }
        }
    }

    foreach ($decoded as $cid => $arr) {
        $cid   = (int)$cid;
        $items = [];
        if (is_array($arr)) {
            foreach ($arr as $kid => $val) {
                $items[] = [
                    'critere' => $critMap[(int)$kid] ?? ('Critère #' . (int)$kid),
                    'note'    => $val,
                ];
            }
        }
        $notes_struct[] = [
            'cat_id' => $cid,
            'name'   => $catMap[$cid] ?? ('Catégorie #' . $cid),
            'items'  => $items,
        ];
    }
}

/* ==== Normalisation des champs ==== */

$row = [
    'id'                 => (int)$r['id'],
    'users_id'           => (int)$r['users_id'],
    'date_evaluation'    => (string)$r['date_evaluation'],
    'commentaires'       => (string)($r['commentaires'] ?? ''),
    'moyenne_individuel' => isset($r['moyenne_individuel']) ? (string)$r['moyenne_individuel'] : null,
    'moyenne_technique'  => isset($r['moyenne_technique']) ? (string)$r['moyenne_technique'] : null,
    'moyenne_groupe'     => isset($r['moyenne_groupe']) ? (string)$r['moyenne_groupe'] : null,
    'note_finale'        => isset($r['note_finale']) ? (string)$r['note_finale'] : null,
    'uname'              => (string)$r['uname'],
    'matricule'          => (string)($r['matricule'] ?? ''),
    'email'              => (string)($r['email'] ?? ''),
    'contact'            => (string)($r['contact'] ?? ''),
    'role_id'            => isset($r['role_id']) ? (int)$r['role_id'] : null,
    'role_label'         => (string)($r['role_label'] ?? ''),
    'photo'              => (string)($r['photo'] ?? ''),
    'notes_struct'       => $notes_struct,
];

$dateEvalFr = format_date_fr($row['date_evaluation']);
$moyInd     = trim((string)($row['moyenne_individuel'] ?? '')) !== '' ? $row['moyenne_individuel'] : '—';
$moyTech    = trim((string)($row['moyenne_technique'] ?? '')) !== '' ? $row['moyenne_technique'] : '—';
$moyGrp     = trim((string)($row['moyenne_groupe'] ?? '')) !== '' ? $row['moyenne_groupe'] : '—';
$noteFinale = trim((string)($row['note_finale'] ?? '')) !== '' ? $row['note_finale'] : '—';

/* ==== Construction PDF (design identique demande/ prestataire) ==== */

$pdf = new EvaluationPDF('P', 'mm', 'A4');
$pdf->SetTitle(to_pdf('Fiche d\'évaluation du personnel'));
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
$pdf->Cell(0, 10, to_pdf('FICHE D\'ÉVALUATION DU PERSONNEL'), 0, 1, 'C');
$pdf->Ln(2);

// Référence + date en haut à droite
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, to_pdf('Référence : ÉVAL-' . $row['id']), 0, 1, 'R');
$pdf->Cell(0, 6, to_pdf('Date de l\'évaluation : ' . $dateEvalFr), 0, 1, 'R');
$pdf->Ln(3);

// Ligne de séparation (soft red)
$pdf->SetDrawColor(210, 80, 80);
$pdf->SetLineWidth(0.4);
$yLine = $pdf->GetY();
$pdf->Line(10, $yLine, 200, $yLine);
$pdf->Ln(4);

/* ==== Bloc identité + photo ==== */

$yStart     = $pdf->GetY();
$photoWidth = 40;
$photoPath  = resolve_photo_path($row['photo']);

if (file_exists($photoPath)) {
    $pdf->Image($photoPath, 12, $yStart, $photoWidth, $photoWidth);
}

$pdf->SetXY(10 + $photoWidth + 10, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, to_pdf($row['uname'] ?: '—'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Matricule : ' . ($row['matricule'] ?: '—')), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$pdf->Cell(0, 5, to_pdf('Rôle : ' . ($row['role_label'] ?: ('Rôle #' . ($row['role_id'] ?? '—')))), 0, 1, 'L');

$pdf->SetX(10 + $photoWidth + 10);
$lineContact = 'Email : ' . ($row['email'] ?: '—');
if (!empty($row['contact'])) {
    $lineContact .= '  |  Contact : ' . $row['contact'];
}
$pdf->Cell(0, 5, to_pdf($lineContact), 0, 1, 'L');

// Se placer sous la zone la plus basse
$blocBottomY = max($yStart + $photoWidth, $pdf->GetY());
$pdf->SetY($blocBottomY + 6);

/* ==== Récapitulatif de l'évaluation (style "Récapitulatif de la demande") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Récapitulatif de l\'évaluation'), 0, 1, 'L');
$pdf->Ln(1);

// En-tête bloc
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(245, 204, 204); // soft red
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, to_pdf('RÉCAPITULATIF DE L\'ÉVALUATION'), 1, 1, 'C', true);

// Lignes label / valeur
$pdf->SetFont('Arial', '', 9);

$pdf->Cell(80, 6, to_pdf('Date de l\'évaluation'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($dateEvalFr), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Moyenne individuel'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($moyInd), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Moyenne technique'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($moyTech), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Moyenne de groupe'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($moyGrp), 1, 1, 'R');

$pdf->Cell(80, 6, to_pdf('Note finale'), 1, 0, 'L');
$pdf->Cell(0,  6, to_pdf($noteFinale), 1, 1, 'R');

$pdf->Ln(6);

/* ==== Détail des évaluations par critère (style bloc "DÉTAIL ...") ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Détail des évaluations par critère'), 0, 1, 'L');
$pdf->Ln(1);

// Largeur pour le tableau critère / note
$wCrit  = $usableWidth * 0.75;           // 75% pour le critère
$wNote  = $usableWidth - $wCrit;         // 25% pour la note
$hLine  = 6;
$breakY = $pdf->GetBreakTrigger();

if (!empty($row['notes_struct'])) {
    foreach ($row['notes_struct'] as $cat) {

        // Titre catégorie
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 6, to_pdf('Catégorie : ' . $cat['name']), 0, 1, 'L');

        // En-tête du tableau
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(245, 204, 204);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell($wCrit, $hLine, to_pdf('Critère'), 1, 0, 'L', true);
        $pdf->Cell($wNote, $hLine, to_pdf('Note /5'), 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(0, 0, 0);

        if (!empty($cat['items'])) {
            foreach ($cat['items'] as $it) {

                $critTxt = to_pdf($it['critere']);
                $noteTxt = to_pdf((string)$it['note']);

                // Hauteur de la ligne (nb de lignes * hauteur)
                $nbLines   = $pdf->NbLines($wCrit, $critTxt);
                $rowHeight = $nbLines * $hLine;

                // Saut de page si besoin
                if ($pdf->GetY() + $rowHeight > $breakY) {
                    $pdf->AddPage();

                    // Réafficher le titre de la catégorie + en-tête
                    $pdf->SetFont('Arial', 'B', 10);
                    $pdf->Cell(0, 6, to_pdf('Catégorie : ' . $cat['name'] . ' (suite)'), 0, 1, 'L');

                    $pdf->SetFont('Arial', 'B', 9);
                    $pdf->SetFillColor(245, 204, 204);
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->Cell($wCrit, $hLine, to_pdf('Critère'), 1, 0, 'L', true);
                    $pdf->Cell($wNote, $hLine, to_pdf('Note /5'), 1, 1, 'C', true);
                    $pdf->SetFont('Arial', '', 9);
                    $pdf->SetTextColor(0, 0, 0);
                }

                $xBefore = $pdf->GetX();
                $yBefore = $pdf->GetY();

                // Critère (MultiCell avec bordure)
                $pdf->MultiCell($wCrit, $hLine, $critTxt, 1, 'L');
                $yAfter = $pdf->GetY();

                // Cellule note alignée sur toute la hauteur
                $pdf->SetXY($xBefore + $wCrit, $yBefore);
                $pdf->Cell($wNote, $rowHeight, $noteTxt, 1, 0, 'C');

                // Replacer le curseur en début de ligne suivante
                $pdf->SetXY($xBefore, $yAfter);
            }
        } else {
            $pdf->SetFont('Arial', 'I', 9);
            $pdf->Cell($usableWidth, $hLine, to_pdf('Aucun critère renseigné.'), 1, 1, 'L');
        }

        $pdf->Ln(2);
    }
} else {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(0, 6, to_pdf('Aucune note détaillée enregistrée pour cette évaluation.'), 0, 1, 'L');
}

$pdf->Ln(5);

/* ==== Commentaires (bloc texte) ==== */

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, to_pdf('Commentaires de l\'évaluation'), 0, 1, 'L');
$pdf->Ln(1);

$pdf->SetFont('Arial', '', 9);
$commentaires = trim($row['commentaires']);
if ($commentaires === '') {
    $commentaires = '—';
}
$pdf->MultiCell(0, 6, to_pdf($commentaires), 1, 'L');

$pdf->Ln(8);

/* ==== Signature (identique fiche demande / prestataire) ==== */

// Texte bas de page : signature évalué / visa direction
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($usableWidth / 2, 5, to_pdf('Signature de l\'évalué'), 0, 0, 'L');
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
$filename = 'fiche_evaluation_' . $row['id'] . '.pdf';
$pdf->Output('I', $filename);
exit;
