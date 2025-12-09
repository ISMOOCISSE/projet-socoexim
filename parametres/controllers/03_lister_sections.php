<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

// Ici, pas besoin DB. On liste les sections disponibles (codes + labels).
// Tu peux ajouter/retirer des entrées facilement.
$SECTIONS = [
    ['code' => 'RH',   'label' => 'Section Ressources humaines'],
    ['code' => 'NOTIFICATIONS',   'label' => 'Section Notification'],
    ['code' => 'PROFILS',    'label' => 'Section Profil'],
    ['code' => 'FC', 'label' => 'Section Finance & Comptabilité'],
    ['code' => 'STOCK', 'label' => 'Section Gestion de stock'],
    ['code' => 'ADMINISTRATION',    'label' => 'Section Administration'],
    ['code' => 'CHANTIERS',      'label' => 'Section Chantier'],
    ['code' => 'PARAMETRES',   'label' => 'Section Paramètre'],
   
];

echo json_encode(['status' => 'success', 'message' => 'OK', 'sections' => $SECTIONS], JSON_UNESCAPED_UNICODE);
exit;
