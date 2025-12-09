<?php
// php/socoexim_db.php
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', '1');

$server = 'localhost';
$user   = 'root';
$mdp    = '';
$db     = 'newsocoeximstock';

$link = mysqli_connect($server, $user, $mdp, $db);
if (!$link) {
    // Pas d'echo/print ici (réutilisé par AJAX) ; laisse login_process gérer l'erreur
    return;
}
mysqli_set_charset($link, 'utf8mb4');


 
 

// Compte sur Hostinger 

// $user="u995347422_ismoo"; 
// $mdp="p^K0ePO:TN7s";
// $db="u995347422_statplay_db";
// $server="localhost"; 

// $link=mysqli_connect ($server,$user,$mdp,$db);




 


