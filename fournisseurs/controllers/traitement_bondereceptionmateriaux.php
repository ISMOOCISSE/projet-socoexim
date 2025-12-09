<?php
// cataloguebons/controllers/traitement_bondereception_materiaux.php
// JSON API — Bon de réception : create / list / get / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../php/socoexim_db.php'; // $link

function out($ok, $msg, $extra = []) {
  echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$action = $_POST['action'] ?? '';
// Bon de commande actuellement sélectionné (via la vue de vérification)
$CURRENT_BC_ID = (int)($_SESSION['selected_bondecommandemateriaux_id'] ?? 0); 

function normalize_photo_user($p){
  $p = trim((string)$p);
  if ($p === '') return '../img/user.png';
  if (preg_match('~^https?://~i', $p)) return $p;
  if ($p[0] == '/') return '..' . $p;
  return '../' . ltrim($p, '/');
}

/**
 * Ajuste le stock du matériau.
 *
 * - On retire l'ancienne quantité (si > 0)
 * - On ajoute la nouvelle quantité (si > 0)
 *
 * Utilisé pour:
 *   - CREATE : ancien = 0, nouveau = quantite_recu saisie
 *   - UPDATE : ancien = ancienne quantite_recu, nouveau = nouvelle quantite_recu
 *   - DELETE : ancien = ancienne quantite_recu, nouveau = 0
 */
function ajuster_stock_materiau(mysqli $link, $ancienMaterielId, $ancienneQte, $nouveauMaterielId, $nouvelleQte) {
  $ancienMaterielId  = (int)$ancienMaterielId;
  $nouveauMaterielId = (int)$nouveauMaterielId;
  $ancienneQte       = max(0, (int)$ancienneQte);
  $nouvelleQte       = max(0, (int)$nouvelleQte);

  // Retirer l'ancien stock (avant modification ou suppression)
  if ($ancienMaterielId > 0 && $ancienneQte > 0) {
    if ($st = mysqli_prepare($link,
      "UPDATE materiaux
       SET stock = GREATEST(stock - ?, 0)
       WHERE id = ?"
    )) {
      mysqli_stmt_bind_param($st, 'ii', $ancienneQte, $ancienMaterielId);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
  }

  // Ajouter le nouveau stock (création ou nouvelle quantité reçue)
  if ($nouveauMaterielId > 0 && $nouvelleQte > 0) {
    if ($st = mysqli_prepare($link,
      "UPDATE materiaux
       SET stock = stock + ?
       WHERE id = ?"
    )) {
      mysqli_stmt_bind_param($st, 'ii', $nouvelleQte, $nouveauMaterielId);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
  }
}


/**
 * Recalcule le statut de réception pour TOUTES les lignes de réception
 * liées à un même bon de commande (bondecommandemateriaux_id).
 *
 * Règle métier :
 *   - Quantité demandée : table des BC
 *       fournisseurs_bondecommandemateriaux.quantite_demander
 *   - Quantité reçue totale : somme des lignes de réception
 *       SUM(bondereception_materiaux.quantite_recu)
 *
 *   Si total_recu >= quantite_demander  => statut = 'receptionner', credit = '0'
 *   Sinon                               => statut = 'attente',      credit = '1'
 */
function recalculer_statut_reception(mysqli $link, $bondecommandemateriaux_id) {
  $bondecommandemateriaux_id = (int)$bondecommandemateriaux_id;
  if ($bondecommandemateriaux_id <= 0) {
    return;
  }

  /* 1) Quantité demandée sur le bon de commande */
  $qDemande = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT quantite_demander
     FROM fournisseurs_bondecommandemateriaux
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st, 'i', $bondecommandemateriaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
      $qDemande = (int)$row['quantite_demander'];
    }
    mysqli_stmt_close($st);
  }

  // Si le BC est mal renseigné, on ne fait rien
  if ($qDemande <= 0) {
    return;
  }

  /* 2) Somme des quantités réellement reçues sur tous les bons de réception */
  $totalRecu = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT COALESCE(SUM(quantite_recu), 0) AS total_recu
     FROM bondereception_materiaux
     WHERE bondecommandemateriaux_id = ?"
  )) {
    mysqli_stmt_bind_param($st, 'i', $bondecommandemateriaux_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
      $totalRecu = (int)$row['total_recu'];
    }
    mysqli_stmt_close($st);
  }

  /* 3) Nouveau statut global pour ce bon de commande */
  $newStatut = ($totalRecu >= $qDemande) ? 'receptionner' : 'attente';
  $newCredit = ($newStatut === 'receptionner') ? '0' : '1';

  /* 4) Application du statut sur toutes les lignes de réception liées */
  if ($st = mysqli_prepare(
    $link,
    "UPDATE bondereception_materiaux
     SET statut = ?, credit = ?
     WHERE bondecommandemateriaux_id = ?"
  )) {
    mysqli_stmt_bind_param($st, 'ssi', $newStatut, $newCredit, $bondecommandemateriaux_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
  }
}


/* ===== CREATE ===== */
if ($action === 'create') {
  $users_id = (int)($_POST['users_id'] ?? ($_SESSION['user_id'] ?? 0));
  if ($users_id <= 0) out(false, 'Utilisateur non authentifié.');

  $date     = trim($_POST['date'] ?? '');
  $chant    = (int)($_POST['chantier_id'] ?? 0);
  $mat      = (int)($_POST['materiaux_id'] ?? 0);
  $four     = (int)($_POST['fournisseur_id'] ?? 0);
  $qd       = (int)($_POST['quantite_demander'] ?? 0);
  $qr       = (int)($_POST['quantite_recu'] ?? 0);
  $desc     = trim($_POST['description'] ?? '');
  // On stocke le matricule dans receptionner_par
  $recpar   = trim($_POST['receptionner_par'] ?? '');
  $bonCmdId = $CURRENT_BC_ID;

  $errs = [];
  if ($bonCmdId <= 0) $errs[] = 'Bon de commande requis.';
  if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if ($chant <= 0) $errs[] = 'Chantier requis.';
  if ($mat   <= 0) $errs[] = 'Matériau requis.';
  if ($four  <= 0) $errs[] = 'Fournisseur requis.';
  if ($qd    <= 0) $errs[] = 'Quantité demandée ≥ 1.';
  if ($qr    <  0) $errs[] = 'Quantité reçue ne peut pas être négative.';
  if ($qr    >  $qd) $errs[] = 'Quantité reçue ne doit pas dépasser la quantité demandée.';
  if ($errs) out(false, implode("\n", $errs));

  // Au moment de la création, on met par défaut le statut à 'attente'.
  // Le statut réel (attente / receptionner) sera recalculé globalement
  // en fonction de la SOMME des quantités reçues pour ce bon de commande.
  $statut = 'attente';

  // numerobon auto NNN/AAAA (par année) sur la table bondereception_materiaux
  $yr  = date('Y');
  $seq = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT MAX(CAST(SUBSTRING_INDEX(numerobon,'/',1) AS UNSIGNED)) AS mx
     FROM bondereception_materiaux
     WHERE numerobon LIKE CONCAT('%/', ?)"
  )) {
    mysqli_stmt_bind_param($st, 's', $yr);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if ($rs && ($row = mysqli_fetch_assoc($rs))) $seq = (int)$row['mx'];
    mysqli_stmt_close($st);
  }
  $seq++;
  $numerobon = str_pad((string)$seq, 3, '0', STR_PAD_LEFT) . '/' . $yr;

  $sql = "INSERT INTO bondereception_materiaux
          (bondecommandemateriaux_id, users_id, numerobon, `date`, chantier_id, materiaux_id, fournisseur_id,
           quantite_demander, quantite_recu, statut, description, receptionner_par)
          VALUES (?, ?, ?, NULLIF(?,''), ?, ?, ?, ?, ?, ?, NULLIF(?,''), NULLIF(?,''))";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param(
      $st,
      'iissiiiiisss',
      $bonCmdId,
      $users_id,
      $numerobon,
      $date,
      $chant,
      $mat,
      $four,
      $qd,
      $qr,
      $statut,
      $desc,
      $recpar
    );

    $ok  = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    $id  = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    // 1) Mise à jour du stock du matériau : on ajoute la quantité reçue saisie
    ajuster_stock_materiau($link, 0, 0, $mat, $qr);

    // 2) Recalcul du statut global de réception pour ce bon de commande
    recalculer_statut_reception($link, $bonCmdId);

    out(true, 'Créé.', ['id' => $id, 'numerobon' => $numerobon]);
  }
  out(false, 'Erreur SQL.');
}

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  if ($CURRENT_BC_ID <= 0) {
    // Pas de bon de commande en session -> liste vide
    out(true, 'OK', ['rows' => []]);
  }

  // Sous-requête inventaire des profils (pour retrouver le nom du réceptionneur via son matricule)
  $subProfils = "
      SELECT matricule, name, photo FROM architectes
      UNION ALL
      SELECT matricule, name, photo FROM prestataires
      UNION ALL
      SELECT matricule, name, photo FROM ouvriers
      UNION ALL
      SELECT matricule, name, photo FROM techniciens
      UNION ALL
      SELECT matricule, name, photo FROM comptables
      UNION ALL
      SELECT matricule, name, photo FROM gestionnairedestocks
      UNION ALL
      SELECT matricule, name, photo FROM chauffeurs
      UNION ALL
      SELECT matricule, name, photo FROM assistantdirections
      UNION ALL
      SELECT matricule, name, photo FROM informaticiens
  ";

  $sql = "
    SELECT
      b.id,
      b.bondecommandemateriaux_id,
      b.users_id,
      b.numerobon,
      b.`date`,
      b.chantier_id,
      b.materiaux_id,
      b.fournisseur_id,
      b.quantite_demander,
      b.quantite_recu,
      b.statut,
      b.description,
      b.receptionner_par,
      b.update_at,
      b.credit,
      c.name        AS chantier_name,
      m.name        AS materiel_name,
      m.unite       AS materiel_unite,
      f.name        AS fournisseur_name,
      f.photo       AS fournisseur_photo,
      p.name        AS receptionner_nom,
      CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
    FROM bondereception_materiaux b
    LEFT JOIN chantiers c    ON c.id = b.chantier_id
    LEFT JOIN materiaux m    ON m.id = b.materiaux_id
    LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
    LEFT JOIN ($subProfils) p ON p.matricule = b.receptionner_par
    LEFT JOIN users u        ON u.id = b.users_id
    WHERE b.bondecommandemateriaux_id = ?
      AND (? = ''
           OR b.numerobon        LIKE ?
           OR c.name             LIKE ?
           OR m.name             LIKE ?
           OR f.name             LIKE ?
           OR p.name             LIKE ?
           OR b.receptionner_par LIKE ?)
    ORDER BY b.update_at DESC, b.id DESC
    LIMIT 800
  ";

  if ($st = mysqli_prepare($link, $sql)) {
    $like = '%' . $q . '%';
    mysqli_stmt_bind_param(
      $st,
      'isssssss',
      $CURRENT_BC_ID,
      $q,
      $like,
      $like,
      $like,
      $like,
      $like,
      $like
    );

    mysqli_stmt_execute($st);
    $res  = mysqli_stmt_get_result($st);
    $rows = [];
    while ($r = $res->fetch_assoc()) {
      $rows[] = [
        'id'                       => (int)$r['id'],
        'bondecommandemateriaux_id'=> (int)$r['bondecommandemateriaux_id'],
        'users_id'                 => (int)$r['users_id'],
        'numerobon'                => (string)$r['numerobon'],
        'date'                     => (string)$r['date'],
        'chantier_id'              => (int)$r['chantier_id'],
        'materiaux_id'             => (int)$r['materiaux_id'],
        'fournisseur_id'           => (int)$r['fournisseur_id'],
        'quantite_demander'        => (int)$r['quantite_demander'],
        'quantite_recu'            => (int)$r['quantite_recu'],
        'statut'                   => (string)($r['statut'] ?? 'attente'),
        'description'              => (string)($r['description'] ?? ''),
        'receptionner_par'         => (string)($r['receptionner_par'] ?? ''), // matricule
        'chantier'                 => (string)($r['chantier_name'] ?? ''),
        'materiel'                 => (string)($r['materiel_name'] ?? ''),
        'unite'                    => (string)($r['materiel_unite'] ?? ''),
        'fournisseur'              => (string)($r['fournisseur_name'] ?? ''),
        // avatar = photo du fournisseur
        'user_photo'               => normalize_photo_user($r['fournisseur_photo'] ?? ''),
        'receptionner_nom'         => (string)($r['receptionner_nom'] ?? ''),
        'enregistre_par_nom'       => (string)($r['enregistre_par_nom'] ?? ''),
        'update_at'                => (string)($r['update_at'] ?? ''),
        'credit'                   => (string)($r['credit'] ?? '')
      ];
    }
    mysqli_stmt_close($st);
    out(true, 'OK', ['rows' => $rows]);
  }
  out(false, 'Erreur SQL.');
}

/* ===== GET (one) ===== */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  $subProfils = "
      SELECT matricule, name, photo FROM architectes
      UNION ALL
      SELECT matricule, name, photo FROM prestataires
      UNION ALL
      SELECT matricule, name, photo FROM ouvriers
      UNION ALL
      SELECT matricule, name, photo FROM techniciens
      UNION ALL
      SELECT matricule, name, photo FROM comptables
      UNION ALL
      SELECT matricule, name, photo FROM gestionnairedestocks
      UNION ALL
      SELECT matricule, name, photo FROM chauffeurs
      UNION ALL
      SELECT matricule, name, photo FROM assistantdirections
      UNION ALL
      SELECT matricule, name, photo FROM informaticiens
  ";

  $sql = "
    SELECT
      b.*,
      c.name  AS chantier_name,
      m.name  AS materiel_name,
      m.unite AS materiel_unite,
      f.name  AS fournisseur_name,
      f.photo AS fournisseur_photo,
      p.name  AS receptionner_nom,
      CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
    FROM bondereception_materiaux b
    LEFT JOIN chantiers c    ON c.id = b.chantier_id
    LEFT JOIN materiaux m    ON m.id = b.materiaux_id
    LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
    LEFT JOIN ($subProfils) p ON p.matricule = b.receptionner_par
    LEFT JOIN users u        ON u.id = b.users_id
    WHERE b.id = ? LIMIT 1
  ";
  if (!($st = mysqli_prepare($link, $sql))) out(false, 'Erreur SQL.');
  mysqli_stmt_bind_param($st, 'i', $id);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $r   = $res ? mysqli_fetch_assoc($res) : null;
  mysqli_stmt_close($st);
  if (!$r) out(false, 'Introuvable.');

  $row = [
    'id'                       => (int)$r['id'],
    'bondecommandemateriaux_id'=> (int)$r['bondecommandemateriaux_id'],
    'users_id'                 => (int)$r['users_id'],
    'numerobon'                => (string)$r['numerobon'],
    'date'                     => (string)$r['date'],
    'chantier_id'              => (int)$r['chantier_id'],
    'materiaux_id'             => (int)$r['materiaux_id'],
    'fournisseur_id'           => (int)$r['fournisseur_id'],
    'quantite_demander'        => (int)$r['quantite_demander'],
    'quantite_recu'            => (int)$r['quantite_recu'],
    'statut'                   => (string)($r['statut'] ?? 'attente'),
    'description'              => (string)($r['description'] ?? ''),
    // on stocke toujours le matricule dans la colonne receptionner_par
    'receptionner_par'         => (string)($r['receptionner_par'] ?? ''),
    'chantier'                 => (string)($r['chantier_name'] ?? ''),
    'materiel'                 => (string)($r['materiel_name'] ?? ''),
    'unite'                    => (string)($r['materiel_unite'] ?? ''),
    'fournisseur'              => (string)($r['fournisseur_name'] ?? ''),
    // avatar = photo du fournisseur
    'user_photo'               => normalize_photo_user($r['fournisseur_photo'] ?? ''),
    'receptionner_nom'         => (string)($r['receptionner_nom'] ?? ''),
    'enregistre_par_nom'       => (string)($r['enregistre_par_nom'] ?? ''),
    'update_at'                => (string)($r['update_at'] ?? ''),
    'credit'                   => (string)($r['credit'] ?? '')
  ];
  out(true, 'OK', ['row' => $row]);
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  // On récupère l'ancienne ligne pour pouvoir corriger le stock et recalculer le statut
  $old = null;
  if ($st0 = mysqli_prepare(
    $link,
    "SELECT bondecommandemateriaux_id, materiaux_id, quantite_recu
     FROM bondereception_materiaux
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $res0 = mysqli_stmt_get_result($st0);
    $old  = $res0 ? mysqli_fetch_assoc($res0) : null;
    mysqli_stmt_close($st0);
  }
  if (!$old) out(false, 'Ligne de réception introuvable.');

  $oldBonCmdId = (int)($old['bondecommandemateriaux_id'] ?? 0);
  $oldMatId    = (int)($old['materiaux_id'] ?? 0);
  $oldQr       = (int)($old['quantite_recu'] ?? 0);

  $date   = trim($_POST['date'] ?? '');
  $chant  = (int)($_POST['chantier_id'] ?? 0);
  $mat    = (int)($_POST['materiaux_id'] ?? 0);
  $four   = (int)($_POST['fournisseur_id'] ?? 0);
  $qd     = (int)($_POST['quantite_demander'] ?? 0);
  $qr     = (int)($_POST['quantite_recu'] ?? 0);
  $desc   = trim($_POST['description'] ?? '');
  // toujours matricule dans receptionner_par
  $recpar = trim($_POST['receptionner_par'] ?? '');

  $errs = [];
  if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if ($chant <= 0) $errs[] = 'Chantier requis.';
  if ($mat   <= 0) $errs[] = 'Matériau requis.';
  if ($four  <= 0) $errs[] = 'Fournisseur requis.';
  if ($qd    <= 0) $errs[] = 'Quantité demandée ≥ 1.';
  if ($qr    <  0) $errs[] = 'Quantité reçue ne peut pas être négative.';
  if ($qr    >  $qd) $errs[] = 'Quantité reçue ne doit pas dépasser la quantité demandée.';
  if ($errs) out(false, implode("\n", $errs));

  // Le statut sera recalculé globalement après la mise à jour
  $statut = 'attente';

  $sql = "UPDATE bondereception_materiaux
          SET `date` = NULLIF(?,''), chantier_id = ?, materiaux_id = ?, fournisseur_id = ?,
              quantite_demander = ?, quantite_recu = ?, statut = ?,
              description = NULLIF(?,''), receptionner_par = NULLIF(?,''), update_at = CURRENT_TIMESTAMP
          WHERE id = ? LIMIT 1";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param(
      $st,
      'siiiiisssi',
      $date,
      $chant,
      $mat,
      $four,
      $qd,
      $qr,
      $statut,
      $desc,
      $recpar,
      $id
    );
    $ok  = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    // 1) Mise à jour du stock du matériau (on applique le delta entre ancien et nouveau)
    ajuster_stock_materiau($link, $oldMatId, $oldQr, $mat, $qr);

    // 2) Recalcul du statut global de réception pour ce bon de commande
    $bcId = $oldBonCmdId > 0 ? $oldBonCmdId : $CURRENT_BC_ID;
    if ($bcId > 0) {
      recalculer_statut_reception($link, $bcId);
    }

    out(true, 'Mis à jour.');
  }
  out(false, 'Erreur SQL.');
}

/* ===== DELETE ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  // On récupère l'ancienne ligne pour corriger le stock et le statut
  $old = null;
  if ($st0 = mysqli_prepare(
    $link,
    "SELECT bondecommandemateriaux_id, materiaux_id, quantite_recu
     FROM bondereception_materiaux
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $res0 = mysqli_stmt_get_result($st0);
    $old  = $res0 ? mysqli_fetch_assoc($res0) : null;
    mysqli_stmt_close($st0);
  }

  if ($st = mysqli_prepare($link, "DELETE FROM bondereception_materiaux WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($st, 'i', $id);
    $ok  = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);

    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    if ($old) {
      $oldBonCmdId = (int)($old['bondecommandemateriaux_id'] ?? 0);
      $oldMatId    = (int)($old['materiaux_id'] ?? 0);
      $oldQr       = (int)($old['quantite_recu'] ?? 0);

      // 1) On retire du stock la quantité qui était associée à cette ligne
      ajuster_stock_materiau($link, $oldMatId, $oldQr, 0, 0);

      // 2) Et on recalcule le statut du bon de commande
      if ($oldBonCmdId > 0) {
        recalculer_statut_reception($link, $oldBonCmdId);
      }
    }

    out(true, 'Supprimé.');
  }

  out(false, 'Erreur SQL.');
}

out(false, 'Action inconnue.');
