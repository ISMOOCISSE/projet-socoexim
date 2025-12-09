<?php
// evaluations/controllers/traitement_evaluer.php
// JSON API — Enregistrer une évaluation complète
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../php/socoexim_db.php';

function out($ok, $msg, $extra = [])
{
  echo json_encode(array_merge(['status' => $ok ? 'success' : 'error', 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false, 'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Méthode invalide.');

$action = $_POST['action'] ?? '';

if ($action === 'save') {
  $users_id = (int)($_POST['users_id'] ?? 0);
  if ($users_id <= 0) out(false, 'Personnel invalide.');

  // Vérifie personnel
  if ($st = mysqli_prepare($link, "SELECT id FROM users WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st, 'i', $users_id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if (!$rs || !mysqli_fetch_row($rs)) {
      mysqli_stmt_close($st);
      out(false, "Le personnel sélectionné n'existe pas.");
    }
    mysqli_stmt_close($st);
  } else out(false, 'Erreur SQL.');

  // Évaluateur requis (doit être enregistré dans evaluateurs)
  $evaluateur1_id = (int)($_POST['evaluateur1_id'] ?? 0);
  if ($evaluateur1_id <= 0) out(false, 'Veuillez sélectionner un évaluateur.');
  if ($st = mysqli_prepare($link, "SELECT e.id FROM evaluateurs e WHERE e.user_id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st, 'i', $evaluateur1_id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if (!$rs || !mysqli_fetch_row($rs)) {
      mysqli_stmt_close($st);
      out(false, "L'évaluateur choisi n'est pas enregistré.");
    }
    mysqli_stmt_close($st);
  } else out(false, 'Erreur SQL.');

  // Date
  $date_evaluation = trim((string)($_POST['date_evaluation'] ?? ''));
  if ($date_evaluation === '' || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $date_evaluation)) out(false, 'Date invalide.');

  $commentaires = trim((string)($_POST['commentaires'] ?? ''));
  $notesIn = $_POST['notes'] ?? []; // notes[catId][critId] = note

  // Charger catégories
  $cats = [];
  $rs = mysqli_query($link, "SELECT id, nom FROM evaluation_categorie");
  while ($rs && ($r = $rs->fetch_assoc())) $cats[(int)$r['id']] = $r['nom'];

  // Nettoyage des notes & calculs
  $notesClean = [];
  $moyennes = [];
  $anyNote = false;

  foreach ($notesIn as $catId => $arr) {
    $catId = (int)$catId;
    if (!isset($cats[$catId])) continue;
    $sum = 0;
    $n = 0;
    $rows = [];
    if (is_array($arr)) {
      foreach ($arr as $critId => $val) {
        $v = is_scalar($val) ? (float)str_replace(',', '.', $val) : 0.0;
        if ($v < 0) $v = 0;
        if ($v > 5) $v = 5;
        if ($val !== '' && $val !== null) {
          $anyNote = true;
          $sum += $v;
          $n++;
        }
        $rows[(int)$critId] = $v;
      }
    }
    if ($rows) $notesClean[$catId] = $rows;
    $moyennes[$catId] = $n ? ($sum / $n) : null;
  }

  if (!$anyNote) out(false, 'Veuillez saisir au moins une note (0 à 5).');

  // Extraire moyennes (IDs d’exemple)
  $mid   = $moyennes[16] ?? null; // Individuel
  $mtech = $moyennes[17] ?? null; // Technique
  $mgrp  = $moyennes[18] ?? null; // Groupe

  // Nouvelle règle : note finale = (Individuel + Technique + Groupe) / 15
  // (chaque moyenne est sur 5, la somme max = 15)
  if ($mid === null || $mtech === null || $mgrp === null) {
    out(false, "Veuillez saisir des notes dans les catégories Individuel, Technique et Groupe.");
  }

  $note_finale = round(($mid + $mtech + $mgrp) , 2);


  $notes_json = json_encode($notesClean, JSON_UNESCAPED_UNICODE);

  // Insert (on conserve ta structure existante)
  $sql = "INSERT INTO evaluations
          (users_id, date_evaluation, notes, commentaires,
           moyenne_individuel, moyenne_technique, moyenne_groupe, note_finale,
           created_at, updated_at)
          VALUES (?, NULLIF(?,''), ?, NULLIF(?,''), ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link, $sql)) {
    $mid_db  = ($mid  !== null) ? number_format($mid,  2, '.', '') : null;
    $mte_db  = ($mtech !== null) ? number_format($mtech, 2, '.', '') : null;
    $mgr_db  = ($mgrp !== null) ? number_format($mgrp, 2, '.', '') : null;
    $nf_db   = ($note_finale !== null) ? number_format($note_finale, 2, '.', '') : null;

    mysqli_stmt_bind_param(
      $st,
      'isssdddd',
      $users_id,
      $date_evaluation,
      $notes_json,
      $commentaires,
      $mid_db,
      $mte_db,
      $mgr_db,
      $nf_db
    );
    $ok = mysqli_stmt_execute($st);
    if (!$ok) {
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false, 'Erreur SQL: ' . $err);
    }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true, 'Enregistré.', ['id' => $id, 'note_finale' => $nf_db]);
  }
  out(false, 'Erreur SQL.');
}

out(false, 'Action inconnue.');
