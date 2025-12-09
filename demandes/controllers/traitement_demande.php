<?php
// demandes/controllers/traitement_demande.php
// API JSON: list | get | create | update | delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
 
require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge([
    'status'=>$ok?'success':'error',
    'message'=>$msg
  ],$extra), JSON_UNESCAPED_UNICODE);  
  exit;
}

if(!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.'); 
$action = $_POST['action'] ?? '';

function normalize_photo($p){
  $p = trim((string)$p);
  if($p==='') return '../img/user.png';
  if(preg_match('~^https?://~i',$p)) return $p;
  if($p[0]==='/') return '..'.$p;
  return (strpos($p,'photo/')===false)?('../'.$p):('../'.ltrim($p,'/'));
}
function norm_dt($s){
  $s = trim((string)$s);
  if($s==='') return '';
  $s = str_replace('T',' ',$s);
  if(strlen($s)===16) $s .= ':00';
  return $s;
}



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




/* ===== LIST ===== */
if($action==='list'){
  $q      = trim((string)($_POST['q']??''));
  $statut = trim((string)($_POST['statut']??''));

  // On ne garde que des statuts connus, sinon = tous
  $allowedStatuts = ['attente','accepté','refusé','annulé'];
  if(!in_array($statut,$allowedStatuts,true)){
    $statut = '';
  }

  $sql = "
    SELECT 
      d.id,
      d.users_id,
      d.matricule,
      d.type_de_demande,
      d.objet,
      DATE_FORMAT(d.date_depart,'%Y-%m-%d %H:%i:%s') AS date_depart,
      DATE_FORMAT(d.date_retour,'%Y-%m-%d %H:%i:%s') AS date_retour,
      d.description,
      d.statut,
      d.accepte_by,
      p.label AS uname,
      p.email AS email,
      p.photo AS photo,
      COALESCE(NULLIF(uv.surnom,''), TRIM(CONCAT_WS(' ',uv.prenom,uv.nom)), uv.email) AS accepte_by_name
    FROM users_demande d
    LEFT JOIN ( $PROFIL_SQL ) p 
        ON p.matricule = d.matricule          -- profil (demandeur)
    LEFT JOIN users uv 
        ON uv.id = d.accepte_by               -- validateur / refuseur
    WHERE (? = ''
           OR p.label     LIKE ?
           OR p.email     LIKE ?
           OR d.matricule LIKE ?
           OR d.type_de_demande LIKE ?
           OR d.objet     LIKE ?
    )
  ";

  // filtre statut si demandé
  if($statut !== ''){
    $statutEsc = mysqli_real_escape_string($link,$statut);
    $sql .= " AND d.statut = '".$statutEsc."'";
  }

  $sql .= " ORDER BY d.create_at DESC LIMIT 600";

  $rows = [];
  if($st = mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssssss',$q,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while($r = mysqli_fetch_assoc($res)){
      $rows[] = [
        'id'              => (int)$r['id'],
        'users_id'        => (int)$r['users_id'],      // encodeur
        'matricule'       => (string)$r['matricule'],  // profil
        'uname'           => (string)$r['uname'],
        'email'           => (string)$r['email'],
        'photo'           => normalize_photo($r['photo']),
        'type_de_demande' => (string)$r['type_de_demande'],
        'objet'           => (string)$r['objet'],
        'date_depart'     => (string)$r['date_depart'],
        'date_retour'     => (string)$r['date_retour'],
        'description'     => (string)$r['description'],
        'statut'          => (string)$r['statut'],
        'accepte_by'      => isset($r['accepte_by']) ? (int)$r['accepte_by'] : 0,
        'accepte_by_name' => isset($r['accepte_by_name']) ? (string)$r['accepte_by_name'] : ''
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}




/* ===== GET ===== */
if($action==='get'){
  $id = (int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');

  $sql = "
    SELECT 
      d.id,
      d.users_id,
      d.matricule,
      d.type_de_demande,
      d.objet,
      DATE_FORMAT(d.date_depart,'%Y-%m-%d %H:%i:%s') AS date_depart,
      DATE_FORMAT(d.date_retour,'%Y-%m-%d %H:%i:%s') AS date_retour,
      d.description,
      d.statut,
      d.accepte_by,
      p.label AS uname,
      p.email AS email,
      p.photo AS photo,
      COALESCE(NULLIF(uv.surnom,''), TRIM(CONCAT_WS(' ',uv.prenom,uv.nom)), uv.email) AS accepte_by_name
    FROM users_demande d
    LEFT JOIN ( $PROFIL_SQL ) p 
        ON p.matricule = d.matricule
    LEFT JOIN users uv 
        ON uv.id = d.accepte_by
    WHERE d.id=? 
    LIMIT 1
  ";

  if($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $r   = mysqli_stmt_get_result($st);
    $row = $r ? mysqli_fetch_assoc($r) : null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');
    out(true,'OK',['row'=>$row]);
  }
  out(false,'Erreur SQL (get).');
}



/* ===== CREATE ===== */
if($action==='create'){
  // utilisateur connecté = celui qui enregistre
  $currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
  if($currentUserId <= 0) out(false,'Utilisateur non authentifié.');

  $matricule = trim($_POST['matricule']??'');       // profil choisi
  $type      = trim($_POST['type_de_demande']??'');
  $objet     = trim($_POST['objet']??'');
  $dep       = norm_dt($_POST['date_depart']??'');
  $ret       = norm_dt($_POST['date_retour']??'');
  $desc      = trim($_POST['description']??'');

  if($matricule==='' || $type==='' || $objet===''){
    out(false,'Veuillez renseigner le profil (matricule), le type et l’objet.');
  }

  // Validation de l'enum
  $allowed = ['Congé','Absence','Demission'];
  if(!in_array($type,$allowed,true)) out(false,'Type de demande invalide.');

  $sql="INSERT INTO users_demande
        (users_id, matricule, type_de_demande, objet, date_depart, date_retour, description, statut)
        VALUES (?,?,?,?,?,?,?,'attente')";
  if($st = mysqli_prepare($link,$sql)){
    // i (users_id) + s (matricule) + 5 s
    mysqli_stmt_bind_param($st,'issssss',
      $currentUserId,
      $matricule,
      $type,
      $objet,
      $dep,
      $ret,
      $desc
    );
    $ok = mysqli_stmt_execute($st);
    if(!$ok){
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Demande enregistrée.',['demande_id'=>(int)$id]);
  }
  out(false,'Erreur SQL (create).');
}


/* ===== UPDATE ===== */
if($action==='update'){
  $id        = (int)($_POST['id']??0);
  $matricule = trim($_POST['matricule']??'');   // profil
  $type      = trim($_POST['type_de_demande']??'');
  $objet     = trim($_POST['objet']??'');
  $dep       = norm_dt($_POST['date_depart']??'');
  $ret       = norm_dt($_POST['date_retour']??'');
  $desc      = trim($_POST['description']??'');
  $statut    = trim($_POST['statut']??'attente');

  if($id<=0 || $matricule==='' || $type==='' || $objet===''){
    out(false,'Champs requis manquants (update).');
  }

  $allowed = ['Congé','Absence','Demission'];
  if(!in_array($type,$allowed,true)) out(false,'Type de demande invalide.');

  $allowedS = ['attente','accepté','refusé'];
  if(!in_array($statut,$allowedS,true)) $statut='attente';

  // ===== accepte_by : id de l'utilisateur connecté qui valide / refuse =====
  $who = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
  $acc = ($statut === 'attente') ? 0 : $who;

  $sql="UPDATE users_demande SET
          matricule = ?,
          type_de_demande = ?,
          objet = ?,
          date_depart = NULLIF(?, ''),
          date_retour = NULLIF(?, ''),
          description = NULLIF(?, ''),
          statut = ?,
          accepte_by = NULLIF(?,0),
          update_at = CURRENT_TIMESTAMP
        WHERE id = ?
        LIMIT 1";

  if($st = mysqli_prepare($link,$sql)){
    // 7 strings + 2 ints => 'sssssssii'
    mysqli_stmt_bind_param(
      $st,
      'sssssssii',
      $matricule,
      $type,
      $objet,
      $dep,
      $ret,
      $desc,
      $statut,
      $acc,
      $id
    );
    $ok = mysqli_stmt_execute($st);
    if(!$ok){
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    mysqli_stmt_close($st);
    out(true,'Demande mise à jour.',['demande_id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}


/* ===== DELETE (seulement si statut = attente) ===== */
if($action==='delete'){
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');
  $sql="DELETE FROM users_demande WHERE id=? AND statut='attente' LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff=mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if($aff>0) out(true,'Demande supprimée.',['id'=>$id]);
    out(false,"Impossible de supprimer : déjà acceptée/refusée ou introuvable.");
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
