<?php
// vehicules/controllers/02_enregistrer_categorievehicule.php
// Enregistrer une nouvelle catégorie de véhicules dans vehicule_categorie

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$name = trim($_POST['name'] ?? '');
$desc = trim($_POST['description'] ?? '');

if ($name === '') out(false,'Le nom de la catégorie est requis.');

// NB: colonnes : id, name, description, create_at, update_at
$sql = "INSERT INTO vehicule_categorie (name, description, create_at, update_at)
        VALUES (?, NULLIF(?,''), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

if ($st = mysqli_prepare($link, $sql)) {
  mysqli_stmt_bind_param($st, 'ss', $name, $desc);
  $ok = mysqli_stmt_execute($st);
  if (!$ok) {
    $err = mysqli_error($link);
    mysqli_stmt_close($st);
    out(false, 'Erreur SQL: '.$err);
  }
  $id = mysqli_insert_id($link);
  mysqli_stmt_close($st);
  out(true, 'Catégorie créée.', ['id'=>$id]);
}

out(false,'Erreur inconnue.');
