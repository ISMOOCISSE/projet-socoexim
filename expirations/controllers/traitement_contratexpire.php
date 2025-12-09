<?php
// expirations/controllers/traitement_contratexpire.php
// Renvoie en JSON la liste des contrats expirés (tous profils ou filtré)

include('../../php/verify_session.php'); // $link + session

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Session expirée.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée.']);
    exit;
}

$action = $_POST['action'] ?? '';
if ($action !== 'list') {
    echo json_encode(['status' => 'error', 'message' => 'Action invalide.']);
    exit;
}

$q      = trim($_POST['q'] ?? '');
$profil = $_POST['profil'] ?? 'all';

/**
 * Décoder la colonne raccourci_fichier pour renvoyer un vrai chemin exploitable
 * (colonne stockée comme ["dossier/fichier.pdf"])
 */
function buildFileUrl(?string $raw): ?string
{
    if ($raw === null) return null;
    $raw = trim($raw);
    if ($raw === '') return null;

    $path = null;

    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        if (is_array($decoded) && isset($decoded[0]) && is_string($decoded[0])) {
            $path = $decoded[0];
        } elseif (is_string($decoded)) {
            $path = $decoded;
        }
    } else {
        $path = $raw;
    }

    if (!$path) return null;

    $path = ltrim($path, '/'); // on nettoie au cas où
    // vue = /expirations/view_contratexpire.php => les fichiers sont à la racine du projet
    return '../' . $path;
}

/**
 * Récupère tous les contrats expirés pour un profil donné
 */
function addContratsProfil(
    mysqli $link,
    array  &$rows,
    string $profilCode,
    string $profilLabel,
    string $tableContrat,
    string $tablePersonne,
    string $fkField,
    bool   $hasSalaire = true
): void
{
    // --- champs personne (matricule + nom) ---
    // la table "fournisseurs" n'a PAS de colonne "matricule"
    if ($tablePersonne === 'fournisseurs') {
        $fieldsPersonne = "
            '' AS personne_matricule,
            p.name AS personne_name
        ";
    } else {
        $fieldsPersonne = "
            p.matricule AS personne_matricule,
            p.name      AS personne_name
        ";
    }

    $sql = "
        SELECT
            c.id,
            c.matricule_contrat,
            c.nom_du_contrat,
            c.description,
            c.date_expiration_contrat,
            " . ($hasSalaire ? "c.salaire_journalier" : "NULL AS salaire_journalier") . ",
            c.raccourci_fichier,
            c.statut,
            {$fieldsPersonne}
        FROM {$tableContrat} AS c
        INNER JOIN {$tablePersonne} AS p ON p.id = c.{$fkField}
        WHERE c.date_expiration_contrat IS NOT NULL
          AND c.date_expiration_contrat < NOW()
    ";

    if (!$res = $link->query($sql)) {
        // on ne bloque pas tout le traitement si une requête plante
        return;
    }

    while ($r = $res->fetch_assoc()) {
        $rows[] = [
            'id'                     => (int)$r['id'],
            'profil'                 => $profilCode,
            'profil_label'           => $profilLabel,
            'matricule_contrat'      => $r['matricule_contrat'] ?? '',
            'nom_du_contrat'         => $r['nom_du_contrat'] ?? '',
            'description'            => $r['description'] ?? '',
            'date_expiration_contrat'=> $r['date_expiration_contrat'] ?? '',
            'salaire_journalier'     => $hasSalaire ? (int)$r['salaire_journalier'] : null,
            'statut'                 => $r['statut'] ?? '',
            'personne_matricule'     => $r['personne_matricule'] ?? '',
            'personne_name'          => $r['personne_name'] ?? '',
            'file_url'               => buildFileUrl($r['raccourci_fichier'] ?? null),
        ];
    }

    $res->free();
}


$rows = [];

// mapping des profils vers leurs tables
$map = [
    'fournisseurs' => [
        'code'        => 'fournisseurs',
        'label'       => 'Fournisseur',
        'contrat'     => 'fournisseurs_contrat',
        'personne'    => 'fournisseurs',
        'fk'          => 'fournisseurs_id',
        'hasSalaire'  => false,
    ],
    'prestataires' => [
        'code'        => 'prestataires',
        'label'       => 'Prestataire',
        'contrat'     => 'prestataires_contrat',
        'personne'    => 'prestataires',
        'fk'          => 'prestataires_id',
        'hasSalaire'  => true,
    ],
    'ouvriers' => [
        'code'        => 'ouvriers',
        'label'       => 'Ouvrier',
        'contrat'     => 'ouvriers_contrat',
        'personne'    => 'ouvriers',
        'fk'          => 'ouvriers_id',
        'hasSalaire'  => true,
    ],
    'techniciens' => [
        'code'        => 'techniciens',
        'label'       => 'Technicien',
        'contrat'     => 'techniciens_contrat',
        'personne'    => 'techniciens',
        'fk'          => 'techniciens_id',
        'hasSalaire'  => true,
    ],
    'architectes' => [
        'code'        => 'architectes',
        'label'       => 'Architecte',
        'contrat'     => 'architectes_contrat',
        'personne'    => 'architectes',
        'fk'          => 'architectes_id',
        'hasSalaire'  => true,
    ],
    'comptables' => [
        'code'        => 'comptables',
        'label'       => 'Comptable',
        'contrat'     => 'comptables_contrat',
        'personne'    => 'comptables',
        'fk'          => 'comptables_id',
        'hasSalaire'  => true,
    ],
    'gestionnairedestocks' => [
        'code'        => 'gestionnairedestocks',
        'label'       => 'Gestionnaire de stock',
        'contrat'     => 'gestionnairedestocks_contrat',
        'personne'    => 'gestionnairedestocks',
        'fk'          => 'gestionnairedestocks_id',
        'hasSalaire'  => true,
    ],
    'chauffeurs' => [
        'code'        => 'chauffeurs',
        'label'       => 'Chauffeur',
        'contrat'     => 'chauffeurs_contrat',
        'personne'    => 'chauffeurs',
        'fk'          => 'chauffeurs_id',
        'hasSalaire'  => true,
    ],
    'assistantdirections' => [
        'code'        => 'assistantdirections',
        'label'       => 'Assistant de direction',
        'contrat'     => 'assistantdirections_contrat',
        'personne'    => 'assistantdirections',
        'fk'          => 'assistantdirections_id',
        'hasSalaire'  => true,
    ],
    'informaticiens' => [
        'code'        => 'informaticiens',
        'label'       => 'Informaticien',
        'contrat'     => 'informaticiens_contrat',
        'personne'    => 'informaticiens',
        'fk'          => 'informaticiens_id',
        'hasSalaire'  => true,
    ],
];

if ($profil === 'all') {
    foreach ($map as $cfg) {
        addContratsProfil(
            $link,
            $rows,
            $cfg['code'],
            $cfg['label'],
            $cfg['contrat'],
            $cfg['personne'],
            $cfg['fk'],
            $cfg['hasSalaire']
        );
    }
} elseif (isset($map[$profil])) {
    $cfg = $map[$profil];
    addContratsProfil(
        $link,
        $rows,
        $cfg['code'],
        $cfg['label'],
        $cfg['contrat'],
        $cfg['personne'],
        $cfg['fk'],
        $cfg['hasSalaire']
    );
}

// filtre recherche côté PHP (sur tous les champs utiles)
if ($q !== '') {
    $needle = mb_strtolower($q, 'UTF-8');
    $rows = array_values(array_filter($rows, function ($r) use ($needle) {
        $text = mb_strtolower(
            ($r['matricule_contrat'] ?? '') . ' ' .
            ($r['nom_du_contrat'] ?? '') . ' ' .
            ($r['description'] ?? '') . ' ' .
            ($r['personne_name'] ?? '') . ' ' .
            ($r['personne_matricule'] ?? '') . ' ' .
            ($r['profil_label'] ?? ''),
            'UTF-8'
        );
        return $text === '' ? false : (mb_strpos($text, $needle) !== false);
    }));
}

// tri par date d’expiration (du plus récent au plus ancien)
usort($rows, function ($a, $b) {
    $da = $a['date_expiration_contrat'] ?? '';
    $db = $b['date_expiration_contrat'] ?? '';
    // dates au format YYYY-MM-DD HH:MM:SS => tri lexicographique OK
    return strcmp($db, $da);
});

echo json_encode([
    'status' => 'success',
    'rows'   => $rows,
]);
