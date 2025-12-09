<?php
// fournisseurs/controllers/traitement_bondereceptionoutil.php
// JSON API — Bon de réception OUTIL : create / list / get / update / delete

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

// Bon de commande OUTIL actuellement sélectionné (via la vue de vérification)
$CURRENT_BC_ID = (int)($_SESSION['selected_bondecommandeoutil_id'] ?? 0);

function normalize_photo_user($p){ 
  $p = trim((string)$p);
  if ($p === '') return '../img/user.png';
  if (preg_match('~^https?://~i', $p)) return $p;
  if ($p[0] == '/') return '..' . $p;
  return '../' . ltrim($p, '/');
}

/**
 * Ajuste le stock de l'OUTIL.
 *
 * - On retire l'ancienne quantité (si > 0)
 * - On ajoute la nouvelle quantité (si > 0)
 *
 * Utilisé pour:
 *   - CREATE : ancien = 0, nouveau = quantite_recu saisie
 *   - UPDATE : ancien = ancienne quantite_recu, nouveau = nouvelle quantite_recu
 *   - DELETE : ancien = ancienne quantite_recu, nouveau = 0
 */
function ajuster_stock_outil(mysqli $link, $ancienOutilId, $ancienneQte, $nouvelOutilId, $nouvelleQte) {
  $ancienOutilId  = (int)$ancienOutilId;
  $nouvelOutilId  = (int)$nouvelOutilId;
  $ancienneQte    = max(0, (int)$ancienneQte);
  $nouvelleQte    = max(0, (int)$nouvelleQte);

  // Retirer l'ancien stock
  if ($ancienOutilId > 0 && $ancienneQte > 0) {
    if ($st = mysqli_prepare($link,
      "UPDATE outils
       SET stock = GREATEST(stock - ?, 0)
       WHERE id = ?"
    )) {
      mysqli_stmt_bind_param($st, 'ii', $ancienneQte, $ancienOutilId);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
  }

  // Ajouter le nouveau stock
  if ($nouvelOutilId > 0 && $nouvelleQte > 0) {
    if ($st = mysqli_prepare($link,
      "UPDATE outils
       SET stock = stock + ?
       WHERE id = ?"
    )) {
      mysqli_stmt_bind_param($st, 'ii', $nouvelleQte, $nouvelOutilId);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    }
  }
}

/**
 * Recalcule le statut de réception pour TOUTES les lignes de réception
 * liées à un même bon de commande outil (bondecommandeoutil_id).
 *
 * Règle métier :
 *   - Quantité demandée : table des BC
 *       fournisseurs_bondecommandeoutil.quantite_demander
 *   - Quantité reçue totale : somme des lignes de réception
 *       SUM(bondereception_outil.quantite_recu)
 *
 *   Si total_recu >= quantite_demander  => statut = 'receptionner', credit = '0'
 *   Sinon                               => statut = 'attente',      credit = '1'
 */
function recalculer_statut_reception(mysqli $link, $bondecommandeoutil_id) {
  $bondecommandeoutil_id = (int)$bondecommandeoutil_id;
  if ($bondecommandeoutil_id <= 0) {
    return;
  }

  // 1) Quantité demandée sur le BC outil
  $qDemande = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT quantite_demander
     FROM fournisseurs_bondecommandeoutil
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st, 'i', $bondecommandeoutil_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
      $qDemande = (int)$row['quantite_demander'];
    }
    mysqli_stmt_close($st);
  }
  if ($qDemande <= 0) {
    return;
  }

  // 2) Somme des quantités réellement reçues sur tous les bons de réception OUTIL
  $totalRecu = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT COALESCE(SUM(quantite_recu), 0) AS total_recu
     FROM bondereception_outil
     WHERE bondecommandeoutil_id = ?"
  )) {
    mysqli_stmt_bind_param($st, 'i', $bondecommandeoutil_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
      $totalRecu = (int)$row['total_recu'];
    }
    mysqli_stmt_close($st);
  }

  // 3) Nouveau statut global
  $newStatut = ($totalRecu >= $qDemande) ? 'receptionner' : 'attente';
  $newCredit = ($newStatut === 'receptionner') ? '0' : '1';

  // 4) Application du statut sur toutes les lignes de réception liées
  if ($st = mysqli_prepare(
    $link,
    "UPDATE bondereception_outil
     SET statut = ?, credit = ?
     WHERE bondecommandeoutil_id = ?"
  )) {
    mysqli_stmt_bind_param($st, 'ssi', $newStatut, $newCredit, $bondecommandeoutil_id);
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
  $outil    = (int)($_POST['outils_id'] ?? 0);
  $four     = (int)($_POST['fournisseur_id'] ?? 0);
  $qd       = (int)($_POST['quantite_demander'] ?? 0);
  $qr       = (int)($_POST['quantite_recu'] ?? 0);
  $desc     = trim($_POST['description'] ?? '');
  $recpar   = trim($_POST['receptionner_par'] ?? ''); // matricule
  $bonCmdId = $CURRENT_BC_ID;

  $errs = [];
  if ($bonCmdId <= 0) $errs[] = 'Bon de commande requis.';
  if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if ($chant <= 0) $errs[] = 'Chantier requis.';
  if ($outil <= 0) $errs[] = 'Outil requis.';
  if ($four  <= 0) $errs[] = 'Fournisseur requis.';
  if ($qd    <= 0) $errs[] = 'Quantité demandée ≥ 1.';
  if ($qr    <  0) $errs[] = 'Quantité reçue ne peut pas être négative.';
  if ($qr    >  $qd) $errs[] = 'Quantité reçue ne doit pas dépasser la quantité demandée.';
  if ($errs) out(false, implode("\n", $errs));

  $statut = 'attente';

  // numerobon auto NNN/AAAA (par année) sur la table bondereception_outil
  $yr  = date('Y');
  $seq = 0;
  if ($st = mysqli_prepare(
    $link,
    "SELECT MAX(CAST(SUBSTRING_INDEX(numerobon,'/',1) AS UNSIGNED)) AS mx
     FROM bondereception_outil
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

  $sql = "INSERT INTO bondereception_outil
          (bondecommandeoutil_id, users_id, numerobon, `date`, chantier_id, outils_id, fournisseur_id,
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
      $outil,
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

    // 1) Mise à jour du stock de l'outil
    ajuster_stock_outil($link, 0, 0, $outil, $qr);

    // 2) Recalcul du statut global
    recalculer_statut_reception($link, $bonCmdId);

    out(true, 'Créé.', ['id' => $id, 'numerobon' => $numerobon]);
  }
  out(false, 'Erreur SQL.');
}

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  if ($CURRENT_BC_ID <= 0) {
    out(true, 'OK', ['rows' => []]);
  }

  // Sous-requête inventaire des profils (nom du réceptionneur via matricule)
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
      b.bondecommandeoutil_id,
      b.users_id,
      b.numerobon,
      b.`date`,
      b.chantier_id,
      b.outils_id,
      b.fournisseur_id,
      b.quantite_demander,
      b.quantite_recu,
      b.statut,
      b.description,
      b.receptionner_par,
      b.update_at,
      b.credit,
      c.name        AS chantier_name,
      o.name        AS outil_name,
      f.name        AS fournisseur_name,
      f.photo       AS fournisseur_photo,
      p.name        AS receptionner_nom,
      CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
    FROM bondereception_outil b
    LEFT JOIN chantiers c    ON c.id = b.chantier_id
    LEFT JOIN outils   o     ON o.id = b.outils_id
    LEFT JOIN fournisseurs f ON f.id = b.fournisseur_id
    LEFT JOIN ($subProfils) p ON p.matricule = b.receptionner_par
    LEFT JOIN users u        ON u.id = b.users_id
    WHERE b.bondecommandeoutil_id = ?
      AND (? = ''
           OR b.numerobon        LIKE ?
           OR c.name             LIKE ?
           OR o.name             LIKE ?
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
        'bondecommandeoutil_id'    => (int)$r['bondecommandeoutil_id'],
        'users_id'                 => (int)$r['users_id'],
        'numerobon'                => (string)$r['numerobon'],
        'date'                     => (string)$r['date'],
        'chantier_id'              => (int)$r['chantier_id'],
        'outils_id'                => (int)$r['outils_id'],
        'fournisseur_id'           => (int)$r['fournisseur_id'],
        'quantite_demander'        => (int)$r['quantite_demander'],
        'quantite_recu'            => (int)$r['quantite_recu'],
        'statut'                   => (string)($r['statut'] ?? 'attente'),
        'description'              => (string)($r['description'] ?? ''),
        'receptionner_par'         => (string)($r['receptionner_par'] ?? ''), // matricule
        'chantier'                 => (string)($r['chantier_name'] ?? ''),
        // côté JS on continue d'utiliser la clé 'materiel' pour l'affichage,
        // mais ici il s'agit bien du NOM DE L'OUTIL
        'materiel'                 => (string)($r['outil_name'] ?? ''),
        'unite'                    => '',
        'fournisseur'              => (string)($r['fournisseur_name'] ?? ''),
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
      o.name  AS outil_name,
      f.name  AS fournisseur_name,
      f.photo AS fournisseur_photo,
      p.name  AS receptionner_nom,
      CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
    FROM bondereception_outil b
    LEFT JOIN chantiers c    ON c.id = b.chantier_id
    LEFT JOIN outils   o     ON o.id = b.outils_id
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
    'bondecommandeoutil_id'    => (int)$r['bondecommandeoutil_id'],
    'users_id'                 => (int)$r['users_id'],
    'numerobon'                => (string)$r['numerobon'],
    'date'                     => (string)$r['date'],
    'chantier_id'              => (int)$r['chantier_id'],
    'outils_id'                => (int)$r['outils_id'],
    'fournisseur_id'           => (int)$r['fournisseur_id'],
    'quantite_demander'        => (int)$r['quantite_demander'],
    'quantite_recu'            => (int)$r['quantite_recu'],
    'statut'                   => (string)($r['statut'] ?? 'attente'),
    'description'              => (string)($r['description'] ?? ''),
    'receptionner_par'         => (string)($r['receptionner_par'] ?? ''), // matricule
    'chantier'                 => (string)($r['chantier_name'] ?? ''),
    'materiel'                 => (string)($r['outil_name'] ?? ''), // label utilisé côté JS
    'unite'                    => '',
    'fournisseur'              => (string)($r['fournisseur_name'] ?? ''),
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

  // Récup ancienne ligne pour corriger stock + statut
  $old = null;
  if ($st0 = mysqli_prepare(
    $link,
    "SELECT bondecommandeoutil_id, outils_id, quantite_recu
     FROM bondereception_outil
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $res0 = mysqli_stmt_get_result($st0);
    $old  = $res0 ? mysqli_fetch_assoc($res0) : null;
    mysqli_stmt_close($st0);
  }
  if (!$old) out(false, 'Ligne de réception introuvable.');

  $oldBonCmdId = (int)($old['bondecommandeoutil_id'] ?? 0);
  $oldOutilId  = (int)($old['outils_id'] ?? 0);
  $oldQr       = (int)($old['quantite_recu'] ?? 0);

  $date   = trim($_POST['date'] ?? '');
  $chant  = (int)($_POST['chantier_id'] ?? 0);
  $outil  = (int)($_POST['outils_id'] ?? 0);
  $four   = (int)($_POST['fournisseur_id'] ?? 0);
  $qd     = (int)($_POST['quantite_demander'] ?? 0);
  $qr     = (int)($_POST['quantite_recu'] ?? 0);
  $desc   = trim($_POST['description'] ?? '');
  $recpar = trim($_POST['receptionner_par'] ?? '');

  $errs = [];
  if ($date !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if ($chant <= 0) $errs[] = 'Chantier requis.';
  if ($outil <= 0) $errs[] = 'Outil requis.';
  if ($four  <= 0) $errs[] = 'Fournisseur requis.';
  if ($qd    <= 0) $errs[] = 'Quantité demandée ≥ 1.';
  if ($qr    <  0) $errs[] = 'Quantité reçue ne peut pas être négative.';
  if ($qr    >  $qd) $errs[] = 'Quantité reçue ne doit pas dépasser la quantité demandée.';
  if ($errs) out(false, implode("\n", $errs));

  $statut = 'attente';

  $sql = "UPDATE bondereception_outil
          SET `date` = NULLIF(?,''), chantier_id = ?, outils_id = ?, fournisseur_id = ?,
              quantite_demander = ?, quantite_recu = ?, statut = ?,
              description = NULLIF(?,''), receptionner_par = NULLIF(?,''), update_at = CURRENT_TIMESTAMP
          WHERE id = ? LIMIT 1";
  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param(
      $st,
      'siiiiisssi',
      $date,
      $chant,
      $outil,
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

    // 1) Mise à jour du stock de l'outil (delta ancien/nouveau)
    ajuster_stock_outil($link, $oldOutilId, $oldQr, $outil, $qr);

    // 2) Recalcul du statut global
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

  // Ancienne ligne pour stock + statut
  $old = null;
  if ($st0 = mysqli_prepare(
    $link,
    "SELECT bondecommandeoutil_id, outils_id, quantite_recu
     FROM bondereception_outil
     WHERE id = ? LIMIT 1"
  )) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $res0 = mysqli_stmt_get_result($st0);
    $old  = $res0 ? mysqli_fetch_assoc($res0) : null;
    mysqli_stmt_close($st0);
  }

  if ($st = mysqli_prepare($link, "DELETE FROM bondereception_outil WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($st, 'i', $id);
    $ok  = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);

    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    if ($old) {
      $oldBonCmdId = (int)($old['bondecommandeoutil_id'] ?? 0);
      $oldOutilId  = (int)($old['outils_id'] ?? 0);
      $oldQr       = (int)($old['quantite_recu'] ?? 0);

      // 1) On retire du stock la quantité associée à cette ligne
      ajuster_stock_outil($link, $oldOutilId, $oldQr, 0, 0);

      // 2) Recalcul du statut du BC outil
      if ($oldBonCmdId > 0) {
        recalculer_statut_reception($link, $oldBonCmdId);
      }
    }

    out(true, 'Supprimé.');
  }

  out(false, 'Erreur SQL.');
}

out(false, 'Action inconnue.');
