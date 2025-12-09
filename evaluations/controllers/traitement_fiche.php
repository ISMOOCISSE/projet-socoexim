<?php
// evaluations/controllers/traitement_fiche.php
// JSON API — Liste / Détail / Suppression des évaluations

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../../php/socoexim_db.php'; // fournit $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if(!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');
$action = $_POST['action'] ?? '';

function normalize_photo_user($p){
  $p = trim((string)$p);
  if($p==='') return '../img/user.png';
  if(preg_match('~^https?://~i',$p)) return $p;
  if($p[0]==='/') return '..'.$p;
  return '../'.ltrim($p,'/');
}

/* ============== LIST ============== */
if($action==='list'){
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "
    SELECT e.id, e.users_id, e.date_evaluation,
           e.moyenne_individuel, e.moyenne_technique, e.moyenne_groupe, e.note_finale,
           u.matricule, u.email, u.contact, u.photo, u.role_id,
           COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) AS uname,
           r.name AS role_label
    FROM evaluations e
      LEFT JOIN users u  ON u.id  = e.users_id
      LEFT JOIN roles r  ON r.id  = u.role_id
    WHERE (?=''
        OR u.matricule LIKE ?
        OR u.nom       LIKE ?
        OR u.prenom    LIKE ?
        OR u.email     LIKE ?
        OR r.name      LIKE ?
    )
    ORDER BY e.updated_at DESC, e.id DESC
    LIMIT 800
  ";

  $rows=[];
  if($st=mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssssss',$q,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    while($r=mysqli_fetch_assoc($res)){
      $rows[]=[
        'id'                => (int)$r['id'],
        'users_id'          => (int)$r['users_id'],
        'date_evaluation'   => (string)$r['date_evaluation'],
        'moyenne_individuel'=> isset($r['moyenne_individuel'])?(string)$r['moyenne_individuel']:null,
        'moyenne_technique' => isset($r['moyenne_technique'])?(string)$r['moyenne_technique']:null,
        'moyenne_groupe'    => isset($r['moyenne_groupe'])?(string)$r['moyenne_groupe']:null,
        'note_finale'       => isset($r['note_finale'])?(string)$r['note_finale']:null,
        'matricule'  => (string)($r['matricule']??''),
        'email'      => (string)($r['email']??''),
        'contact'    => (string)($r['contact']??''),
        'role_id'    => isset($r['role_id'])?(int)$r['role_id']:null,
        'role_label' => (string)($r['role_label'] ?? ''),
        'uname'      => (string)$r['uname'],
        'user_photo' => normalize_photo_user($r['photo']??''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ============== GET (détail) ============== */
if($action==='get'){
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');

  $sql="SELECT e.*,
               u.matricule, u.email, u.contact, u.photo, u.role_id,
               COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) AS uname,
               r.name AS role_label
        FROM evaluations e
          LEFT JOIN users u ON u.id=e.users_id
          LEFT JOIN roles r ON r.id=u.role_id
        WHERE e.id=? LIMIT 1";
  if(!($st=mysqli_prepare($link,$sql))) out(false,'Erreur SQL.');
  mysqli_stmt_bind_param($st,'i',$id);
  mysqli_stmt_execute($st);
  $res=mysqli_stmt_get_result($st);
  $r=$res?mysqli_fetch_assoc($res):null;
  mysqli_stmt_close($st);
  if(!$r) out(false,'Introuvable.');

  // Décoder les notes et attacher libellés
  $notes_struct=[];
  $decoded = @json_decode($r['notes'] ?? '', true);

  if(is_array($decoded) && !empty($decoded)){
    $catIds = array_map('intval', array_keys($decoded));
    $critIds = [];
    foreach($decoded as $cid=>$arr){ if(is_array($arr)) $critIds = array_merge($critIds, array_keys($arr)); }
    $critIds = array_map('intval', array_unique($critIds));
    $catIds  = array_map('intval', array_unique($catIds));

    $catMap=[]; $critMap=[];
    if(!empty($catIds)){
      $in = implode(',', $catIds);
      if($rs=mysqli_query($link,"SELECT id, nom FROM evaluation_categorie WHERE id IN ($in)")){
        while($x=$rs->fetch_assoc()) $catMap[(int)$x['id']]=$x['nom'];
      }
    }
    if(!empty($critIds)){
      $in = implode(',', $critIds);
      if($rs=mysqli_query($link,"SELECT id, name FROM criteres WHERE id IN ($in)")){
        while($x=$rs->fetch_assoc()) $critMap[(int)$x['id']]=$x['name'];
      }
    }

    foreach($decoded as $cid=>$arr){
      $cid=(int)$cid; $items=[];
      if(is_array($arr)){
        foreach($arr as $kid=>$val){
          $items[]=['critere'=>($critMap[(int)$kid]??('Critère #'.(int)$kid)),'note'=>$val];
        }
      }
      $notes_struct[]=['cat_id'=>$cid,'name'=>($catMap[$cid]??('Catégorie #'.$cid)),'items'=>$items];
    }
  }

  $row=[
    'id'                 => (int)$r['id'],
    'users_id'           => (int)$r['users_id'],
    'date_evaluation'    => (string)$r['date_evaluation'],
    'commentaires'       => (string)($r['commentaires']??''),
    'moyenne_individuel' => isset($r['moyenne_individuel'])?(string)$r['moyenne_individuel']:null,
    'moyenne_technique'  => isset($r['moyenne_technique'])?(string)$r['moyenne_technique']:null,
    'moyenne_groupe'     => isset($r['moyenne_groupe'])?(string)$r['moyenne_groupe']:null,
    'note_finale'        => isset($r['note_finale'])?(string)$r['note_finale']:null,
    'uname'      => (string)$r['uname'],
    'matricule'  => (string)($r['matricule']??''),
    'email'      => (string)($r['email']??''),
    'contact'    => (string)($r['contact']??''),
    'role_id'    => isset($r['role_id'])?(int)$r['role_id']:null,
    'role_label' => (string)($r['role_label'] ?? ''),
    'user_photo' => normalize_photo_user($r['photo']??''),
    'notes_struct'=> $notes_struct,
  ];
  out(true,'OK',['row'=>$row]);
}

/* ============== DELETE ============== */
if($action==='delete'){
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');
  if($st=mysqli_prepare($link,"DELETE FROM evaluations WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    $ok=mysqli_stmt_execute($st);
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    if(!$ok) out(false,'Erreur SQL: '.$err);
    out(true,'Supprimé.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
