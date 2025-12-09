<?php
// outils/controllers/traitement_assigner.php
// API JSON pour l’assignation users ↔ outils (réponses JSON strictes)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';

/* ===== LISTE ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "SELECT uo.users_id, uo.outils_id,
                 u.email, u.contact, u.photo,
                 COALESCE(NULLIF(u.surnom,''), TRIM(CONCAT_WS(' ',u.nom,u.prenom)), u.email) AS uname,
                 o.name AS outil, o.etat
          FROM users_outil uo
          INNER JOIN users u  ON u.id  = uo.users_id
          INNER JOIN outils o ON o.id  = uo.outils_id
          WHERE (?=''
                 OR u.surnom  LIKE ?
                 OR u.nom     LIKE ?
                 OR u.prenom  LIKE ?
                 OR u.email   LIKE ?
                 OR u.contact LIKE ?
                 OR o.name    LIKE ?
                 OR o.etat    LIKE ?
          )
          ORDER BY outil ASC, uname ASC
          LIMIT 800";

  $rows=[];
  if ($st = mysqli_prepare($link,$sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssssssss',$q,$like,$like,$like,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'users_id'  => (int)$r['users_id'],
        'outils_id' => (int)$r['outils_id'],
        'uname'     => (string)$r['uname'],
        'email'     => (string)$r['email'],
        'contact'   => (string)$r['contact'],
        'photo'     => (string)$r['photo'],
        'outil'     => (string)$r['outil'],
        'etat'      => (string)$r['etat'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ===== CREATION ===== */
if ($action === 'create') {
  // CSRF
  $csrf = $_POST['csrf'] ?? '';
  if (!$csrf || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$csrf)) out(false,'Jeton CSRF invalide.');

  $users_id  = (int)($_POST['users_id']  ?? 0);
  $outils_id = (int)($_POST['outils_id'] ?? 0);
  if ($users_id<=0 || $outils_id<=0) out(false,'Champs requis manquants.');

  // Existence
  if ($st = mysqli_prepare($link,"SELECT id FROM users WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$users_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st); if(!$r || !$r->num_rows){ mysqli_stmt_close($st); out(false,'Utilisateur introuvable.'); }
    mysqli_stmt_close($st);
  }
  if ($st = mysqli_prepare($link,"SELECT id FROM outils WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$outils_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st); if(!$r || !$r->num_rows){ mysqli_stmt_close($st); out(false,'Outil introuvable.'); }
    mysqli_stmt_close($st);
  }

  // Interdiction : un outil ne peut être assigné qu'à UNE personne
  if ($st = mysqli_prepare($link,"SELECT 1 FROM users_outil WHERE outils_id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$outils_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st);
    if ($r && $r->num_rows>0) { mysqli_stmt_close($st); out(false,"Cet outil est déjà assigné à un utilisateur."); }
    mysqli_stmt_close($st);
  }

  // Doublon exact (sécurité)
  if ($st = mysqli_prepare($link,"SELECT 1 FROM users_outil WHERE users_id=? AND outils_id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'ii',$users_id,$outils_id); mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st);
    if ($r && $r->num_rows>0) { mysqli_stmt_close($st); out(false,"Déjà assigné."); }
    mysqli_stmt_close($st);
  }

  if ($st = mysqli_prepare($link,"INSERT INTO users_outil (users_id, outils_id) VALUES (?,?)")) {
    mysqli_stmt_bind_param($st,'ii',$users_id,$outils_id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Assignation créée.'); 
  }
  out(false,'Erreur SQL.');
}

/* ===== SUPPRESSION ===== */
if ($action === 'delete') {
  $users_id  = (int)($_POST['users_id']  ?? 0);
  $outils_id = (int)($_POST['outils_id'] ?? 0);
  if ($users_id<=0 || $outils_id<=0) out(false,'Paramètres invalides.');
  if ($st = mysqli_prepare($link,"DELETE FROM users_outil WHERE users_id=? AND outils_id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'ii',$users_id,$outils_id); mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st); mysqli_stmt_close($st);
    if ($aff>0) out(true,'Assignation supprimée.');
    out(false,'Assignation introuvable.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
