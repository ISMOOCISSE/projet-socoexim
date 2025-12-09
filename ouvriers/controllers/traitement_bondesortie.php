<?php
// cataloguebons/controllers/traitement_bondesortie.php
// JSON API — Bon de sortie : create / list / get / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../php/socoexim_db.php'; // $link
 
function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';

function norm_photo($p){
  $p=trim((string)$p);
  if($p==='') return '../img/user.png';
  if(preg_match('~^https?://~i',$p)) return $p;
  if($p[0]=='/') return '..'.$p;
  return '../'.ltrim($p,'/');
}

/**
 * Débiter (+) et créditer (-) le stock du matériau
 * (on travaille uniquement avec quantite_demander qui représente la sortie).
 */
function debit_materiaux_stock(mysqli $link, int $materiaux_id, int $quantite): void {
  if ($materiaux_id <= 0 || $quantite <= 0) return;
  if ($st = mysqli_prepare($link, "UPDATE materiaux SET stock = stock - ? WHERE id = ?")) {
    mysqli_stmt_bind_param($st, 'ii', $quantite, $materiaux_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
  }
}
function credit_materiaux_stock(mysqli $link, int $materiaux_id, int $quantite): void {
  if ($materiaux_id <= 0 || $quantite <= 0) return;
  if ($st = mysqli_prepare($link, "UPDATE materiaux SET stock = stock + ? WHERE id = ?")) {
    mysqli_stmt_bind_param($st, 'ii', $quantite, $materiaux_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
  }
}

/* ===== CREATE ===== */
if ($action === 'create') {
  $users_id = (int)($_POST['users_id'] ?? ($_SESSION['user_id'] ?? 0));
  if ($users_id<=0) out(false,'Utilisateur non authentifié.');

  $date   = trim($_POST['date'] ?? '');
  $chant  = (int)($_POST['chantier_id'] ?? 0);
  $mat    = (int)($_POST['materiaux_id'] ?? 0);
  $qd     = (int)($_POST['quantite_demander'] ?? 0);
  $qr     = (int)($_POST['quantite_recu'] ?? 0);
  $desc   = trim($_POST['description'] ?? '');
  // On stocke les matricules dans demander_par / receptionner_par
  $dem    = trim($_POST['demander_par'] ?? '');
  $rec    = trim($_POST['receptionner_par'] ?? '');

  $errs=[];
  if($date!=='' && !preg_match('~^\d{4}-\d{2}-\d{2}$~',$date)) $errs[]='Date invalide (AAAA-MM-JJ).';
  if($chant<=0) $errs[]='Chantier requis.';
  if($mat<=0)   $errs[]='Matériau requis.';
  if($qd<=0)    $errs[]='Quantité demandée ≥ 1.';
  if($qr<0)     $errs[]='Quantité sortie ne peut pas être négative.';
  if($qr>$qd)   $errs[]='Quantité sortie > quantité demandée.';
  if($errs) out(false,implode("\n",$errs));

  // numerobon auto NNN/AAAA (par année)
  $yr = date('Y'); $seq = 0;
  if ($st = mysqli_prepare($link, "SELECT MAX(CAST(SUBSTRING_INDEX(numerobon,'/',1) AS UNSIGNED)) AS mx FROM bondesortie WHERE numerobon LIKE CONCAT('%/', ?)")) {
    mysqli_stmt_bind_param($st,'s',$yr);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if ($rs && ($row=mysqli_fetch_assoc($rs))) $seq = (int)$row['mx'];
    mysqli_stmt_close($st);
  }
  $seq++; $numerobon = str_pad((string)$seq,3,'0',STR_PAD_LEFT).'/'.$yr;

  $sql="INSERT INTO bondesortie
        (users_id, numerobon, `date`, chantier_id, materiaux_id, quantite_demander, quantite_recu, description, receptionner_par, demander_par)
        VALUES (?, ?, NULLIF(?,''), ?, ?, ?, ?, NULLIF(?,''), NULLIF(?,''), NULLIF(?,''))";
  if ($st=mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'issiiiisss', $users_id,$numerobon,$date,$chant,$mat,$qd,$qr,$desc,$rec,$dem);
    $ok=mysqli_stmt_execute($st);
    $err=mysqli_error($link);
    $id=mysqli_insert_id($link);
    mysqli_stmt_close($st);
    if(!$ok) out(false,'Erreur SQL: '.$err);

    // Débit du stock du matériau (sortie)
    debit_materiaux_stock($link, $mat, $qd);

    out(true,'Créé.',['id'=>$id,'numerobon'=>$numerobon]);
  }
  out(false,'Erreur SQL.'); 
}

/* ===== LIST ===== */
if ($action === 'list') {
  $q            = trim((string)($_POST['q'] ?? ''));
  $materiaux_id = (int)($_POST['materiaux_id'] ?? 0); // <- filtre éventuel

  // Inventaire des profils pour récupérer noms + photo du demandeur / réceptionneur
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

  $sql = "SELECT
            b.id,
            b.users_id,
            b.numerobon,
            b.`date`,
            b.chantier_id,
            b.materiaux_id,
            b.quantite_demander,
            b.quantite_recu,
            b.description,
            b.receptionner_par,
            b.demander_par,
            b.update_at,
            c.name  AS chantier_name,
            m.name  AS materiel_name,
            m.unite AS materiel_unite,
            d.name  AS demander_nom,
            d.photo AS demander_photo,
            r.name  AS receptionner_nom,
            CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
          FROM bondesortie b
          LEFT JOIN chantiers c    ON c.id = b.chantier_id
          LEFT JOIN materiaux m    ON m.id = b.materiaux_id
          LEFT JOIN ($subProfils) d ON d.matricule = b.demander_par
          LEFT JOIN ($subProfils) r ON r.matricule = b.receptionner_par
          LEFT JOIN users u         ON u.id = b.users_id
          WHERE 
            ( ? = 0 OR b.materiaux_id = ? )
            AND
            (? = '' 
               OR b.numerobon        LIKE ?
               OR c.name             LIKE ?
               OR m.name             LIKE ?
               OR d.name             LIKE ?
               OR r.name             LIKE ?
               OR b.demander_par     LIKE ?
               OR b.receptionner_par LIKE ?)
          ORDER BY b.update_at DESC, b.id DESC
          LIMIT 800";

  if ($st = mysqli_prepare($link, $sql)) {
    $like = '%'.$q.'%';
    // 2 int (materiaux_id, materiaux_id) + 8 string (q + 7 LIKE)
    mysqli_stmt_bind_param(
      $st,
      'iissssssss',
      $materiaux_id,
      $materiaux_id,
      $q,
      $like,
      $like,
      $like,
      $like,
      $like,
      $like,
      $like
    );
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = [];
    while ($r = $res->fetch_assoc()) {
      $rows[] = [
        'id'                 => (int)$r['id'],
        'users_id'           => (int)$r['users_id'],
        'numerobon'          => (string)$r['numerobon'],
        'date'               => (string)$r['date'],
        'chantier_id'        => (int)$r['chantier_id'],
        'materiaux_id'       => (int)$r['materiaux_id'],
        'quantite_demander'  => (int)$r['quantite_demander'],
        'quantite_recu'      => (int)$r['quantite_recu'],
        'description'        => (string)($r['description'] ?? ''),
        'receptionner_par'   => (string)($r['receptionner_par'] ?? ''),  // matricule
        'demander_par'       => (string)($r['demander_par'] ?? ''),      // matricule
        'chantier'           => (string)($r['chantier_name'] ?? ''),
        'materiel'           => (string)($r['materiel_name'] ?? ''),
        'unite'              => (string)($r['materiel_unite'] ?? ''),
        'demander_nom'       => (string)($r['demander_nom'] ?? ''),
        'receptionner_nom'   => (string)($r['receptionner_nom'] ?? ''),
        'enregistre_par_nom' => (string)($r['enregistre_par_nom'] ?? ''),
        'update_at'          => (string)($r['update_at'] ?? ''),
        // avatar = photo du demandeur
        'user_photo'         => norm_photo($r['demander_photo'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}


/* ===== GET (one) ===== */
if ($action === 'get') {
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');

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

  $sql="SELECT
          b.*,
          c.name  AS chantier_name,
          m.name  AS materiel_name,
          m.unite AS materiel_unite,
          d.name  AS demander_nom,
          d.photo AS demander_photo,
          r.name  AS receptionner_nom,
          CONCAT_WS(' ', u.nom, u.prenom) AS enregistre_par_nom
        FROM bondesortie b
        LEFT JOIN chantiers c     ON c.id = b.chantier_id
        LEFT JOIN materiaux m     ON m.id = b.materiaux_id
        LEFT JOIN ($subProfils) d ON d.matricule = b.demander_par
        LEFT JOIN ($subProfils) r ON r.matricule = b.receptionner_par
        LEFT JOIN users u         ON u.id = b.users_id
        WHERE b.id=? LIMIT 1";
  if(!($st=mysqli_prepare($link,$sql))) out(false,'Erreur SQL.');
  mysqli_stmt_bind_param($st,'i',$id);
  mysqli_stmt_execute($st);
  $res=mysqli_stmt_get_result($st);
  $r=$res?mysqli_fetch_assoc($res):null;
  mysqli_stmt_close($st);
  if(!$r) out(false,'Introuvable.');

  $row=[
    'id'                 => (int)$r['id'],
    'users_id'           => (int)$r['users_id'],
    'numerobon'          => (string)$r['numerobon'],
    'date'               => (string)$r['date'],
    'chantier_id'        => (int)$r['chantier_id'],
    'materiaux_id'       => (int)$r['materiaux_id'],
    'quantite_demander'  => (int)$r['quantite_demander'],
    'quantite_recu'      => (int)$r['quantite_recu'],
    'description'        => (string)($r['description']??''),
    // matricules
    'receptionner_par'   => (string)($r['receptionner_par']??''),
    'demander_par'       => (string)($r['demander_par']??''),
    'chantier'           => (string)($r['chantier_name']??''),
    'materiel'           => (string)($r['materiel_name']??''),
    'unite'              => (string)($r['materiel_unite']??''),
    'demander_nom'       => (string)($r['demander_nom']??''),
    'receptionner_nom'   => (string)($r['receptionner_nom']??''),
    'enregistre_par_nom' => (string)($r['enregistre_par_nom']??''),
    'update_at'          => (string)($r['update_at']??''),
    'user_photo'         => norm_photo($r['demander_photo']??''),
  ];
  out(true,'OK',['row'=>$row]);
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // On récupère les anciennes valeurs pour ajuster le stock
  $oldMat = 0; $oldQd = 0;
  if ($st0 = mysqli_prepare($link, "SELECT materiaux_id, quantite_demander FROM bondesortie WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $rs0 = mysqli_stmt_get_result($st0);
    if ($rs0 && ($r0 = mysqli_fetch_assoc($rs0))) {
      $oldMat = (int)($r0['materiaux_id'] ?? 0);
      $oldQd  = (int)($r0['quantite_demander'] ?? 0);
    }
    mysqli_stmt_close($st0);
  }

  $date   = trim($_POST['date'] ?? '');
  $chant  = (int)($_POST['chantier_id'] ?? 0);
  $mat    = (int)($_POST['materiaux_id'] ?? 0);
  $qd     = (int)($_POST['quantite_demander'] ?? 0);
  $qr     = (int)($_POST['quantite_recu'] ?? 0);
  $desc   = trim($_POST['description'] ?? '');
  $dem    = trim($_POST['demander_par'] ?? '');
  $rec    = trim($_POST['receptionner_par'] ?? '');

  $errs=[];
  if($date!=='' && !preg_match('~^\d{4}-\d{2}-\d{2}$~',$date)) $errs[]='Date invalide (AAAA-MM-JJ).';
  if($chant<=0) $errs[]='Chantier requis.';
  if($mat<=0)   $errs[]='Matériau requis.';
  if($qd<=0)    $errs[]='Quantité demandée ≥ 1.';
  if($qr<0)     $errs[]='Quantité sortie ne peut pas être négative.';
  if($qr>$qd)   $errs[]='Quantité sortie > quantité demandée.';
  if($errs) out(false,implode("\n",$errs));

  $sql="UPDATE bondesortie
        SET `date`=NULLIF(?,''), chantier_id=?, materiaux_id=?, quantite_demander=?, quantite_recu=?,
            description=NULLIF(?,''), receptionner_par=NULLIF(?,''), demander_par=NULLIF(?,''), update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'siiiisssi', $date,$chant,$mat,$qd,$qr,$desc,$rec,$dem,$id);
    $ok=mysqli_stmt_execute($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if(!$ok) out(false,'Erreur SQL: '.$err);

    // On remet l'ancien débit, puis on applique le nouveau
    credit_materiaux_stock($link, $oldMat, $oldQd);
    debit_materiaux_stock($link, $mat, $qd);

    out(true,'Mis à jour.');
  }
  out(false,'Erreur SQL.');
}

/* ===== DELETE ===== */
if ($action === 'delete') {
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');

  // Récupération pour restaurer le stock
  $oldMat = 0; $oldQd = 0;
  if ($st0 = mysqli_prepare($link, "SELECT materiaux_id, quantite_demander FROM bondesortie WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($st0, 'i', $id);
    mysqli_stmt_execute($st0);
    $rs0 = mysqli_stmt_get_result($st0);
    if ($rs0 && ($r0 = mysqli_fetch_assoc($rs0))) {
      $oldMat = (int)($r0['materiaux_id'] ?? 0);
      $oldQd  = (int)($r0['quantite_demander'] ?? 0);
    }
    mysqli_stmt_close($st0);
  }

  if($st=mysqli_prepare($link,"DELETE FROM bondesortie WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    $ok=mysqli_stmt_execute($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if(!$ok) out(false,'Erreur SQL: '.$err);

    // On remet le stock (annule la sortie)
    credit_materiaux_stock($link, $oldMat, $oldQd);

    out(true,'Supprimé.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
