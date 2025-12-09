<?php
// gestionnairedestocks/controllers/traitement_cheque.php
// JSON API — Chèques : create / list / get / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../php/socoexim_db.php'; // $link

function out($ok, $msg, $extra = [])
{
  echo json_encode(array_merge([
    'status'  => $ok ? 'success' : 'error',
    'message' => $msg
  ], $extra), JSON_UNESCAPED_UNICODE); 
  exit;
}
 
if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$action = $_POST['action'] ?? '';
 
function nf($v)
{
  return number_format((float)$v, 0, ',', ' ');
}

function normalize_photo_user($p)
{
  $p = trim((string)$p);
  if ($p === '') return '../img/user.png';
  if (preg_match('~^https?://~i', $p)) return $p;
  if ($p[0] == '/') return '..' . $p;
  return '../' . ltrim($p, '/');
}

/* ===== Helpers communs validation ===== */
$ALLOWED_DEVISES = ['FCFA', 'XOF', 'XAF', 'EUR', 'USD', 'CAD'];



 /* ===== CREATE ===== */
if ($action === 'create') {

  $user_id = (int)($_POST['user_id'] ?? ($_SESSION['user_id'] ?? 0));
  if ($user_id <= 0) out(false, 'Utilisateur non authentifié.');

  $name            = trim($_POST['name'] ?? '');
  $date_execution  = trim($_POST['date_execution'] ?? '');
  $chantier_id     = (int)($_POST['chantier_id'] ?? 0);
  $gestionnairedestocks_id = (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $bank_id         = (int)($_POST['bank_id'] ?? 0);
  $cout            = (int)($_POST['cout'] ?? 0);
  $devise          = trim($_POST['devise'] ?? 'FCFA');
  $description     = trim($_POST['description'] ?? '');

  /* === VALIDATION === */
  $errs = [];
  if ($name === '')  $errs[] = 'Le nom du chèque est requis.';
  if ($cout <= 0)    $errs[] = 'Le montant doit être supérieur à 0.';
  if ($date_execution !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date_execution))
      $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if (!in_array($devise, $ALLOWED_DEVISES, true))
      $errs[] = 'Devise invalide.';
  if ($errs) out(false, implode("\n", $errs));

  /* === NUMÉRO AUTO NNN/AAAA === */
  $yr  = date('Y');
  $seq = 0;

  if ($st = mysqli_prepare($link,
        "SELECT MAX(CAST(SUBSTRING_INDEX(numerobon,'/',1) AS UNSIGNED)) AS mx
         FROM gestionnairedestocks_cheque
         WHERE numerobon LIKE CONCAT('%/', ?)")) {

      mysqli_stmt_bind_param($st, 's', $yr);
      mysqli_stmt_execute($st);
      $rs = mysqli_stmt_get_result($st);
      if ($rs && ($row = mysqli_fetch_assoc($rs)))
          $seq = (int)$row['mx'];
      mysqli_stmt_close($st);
  }

  $seq++;
  $numerobon = str_pad((string)$seq, 3, '0', STR_PAD_LEFT) . '/' . $yr;

  /* === INSERTION === */
  $sql = "INSERT INTO gestionnairedestocks_cheque
          (numerobon, name, description, date_execution,
           user_id, cout, devise, statut,
           chantier_id, gestionnairedestocks_id, bank_id,
           valide_by, created_at, updated_at)
          VALUES (?, ?, NULLIF(?,''), NULLIF(?,''), ?, ?, ?, 
                  'attente', NULLIF(?,0), NULLIF(?,0), NULLIF(?,0),
                  0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

  if ($st = mysqli_prepare($link, $sql)) {

      // PARAMÈTRES : 10 valeurs
      // s s s s i i s i i i
      mysqli_stmt_bind_param(
          $st,
          'ssssiisiii',
          $numerobon,
          $name,
          $description,
          $date_execution,
          $user_id,
          $cout,
          $devise,
          $chantier_id,
          $gestionnairedestocks_id,
          $bank_id
      );

      $ok = mysqli_stmt_execute($st);
      if (!$ok) {
          $err = mysqli_error($link);
          mysqli_stmt_close($st);
          out(false, 'Erreur SQL : ' . $err);
      }

      $id = mysqli_insert_id($link);
      mysqli_stmt_close($st);

      out(true, 'Chèque créé.', [
        'id'        => $id,
        'numerobon' => $numerobon
      ]);
  }

  out(false, 'Erreur SQL.');
}




 /* ===== LIST ===== */
if ($action === 'list') {

    $q = trim((string)($_POST['q'] ?? ''));

    $sql = "
        SELECT 
            b.id,
            b.numerobon,
            b.name,
            b.description,
            b.date_execution,
            b.cout,
            b.devise,
            b.statut,

            b.chantier_id,
            c.name AS chantier_name,

            b.gestionnairedestocks_id,
            f.name  AS gestionnairedestock_name,
            f.photo AS gestionnairedestock_photo,

            b.bank_id,
            bk.name AS bank_name

        FROM gestionnairedestocks_cheque b
        LEFT JOIN gestionnairedestocks f ON f.id = b.gestionnairedestocks_id
        LEFT JOIN bank bk       ON bk.id = b.bank_id
        LEFT JOIN chantiers c    ON c.id = b.chantier_id

        WHERE (? = ''
            OR b.numerobon   LIKE ?
            OR b.name        LIKE ?
            OR f.name        LIKE ?
            OR c.name        LIKE ?
            OR bk.name       LIKE ?
        )
        ORDER BY b.updated_at DESC, b.id DESC
        LIMIT 800
    ";

    $rows = [];

    if ($st = mysqli_prepare($link, $sql)) {

        $like = '%' . $q . '%';
        mysqli_stmt_bind_param($st, 'ssssss', $q, $like, $like, $like, $like, $like);

        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);

        while ($r = $res->fetch_assoc()) {

            $rows[] = [
                'id'            => (int)$r['id'],
                'numerobon'     => (string)$r['numerobon'],
                'name'          => (string)$r['name'],
                'description'   => (string)$r['description'],
                'date_execution'=> (string)$r['date_execution'],

                'cout'          => (int)$r['cout'],
                'cout_fmt'      => nf((int)$r['cout']),
                'devise'        => (string)$r['devise'],
                'statut'        => (string)$r['statut'],

                'chantier_id'   => (int)$r['chantier_id'],
                'chantier'      => (string)($r['chantier_name'] ?? '—'),

                'gestionnairedestocks_id' => (int)$r['gestionnairedestocks_id'],
                'gestionnairedestock_name'=> (string)($r['gestionnairedestock_name'] ?? '—'),

                'bank_id'       => (int)$r['bank_id'],
                'bank_name'     => (string)($r['bank_name'] ?? '—'),

                // avatar = gestionnairedestock
                'user_photo'    => normalize_photo_user($r['gestionnairedestock_photo'] ?? '')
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

    $sql = "
        SELECT 
            b.*,

            -- gestionnairedestock
            f.name  AS gestionnairedestock_name,
            f.photo AS gestionnairedestock_photo,

            -- Banque
            bk.name AS bank_name,

            -- Chantier
            c.name AS chantier_name,

            -- User qui a enregistré
            u1.nom    AS user_nom,
            u1.prenom AS user_prenom,

            -- User qui a validé
            u2.nom    AS valid_nom,
            u2.prenom AS valid_prenom

        FROM gestionnairedestocks_cheque b
        LEFT JOIN gestionnairedestocks f ON f.id = b.gestionnairedestocks_id
        LEFT JOIN bank bk       ON bk.id = b.bank_id
        LEFT JOIN chantiers c    ON c.id = b.chantier_id
        LEFT JOIN users u1       ON u1.id = b.user_id
        LEFT JOIN users u2       ON u2.id = b.valide_by

        WHERE b.id = ?
        LIMIT 1
    ";

    if (!($st = mysqli_prepare($link, $sql))) {
        out(false, 'Erreur SQL.');
    }

    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);

    $res = mysqli_stmt_get_result($st);
    $r = $res ? mysqli_fetch_assoc($res) : null;

    mysqli_stmt_close($st);

    if (!$r) out(false, 'Introuvable.');

    $row = [
        'id'             => (int)$r['id'],
        'numerobon'      => $r['numerobon'],
        'name'           => $r['name'],
        'description'    => $r['description'],
        'date_execution' => $r['date_execution'],

        'user_id'        => (int)$r['user_id'],

        'cout'           => (int)$r['cout'],
        'cout_fmt'       => nf((int)$r['cout']),
        'devise'         => $r['devise'],
        'statut'         => $r['statut'],

        'chantier_id'    => (int)$r['chantier_id'],
        'chantier'       => $r['chantier_name'] ?? '—',

        'gestionnairedestocks_id'  => (int)$r['gestionnairedestocks_id'],
        'gestionnairedestock_name' => $r['gestionnairedestock_name'] ?? '—',
        'gestionnairedestock_photo'=> normalize_photo_user($r['gestionnairedestock_photo'] ?? ''),

        'bank_id'        => (int)$r['bank_id'],
        'bank_name'      => $r['bank_name'] ?? '—',

        'userRegister'   => trim(($r['user_prenom'].' '.$r['user_nom'])) ?: '—',
        'validateurs'    => trim(($r['valid_prenom'].' '.$r['valid_nom'])) ?: '—',

        'updated_at'     => $r['updated_at']
    ];

    out(true, 'OK', ['row' => $row]);
}





/* ===== UPDATE ===== */
if ($action === 'update') {

  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  $name            = trim($_POST['name'] ?? '');
  $date_execution  = trim($_POST['date_execution'] ?? '');
  $chantier_id     = (int)($_POST['chantier_id'] ?? 0);
  $gestionnairedestocks_id = (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $bank_id         = (int)($_POST['bank_id'] ?? 0);
  $cout            = (int)($_POST['cout'] ?? 0);
  $devise          = trim($_POST['devise'] ?? 'FCFA');
  $description     = trim($_POST['description'] ?? '');

  // === validations ===
  $errs = [];
  if ($name === '') $errs[] = 'Le nom du chèque est requis.';
  if ($cout <= 0)   $errs[] = 'Le montant doit être supérieur à 0.';
  if ($date_execution !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date_execution))
    $errs[] = 'Date invalide (AAAA-MM-JJ).';
  if (!in_array($devise, $ALLOWED_DEVISES, true))
    $errs[] = 'Devise invalide.';

  if ($errs) out(false, implode("\n", $errs));

  // === UPDATE SQL ===
  $sql = "
        UPDATE gestionnairedestocks_cheque
        SET name          = ?,
            description   = NULLIF(?, ''),
            date_execution= NULLIF(?, ''),
            cout          = ?,
            devise        = ?,
            chantier_id   = NULLIF(?, 0),
            gestionnairedestocks_id = NULLIF(?, 0),
            bank_id       = NULLIF(?, 0),
            updated_at    = CURRENT_TIMESTAMP
        WHERE id = ?
        LIMIT 1
    ";

  if ($st = mysqli_prepare($link, $sql)) {

    // types = s s s i s i i i i  => 'sssisi i i i'
    mysqli_stmt_bind_param(
      $st,
      'sssisiiii',
      $name,
      $description,
      $date_execution,
      $cout,
      $devise,
      $chantier_id,
      $gestionnairedestocks_id,
      $bank_id,
      $id
    );

    $ok = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);

    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    out(true, 'Mis à jour.');
  }

  out(false, 'Erreur SQL.');
}




/* ===== VALIDER ===== */
if ($action === 'valider') {
  $id  = (int)($_POST['id'] ?? 0);
  $uid = (int)($_SESSION['user_id'] ?? 0);

  if ($id <= 0 || $uid <= 0) out(false, 'Invalide.');

  $sql = "UPDATE gestionnairedestocks_cheque 
            SET statut='valider',
                valide_by=?,
                updated_at=CURRENT_TIMESTAMP
            WHERE id=?";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'ii', $uid, $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    out(true, 'Validé.');
  }

  out(false, 'Erreur SQL.');
}


/* ===== ANNULER ===== */
if ($action === 'annuler') {
  $id  = (int)($_POST['id'] ?? 0);
  $uid = (int)($_SESSION['user_id'] ?? 0);

  if ($id <= 0 || $uid <= 0) out(false, 'Invalide.');

  $sql = "UPDATE gestionnairedestocks_cheque 
            SET statut='annuler',
                valide_by=?,
                updated_at=CURRENT_TIMESTAMP
            WHERE id=?";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'ii', $uid, $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    out(true, 'Annulé.');
  }

  out(false, 'Erreur SQL.');
}




/* ===== DELETE ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false, 'ID invalide.');

  $sql = "DELETE FROM gestionnairedestocks_cheque WHERE id=? LIMIT 1";

  if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st, 'i', $id);
    $ok = mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);

    if (!$ok) out(false, 'Erreur SQL: ' . $err);

    out(true, 'Supprimé.');
  }
  out(false, 'Erreur SQL.');
}


out(false, 'Action inconnue.');
