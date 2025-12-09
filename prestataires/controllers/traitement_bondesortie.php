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
    out(true,'Créé.',['id'=>$id,'numerobon'=>$numerobon]);
  }
  out(false,'Erreur SQL.');
}

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "SELECT b.id, b.numerobon, b.`date`, b.chantier_id, b.materiaux_id,
                 b.quantite_demander, b.quantite_recu, b.description,
                 b.receptionner_par, b.demander_par,
                 u.photo,
                 c.name AS chantier_name,
                 m.name AS materiel_name, m.unite AS materiel_unite
          FROM bondesortie b
          LEFT JOIN users u     ON u.id=b.users_id
          LEFT JOIN chantiers c ON c.id=b.chantier_id
          LEFT JOIN materiaux m ON m.id=b.materiaux_id
          WHERE (?='' OR b.numerobon LIKE ?
                     OR c.name LIKE ?
                     OR m.name LIKE ?
                     OR b.demander_par LIKE ?
                     OR b.receptionner_par LIKE ?)
          ORDER BY b.update_at DESC, b.id DESC
          LIMIT 800";
  if($st=mysqli_prepare($link,$sql)){
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssssss',$q,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $rows=[];
    while($r=$res->fetch_assoc()){
      $rows[]=[
        'id'                => (int)$r['id'],
        'numerobon'         => (string)$r['numerobon'],
        'date'              => (string)$r['date'],
        'chantier_id'       => (int)$r['chantier_id'],
        'materiaux_id'      => (int)$r['materiaux_id'],
        'quantite_demander' => (int)$r['quantite_demander'],
        'quantite_recu'     => (int)$r['quantite_recu'],
        'description'       => (string)($r['description']??''),
        'receptionner_par'  => (string)($r['receptionner_par']??''),
        'demander_par'      => (string)($r['demander_par']??''),
        'chantier'          => (string)($r['chantier_name']??''),
        'materiel'          => (string)($r['materiel_name']??''),
        'unite'             => (string)($r['materiel_unite']??''),
        'user_photo'        => norm_photo($r['photo']??''),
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

  $sql="SELECT b.*, u.photo,
               c.name AS chantier_name,
               m.name AS materiel_name, m.unite AS materiel_unite
        FROM bondesortie b
        LEFT JOIN users u     ON u.id=b.users_id
        LEFT JOIN chantiers c ON c.id=b.chantier_id
        LEFT JOIN materiaux m ON m.id=b.materiaux_id
        WHERE b.id=? LIMIT 1";
  if(!($st=mysqli_prepare($link,$sql))) out(false,'Erreur SQL.');
  mysqli_stmt_bind_param($st,'i',$id);
  mysqli_stmt_execute($st);
  $res=mysqli_stmt_get_result($st);
  $r=$res?mysqli_fetch_assoc($res):null;
  mysqli_stmt_close($st);
  if(!$r) out(false,'Introuvable.');

  $row=[
    'id'                => (int)$r['id'],
    'numerobon'         => (string)$r['numerobon'],
    'date'              => (string)$r['date'],
    'chantier_id'       => (int)$r['chantier_id'],
    'materiaux_id'      => (int)$r['materiaux_id'],
    'quantite_demander' => (int)$r['quantite_demander'],
    'quantite_recu'     => (int)$r['quantite_recu'],
    'description'       => (string)($r['description']??''),
    'receptionner_par'  => (string)($r['receptionner_par']??''),
    'demander_par'      => (string)($r['demander_par']??''),
    'chantier'          => (string)($r['chantier_name']??''),
    'materiel'          => (string)($r['materiel_name']??''),
    'unite'             => (string)($r['materiel_unite']??''),
    'user_photo'        => norm_photo($r['photo']??''),
  ];
  out(true,'OK',['row'=>$row]);
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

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
    out(true,'Mis à jour.');
  }
  out(false,'Erreur SQL.');
}

/* ===== DELETE ===== */
if ($action === 'delete') {
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');
  if($st=mysqli_prepare($link,"DELETE FROM bondesortie WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    $ok=mysqli_stmt_execute($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if(!$ok) out(false,'Erreur SQL: '.$err);
    out(true,'Supprimé.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
