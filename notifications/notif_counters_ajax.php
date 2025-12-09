<?php
// notifications/notif_counters_ajax.php
// Retour JSON des compteurs de notifications.

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../php/socoexim_db.php';      // $link
require_once 'notif_counters.php';          // remplit $NOTIF

if (!isset($NOTIF) || !is_array($NOTIF)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Compteurs indisponibles.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'status' => 'success',
    'data'   => $NOTIF,
], JSON_UNESCAPED_UNICODE);
exit;
