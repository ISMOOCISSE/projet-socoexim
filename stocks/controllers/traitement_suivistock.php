<?php
// stocks/controllers/traitement_suivistock.php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok, $msg, $extra = []) {
  echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) out(false, 'Utilisateur non authentifié.');

$action = $_POST['action'] ?? '';

/* ============================================================
 * 1) Liste des matériels (stock faible <= 20)
 * ============================================================ */
if ($action === 'materiaux_list') {
  $q        = trim($_POST['q'] ?? '');
  $page     = max(1, (int)($_POST['page'] ?? 1));
  $perPage  = min(max((int)($_POST['per_page'] ?? 20), 5), 100); // 20 par défaut
  $offset   = ($page - 1) * $perPage;
  $limit    = $perPage + 1; // on récupère 1 de plus pour savoir s'il y a une suite

  // On ne prend que les matériaux dont le stock est <= 20
  $sql = "SELECT m.id,
                 m.name,
                 m.unite,
                 m.description,
                 m.stock,
                 c.name AS categorie
          FROM materiaux m
          LEFT JOIN materiaux_categories c ON c.id = m.categorie_id
          WHERE m.stock <= 20";

  $params = [];
  $types  = '';

  if ($q !== '') {
    $sql .= " AND (m.name LIKE ? OR c.name LIKE ?)";
    $like = "%$q%";
    $params[] = &$like;
    $params[] = &$like;
    $types   .= 'ss';
  }

  $sql .= " ORDER BY m.name ASC
            LIMIT ? OFFSET ?";

  $params[] = &$limit;
  $params[] = &$offset;
  $types   .= 'ii';

  $rows = [];
  $hasMore = false;

  if ($stmt = mysqli_prepare($link, $sql)) {
    array_unshift($params, $types);
    call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $params));

    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $rows[] = [
        'id'         => (int)$r['id'],
        'name'       => $r['name'],
        'unite'      => $r['unite'],
        'description'=> $r['description'],
        'stock'      => (int)$r['stock'],
        'categorie'  => $r['categorie'],
      ];
    }
    mysqli_stmt_close($stmt);
  }

  if (count($rows) > $perPage) {
    $hasMore = true;
    array_pop($rows); // on enlève le +1
  }

  out(true, 'OK', [
    'rows'     => $rows,
    'page'     => $page,
    'has_more' => $hasMore,
  ]);
}


/* ============================================================
 * 2) Statistiques stock pour un matériel
 * ============================================================ */
if ($action === 'stats') {
  $materiaux_id = (int)($_POST['materiaux_id'] ?? 0);
  if ($materiaux_id <= 0) out(false, 'Matériel invalide.');

  /* ====== Matériel ====== */
  $materiel = null;
  if ($st = mysqli_prepare($link, "SELECT m.id,m.name,m.unite,m.description,m.stock,
                                          c.name AS categorie
                                   FROM materiaux m
                                   LEFT JOIN materiaux_categories c ON c.id=m.categorie_id
                                   WHERE m.id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $materiel = mysqli_fetch_assoc($res) ?: null;
    mysqli_stmt_close($st);
  }
  if (!$materiel) out(false, 'Matériel introuvable.');

  /* ====== Agrégats bons de commande ====== */
  $bcAgg = ['nb_total'=>0,'nb_valide'=>0,'qt_cmd'=>0,'val_cmd'=>0];
  if ($st = mysqli_prepare(
        $link,
        "SELECT
            COUNT(*) AS nb_total,
            SUM(CASE WHEN statut='valider' THEN 1 ELSE 0 END) AS nb_valide,
            SUM(CASE WHEN statut='valider' THEN quantite_demander ELSE 0 END) AS qt_cmd,
            SUM(CASE WHEN statut='valider' THEN quantite_demander * prix_unitaire ELSE 0 END) AS val_cmd
         FROM fournisseurs_bondecommandemateriaux
         WHERE materiaux_id=?"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($row = mysqli_fetch_assoc($res)) {
      $bcAgg['nb_total'] = (int)($row['nb_total'] ?? 0);
      $bcAgg['nb_valide']= (int)($row['nb_valide'] ?? 0);
      $bcAgg['qt_cmd']   = (int)($row['qt_cmd']    ?? 0);
      $bcAgg['val_cmd']  = (int)($row['val_cmd']   ?? 0);
    }
    mysqli_stmt_close($st);
  }

  /* ====== Détail BC (pour listes + valeur réceptionnée) ====== */
  $bcRows = [];
  if ($st = mysqli_prepare(
        $link,
        "SELECT b.id,b.numerobon,b.date,b.quantite_demander,b.prix_unitaire,b.statut,
                ch.name AS chantier_name,
                f.name  AS fournisseur_name
         FROM fournisseurs_bondecommandemateriaux b
         LEFT JOIN chantiers   ch ON ch.id=b.chantier_id
         LEFT JOIN fournisseurs f ON f.id=b.fournisseur_id
         WHERE b.materiaux_id=?
         ORDER BY b.date DESC,b.id DESC"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $bcRows[] = [
        'id'               => (int)$r['id'],
        'numerobon'        => $r['numerobon'],
        'date'             => $r['date'],
        'quantite_demander'=> (int)$r['quantite_demander'],
        'prix_unitaire'    => (int)$r['prix_unitaire'],
        'statut'           => $r['statut'],
        'chantier_name'    => $r['chantier_name'],
        'fournisseur_name' => $r['fournisseur_name'],
      ];
    }
    mysqli_stmt_close($st);
  }

  /* ====== Agrégats réceptions ====== */
  $brAgg = ['nb_total'=>0,'qt_recu'=>0];
  if ($st = mysqli_prepare(
        $link,
        "SELECT
            COUNT(*) AS nb_total,
            SUM(CASE WHEN statut='receptionner' THEN quantite_recu ELSE 0 END) AS qt_recu
         FROM bondereception_materiaux
         WHERE materiaux_id=?"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($row = mysqli_fetch_assoc($res)) {
      $brAgg['nb_total'] = (int)($row['nb_total'] ?? 0);
      $brAgg['qt_recu']  = (int)($row['qt_recu']  ?? 0);
    }
    mysqli_stmt_close($st);
  }

  /* ====== Détail réceptions ====== */
  $brRows = [];
  if ($st = mysqli_prepare(
        $link,
        "SELECT r.id,r.numerobon,r.date,
                r.quantite_demander,r.quantite_recu,r.statut,
                ch.name AS chantier_name,
                f.name  AS fournisseur_name
         FROM bondereception_materiaux r
         LEFT JOIN chantiers   ch ON ch.id=r.chantier_id
         LEFT JOIN fournisseurs f ON f.id=r.fournisseur_id
         WHERE r.materiaux_id=?
         ORDER BY r.date DESC,r.id DESC"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $brRows[] = [
        'id'               => (int)$r['id'],
        'numerobon'        => $r['numerobon'],
        'date'             => $r['date'],
        'quantite_demander'=> (int)$r['quantite_demander'],
        'quantite_recu'    => (int)$r['quantite_recu'],
        'statut'           => $r['statut'],
        'chantier_name'    => $r['chantier_name'],
        'fournisseur_name' => $r['fournisseur_name'],
      ];
    }
    mysqli_stmt_close($st);
  }

  /* ====== Sorties ====== */
  $bsAgg = ['nb_sortie'=>0,'qt_sortie'=>0];
  if ($st = mysqli_prepare(
        $link,
        "SELECT COUNT(*) AS nb_sortie,
                SUM(quantite_recu) AS qt_sortie
         FROM bondesortie
         WHERE materiaux_id=?"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($row = mysqli_fetch_assoc($res)) {
      $bsAgg['nb_sortie'] = (int)($row['nb_sortie'] ?? 0);
      $bsAgg['qt_sortie'] = (int)($row['qt_sortie'] ?? 0);
    }
    mysqli_stmt_close($st);
  }

  $bsRows = [];
  if ($st = mysqli_prepare(
        $link,
        "SELECT s.id,s.numerobon,s.date,
                s.quantite_demander,s.quantite_recu,
                ch.name AS chantier_name
         FROM bondesortie s
         LEFT JOIN chantiers ch ON ch.id=s.chantier_id
         WHERE s.materiaux_id=?
         ORDER BY s.date DESC,s.id DESC"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $bsRows[] = [
        'id'               => (int)$r['id'],
        'numerobon'        => $r['numerobon'],
        'date'             => $r['date'],
        'quantite_demander'=> (int)$r['quantite_demander'],
        'quantite_recu'    => (int)$r['quantite_recu'],
        'chantier_name'    => $r['chantier_name'],
      ];
    }
    mysqli_stmt_close($st);
  }

  /* ====== Retours ====== */
  $brtAgg = ['nb_retour'=>0,'qt_retour'=>0];
  if ($st = mysqli_prepare(
        $link,
        "SELECT COUNT(*) AS nb_retour,
                SUM(quantite_recu) AS qt_retour
         FROM bonderetour
         WHERE materiaux_id=?"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($row = mysqli_fetch_assoc($res)) {
      $brtAgg['nb_retour'] = (int)($row['nb_retour'] ?? 0);
      $brtAgg['qt_retour'] = (int)($row['qt_retour'] ?? 0);
    }
    mysqli_stmt_close($st);
  }

  $brtRows = [];
  if ($st = mysqli_prepare(
        $link,
        "SELECT r.id,r.numerobon,r.date,
                r.quantite_demander,r.quantite_recu,
                ch.name AS chantier_name
         FROM bonderetour r
         LEFT JOIN chantiers ch ON ch.id=r.chantier_id
         WHERE r.materiaux_id=?
         ORDER BY r.date DESC,r.id DESC"
      )) {
    mysqli_stmt_bind_param($st,'i',$materiaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
      $brtRows[] = [
        'id'               => (int)$r['id'],
        'numerobon'        => $r['numerobon'],
        'date'             => $r['date'],
        'quantite_demander'=> (int)$r['quantite_demander'],
        'quantite_recu'    => (int)$r['quantite_recu'],
        'chantier_name'    => $r['chantier_name'],
      ];
    }
    mysqli_stmt_close($st);
  }

  /* ====== Valeur réceptionnée (répartition FIFO sur BC validés) ====== */
  $val_receptionnee = 0;
  $orderStock = [];
  foreach ($bcRows as $bc) {
    if ($bc['statut'] === 'valider') {
      $orderStock[] = [
        'reste' => (int)$bc['quantite_demander'],
        'prix'  => (int)$bc['prix_unitaire'],
      ];
    }
  }

  $brForCalc = $brRows;
  usort($brForCalc, function($a,$b){
    return strcmp($a['date'].$a['id'], $b['date'].$b['id']);
  });

  foreach ($brForCalc as $rec) {
    if ($rec['statut'] !== 'receptionner') continue;
    $q = (int)$rec['quantite_recu'];
    while ($q > 0 && !empty($orderStock)) {
      $cur =& $orderStock[0];
      $take = min($q, $cur['reste']);
      $val_receptionnee += $take * $cur['prix'];
      $q          -= $take;
      $cur['reste'] -= $take;
      if ($cur['reste'] <= 0) array_shift($orderStock);
      unset($cur);
    }
  }

  /* ====== Calculs finaux ====== */
  $qt_cmd    = (int)$bcAgg['qt_cmd'];
  $qt_recu   = (int)$brAgg['qt_recu'];
  $qt_sortie = (int)$bsAgg['qt_sortie'];
  $qt_retour = (int)$brtAgg['qt_retour'];

  $stock_theorique = $qt_recu - $qt_sortie + $qt_retour;
  $stock_bdd       = (int)$materiel['stock'];
  $ecart_stock     = $stock_theorique - $stock_bdd;

  $qt_consomme = $qt_sortie - $qt_retour;
  $taux_conso  = ($qt_recu > 0) ? round($qt_consomme * 100 / $qt_recu, 1) : 0.0;

  $payload = [
    'materiel' => [
      'id'         => (int)$materiel['id'],
      'name'       => $materiel['name'],
      'unite'      => $materiel['unite'],
      'description'=> $materiel['description'],
      'categorie'  => $materiel['categorie'],
      'stock'      => $stock_bdd,
    ],
    'resume' => [
      'nb_bc_total'     => $bcAgg['nb_total'],
      'nb_bc_valide'    => $bcAgg['nb_valide'],
      'nb_br_total'     => $brAgg['nb_total'],
      'nb_sortie_total' => $bsAgg['nb_sortie'],
      'nb_retour_total' => $brtAgg['nb_retour'],
      'qt_commande'     => $qt_cmd,
      'qt_receptionnee' => $qt_recu,
      'qt_sortie'       => $qt_sortie,
      'qt_retour'       => $qt_retour,
      'val_commande'    => $bcAgg['val_cmd'], 
      'val_receptionnee'=> $val_receptionnee,
      'stock_theorique' => $stock_theorique,
      'stock_bdd'       => $stock_bdd,
      'ecart_stock'     => $ecart_stock,
      'qt_consomme'     => $qt_consomme,
      'taux_conso'      => $taux_conso,
    ],
    // l'ancien bloc "chart" n'est plus utilisé côté JS pour le seuil,
    // mais on peut le laisser si besoin futur
    'chart' => [
      'labels' => ['Commandé','Reçu','Sorti','Retourné','Stock théorique','Stock en base'],
      'values' => [$qt_cmd,$qt_recu,$qt_sortie,$qt_retour,$stock_theorique,$stock_bdd],
    ],
    'bons' => [
      'commandes' => $bcRows,
      'receptions'=> $brRows,
      'sorties'   => $bsRows,
      'retours'   => $brtRows,
    ],
  ];

  out(true, 'OK', $payload);
}

/* Action inconnue */
out(false, 'Action inconnue.');
